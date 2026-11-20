<?php

namespace Tests\Feature;

use App\Jobs\SendGuestInvoiceEmail;
use App\Mail\GuestInvoiceMail;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\OrganizationPosition;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Notifications\GuestTrackingLinkRenewed;
use App\Services\Booking\GuestBookingService;
use App\Support\MidtransEnvironment;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GrahaInvoiceFlowTest extends TestCase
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
            'sifora.graha_facility_code' => 'GRAHA-TEST',
            'services.midtrans.server_key' => 'test_server_key',
            'services.midtrans.signature_secret_key' => null,
        ]);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'snap-test', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test',
        ])]);
        $category = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $category, 'name' => 'Gedung']);
        $this->facility = Facility::create([
            'facility_category_id' => $category, 'code' => 'GRAHA-TEST', 'name' => 'Graha Uji',
            'capacity' => 100, 'status' => 'available', 'allow_external' => true,
            'requires_payment' => true, 'rental_price' => 100000,
            'opening_time' => '07:00', 'closing_time' => '17:00',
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
    }

    private function rate(int $amount, ?string $date = null): FacilityDailyRate
    {
        return FacilityDailyRate::create([
            'facility_id' => $this->facility->id, 'daily_amount' => $amount,
            'effective_date' => $date ?? now()->subDay()->toDateString(),
            'status' => 'approved', 'proposed_by' => $this->bau->id,
            'approved_by' => $this->leader->id, 'approved_at' => now(),
        ]);
    }

    /** @return array{booking: Booking, token: string, verificationToken: string} */
    private function submit(string $event = 'Seminar Graha', int $days = 1, int $startDays = 8): array
    {
        $first = now()->addDays($startDays)->toDateString();

        return app(GuestBookingService::class)->submit([
            'name' => 'Tamu Uji', 'email' => 'tamu@example.test', 'phone' => '08123456789',
            'identity_type' => 'ktp', 'identity_number' => '1234567890',
            'institution_name' => 'Mitra Uji', 'facility_id' => $this->facility->id,
            'event_name' => $event, 'purpose' => 'Seminar bersama kampus', 'participant_count' => 40,
            'booking_date' => $first,
            'end_date' => now()->addDays($startDays - 1 + $days)->toDateString(),
            'start_time' => '09:00', 'end_time' => '11:00',
        ], (string) Str::uuid());
    }

    private function approve(Booking $booking): RentalInvoice
    {
        $bau = $booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->firstOrFail();
        $wad = $booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->firstOrFail();
        $this->actingAs($this->bau)->postJson('/approvals/'.$bau->id.'/process', ['status' => 'approved'])->assertOk();
        $this->assertSame(0, $booking->invoices()->count());
        $this->actingAs($this->leader)->postJson('/approvals/'.$wad->id.'/process', ['status' => 'approved'])->assertOk();

        return $booking->invoices()->firstOrFail();
    }

    public function test_daily_rate_proposal_needs_leadership_approval(): void
    {
        $this->actingAs($this->bau)->post(route('admin.graha.rates.store', $this->facility), [
            'daily_amount' => '250.000', 'effective_date' => now()->toDateString(), 'note' => 'Penetapan tarif resmi.',
        ])->assertRedirect();
        $rate = FacilityDailyRate::firstOrFail();
        $this->assertSame('pending', $rate->status);
        $this->actingAs($this->bau)->post(route('leadership.graha.rates.decide', $rate), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->leader)->post(route('leadership.graha.rates.decide', $rate), ['decision' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $rate->fresh()->status);
        $this->assertSame($this->leader->id, $rate->fresh()->approved_by);
        $this->assertSame('250000.00', $this->facility->fresh()->rental_price);
    }

    public function test_expired_tracking_link_can_be_renewed_and_old_link_is_revoked(): void
    {
        $result = $this->submit();
        $guest = $result['booking']->guestApplicant;
        $guest->update(['tracking_expires_at' => now()->subMinute()]);
        $this->get(route('guest.track', $result['token']))->assertGone();

        $this->post(route('guest.track.renew'), [
            'code' => $result['booking']->booking_code, 'email' => 'wrong@example.test',
        ])->assertRedirect();
        $this->assertSame(hash('sha256', $result['token']), $guest->fresh()->tracking_token_hash);

        $this->post(route('guest.track.renew'), [
            'code' => $result['booking']->booking_code, 'email' => 'tamu@example.test',
        ])->assertRedirect();
        $newUrl = null;
        Notification::assertSentOnDemand(GuestTrackingLinkRenewed::class, function ($notification) use (&$newUrl) {
            $actions = $notification->toMail(new \stdClass)->viewData['actions'];
            $newUrl = collect($actions)->firstWhere('label', 'Lacak Pengajuan')['url'] ?? null;

            return true;
        });
        $this->assertNotNull($newUrl);
        $this->get($newUrl)->assertOk();
        $this->get(route('guest.track', $result['token']))->assertNotFound();
        $this->assertTrue($guest->fresh()->tracking_expires_at->isFuture());
    }

    public function test_renewed_link_reissues_email_verification_and_releases_waiting_invoice_email(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $invoice = $this->approve($result['booking']);
        $this->assertSame('waiting_verification', $invoice->fresh()->email_status);

        $this->post(route('guest.track.renew'), [
            'code' => $result['booking']->booking_code,
            'email' => 'tamu@example.test',
        ])->assertRedirect()->assertSessionHas('tracking_renew_status');

        $verifyUrl = null;
        Notification::assertSentOnDemand(GuestTrackingLinkRenewed::class, function ($notification) use (&$verifyUrl) {
            $verifyUrl = collect($notification->toMail(new \stdClass)->viewData['actions'])
                ->firstWhere('label', 'Verifikasi Email')['url'] ?? null;

            return true;
        });
        $this->assertStringContainsString('/email/', $verifyUrl);
        $this->get(route('guest.track', $result['token']))->assertNotFound();
        $this->get($verifyUrl)->assertRedirect();
        $this->assertSame('sent', $invoice->fresh()->email_status);
        Mail::assertSent(GuestInvoiceMail::class);
    }

    public function test_bau_can_recover_missing_invoice_only_once_for_valid_legacy_approval(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $booking = $result['booking'];
        $booking->approvals()->where('role_name', 'bau')->update(['status' => 'approved', 'approver_id' => $this->bau->id, 'decided_at' => now()]);
        $booking->approvals()->where('role_name', 'leadership')->update(['status' => 'approved', 'approver_id' => $this->leader->id, 'decided_at' => now()]);
        $booking->update(['status' => 'awaiting_payment', 'payment_due_at' => now()->addHours(12)]);

        $this->actingAs($this->leader)->post(route('admin.invoices.recover', $booking))->assertForbidden();
        $this->actingAs($this->bau)->post(route('admin.invoices.recover', $booking))->assertRedirect();
        $invoice = $booking->invoices()->firstOrFail();
        $this->assertSame('125000.00', $invoice->total);
        $this->assertSame('pending', $invoice->payment->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->actingAs($this->bau)->post(route('admin.invoices.recover', $booking))->assertStatus(409);
        $this->assertSame(1, $booking->invoices()->count());
        $this->assertSame(1, $booking->payments()->count());
    }

    public function test_midtrans_sandbox_rejects_production_server_key(): void
    {
        config(['services.midtrans.production' => false]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Production Server Key tidak boleh dipakai');
        MidtransEnvironment::assertServerKeyMatchesEnvironment('Mid-server-example');
    }

    public function test_valid_signed_payment_redirects_to_sandbox_and_expired_invoice_is_blocked(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $invoice = $this->approve($result['booking']);
        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(10), ['invoice' => $invoice->id]);
        $this->post($payUrl)->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test');
        $this->assertSame('issued', $invoice->fresh()->status);
        $this->assertSame('pending', $invoice->payment->fresh()->status);

        $invoice->update(['due_at' => now()->subSecond()]);
        $this->post($payUrl)->assertStatus(409);
    }

    public function test_snap_return_keeps_private_context_without_trusting_browser_status(): void
    {
        $this->rate(125000);
        $result = $this->submit('Seminar Return Midtrans');
        $booking = $result['booking'];
        $invoice = $this->approve($booking);
        $payment = $invoice->payment;
        $finishUrl = null;

        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(10), ['invoice' => $invoice->id]);
        $this->post($payUrl)->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test');
        Http::assertSent(function ($request) use (&$finishUrl, $payment) {
            if (str_contains($request->url(), '/snap/v1/transactions')
                && $request['transaction_details']['order_id'] === $payment->order_id) {
                $finishUrl = $request['callbacks']['finish'];

                return true;
            }

            return false;
        });
        $this->assertIsString($finishUrl);
        $this->assertStringContainsString('/lacak/pembayaran/'.$invoice->id.'/kembali', $finishUrl);
        $this->assertStringNotContainsString($result['token'], $finishUrl);

        $wrongOrderUrl = $finishUrl.'&order_id=ORDER-LAIN&status_code=200&transaction_status=settlement';
        $this->get($wrongOrderUrl)->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);

        $returnUrl = $finishUrl.'&order_id='.rawurlencode($payment->order_id)
            .'&status_code=200&transaction_status=settlement';
        $this->get($returnUrl)->assertRedirect(route('guest.track.index'));

        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response([
                'order_id' => $payment->order_id,
                'status_code' => '201',
                'gross_amount' => '125000.00',
                'transaction_status' => 'pending',
                'signature_key' => hash('sha512', $payment->order_id.'201'.'125000.00'.'test_server_key'),
            ], 200),
        ]);
        $this->get(route('guest.track.index'))
            ->assertOk()
            ->assertSee('Seminar Return Midtrans')
            ->assertSee('Menunggu konfirmasi pembayaran Midtrans')
            ->assertDontSee('Pembayaran lunas telah diverifikasi');
        $this->assertSame('pending', $payment->fresh()->status);

        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '125000.00',
            'transaction_status' => 'settlement',
            'transaction_id' => 'return-flow-settlement',
            'fraud_status' => 'accept',
        ];
        $payload['signature_key'] = hash('sha512', $payment->order_id.'200'.'125000.00'.'test_server_key');
        $this->postJson('/midtrans/webhook', $payload)->assertOk();

        $this->get(route('guest.track.index'))
            ->assertOk()
            ->assertSee('Pembayaran lunas telah diverifikasi')
            ->assertSee('Unduh Surat Izin PDF');
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'surat_izin',
        ]);
    }

    public function test_snap_return_signature_cannot_be_reused_for_another_invoice(): void
    {
        $this->rate(125000);
        $first = $this->submit('Invoice Pertama');
        $firstInvoice = $this->approve($first['booking']);
        $second = $this->submit('Invoice Kedua', 1, 10);
        $secondInvoice = $this->approve($second['booking']);
        $finishUrl = null;

        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(10), ['invoice' => $firstInvoice->id]);
        $this->post($payUrl)->assertRedirect();
        Http::assertSent(function ($request) use (&$finishUrl, $firstInvoice) {
            if (str_contains($request->url(), '/snap/v1/transactions')
                && $request['transaction_details']['order_id'] === $firstInvoice->payment->order_id) {
                $finishUrl = $request['callbacks']['finish'];

                return true;
            }

            return false;
        });

        $tampered = str_replace($firstInvoice->id, $secondInvoice->id, $finishUrl);
        $this->get($tampered)->assertForbidden();
        $this->get(route('guest.track.index'))
            ->assertOk()
            ->assertSee('Invoice Pertama')
            ->assertDontSee('Invoice Kedua');
        $this->assertSame('pending', $firstInvoice->payment->fresh()->status);
        $this->assertSame('pending', $secondInvoice->payment->fresh()->status);
    }

    public function test_midtrans_unauthorized_keeps_invoice_pending_and_explains_checkout_failure(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $invoice = $this->approve($result['booking']);
        $invoice->payment->update(['redirect_url' => null, 'snap_token' => null]);
        Http::swap(new Factory);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['error' => 'Unauthorized'], 401)]);

        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(10), ['invoice' => $invoice->id]);
        $this->post($payUrl)->assertRedirect()->assertSessionHasErrors([
            'payment' => 'Midtrans menolak autentikasi pembayaran. Tagihan Anda belum dibayar; hubungi BAU untuk memeriksa Server Key Sandbox.',
        ]);

        $this->assertSame('issued', $invoice->fresh()->status);
        $this->assertSame('pending', $invoice->payment->fresh()->status);
        $this->assertNull($invoice->payment->fresh()->redirect_url);
    }

    public function test_missing_midtrans_key_never_simulates_payment_outside_local_environment(): void
    {
        $this->rate(125000);
        $result = $this->submit('Tidak Boleh Simulasi di Staging');
        $invoice = $this->approve($result['booking']);
        $originalEnvironment = app()->environment();
        $this->withoutMiddleware(PreventRequestForgery::class);
        app()->detectEnvironment(fn () => 'staging');
        config(['services.midtrans.server_key' => null]);

        try {
            $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(10), ['invoice' => $invoice->id]);
            $this->post($payUrl)
                ->assertRedirect()
                ->assertSessionHasErrors('payment');
        } finally {
            app()->detectEnvironment(fn () => $originalEnvironment);
        }

        $this->assertSame('issued', $invoice->fresh()->status);
        $this->assertSame('pending', $invoice->payment->fresh()->status);
        $this->assertSame('awaiting_payment', $result['booking']->fresh()->status);
    }

    public function test_wadir_approval_issues_one_invoice_and_verified_email_with_private_tracking(): void
    {
        $this->rate(250000);
        $result = $this->submit();
        $booking = $result['booking'];
        $this->get(route('guest.track.index', ['kode' => $booking->booking_code]))
            ->assertOk()->assertDontSee('INV-');
        $this->get(route('guest.email.verify', $result['verificationToken']))->assertRedirect();
        $invoice = $this->approve($booking);
        $this->assertSame(1, $invoice->billable_days);
        $this->assertSame('250000.00', $invoice->total);
        $this->assertSame('sent', $invoice->fresh()->email_status);
        $this->assertSame(250000, (int) $invoice->payment->amount);
        Mail::assertSent(GuestInvoiceMail::class, fn ($mail) => $mail->hasTo('tamu@example.test'));
        Mail::assertSent(GuestInvoiceMail::class, function ($mail) {
            $html = view('emails.guest-invoice', ['invoice' => $mail->invoice, 'url' => $mail->url])->render();
            $plain = view('emails.guest-invoice-text', ['invoice' => $mail->invoice, 'url' => $mail->url])->render();
            $this->assertStringContainsString('SIFORA', $html);
            $this->assertStringContainsString('Lihat Tagihan dan Bayar', $html);
            $this->assertStringContainsString('Total tagihan', $plain);
            $this->assertStringNotContainsString('Regards, Laravel', $html);

            return true;
        });
        Storage::disk('local')->assertExists($invoice->pdf_path);

        $this->get(route('guest.track', $result['token']))->assertOk()
            ->assertSee($invoice->invoice_number)->assertSee('Tarif harian')->assertSee('Bayar Sekarang');
        $this->get(route('guest.track.index', ['kode' => $booking->booking_code]))
            ->assertOk()->assertDontSee($invoice->invoice_number);
        $other = $this->submit('Kegiatan Lain', 1, 10);
        $this->get(route('guest.track', $other['token']))->assertOk()->assertDontSee($invoice->invoice_number);
        $this->get(route('guest.invoice.show', $invoice))->assertForbidden();
        $signed = URL::temporarySignedRoute('guest.invoice.show', now()->addMinute(), ['invoice' => $invoice->id]);
        $this->get($signed)->assertOk()->assertSee($invoice->invoice_number);
        $pdf = URL::temporarySignedRoute('guest.invoice.download', now()->addMinute(), ['invoice' => $invoice->id]);
        $this->get($pdf)->assertOk();
        $this->actingAs($this->leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->first()->id.'/process', ['status' => 'approved'])->assertForbidden();
        $this->assertSame(1, $booking->invoices()->count());
    }

    public function test_two_days_and_duplicate_session_date_are_billed_once_per_date(): void
    {
        $this->rate(300000);
        $result = $this->submit('Seminar Dua Hari', 2);
        $booking = $result['booking'];
        $firstSession = $booking->sessions()->firstOrFail();
        BookingSession::create([
            'booking_id' => $booking->id, 'session_number' => 3,
            'start_at' => $firstSession->start_at->copy()->addHours(3),
            'end_at' => $firstSession->end_at->copy()->addHours(3),
        ]);
        $invoice = $this->approve($booking);
        $this->assertSame(2, $invoice->billable_days);
        $this->assertSame('600000.00', $invoice->total);
        $this->assertSame(600000, (int) $invoice->payment->amount);
    }

    public function test_missing_official_rate_blocks_invoice_and_preserves_wadir_queue(): void
    {
        $result = $this->submit();
        $booking = $result['booking'];
        $bau = $booking->approvals()->where('role_name', 'bau')->firstOrFail();
        $wad = $booking->approvals()->where('role_name', 'leadership')->firstOrFail();
        $this->actingAs($this->bau)->postJson('/approvals/'.$bau->id.'/process', ['status' => 'approved'])->assertOk();
        $this->actingAs($this->leader)->postJson('/approvals/'.$wad->id.'/process', ['status' => 'approved'])->assertStatus(422);
        $this->assertSame('pending', $wad->fresh()->status);
        $this->assertSame('under_review', $booking->fresh()->status);
        $this->assertSame(0, $booking->invoices()->count());
        $this->assertSame(0, $booking->payments()->count());
    }

    public function test_invoice_snapshot_survives_rate_change_and_void_blocks_payment(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $invoice = $this->approve($result['booking']);
        $this->rate(300000, now()->toDateString());
        $this->assertSame('125000.00', $invoice->fresh()->daily_rate);
        $second = $this->submit('Seminar Setelah Tarif Baru', 1, 10);
        $newInvoice = $this->approve($second['booking']);
        $this->assertSame('300000.00', $newInvoice->daily_rate);
        $this->assertSame('125000.00', $invoice->fresh()->daily_rate);
        $this->actingAs($this->bau)->post(route('admin.invoices.void', $invoice), ['reason' => 'Perubahan jadwal oleh pemohon.'])->assertRedirect();
        $this->assertSame('void', $invoice->fresh()->status);
        $this->assertSame('cancelled', $invoice->payment->fresh()->status);
        $this->get(route('guest.track', $result['token']))->assertOk()->assertDontSee('Bayar Sekarang');
    }

    public function test_unverified_email_waits_and_resend_uses_same_invoice(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $invoice = $this->approve($result['booking']);
        $this->assertSame('waiting_verification', $invoice->fresh()->email_status);
        Mail::assertNothingSent();
        $this->get(route('guest.email.verify', $result['verificationToken']))->assertRedirect();
        $this->assertSame('sent', $invoice->fresh()->email_status);
        $this->assertSame(1, $result['booking']->invoices()->count());
    }

    public function test_email_failure_keeps_invoice_and_bau_resend_does_not_duplicate_it(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $invoice = $this->approve($result['booking']);
        $guest = $result['booking']->guestApplicant;
        $guest->update(['email_verified_at' => now()]);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP uji gagal'));
        try {
            (new SendGuestInvoiceEmail($invoice->id))->handle();
            $this->fail('Pengiriman seharusnya gagal.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('SMTP uji gagal', $exception->getMessage());
        }
        $this->assertSame('failed', $invoice->fresh()->email_status);
        $this->assertSame(1, $result['booking']->invoices()->count());
        Mail::swap(new MailManager(app()));
        Mail::fake();
        $this->actingAs($this->bau)->post(route('admin.invoices.resend', $invoice))->assertRedirect();
        $this->assertSame('sent', $invoice->fresh()->email_status);
        $this->assertSame(1, $result['booking']->invoices()->count());
        Mail::assertSent(GuestInvoiceMail::class);
    }

    public function test_bau_revision_can_be_resubmitted_privately_before_wadir_and_issued_once(): void
    {
        $this->rate(125000);
        $result = $this->submit();
        $booking = $result['booking'];
        $bau = $booking->approvals()->where('role_name', 'bau')->firstOrFail();
        $this->actingAs($this->bau)->postJson('/approvals/'.$bau->id.'/process', [
            'status' => 'revision', 'notes' => 'Perbaiki nama kegiatan.',
        ])->assertOk();
        $this->assertSame('revision_required', $booking->fresh()->status);
        $this->assertSame(0, $booking->invoices()->count());
        $this->get(route('guest.track', $result['token']))->assertOk()->assertSee('Perbaiki nama kegiatan.')->assertSee('Perbaiki Pengajuan');
        $this->get(route('guest.revision.edit', $result['token']))->assertOk()->assertSee('Perbaiki pengajuan');
        $key = session('guest_revision_key');
        $revision = [
            'submission_key' => $key, 'name' => 'Tamu Uji', 'email' => 'tamu@example.test',
            'phone' => '08123456789', 'identity_type' => 'ktp', 'identity_number' => '1234567890',
            'institution_name' => 'Mitra Uji', 'facility_id' => $this->facility->id,
            'event_name' => 'Seminar Graha Diperbaiki', 'purpose' => 'Seminar bersama kampus',
            'participant_count' => 40, 'booking_date' => now()->addDays(8)->toDateString(),
            'end_date' => now()->addDays(8)->toDateString(),
            'start_time' => '09:00', 'end_time' => '11:00', 'terms_accepted' => '1',
        ];
        $tooSoon = now()->addDays(6)->toDateString();
        $this->post(route('guest.revision.update', $result['token']), array_replace($revision, [
            'booking_date' => $tooSoon, 'end_date' => $tooSoon,
        ]))->assertSessionHasErrors('booking_date');
        $this->assertSame('revision_required', $booking->fresh()->status);
        $this->post(route('guest.revision.update', $result['token']), $revision)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('submitted', $booking->fresh()->status);
        $this->assertSame(2, $booking->documents()->where('document_type', 'application_form')->count());
        $this->assertSame(2, $booking->approvals()->where('role_name', 'bau')->count());
        $this->assertSame(2, $booking->approvals()->where('role_name', 'leadership')->count());
        $invoice = $this->approve($booking);
        $this->assertSame('125000.00', $invoice->total);
    }
}
