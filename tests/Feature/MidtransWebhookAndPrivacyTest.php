<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\GuestBookingService;
use App\Services\Booking\MidtransReconciliationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MidtransWebhookAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private User $bau;

    private User $leader;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        Notification::fake();
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('leadership', 'web');

        config([
            'sifora.graha_facility_code' => 'GRH-01',
            'services.midtrans.server_key' => 'test_server_key',
            'services.midtrans.signature_secret_key' => null,
            'services.midtrans.production' => false,
        ]);

        Http::fake([
            'app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-test',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test',
            ]),
        ]);

        $category = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $category, 'name' => 'Gedung']);
        $this->facility = Facility::create([
            'facility_category_id' => $category,
            'code' => 'GRH-01',
            'name' => 'Graha Polinema',
            'capacity' => 1000,
            'status' => 'available',
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 125000,
            'opening_time' => '07:00',
            'closing_time' => '17:00',
            'maintenance_duration_minutes' => 60,
        ]);

        $this->bau = User::factory()->create(['account_status' => 'active']);
        $this->bau->assignRole('bau');
        $this->leader = User::factory()->create(['account_status' => 'active']);
        $this->leader->assignRole('leadership');

        OrganizationPosition::create([
            'user_id' => $this->leader->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->bau->id,
        ]);

        FacilityDailyRate::create([
            'facility_id' => $this->facility->id,
            'daily_amount' => 125000,
            'effective_date' => now()->subDay()->toDateString(),
            'status' => 'approved',
            'proposed_by' => $this->bau->id,
            'approved_by' => $this->leader->id,
            'approved_at' => now(),
        ]);
    }

    private function createApprovedGuestBookingWithInvoice(): array
    {
        $first = now()->addDays(8)->toDateString();
        $submission = app(GuestBookingService::class)->submit([
            'name' => 'Pemohon External',
            'email' => 'external@example.test',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '1234567890123456',
            'institution_name' => 'PT Mitra Sejahtera',
            'facility_id' => $this->facility->id,
            'event_name' => 'Wisuda Eksternal',
            'purpose' => 'Kegiatan seremonial wisuda',
            'participant_count' => 500,
            'booking_date' => $first,
            'end_date' => $first,
            'start_time' => '08:00',
            'end_time' => '12:00',
        ], (string) Str::uuid());

        $booking = $submission['booking'];

        $bau = $booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->firstOrFail();
        $wad = $booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->firstOrFail();

        $this->actingAs($this->bau)->postJson('/approvals/'.$bau->id.'/process', ['status' => 'approved'])->assertOk();
        $this->actingAs($this->leader)->postJson('/approvals/'.$wad->id.'/process', ['status' => 'approved'])->assertOk();

        $invoice = $booking->invoices()->firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        return [
            'booking' => $booking->fresh(['facility', 'guestApplicant', 'approvals', 'invoices', 'payments']),
            'invoice' => $invoice,
            'payment' => $payment,
            'token' => $submission['token'],
        ];
    }

    public function test_webhook_settlement_marks_paid_approves_booking_and_issues_permit_pdf(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-TRX-101',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
        ];

        $response = $this->postJson('/midtrans/webhook', $payload);
        $response->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);

        $permit = $booking->fresh()->documents()->where('document_type', 'surat_izin')->first();
        $this->assertNotNull($permit);
        $this->assertTrue(Storage::disk('local')->exists($permit->file_path));
    }

    public function test_webhook_pending_keeps_payment_pending_and_does_not_issue_permit(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];

        $orderId = $payment->order_id;
        $statusCode = '201';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'pending',
            'transaction_id' => 'MIDTRANS-TRX-102',
            'payment_type' => 'bank_transfer',
        ];

        $response = $this->postJson('/midtrans/webhook', $payload);
        $response->assertOk();

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->documents()->where('document_type', 'surat_izin')->first());
    }

    public function test_webhook_invalid_signature_returns_403_and_leaves_payment_unchanged(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];

        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'signature_key' => str_repeat('a', 128),
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-TRX-103',
            'payment_type' => 'bank_transfer',
        ];

        $response = $this->postJson('/midtrans/webhook', $payload);
        $response->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_webhook_idempotency_returns_200_without_duplicate_permit(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-TRX-104',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];

        $first = $this->postJson('/midtrans/webhook', $payload);
        $first->assertOk();

        $second = $this->postJson('/midtrans/webhook', $payload);
        $second->assertOk();

        $permitCount = $booking->fresh()->documents()->where('document_type', 'surat_izin')->count();
        $this->assertSame(1, $permitCount);
    }

    public function test_reconciliation_syncs_pending_payment_with_midtrans_get_status(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        Http::fake([
            'api.sandbox.midtrans.com/v2/'.$orderId.'/status' => Http::response([
                'status_code' => $statusCode,
                'status_message' => 'Success, transaction is found',
                'transaction_id' => 'MIDTRANS-RECONCILE-101',
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
                'currency' => 'IDR',
                'payment_type' => 'bank_transfer',
                'transaction_time' => now()->format('Y-m-d H:i:s'),
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'settlement_time' => now()->format('Y-m-d H:i:s'),
                'signature_key' => $signature,
            ]),
        ]);

        $result = app(MidtransReconciliationService::class)->reconcile($payment);
        $this->assertSame(200, $result['status']);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);

        $permit = $booking->fresh()->documents()->where('document_type', 'surat_izin')->first();
        $this->assertNotNull($permit);
    }

    public function test_paid_invoice_cannot_be_paid_again(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $invoice = $data['invoice'];
        $payment = $data['payment'];

        $payment->update(['status' => 'paid', 'paid_at' => now()]);
        $invoice->update(['status' => 'paid', 'paid_at' => now()]);
        $data['booking']->update(['status' => 'approved', 'approved_at' => now()]);

        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(30), ['invoice' => $invoice->id]);
        $response = $this->post($payUrl);
        $response->assertStatus(409);
    }

    public function test_lacak_index_always_shows_search_form_and_does_not_leak_session_data(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];

        // Simulasi sisa session lama jika ada
        $response = $this->withSession([
            'sifora_guest_payment_return' => [
                'booking_id' => $booking->id,
                'payment_id' => $data['payment']->id,
                'expires_at' => now()->addHour()->getTimestamp(),
            ],
        ])->get('/lacak');

        $response->assertOk();
        // Memastikan halaman yang ditampilkan adalah form pencarian kosong
        $response->assertViewIs('public.guest-track-index');
        // Tidak menampilkan detail pengajuan privat secara otomatis
        $response->assertDontSee($booking->booking_code);
        $response->assertDontSee('Pemohon External');
    }

    public function test_payment_return_signed_route_reconciles_and_renders_result_without_session_leak(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        Http::fake([
            'api.sandbox.midtrans.com/v2/'.$orderId.'/status' => Http::response([
                'status_code' => $statusCode,
                'status_message' => 'Success, transaction is found',
                'transaction_id' => 'MIDTRANS-RETURN-101',
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
                'currency' => 'IDR',
                'payment_type' => 'bank_transfer',
                'transaction_time' => now()->format('Y-m-d H:i:s'),
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
                'settlement_time' => now()->format('Y-m-d H:i:s'),
                'signature_key' => $signature,
            ]),
        ]);

        $returnUrl = URL::temporarySignedRoute(
            'guest.payment.return',
            now()->addDays(7),
            ['invoice' => $invoice->id]
        );

        $response = $this->get($returnUrl.'&order_id='.$orderId.'&status_code=200&transaction_status=settlement');
        $response->assertOk();
        $response->assertViewIs('public.guest-track');
        $response->assertSee('Pembayaran lunas telah diverifikasi');
        $response->assertSee('Unduh Surat Izin PDF');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);

        // Setelah selesai melihat hasil, membuka /lacak di tab baru HARUS bersih dan kosong
        $subsequentLacak = $this->get('/lacak');
        $subsequentLacak->assertOk();
        $subsequentLacak->assertViewIs('public.guest-track-index');
        $subsequentLacak->assertDontSee($booking->booking_code);
    }

    public function test_unauthorized_payment_return_signature_tampering_is_rejected(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $invoice = $data['invoice'];

        $returnUrl = URL::temporarySignedRoute(
            'guest.payment.return',
            now()->addDays(7),
            ['invoice' => $invoice->id]
        );

        // Ubah order_id menjadi milik transaksi lain
        $tamperedUrl = $returnUrl.'&order_id=ORDER-TAMPERED-999&status_code=200&transaction_status=settlement';
        $response = $this->get($tamperedUrl);
        $response->assertStatus(403);
    }

    public function test_payment_return_handles_midtrans_timeout_gracefully_without_http_500_or_fake_paid(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];

        // Simulasikan Midtrans Get Status API mengalami timeout / kegagalan koneksi
        Http::fake([
            'api.sandbox.midtrans.com/v2/*' => function () {
                throw new ConnectionException('Connection timed out after 15000 milliseconds');
            },
        ]);

        $returnUrl = URL::temporarySignedRoute(
            'guest.payment.return',
            now()->addDays(7),
            ['invoice' => $invoice->id]
        );

        $response = $this->get($returnUrl.'&order_id='.$payment->order_id.'&status_code=200&transaction_status=settlement');

        // Pengguna TIDAK boleh mendapat HTTP 500, melainkan halaman status menunggu yang aman
        $response->assertOk();
        $response->assertViewIs('public.guest-track');
        $response->assertSee('Menunggu konfirmasi pembayaran Midtrans');
        $response->assertDontSee('Pembayaran lunas telah diverifikasi');
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->documents()->where('document_type', 'surat_izin')->first());
    }

    public function test_webhook_rejects_settlement_when_booking_price_amount_mismatches_invoice(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];

        // Simulasikan anomali / selisih: harga booking di sistem Rp 500.000 tetapi invoice Rp 125.000
        $booking->update(['price_amount' => 500000]);

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-MISMATCH-101',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];

        $response = $this->postJson('/midtrans/webhook', $payload);
        $response->assertOk();
        // Selisih nilai tidak boleh diloloskan otomatis: dialihkan ke paid_late untuk rekonsiliasi manual BAU
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        // Nominal asli booking TIDAK boleh ditimpa
        $this->assertEquals(500000, (int) $booking->fresh()->price_amount);
        // Surat Izin TIDAK boleh terbit
        $this->assertNull($booking->fresh()->documents()->where('document_type', 'surat_izin')->first());
    }

    public function test_webhook_rejects_facility_not_allowing_external(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];

        // Fasilitas dinonaktifkan dari sewa eksternal
        $this->facility->update(['allow_external' => false]);

        $orderId = $payment->order_id;
        $statusCode = '200';
        $grossAmount = number_format((float) $payment->amount, 2, '.', '');
        $signature = hash('sha512', $orderId.$statusCode.$grossAmount.'test_server_key');

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-NOT-EXT-101',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];

        $response = $this->postJson('/midtrans/webhook', $payload);
        $response->assertStatus(409);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_webhook_rejects_non_configured_facility_even_when_name_contains_graha(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $this->facility->update(['code' => 'GRH-OTHER', 'name' => 'Graha Polinema Tiruan']);

        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-WRONG-FACILITY',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payment->order_id.'200'.$payload['gross_amount'].'test_server_key'
        );

        $this->postJson('/midtrans/webhook', $payload)->assertStatus(409);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('awaiting_payment', $data['booking']->fresh()->status);
        $this->assertNull($data['booking']->fresh()->documents()->where('document_type', 'surat_izin')->first());

        $invoiceUrl = URL::temporarySignedRoute(
            'guest.invoice.show',
            now()->addMinutes(30),
            ['invoice' => $invoice->id]
        );
        $this->get($invoiceUrl)->assertNotFound();
    }
}
