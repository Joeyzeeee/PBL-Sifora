<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\FacilityDailyRate;
use App\Models\OrganizationPosition;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Models\MaintenanceTask;
use App\Models\User;
use App\Jobs\SendGuestInvoiceEmail;
use App\Notifications\GuestPaymentConfirmed;
use App\Services\Booking\GuestPermitAccess;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\MidtransSnapService;
use App\Services\Maintenance\MaintenanceSchedulingService;
use App\Services\Booking\GuestBookingService;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\MidtransReconciliationService;
use App\Services\Booking\PermitService;
use App\Services\Booking\PermitDocumentIdentity;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Support\StagingDemoMode;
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
        $booking->guestApplicant->update(['email_verified_at' => now()]);

        $bau = $booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->firstOrFail();
        $wad = $booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->firstOrFail();

        $this->withSession(['_token' => 'fixture-csrf']);
        $this->actingAs($this->bau)->postJson('/approvals/'.$bau->id.'/process', ['status' => 'approved', '_token' => 'fixture-csrf'])->assertOk();
        $this->actingAs($this->leader)->postJson('/approvals/'.$wad->id.'/process', ['status' => 'approved', '_token' => 'fixture-csrf'])->assertOk();

        $invoice = $booking->invoices()->firstOrFail();
        $payment = $booking->payments()->firstOrFail();

        return [
            'booking' => $booking->fresh(['facility', 'guestApplicant', 'approvals', 'invoices', 'payments']),
            'invoice' => $invoice,
            'payment' => $payment,
            'token' => $submission['token'],
        ];
    }

    private function signedStatus(Payment $payment, string $status, string $fraud = 'accept', string $transactionId = 'MIDTRANS-STAGE5'): array
    {
        $amount = number_format((float) $payment->amount, 2, '.', '');
        $statusCode = $status === 'pending' ? '201' : '200';

        return [
            'order_id' => $payment->order_id,
            'status_code' => $statusCode,
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'signature_key' => hash('sha512', $payment->order_id.$statusCode.$amount.'test_server_key'),
            'transaction_status' => $status,
            'transaction_id' => $transactionId,
            'payment_type' => $status === 'capture' ? 'credit_card' : 'bank_transfer',
            'fraud_status' => $fraud,
        ];
    }

    public function test_production_demonstration_uses_verified_sandbox_and_permanently_identifies_its_documents(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.documents.public_base_url' => 'https://sifora.example.test',
            'sifora.documents.officially_approved' => false,
            'sifora.documents.signatory_name' => 'Excluded signatory',
            'sifora.documents.signatory_nip' => 'Excluded NIP',
            'services.midtrans.production' => false,
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-fixture',
            'services.midtrans.signature_secret_key' => 'separate-sandbox-fixture',
        ]);
        URL::forceRootUrl('https://sifora.example.test');
        URL::forceScheme('https');
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];
        $this->assertStringStartsWith('DEMO-', $booking->booking_code);
        $this->assertStringContainsString('DEMO-', $data['invoice']->invoice_number);
        $this->assertStringContainsString('DEMO-', $payment->order_id);
        app(MidtransSnapService::class)->initiate($payment);
        Http::assertSent(fn ($r) => $r->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions');
        $invoicePdf = Storage::disk('local')->get($data['invoice']->pdf_path);
        $this->assertStringContainsString('MIDTRANS SANDBOX', $invoicePdf);
        $this->assertStringContainsString('BUKAN TAGIHAN RESMI', $invoicePdf);
        $this->assertStringNotContainsString('BUKAN SURAT IZIN RESMI', $invoicePdf);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertDatabaseCount('generated_documents', 0);
        $signed = function ($status, $amount = null) use ($payment) {
            $p = $this->signedStatus($payment, $status);
            $p['gross_amount'] = $amount ?? $p['gross_amount'];
            $p['signature_key'] = hash('sha512', $p['order_id'].$p['status_code'].$p['gross_amount'].'separate-sandbox-fixture');
            return $p;
        };
        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'settlement'))->assertForbidden();
        $this->postJson('/midtrans/webhook', $signed('settlement', '1.00'))->assertStatus(422);
        $this->postJson('/midtrans/webhook', $signed('pending'))->assertOk();
        $this->assertDatabaseCount('generated_documents', 0);
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($signed('settlement'))]);
        $this->assertSame(200, app(MidtransReconciliationService::class)->reconcile($payment)['status']);
        $this->postJson('/midtrans/webhook', $signed('settlement'))->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $document = \App\Models\GeneratedDocument::sole();
        $this->actingAs($this->bau)->get(route('admin.laporan'))->assertOk()
            ->assertViewHas('paidCount', 1)->assertViewHas('bookingCount', 1);
        $pdf = Storage::disk('local')->get($document->file_path);
        foreach (['DEMONSTRASI', 'BUKAN SURAT IZIN RESMI', 'VERIFIKASI DOKUMEN DEMONSTRASI - BUKAN IZIN RESMI',
            'Wakil Direktur II', 'Persetujuan tercatat pada SIFORA',
            'Nama dan NIP pejabat', 'tidak mengklaim'] as $label) {
            $this->assertStringContainsString($label, $pdf);
        }
        $this->assertStringNotContainsString('VERIFIKASI DOKUMEN DIGITAL RESMI', $pdf);
        $this->assertStringNotContainsString('Excluded', $pdf);
        preg_match('~/dokumen/verifikasi/([A-Za-z0-9]{32})~', $pdf, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->getJson(route('document.verify', $matches[1]))->assertOk()->assertJsonPath('status', 'simulation')
            ->assertJsonPath('demo_label', \App\Support\ProductionDemo::LABEL)->assertDontSee('external@example.test');
        $this->get(route('document.verify', ['token' => $matches[1], 'view' => 'html']))
            ->assertOk()->assertSee(\App\Support\ProductionDemo::LABEL)->assertDontSee('Keabsahan: Resmi Sistem SIFORA');
        $requests = Http::recorded()->count();
        config(['services.midtrans.production' => true, 'services.midtrans.production_merchant_verified' => true,
            'services.midtrans.server_key' => 'Mid-server-fixture']);
        $this->postJson('/midtrans/webhook', $signed('settlement'))->assertStatus(503);
        try {
            app(MidtransReconciliationService::class)->reconcile($payment);
            self::fail('Demo accepted live configuration');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Sandbox', $e->getMessage());
        }
        config(['sifora.demo_mode' => false, 'services.midtrans.signature_secret_key' => 'live-fixture']);
        $this->assertSame(409, app(MidtransReconciliationService::class)->reconcile($payment)['status']);
        $this->getJson(route('document.verify', $matches[1]))->assertStatus(409);
        $this->assertSame($requests, Http::recorded()->count());
        $this->get(route('admin.laporan'))->assertOk()->assertViewHas('paidCount', 0)->assertViewHas('bookingCount', 0);
    }

    public function test_production_mode_rejects_sandbox_and_incomplete_permit_when_demo_mode_is_false(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];

        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => false,
            'sifora.documents.public_base_url' => 'https://sifora.example.test',
            'sifora.documents.officially_approved' => false,
            'sifora.documents.signatory_name' => null,
            'sifora.documents.signatory_nip' => null,
            'services.midtrans.production' => false,
            'services.midtrans.production_merchant_verified' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-fixture',
            'services.midtrans.signature_secret_key' => 'separate-sandbox-fixture',
        ]);

        $requestsBefore = Http::recorded()->count();
        Http::preventStrayRequests();
        $amount = number_format((float) $payment->amount, 2, '.', '');
        $sandboxPayload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-SANDBOX-BLOCKED',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'separate-sandbox-fixture'),
        ];

        $this->postJson('/midtrans/webhook', $sandboxPayload)->assertStatus(503);
        $this->assertSame('pending', $payment->fresh()->status);

        try {
            app(MidtransSnapService::class)->initiate($payment);
            self::fail('Sandbox checkout succeeded in production with demo_mode=false');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Pembayaran production belum diaktifkan', $e->getMessage());
        }

        try {
            app(MidtransReconciliationService::class)->reconcile($payment);
            self::fail('Sandbox reconciliation succeeded in production with demo_mode=false');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Pembayaran production belum diaktifkan', $e->getMessage());
        }
        $this->assertCount($requestsBefore, Http::recorded());

        // Even an approved internal booking cannot issue an official permit while officially_approved=false
        $student = User::factory()->create(['account_status' => 'active']);
        $internal = Booking::create([
            'booking_code' => 'BK-20261125-INT001',
            'user_id' => $student->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Kegiatan Internal Resmi',
            'purpose' => 'Pengujian penolakan izin tanpa pengesahan',
            'participant_count' => 20,
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(2),
            'status' => 'approved',
            'price_amount' => 0,
        ]);
        \App\Models\BookingApproval::create([
            'booking_id' => $internal->id,
            'step_order' => 1,
            'role_name' => 'bau',
            'step_name' => 'BAU',
            'status' => 'approved',
            'approver_id' => $this->bau->id,
            'decided_at' => now(),
        ]);

        try {
            app(PermitService::class)->issueIfReady($internal);
            self::fail('Official permit issued in production with officially_approved=false');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Penerbitan Surat Izin belum diaktifkan', $e->getMessage());
        }
        $this->assertDatabaseCount('generated_documents', 0);
    }

    public function test_production_demo_simulate_payment_command_never_settles_without_midtrans_settlement(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.documents.public_base_url' => 'https://sifora.example.test',
            'sifora.documents.officially_approved' => false,
            'services.midtrans.production' => false,
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-fixture',
            'services.midtrans.signature_secret_key' => 'separate-sandbox-fixture',
        ]);

        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];

        $pending = $this->signedStatus($payment, 'pending');
        $pending['signature_key'] = hash('sha512', $pending['order_id'].$pending['status_code'].$pending['gross_amount'].'separate-sandbox-fixture');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($pending)]);

        $this->artisan('booking:simulate-payment', ['code' => $booking->booking_code])->assertExitCode(1);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertDatabaseCount('generated_documents', 0);
    }

    public function test_production_demo_enforces_positive_sandbox_key_format_and_disables_legacy_signature(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'services.midtrans.production' => false,
            'services.midtrans.legacy_server_key_signature' => true,
            'services.midtrans.server_key' => 'SB-Mid-server-fixture',
            'services.midtrans.signature_secret_key' => 'separate-sandbox-fixture',
        ]);

        try {
            \App\Support\MidtransEnvironment::assertServerKeyMatchesEnvironment('SB-Mid-server-fixture');
            self::fail('Demo allowed legacy_server_key_signature=true');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('MIDTRANS_LEGACY_SERVER_KEY_SIGNATURE=false', $e->getMessage());
        }

        config(['services.midtrans.legacy_server_key_signature' => false]);
        foreach ([
            ['short', 'separate-sandbox-fixture'],
            ['SB-Mid-server-123', 'separate-sandbox-fixture'],
            ['SB-Mid-client-12345678', 'separate-sandbox-fixture'],
            ['Mid-client-12345678', 'separate-sandbox-fixture'],
            ['Mid-server-production-12345', 'separate-sandbox-fixture'],
            ['test_server_key_123456', 'separate-sandbox-fixture'],
            ['SB-Mid-server-fixture', ''],
            ['SB-Mid-server-fixture', 'too-short'],
            ['SB-Mid-server-fixture', 'SB-Mid-client-12345678'],
            ['SB-Mid-server-fixture', 'Mid-server-production-12345'],
            ['SB-Mid-server-fixture', "invalid\nsecret-token-123456"],
        ] as [$serverKey, $secret]) {
            config([
                'services.midtrans.server_key' => $serverKey,
                'services.midtrans.signature_secret_key' => $secret,
            ]);
            try {
                \App\Support\MidtransEnvironment::assertServerKeyMatchesEnvironment($serverKey);
                self::fail("Invalid sandbox credential accepted: {$serverKey}");
            } catch (\RuntimeException) {
                $this->assertTrue(true);
            }
        }

        config(['services.midtrans.signature_secret_key' => 'separate-sandbox-fixture']);
        \App\Support\MidtransEnvironment::assertServerKeyMatchesEnvironment('SB-Mid-server-fixture');
        \App\Support\MidtransEnvironment::assertServerKeyMatchesEnvironment('new-format-sandbox-server-key');
        $this->assertTrue(true);
    }

    public function test_production_demo_preserves_immutable_identity_across_student_organization_and_guest_revision(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.documents.public_base_url' => 'https://sifora.web.id',
            'sifora.documents.officially_approved' => false,
            'services.midtrans.production' => false,
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-fixture',
            'services.midtrans.signature_secret_key' => 'separate-sandbox-fixture',
        ]);

        // 1. Student personal booking gets DEMO- prefix, production_demo=true, and simulation permit
        Role::findOrCreate('student', 'web');
        $student = User::factory()->create(['account_status' => 'active', 'login_id' => '2241720001']);
        $student->assignRole('student');
        $studentBooking = Booking::create([
            'booking_code' => 'BK-20261125-STU001',
            'user_id' => $student->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Latihan Mahasiswa Demo',
            'purpose' => 'Kegiatan latihan demonstrasi',
            'participant_count' => 25,
            'start_at' => now()->addDays(4)->setTime(9, 0),
            'end_at' => now()->addDays(4)->setTime(12, 0),
            'status' => 'approved',
            'price_amount' => 0,
        ]);
        \App\Models\BookingApproval::create([
            'booking_id' => $studentBooking->id,
            'step_order' => 1,
            'role_name' => 'bau',
            'step_name' => 'BAU',
            'status' => 'approved',
            'approver_id' => $this->bau->id,
            'decided_at' => now(),
        ]);
        $this->assertSame('DEMO-BK-20261125-STU001', $studentBooking->booking_code);
        $this->assertTrue(\App\Support\ProductionDemo::marked($studentBooking));
        $studentPermit = app(PermitService::class)->issueIfReady($studentBooking->fresh());
        $this->assertStringStartsWith('UJI-SIFORA/DEMO-BK-', $studentPermit->document_number);
        $studentPdf = Storage::disk('local')->get($studentPermit->file_path);
        $this->assertStringContainsString('https://sifora.web.id/dokumen/verifikasi/', $studentPdf);
        $this->assertStringContainsString('DEMONSTRASI', $studentPdf);
        $this->assertStringContainsString('VERIFIKASI DOKUMEN DEMONSTRASI - BUKAN IZIN RESMI', $studentPdf);
        $this->assertStringNotContainsString('VERIFIKASI DOKUMEN DIGITAL RESMI', $studentPdf);

        // 2. Tampering DEMO- prefix or production_demo flag fails closed
        try {
            $studentBooking->update(['booking_code' => 'BK-20261125-STU001']);
            self::fail('Booking allowed stripping DEMO- prefix');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('Identitas demonstrasi', $e->getMessage());
        }
        try {
            $studentBooking->update(['pricing_snapshot' => ['production_demo' => false]]);
            self::fail('Booking allowed clearing production_demo');
        } catch (\LogicException $e) {
            $this->assertStringContainsString('Identitas demonstrasi', $e->getMessage());
        }

        // 3. Guest booking revision preserves DEMO- prefix and production_demo=true
        $day = now()->addDays(9)->toDateString();
        $submission = app(GuestBookingService::class)->submit([
            'name' => 'Pemohon Revisi',
            'email' => 'revisi@example.test',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '1234567890123456',
            'institution_name' => 'PT Revisi Demo',
            'facility_id' => $this->facility->id,
            'event_name' => 'Acara Revisi Awal',
            'purpose' => 'Pengujian revisi demonstrasi',
            'participant_count' => 100,
            'booking_date' => $day,
            'end_date' => $day,
            'start_time' => '08:00',
            'end_time' => '12:00',
        ], (string) Str::uuid());
        $guestBooking = $submission['booking'];
        $originalCode = $guestBooking->booking_code;
        $this->assertStringStartsWith('DEMO-EXT-', $originalCode);
        $bauApproval = $guestBooking->approvals()->where('role_name', 'bau')->firstOrFail();
        $this->withSession(['_token' => 'fixture-csrf']);
        $this->actingAs($this->bau)->postJson('/approvals/'.$bauApproval->id.'/process', [
            'status' => 'revision', 'notes' => 'Perbaiki jadwal', '_token' => 'fixture-csrf',
        ])->assertOk();

        app(\App\Services\Booking\GuestBookingRevisionService::class)->revise($guestBooking->guestApplicant->fresh(), [
            'name' => 'Pemohon Revisi',
            'email' => 'revisi@example.test',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '1234567890123456',
            'institution_name' => 'PT Revisi Demo',
            'facility_id' => $this->facility->id,
            'event_name' => 'Acara Revisi Final',
            'purpose' => 'Pengujian revisi demonstrasi final',
            'participant_count' => 120,
            'booking_date' => $day,
            'end_date' => $day,
            'start_time' => '09:00',
            'end_time' => '13:00',
        ]);
        $revised = $guestBooking->fresh();
        $this->assertSame($originalCode, $revised->booking_code);
        $this->assertTrue(\App\Support\ProductionDemo::marked($revised));

        // 4. Organization booking also receives DEMO- prefix & production_demo=true
        $org = \App\Models\Organization::create([
            'name' => 'UKM Demo P10',
            'code' => 'UKM-DEMO-P10',
            'is_active' => true,
        ]);
        $orgBooking = Booking::create([
            'booking_code' => 'DRF-20261125-ORG001',
            'user_id' => $student->id,
            'organization_id' => $org->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Kegiatan Ormawa Demo',
            'purpose' => 'Pengujian organisasi demo',
            'participant_count' => 50,
            'start_at' => now()->addDays(6)->setTime(9, 0),
            'end_at' => now()->addDays(6)->setTime(12, 0),
            'status' => 'draft',
            'price_amount' => 0,
        ]);
        $this->assertSame('DEMO-DRF-20261125-ORG001', $orgBooking->booking_code);
        $this->assertTrue(\App\Support\ProductionDemo::marked($orgBooking));

        // Cross-mode approval rejected when demo_mode is turned off
        config(['sifora.demo_mode' => false]);
        $reopenedBau = $revised->approvals()->where('status', 'pending')->firstOrFail();
        $this->actingAs($this->bau)->postJson('/approvals/'.$reopenedBau->id.'/process', [
            'status' => 'approved', '_token' => 'fixture-csrf',
        ])->assertStatus(409);
    }

    public function test_verified_simulation_settlement_issues_only_test_pdf_and_qr_remains_simulation_after_recovery(): void
    {
        config(['sifora.documents.public_base_url' => 'https://sifora.example.test']);
        $data = $this->createApprovedGuestBookingWithInvoice();
        $this->enableSandboxDemoForDocumentTest();
        $this->facility->update(['handover_minutes' => 30]);
        $booking = $data['booking'];
        $booking->update(['pricing_snapshot' => array_merge($booking->pricing_snapshot ?? [], [
            'staging_demo' => true, 'environment_label' => StagingDemoMode::LABEL,
        ])]);
        $data['invoice']->rate->update(['note' => StagingDemoMode::LABEL]);

        $this->postJson('/midtrans/webhook', $this->signedDemoStatus($data['payment'], 'pending'))->assertOk();
        $this->assertSame(0, $booking->documents()->where('document_type', 'surat_izin')->count());
        $this->postJson('/midtrans/webhook', $this->signedDemoStatus($data['payment'], 'settlement'))->assertOk();

        $task = MaintenanceTask::where('booking_id', $booking->id)->sole();
        $this->assertSame(30, $task->handover_minutes);
        $this->assertSame(60, $task->duration_minutes);
        $this->assertSame(2, FacilityBlock::where('maintenance_task_id', $task->id)->count());

        $generated = \App\Models\GeneratedDocument::where('booking_id', $booking->id)->sole();
        $this->assertSame(app(PermitDocumentIdentity::class)->numberFor($booking), $generated->document_number);
        $this->assertSame('Dokumen Uji SIFORA - Simulasi', $generated->document_type);
        $pdf = Storage::disk('local')->get($generated->file_path);
        $this->assertStringContainsString(PermitDocumentIdentity::PDF_MARKER, $pdf);
        $this->assertStringContainsString('SIMULASI - TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI', $pdf);
        $this->assertStringNotContainsString('Dokumen resmi SIFORA', $pdf);
        $this->assertStringNotContainsString('SURAT IZIN PENGGUNAAN FASILITAS KAMPUS', $pdf);
        preg_match('~/dokumen/verifikasi/([A-Za-z0-9]{32})~', $pdf, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $token = $matches[1];
        $this->getJson(route('document.verify', ['token' => $token, 'simulation' => 'false']))
            ->assertOk()->assertJsonPath('status', 'simulation')->assertJsonPath('is_simulation', true)
            ->assertDontSee('external@example.test');
        $this->get(route('document.verify', ['token' => $token, 'view' => 'html', 'simulation' => 'false']))
            ->assertOk()->assertSee('Dokumen Simulasi Terverifikasi')
            ->assertSee('TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI')
            ->assertDontSee('Dokumen Sah &amp; Terverifikasi', false);
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertSame(PermitDocumentIdentity::SIMULATION,
            app(PermitDocumentIdentity::class)->classify($booking->fresh()));
        $this->getJson(route('document.verify', $token))->assertStatus(409)
            ->assertJsonPath('status', 'invalid');
        $this->app->detectEnvironment(fn () => 'staging');
        $this->get(route('guest.track', $data['token']))->assertOk()->assertSee('Unduh Dokumen Uji PDF');

        $oldHash = $generated->verification_token_hash;
        Storage::disk('local')->delete($generated->file_path);
        $this->assertNull(app(GuestPermitAccess::class)->documentFor($booking->fresh(['facility'])));
        $this->get(route('guest.track', $data['token']))->assertOk();
        $recovered = $generated->fresh();
        $this->assertSame($generated->id, $recovered->id);
        $this->assertSame($generated->document_number, $recovered->document_number);
        $this->assertNotSame($oldHash, $recovered->verification_token_hash);
        $this->assertSame(1, $booking->documents()->where('document_type', 'surat_izin')->count());
        $this->getJson(route('document.verify', $token))->assertNotFound();
        $newPdf = Storage::disk('local')->get($recovered->file_path);
        $this->assertStringContainsString(PermitDocumentIdentity::PDF_MARKER, $newPdf);
        preg_match('~/dokumen/verifikasi/([A-Za-z0-9]{32})~', $newPdf, $newMatches);
        $this->getJson(route('document.verify', $newMatches[1]))
            ->assertOk()->assertJsonPath('status', 'simulation');

        // An older simulation record with an official-looking number and PDF is
        // quarantined until the existing recovery path rewrites it as a test file.
        $recovered->update([
            'document_number' => 'SIP/SIFORA/2026/'.$booking->booking_code,
            'document_type' => 'Surat Izin Peminjaman Sarana',
        ]);
        Storage::disk('local')->put($recovered->file_path, '%PDF-1.4 older unsafe test file');
        $this->getJson(route('document.verify', $newMatches[1]))->assertStatus(409)
            ->assertJsonPath('status', 'invalid');
        $this->get(route('guest.track', $data['token']))->assertOk();
        $modern = $recovered->fresh();
        $this->assertSame($recovered->id, $modern->id);
        $this->assertSame(app(PermitDocumentIdentity::class)->numberFor($booking), $modern->document_number);
        $this->assertSame('Dokumen Uji SIFORA - Simulasi', $modern->document_type);
        $this->assertStringContainsString(PermitDocumentIdentity::PDF_MARKER,
            Storage::disk('local')->get($modern->file_path));
        preg_match('~/dokumen/verifikasi/([A-Za-z0-9]{32})~',
            Storage::disk('local')->get($modern->file_path), $modernMatches);
        $modern->update(['revoked_at' => now()]);
        $this->getJson(route('document.verify', $modernMatches[1]))->assertOk()
            ->assertJsonPath('status', 'revoked');
    }

    public function test_inconsistent_demo_marker_and_rate_never_issue_operational_permit(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $this->enableSandboxDemoForDocumentTest();
        $booking = $data['booking'];
        $booking->update(['pricing_snapshot' => array_merge($booking->pricing_snapshot ?? [], [
            'staging_demo' => true, 'environment_label' => StagingDemoMode::LABEL,
        ])]);
        $this->assertSame(PermitDocumentIdentity::INVALID,
            app(PermitDocumentIdentity::class)->classify($booking->fresh()));
        $this->postJson('/midtrans/webhook', $this->signedDemoStatus($data['payment'], 'settlement'))->assertOk();
        $this->assertSame('paid', $data['payment']->fresh()->status);
        $this->assertSame(0, \App\Models\GeneratedDocument::where('booking_id', $booking->id)->count());
        $this->assertSame(0, $booking->documents()->where('document_type', 'surat_izin')->count());

        $booking->update(['pricing_snapshot' => array_merge($booking->pricing_snapshot ?? [], [
            'staging_demo' => false, 'environment_label' => null,
        ])]);
        $data['invoice']->rate->update(['note' => StagingDemoMode::LABEL]);
        $this->assertSame(PermitDocumentIdentity::INVALID,
            app(PermitDocumentIdentity::class)->classify($booking->fresh()));
        $this->assertNull(app(PermitService::class)->issueIfReady($booking->fresh(['facility'])));
        $this->assertSame(0, \App\Models\GeneratedDocument::where('booking_id', $booking->id)->count());
    }

    private function enableSandboxDemoForDocumentTest(): void
    {
        $this->app->detectEnvironment(fn () => 'staging');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        config([
            'sifora.staging_demo.enabled' => true,
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-testing-only',
            'services.midtrans.signature_secret_key' => 'SB-Mid-server-signature-testing-only',
        ]);
    }

    private function signedDemoStatus(Payment $payment, string $status): array
    {
        $payload = $this->signedStatus($payment, $status);
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code']
            .$payload['gross_amount'].'SB-Mid-server-signature-testing-only');

        return $payload;
    }

    public function test_capture_requires_accepted_fraud_and_preserves_approval_decisions(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        $booking = $data['booking'];
        $decisions = $booking->approvals()->orderBy('step_order')->pluck('approver_id', 'id')->all();

        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'capture', 'challenge'))
            ->assertStatus(409);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('issued', $data['invoice']->fresh()->status);
        $this->assertDatabaseMissing('booking_documents', ['booking_id' => $booking->id, 'document_type' => 'surat_izin']);

        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'capture'))->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $data['invoice']->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame($decisions, $booking->approvals()->orderBy('step_order')->pluck('approver_id', 'id')->all());
        $this->assertDatabaseHas('booking_status_histories', ['booking_id' => $booking->id, 'new_status' => 'approved']);
    }

    public function test_signed_settlement_validates_currency_and_transaction_even_on_replay(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        $valid = $this->signedStatus($payment, 'settlement');

        $this->postJson('/midtrans/webhook', array_replace($valid, ['currency' => 'USD']))->assertStatus(422);
        $missingCurrency = $valid;
        unset($missingCurrency['currency']);
        $this->postJson('/midtrans/webhook', $missingCurrency)->assertStatus(422);
        $this->assertSame('pending', $payment->fresh()->status);

        $this->postJson('/midtrans/webhook', $valid)->assertOk();
        $this->postJson('/midtrans/webhook', $valid)->assertOk();
        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'pending'))->assertOk();
        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'settlement', 'accept', 'OTHER-TRANSACTION'))
            ->assertStatus(409);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, $data['booking']->documents()->where('document_type', 'surat_izin')->count());
        $this->assertSame(1, $data['booking']->statusHistories()->where('new_status', 'approved')->count());
    }

    public function test_missing_permit_file_recovers_with_same_number_path_and_single_document(): void
    {
        config(['sifora.documents.public_base_url' => 'https://sifora.example.test']);
        $data = $this->createApprovedGuestBookingWithInvoice();
        $this->postJson('/midtrans/webhook', $this->signedStatus($data['payment'], 'settlement'))->assertOk();
        $booking = $data['booking']->fresh();
        $generated = \App\Models\GeneratedDocument::where('booking_id', $booking->id)->sole();
        $document = $booking->documents()->where('document_type', 'surat_izin')->sole();
        $oldHash = $generated->verification_token_hash;
        Storage::disk('local')->delete($generated->file_path);
        $this->assertNull(app(GuestPermitAccess::class)->documentFor($booking));

        $this->get(route('guest.track', $data['token']))->assertOk()->assertSee('Unduh Surat Izin PDF');
        $recovered = \App\Models\GeneratedDocument::where('booking_id', $booking->id)->sole();
        $this->assertSame($generated->id, $recovered->id);
        $this->assertSame($generated->document_number, $recovered->document_number);
        $this->assertSame($generated->file_path, $recovered->file_path);
        $this->assertNotSame($oldHash, $recovered->verification_token_hash);
        $this->assertSame(1, $booking->documents()->where('document_type', 'surat_izin')->count());
        $pdf = Storage::disk('local')->get($document->file_path);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('Pemohon External', $pdf);
        $this->assertStringContainsString('Wisuda Eksternal', $pdf);
        $this->assertStringContainsString($booking->booking_code, $pdf);
        $this->assertMatchesRegularExpression('~https://sifora\.example\.test/dokumen/verifikasi/[A-Za-z0-9]{32}~', $pdf);
        preg_match('~/dokumen/verifikasi/([A-Za-z0-9]{32})~', $pdf, $matches);
        $this->getJson(route('document.verify', $matches[1]))->assertOk()->assertJsonPath('status', 'valid')
            ->assertDontSee('external@example.test');
        $this->get(route('guest.document.download', ['token' => $data['token'], 'document' => $document]))->assertOk();
        $this->assertSame('paid', $data['payment']->fresh()->status);
        $this->assertSame('paid', $data['invoice']->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
    }

    public function test_production_guest_permit_requires_official_document_configuration(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'services.midtrans.production' => true,
            'services.midtrans.server_key' => 'Mid-server-fixture',
            'services.midtrans.production_merchant_verified' => true,
            'services.midtrans.signature_secret_key' => 'fixture-signature',
            'sifora.documents.officially_approved' => false,
        ]);
        $payload = $this->signedStatus($data['payment'], 'settlement');
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'fixture-signature');
        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $booking = $data['booking']->fresh();
        $this->assertSame('approved', $booking->status);
        $this->assertSame('paid', $data['payment']->fresh()->status);
        $this->assertDatabaseCount('generated_documents', 0);
        Storage::disk('local')->assertMissing("private/booking_documents/{$booking->id}/surat-izin.pdf");
        $this->assertNull(app(GuestPermitAccess::class)->documentFor($booking));
        $this->expectException(\RuntimeException::class);
        app(PermitService::class)->issueIfReady($booking);
    }

    public function test_production_payment_configuration_fails_closed_before_network_or_writes(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        $this->app->detectEnvironment(fn () => 'production');
        config(['services.midtrans.legacy_server_key_signature' => false]);
        $requests = Http::recorded()->count();
        foreach ([
            [false, true, 'SB-Mid-server-fixture', 'fixture-signature'],
            [true, false, 'Mid-server-fixture', 'fixture-signature'],
            [true, true, 'SB-Mid-server-fixture', 'fixture-signature'],
            [true, true, '', 'fixture-signature'],
            [true, true, 'Mid-server-fixture', ''],
            [true, true, 'Mid-server-fixture', 'SB-Mid-server-fixture'],
        ] as [$mode, $verified, $key, $secret]) {
            config(['services.midtrans.production' => $mode, 'services.midtrans.server_key' => $key,
                'services.midtrans.production_merchant_verified' => $verified,
                'services.midtrans.signature_secret_key' => $secret]);
            try {
                app(MidtransSnapService::class)->initiate($payment);
                self::fail('Checkout accepted invalid fixture credentials');
            } catch (\RuntimeException $e) {
                $this->assertStringNotContainsString('fixture', $e->getMessage());
            }
            try {
                $result = app(MidtransReconciliationService::class)->reconcile($payment);
                $this->assertSame(503, $result['status']);
            } catch (\RuntimeException $e) {
                $this->assertStringNotContainsString('fixture', $e->getMessage());
            }
            $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'settlement'))->assertStatus(503);
            $this->assertSame($requests, Http::recorded()->count());
            $this->assertSame('pending', $payment->fresh()->status);
            $this->assertSame('issued', $data['invoice']->fresh()->status);
        }
        config(['services.midtrans.production' => true, 'services.midtrans.server_key' => 'Mid-server-fixture',
            'services.midtrans.signature_secret_key' => 'fixture-signature']);
        $payment->update(['redirect_url' => 'https://app.sandbox.midtrans.com/snap/fixture']);
        try {
            app(MidtransSnapService::class)->initiate($payment);
            self::fail('Production reused cached Sandbox checkout');
        } catch (\RuntimeException $e) {
            $this->assertSame('URL pembayaran Midtrans tidak valid.', $e->getMessage());
        }
        $this->assertSame($requests, Http::recorded()->count());
        Http::fake(['api.midtrans.com/*' => Http::response(['token' => 'private-fixture'], 401)]);
        try {
            app(MidtransReconciliationService::class)->reconcile($payment);
            self::fail('Unauthorized Status API response accepted');
        } catch (\RuntimeException $e) {
            $this->assertSame(401, $e->getCode());
            $this->assertStringNotContainsString('private-fixture', $e->getMessage());
        }
        Http::assertSent(fn ($request) => $request->url() === 'https://api.midtrans.com/v2/'.$payment->order_id.'/status');
        $this->assertSame('pending', $payment->fresh()->status);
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
            'currency' => 'IDR',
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
            'currency' => 'IDR',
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
            'currency' => 'IDR',
            'signature_key' => str_repeat('a', 128),
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-TRX-103',
            'payment_type' => 'bank_transfer',
        ];

        $response = $this->postJson('/midtrans/webhook', $payload);
        $response->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_webhook_with_separate_signature_secret_still_requires_server_key(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        config([
            'services.midtrans.server_key' => null,
            'services.midtrans.signature_secret_key' => 'separate-test-secret',
        ]);
        $amount = number_format((float) $payment->amount, 2, '.', '');
        $this->postJson('/midtrans/webhook', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'separate-test-secret'),
            'transaction_status' => 'settlement',
        ])->assertStatus(503);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('issued', $data['invoice']->fresh()->status);
        $this->assertSame('awaiting_payment', $data['booking']->fresh()->status);
        $this->assertNull($data['booking']->documents()->where('document_type', 'surat_izin')->first());
    }

    public function test_separate_signature_secret_rejects_server_key_signature_and_replay_is_idempotent(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        config([
            'services.midtrans.signature_secret_key' => 'separate-new-format-secret',
            'services.midtrans.legacy_server_key_signature' => false,
        ]);
        $payload = $this->signedStatus($payment, 'settlement');

        $this->postJson('/midtrans/webhook', $payload)->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('issued', $data['invoice']->fresh()->status);

        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code']
            .$payload['gross_amount'].'separate-new-format-secret');
        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $this->postJson('/midtrans/webhook', $payload)->assertOk();

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $data['invoice']->fresh()->status);
        $this->assertSame(1, $data['booking']->documents()->where('document_type', 'surat_izin')->count());
        $this->assertDatabaseCount('payment_webhook_events', 1);
    }

    public function test_status_api_uses_server_key_but_validates_its_response_with_signature_secret(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        config([
            'services.midtrans.signature_secret_key' => 'separate-new-format-secret',
            'services.midtrans.legacy_server_key_signature' => false,
        ]);
        $payload = $this->signedStatus($payment, 'settlement');
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code']
            .$payload['gross_amount'].'separate-new-format-secret');
        Http::fake(['api.sandbox.midtrans.com/*' => Http::response($payload)]);

        $result = app(MidtransReconciliationService::class)->reconcile($payment);

        $this->assertSame(200, $result['status']);
        $this->assertSame('paid', $payment->fresh()->status);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.sandbox.midtrans.com/v2/'
            .rawurlencode($payment->order_id).'/status'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('test_server_key:')));
    }

    public function test_webhook_rejects_payment_with_detached_invoice(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        $data['invoice']->update(['payment_id' => null]);
        $amount = number_format((float) $payment->amount, 2, '.', '');
        $this->postJson('/midtrans/webhook', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'test_server_key'),
            'transaction_status' => 'settlement',
        ])->assertStatus(409);

        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('issued', $data['invoice']->fresh()->status);
        $this->assertSame('awaiting_payment', $data['booking']->fresh()->status);
        $this->assertNull($data['booking']->documents()->where('document_type', 'surat_izin')->first());
    }

    public function test_webhook_unexpected_failure_does_not_expose_internal_exception(): void
    {
        $processor = \Mockery::mock(\App\Services\Booking\MidtransPaymentProcessor::class);
        $processor->shouldReceive('process')->once()->andThrow(new \RuntimeException('private server path and secret'));
        $this->app->instance(\App\Services\Booking\MidtransPaymentProcessor::class, $processor);

        $this->postJson('/midtrans/webhook', ['order_id' => 'CHECK'])
            ->assertStatus(500)
            ->assertDontSee('private server path and secret');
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
            'currency' => 'IDR',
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
            'currency' => 'IDR',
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
            'currency' => 'IDR',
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
            'currency' => 'IDR',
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

    public function test_verified_capture_with_missing_maintenance_duration_is_recorded_for_manual_reconciliation(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $beforeHistories = $booking->statusHistories()->count();
        $this->facility->update(['maintenance_duration_minutes' => null]);
        $capture = $this->signedStatus($payment, 'capture');

        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('expired', $invoice->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(0, MaintenanceTask::where('booking_id', $booking->id)->count());
        $this->assertSame(0, $booking->documents()->where('document_type', 'surat_izin')->count());
        $this->assertSame($beforeHistories, $booking->statusHistories()->count());
        $this->assertSame('PEMBAYARAN PERLU REKONSILIASI',
            app(OfficialDocumentDataFactory::class)->invoice($invoice->fresh())['payment_status_label']);
        $this->get(route('guest.track', $data['token']))->assertOk()
            ->assertSee('Pembayaran telah terverifikasi tetapi pengajuan memerlukan rekonsiliasi BAU.')
            ->assertDontSee('Pembayaran diterima setelah batas waktu.');

        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'pending'))->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('expired', $invoice->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame(0, MaintenanceTask::where('booking_id', $booking->id)->count());
    }

    public function test_demo_capture_with_missing_maintenance_duration_never_issues_simulation_pdf(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $this->enableSandboxDemoForDocumentTest();
        $booking->update(['pricing_snapshot' => array_merge($booking->pricing_snapshot ?? [], [
            'staging_demo' => true, 'environment_label' => StagingDemoMode::LABEL,
        ])]);
        $invoice->rate->update(['note' => StagingDemoMode::LABEL]);
        $this->facility->update(['maintenance_duration_minutes' => null]);

        $this->postJson('/midtrans/webhook', $this->signedDemoStatus($payment, 'capture'))->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('expired', $invoice->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(0, \App\Models\GeneratedDocument::where('booking_id', $booking->id)->count());
    }

    public function test_verified_capture_with_valid_duration_creates_one_maintenance_task_and_is_idempotent(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $this->facility->update(['handover_minutes' => 30]);
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $beforeHistories = $booking->statusHistories()->count();
        $capture = $this->signedStatus($payment, 'capture');

        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->count());
        $task = MaintenanceTask::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(60, $task->duration_minutes);
        $this->assertSame(30, $task->handover_minutes);
        $this->assertSame(2, FacilityBlock::where('maintenance_task_id', $task->id)->count());
        $this->assertSame(1, $booking->invoices()->count());
        $this->assertSame(1, $booking->payments()->count());
        $this->assertSame($beforeHistories + 1, $booking->statusHistories()->count());
    }

    public function test_capture_after_payment_deadline_requires_manual_reconciliation_with_valid_facility_config(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $this->facility->update(['handover_minutes' => 30, 'maintenance_duration_minutes' => 60]);
        $pastDue = now()->subDay();
        $booking->update(['payment_due_at' => $pastDue]);
        $invoice->update(['due_at' => $pastDue]);
        $payment->update(['expires_at' => $pastDue]);
        $capture = $this->signedStatus($payment, 'capture');
        $capture['transaction_time'] = now()->format('Y-m-d H:i:s');
        $requestsBeforeCapture = Http::recorded()->count();

        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $this->postJson('/midtrans/webhook', $capture)->assertOk();

        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('expired', $invoice->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(0, MaintenanceTask::where('booking_id', $booking->id)->count());
        $this->assertSame(0, \App\Models\GeneratedDocument::where('booking_id', $booking->id)->count());
        $this->assertSame(1, $booking->invoices()->count());
        $this->assertSame(1, $booking->payments()->count());
        $this->assertCount($requestsBeforeCapture, Http::recorded());
    }

    public function test_status_api_can_process_same_order_after_a_failed_webhook_attempt(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $payment = $data['payment'];
        $capture = $this->signedStatus($payment, 'capture');
        $this->partialMock(BookingWorkflowService::class, function ($mock): void {
            $mock->shouldReceive('changeStatus')->once()->andThrow(new \RuntimeException('synthetic transient failure'));
        });

        $this->postJson('/midtrans/webhook', $capture)->assertStatus(500);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame(0, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->app->forgetInstance(BookingWorkflowService::class);
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response($capture, 200)]);

        $result = app(MidtransReconciliationService::class)->reconcile($payment->fresh());
        $this->assertSame(200, $result['status']);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->count());
    }

    public function test_existing_snap_redirect_is_blocked_when_maintenance_configuration_becomes_invalid(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $payment = $data['payment'];
        $this->facility->update(['maintenance_duration_minutes' => null]);

        try {
            app(MidtransSnapService::class)->initiate($payment);
            $this->fail('Checkout with missing maintenance duration should be blocked.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('maintenance_duration_minutes', $exception->errors());
        }
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_recoverable_maintenance_validation_keeps_verified_payment_event_without_approving_booking(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $beforeHistories = $booking->statusHistories()->count();
        $this->partialMock(MaintenanceSchedulingService::class, function ($mock): void {
            $mock->shouldReceive('hasValidDuration')->once()->andReturn(true);
            $mock->shouldReceive('scheduleForBooking')->once()->andThrow(
                \Illuminate\Validation\ValidationException::withMessages([
                    'maintenance_duration_minutes' => ['Synthetic maintenance validation failure.'],
                ])
            );
        });

        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'capture'))->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('expired', $invoice->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame($beforeHistories, $booking->statusHistories()->count());
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(0, MaintenanceTask::where('booking_id', $booking->id)->count());
        $this->assertSame(0, $booking->documents()->where('document_type', 'surat_izin')->count());
    }

    public function test_new_facility_block_before_capture_prevents_booking_approval_but_records_verified_payment(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        FacilityBlock::create([
            'facility_id' => $this->facility->id,
            'start_at' => $booking->start_at,
            'end_at' => $booking->end_at,
            'reason' => 'Blokir fasilitas uji setelah invoice terbit',
            'block_type' => 'manual',
            'is_active' => true,
        ]);

        $this->postJson('/midtrans/webhook', $this->signedStatus($payment, 'capture'))->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('expired', $invoice->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());
        $this->assertSame(0, MaintenanceTask::where('booking_id', $booking->id)->count());
        $this->assertSame(0, $booking->documents()->where('document_type', 'surat_izin')->count());
    }

    public function test_background_replays_after_final_demo_payment_are_idempotent_and_failed_invoice_job_is_obsolete(): void
    {
        $data = $this->createApprovedGuestBookingWithInvoice();
        $this->enableSandboxDemoForDocumentTest();
        $booking = $data['booking'];
        $invoice = $data['invoice'];
        $payment = $data['payment'];
        $booking->update(['pricing_snapshot' => array_merge($booking->pricing_snapshot ?? [], [
            'staging_demo' => true, 'environment_label' => StagingDemoMode::LABEL,
        ])]);
        $invoice->rate->update(['note' => StagingDemoMode::LABEL]);
        $this->facility->update(['handover_minutes' => 30, 'maintenance_duration_minutes' => 60]);
        $capture = $this->signedDemoStatus($payment, 'capture');

        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $historyCount = $booking->statusHistories()->count();
        $document = \App\Models\GeneratedDocument::where('booking_id', $booking->id)->sole();
        $task = MaintenanceTask::where('booking_id', $booking->id)->sole();
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 1);

        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response($capture, 200)]);
        $requestsBeforeStatus = Http::recorded()->count();
        $statusResult = app(MidtransReconciliationService::class)->reconcile($payment->fresh());
        $this->assertSame(200, $statusResult['status']);
        $this->assertSame('Payment event already processed (idempotent)', $statusResult['message']);
        $this->assertCount($requestsBeforeStatus + 1, Http::recorded());

        $this->postJson('/midtrans/webhook', $this->signedDemoStatus($payment, 'pending'))->assertOk();
        $this->postJson('/midtrans/webhook', $capture)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame($historyCount, $booking->statusHistories()->count());
        $this->assertSame(2, PaymentWebhookEvent::where('payment_id', $payment->id)->count());

        $this->assertSame($document->id, app(PermitService::class)->issueIfReady($booking->fresh())->id);
        $this->assertSame($document->id, app(PermitService::class)->issueIfReady($booking->fresh())->id);
        app(MaintenanceSchedulingService::class)->scheduleForBooking($booking->fresh());
        app(MaintenanceSchedulingService::class)->scheduleForBooking($booking->fresh());
        $this->assertSame(1, \App\Models\GeneratedDocument::where('booking_id', $booking->id)->count());
        $this->assertSame(1, $booking->documents()->where('document_type', 'surat_izin')->count());
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->count());
        $this->assertSame(2, FacilityBlock::where('maintenance_task_id', $task->id)->count());
        $pdf = Storage::disk('local')->get($document->file_path);
        $this->assertStringContainsString(PermitDocumentIdentity::PDF_MARKER, $pdf);
        $this->assertStringContainsString('SIMULASI - TIDAK BERLAKU SEBAGAI SURAT IZIN RESMI', $pdf);
        $this->assertStringNotContainsString('SURAT IZIN PENGGUNAAN FASILITAS KAMPUS', $pdf);

        $invoice->update(['email_status' => 'failed', 'email_error' => 'historical synthetic failure']);
        Mail::fake();
        (new SendGuestInvoiceEmail($invoice->id))->handle();
        (new SendGuestInvoiceEmail($invoice->id))->handle();
        Mail::assertNothingSent();
        $this->assertSame('failed', $invoice->fresh()->email_status);
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0],
            app(GuestPaymentNoticeService::class)->retryPending());
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 1);

        $requestsBeforeScheduler = Http::recorded()->count();
        $this->artisan('midtrans:reconcile --limit=50')->assertExitCode(0);
        $this->assertCount($requestsBeforeScheduler, Http::recorded());
        $this->assertSame(1, $booking->payments()->count());
        $this->assertSame(1, $booking->invoices()->count());
        $this->assertSame($historyCount, $booking->statusHistories()->count());
    }

    public function test_production_separate_signature_secret_covers_invalid_mismatch_duplicate_late_refund_and_chargeback(): void
    {
        $prodServerKey = 'Mid-server-production-fixture';
        $prodSignatureSecret = 'prod-separate-signature-secret-2026';

        $configureProduction = function () use ($prodServerKey, $prodSignatureSecret): void {
            $this->app->detectEnvironment(fn () => 'production');
            config([
                'services.midtrans.production' => true,
                'services.midtrans.production_merchant_verified' => true,
                'services.midtrans.server_key' => $prodServerKey,
                'services.midtrans.signature_secret_key' => $prodSignatureSecret,
                'services.midtrans.legacy_server_key_signature' => false,
                'sifora.documents.officially_approved' => false,
            ]);
        };

        $sign = static fn (string $orderId, string $statusCode, string $grossAmount, string $secret): string =>
            hash('sha512', $orderId.$statusCode.$grossAmount.$secret);

        // 1-4: Valid signature, invalid / Server Key signature rejected, amount mismatch, duplicate replay
        $normal = $this->createApprovedGuestBookingWithInvoice();
        $configureProduction();
        $payment = $normal['payment'];
        $amount = number_format((float) $payment->amount, 2, '.', '');
        $settlementPayload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-PROD-TRX-1',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
        ];

        // Server Key must NOT verify webhooks when Signature Secret Key is configured.
        $this->postJson('/midtrans/webhook', array_merge($settlementPayload, [
            'signature_key' => $sign($payment->order_id, '200', $amount, $prodServerKey),
        ]))->assertStatus(403);
        $this->postJson('/midtrans/webhook', array_merge($settlementPayload, [
            'signature_key' => str_repeat('b', 128),
        ]))->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame(0, PaymentWebhookEvent::where('payment_id', $payment->id)->count());

        // Mismatched gross_amount even with valid Signature Secret Key for the forged amount -> 422.
        $this->postJson('/midtrans/webhook', array_merge($settlementPayload, [
            'gross_amount' => '1.00',
            'signature_key' => $sign($payment->order_id, '200', '1.00', $prodSignatureSecret),
        ]))->assertStatus(422);
        $this->assertSame('pending', $payment->fresh()->status);

        // Valid Signature Secret Key settlement + duplicate replay -> 200 idempotent, 1 event.
        $validSettlement = array_merge($settlementPayload, [
            'signature_key' => $sign($payment->order_id, '200', $amount, $prodSignatureSecret),
        ]);
        $this->postJson('/midtrans/webhook', $validSettlement)->assertOk();
        $this->postJson('/midtrans/webhook', $validSettlement)
            ->assertOk()
            ->assertJsonPath('message', 'Payment event already processed (idempotent)');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $normal['invoice']->fresh()->status);
        $this->assertSame('approved', $normal['booking']->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->count());

        // 5: Refund (rejected if invalid/Server Key signature; recorded idempotently when valid without silent un-pay)
        $refundPayload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'refund',
            'transaction_id' => 'MIDTRANS-PROD-TRX-1',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
        ];
        $this->postJson('/midtrans/webhook', array_merge($refundPayload, [
            'signature_key' => $sign($payment->order_id, '200', $amount, $prodServerKey),
        ]))->assertStatus(403);

        $validRefund = array_merge($refundPayload, [
            'signature_key' => $sign($payment->order_id, '200', $amount, $prodSignatureSecret),
        ]);
        $this->postJson('/midtrans/webhook', $validRefund)->assertOk();
        $this->postJson('/midtrans/webhook', $validRefund)
            ->assertOk()
            ->assertJsonPath('message', 'Payment event already processed (idempotent)');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->where('transaction_status', 'refund')->count());

        // 6: Chargeback (rejected if invalid/Server Key signature; recorded idempotently when valid)
        $chargebackPayload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'chargeback',
            'transaction_id' => 'MIDTRANS-PROD-TRX-1',
            'payment_type' => 'credit_card',
            'fraud_status' => 'accept',
        ];
        $this->postJson('/midtrans/webhook', array_merge($chargebackPayload, [
            'signature_key' => $sign($payment->order_id, '200', $amount, $prodServerKey),
        ]))->assertStatus(403);

        $validChargeback = array_merge($chargebackPayload, [
            'signature_key' => $sign($payment->order_id, '200', $amount, $prodSignatureSecret),
        ]);
        $this->postJson('/midtrans/webhook', $validChargeback)->assertOk();
        $this->postJson('/midtrans/webhook', $validChargeback)
            ->assertOk()
            ->assertJsonPath('message', 'Payment event already processed (idempotent)');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $payment->id)->where('transaction_status', 'chargeback')->count());
    }

    public function test_production_late_settlement_with_separate_signature_secret_requires_manual_reconciliation(): void
    {
        $prodServerKey = 'Mid-server-production-fixture';
        $prodSignatureSecret = 'prod-separate-signature-secret-2026';

        $late = $this->createApprovedGuestBookingWithInvoice();
        $latePayment = $late['payment'];
        $pastDue = now()->subHours(2);
        $late['booking']->update(['payment_due_at' => $pastDue]);
        $late['invoice']->update(['due_at' => $pastDue]);
        $latePayment->update(['expires_at' => $pastDue]);

        $this->app->detectEnvironment(fn () => 'production');
        config([
            'services.midtrans.production' => true,
            'services.midtrans.production_merchant_verified' => true,
            'services.midtrans.server_key' => $prodServerKey,
            'services.midtrans.signature_secret_key' => $prodSignatureSecret,
            'services.midtrans.legacy_server_key_signature' => false,
            'sifora.documents.officially_approved' => false,
        ]);

        $lateAmount = number_format((float) $latePayment->amount, 2, '.', '');
        $latePayload = [
            'order_id' => $latePayment->order_id,
            'status_code' => '200',
            'gross_amount' => $lateAmount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'MIDTRANS-PROD-LATE-1',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
            'signature_key' => hash('sha512', $latePayment->order_id.'200'.$lateAmount.$prodSignatureSecret),
        ];

        $this->postJson('/midtrans/webhook', $latePayload)
            ->assertOk()
            ->assertJsonPath('message', 'Payment requires manual reconciliation');
        $this->assertSame('paid_late', $latePayment->fresh()->status);
        $this->assertSame('expired', $late['invoice']->fresh()->status);
        $this->assertSame('awaiting_payment', $late['booking']->fresh()->status);
        $this->assertSame(1, PaymentWebhookEvent::where('payment_id', $latePayment->id)->where('transaction_status', 'settlement')->count());
    }
}
