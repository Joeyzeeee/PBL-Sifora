<?php

namespace Tests\Feature;

use App\Jobs\SendApprovalNotificationJob;
use App\Jobs\SendApprovalReminderJob;
use App\Jobs\SendGuestInvoiceEmail;
use App\Mail\GuestInvoiceMail;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\GeneratedDocument;
use App\Models\GuestApplicant;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Notifications\ApprovalActionRequired;
use App\Notifications\ApprovalReminder;
use App\Notifications\GuestBookingStatusUpdated;
use App\Notifications\GuestPaymentConfirmed;
use App\Notifications\GuestTrackingLink;
use App\Notifications\GuestTrackingLinkRenewed;
use App\Services\Booking\ApprovalNotificationService;
use App\Services\Booking\ApprovalRecipientResolver;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\PermitService;
use App\Support\EmailDeliveryGuard;
use App\Support\MidtransEnvironment;
use App\Support\ProductionDemo;
use App\Support\SiforaMail;
use App\Support\SystemRoles;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class SmtpDeliveryHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        foreach (SystemRoles::CORE as $role) {
            Role::findOrCreate($role, 'web');
        }
        Role::findOrCreate('external', 'web');
    }

    // -------------------------------------------------------------------------
    // 1. Simulated mailer (array / log) NEVER marks real delivery
    // -------------------------------------------------------------------------

    public function test_simulated_array_and_log_mailers_do_not_mark_invoice_as_sent_or_payment_notified(): void
    {
        foreach (['array', 'log'] as $mailer) {
            config([
                'mail.default' => $mailer,
                "mail.mailers.{$mailer}.transport" => $mailer,
                'sifora.email_allowlist_enforced' => false,
            ]);
            Mail::purge($mailer);

            $fixture = $this->createInvoiceFixture();
            SendGuestInvoiceEmail::dispatchSync($fixture['invoice']->id);

            $invoice = $fixture['invoice']->fresh();
            $this->assertSame('simulated', $invoice->email_status, "Mailer {$mailer} should record simulated");
            $this->assertNull($invoice->email_sent_at);

            $paymentFixture = $this->createPaidPermitFixture();
            $service = app(GuestPaymentNoticeService::class);
            $service->markPending($paymentFixture['payment']);

            $sent = $service->sendIfReady($paymentFixture['booking']);
            $this->assertFalse($sent);
            $this->assertNull($paymentFixture['payment']->fresh()->last_notified_at);
            $this->assertDatabaseHas('activity_logs', [
                'action' => 'guest_payment_notice.simulated',
                'subject_id' => $paymentFixture['payment']->id,
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // 2. SMTP success through mocked Symfony transport
    // -------------------------------------------------------------------------

    public function test_smtp_success_via_mocked_transport_marks_sent_and_timestamp(): void
    {
        $spyTransport = $this->installSpySmtpTransport();

        $fixture = $this->createInvoiceFixture();
        SendGuestInvoiceEmail::dispatchSync($fixture['invoice']->id);

        $this->assertCount(1, $spyTransport->sentMessages);
        $invoice = $fixture['invoice']->fresh();
        $this->assertSame('sent', $invoice->email_status);
        $this->assertNotNull($invoice->email_sent_at);

        $paid = $this->createPaidPermitFixture();
        $service = app(GuestPaymentNoticeService::class);
        $service->markPending($paid['payment']);

        $this->assertTrue($service->sendIfReady($paid['booking']));
        $this->assertCount(2, $spyTransport->sentMessages);
        $this->assertNotNull($paid['payment']->fresh()->last_notified_at);
    }

    // -------------------------------------------------------------------------
    // 3. SMTP failure + sanitization + post-SMTP DB failure guard
    // -------------------------------------------------------------------------

    public function test_smtp_failure_records_sanitized_error_and_rethrows_for_retry(): void
    {
        $this->installFailingSmtpTransport(
            'SMTP 421 failed for pic.tamu@example.test link https://sifora.web.id/lacak/tagihan/123?signature=secret'
        );

        $fixture = $this->createInvoiceFixture();

        try {
            (new SendGuestInvoiceEmail($fixture['invoice']->id))->handle();
            $this->fail('Expected TransportException to propagate for queue retry.');
        } catch (TransportException) {
            // Expected
        }

        $invoice = $fixture['invoice']->fresh();
        $this->assertSame('failed', $invoice->email_status);
        $this->assertNull($invoice->email_sent_at);
        $this->assertStringNotContainsString('pic.tamu@example.test', (string) $invoice->email_error);
        $this->assertStringNotContainsString('signature=secret', (string) $invoice->email_error);
        $this->assertStringContainsString('[redacted-email]', (string) $invoice->email_error);
        $this->assertStringContainsString('[redacted-url]', (string) $invoice->email_error);
    }

    public function test_database_failure_after_smtp_acceptance_does_not_reset_to_failed_or_duplicate_send(): void
    {
        $spy = $this->installSpySmtpTransport();
        $fixture = $this->createInvoiceFixture();
        $invoiceId = $fixture['invoice']->id;

        // Simulate DB write failure right when updating from 'sending' -> 'sent'
        $shouldFailUpdate = true;
        RentalInvoice::updating(function (RentalInvoice $model) use ($invoiceId, &$shouldFailUpdate) {
            if ($shouldFailUpdate && $model->id === $invoiceId && $model->email_status === 'sent') {
                throw new \RuntimeException('Simulated DB drop after SMTP acceptance');
            }
        });

        SendGuestInvoiceEmail::dispatchSync($invoiceId);

        $shouldFailUpdate = false;
        $this->assertCount(1, $spy->sentMessages);
        $this->assertSame('sending', $fixture['invoice']->fresh()->email_status);

        // Subsequent job run must NOT duplicate SMTP delivery while in guarded 'sending' state
        SendGuestInvoiceEmail::dispatchSync($invoiceId);
        $this->assertCount(1, $spy->sentMessages);
    }

    // -------------------------------------------------------------------------
    // 4. Recipient allowlist (fail-closed) & blocked logging privacy
    // -------------------------------------------------------------------------

    public function test_allowlist_is_fail_closed_in_production_demo_and_logs_without_leaking_secrets(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_allowlist' => [],
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
        ]);

        $spy = $this->installSpySmtpTransport();

        // Fail-closed when empty allowlist: invoice send is blocked before transport
        $fixture = $this->createInvoiceFixture(['booking_overrides' => ['pricing_snapshot' => ['production_demo' => true]]]);
        SendGuestInvoiceEmail::dispatchSync($fixture['invoice']->id);

        $this->assertCount(0, $spy->sentMessages);
        $this->assertSame('blocked', $fixture['invoice']->fresh()->email_status);
        $this->assertNull($fixture['invoice']->fresh()->email_sent_at);

        // Fail-closed MessageSending safety net also blocks raw Mail calls to non-allowlisted address
        Log::spy();
        Mail::raw('Secret token=xyz123', fn ($m) => $m->to('unlisted@outside.test')->subject('Test'));
        $this->assertCount(0, $spy->sentMessages);
        Log::shouldHaveReceived('info')->withArgs(function (string $msg, array $ctx) {
            $encoded = json_encode($ctx);

            return str_contains($msg, 'diblokir')
                && ! str_contains((string) $encoded, 'unlisted@outside.test')
                && ! str_contains((string) $encoded, 'xyz123');
        })->atLeast()->once();

        // Allowlisted recipient IS delivered without redirecting to any other address
        config(['sifora.email_allowlist' => ['allowed-tester@polinema.ac.id']]);
        $allowedFixture = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'allowed-tester@polinema.ac.id'],
            'booking_overrides' => ['pricing_snapshot' => ['production_demo' => true]],
        ]);
        SendGuestInvoiceEmail::dispatchSync($allowedFixture['invoice']->id);

        $this->assertCount(1, $spy->sentMessages);
        $this->assertSame('sent', $allowedFixture['invoice']->fresh()->email_status);
        $toAddresses = collect($spy->sentMessages[0]->getEnvelope()->getRecipients())
            ->map(fn ($addr) => $addr->getAddress())
            ->all();
        $this->assertSame(['allowed-tester@polinema.ac.id'], $toAddresses);
    }

    // -------------------------------------------------------------------------
    // 5. Guest tracking email & safe token preservation on blocked renewal
    // -------------------------------------------------------------------------

    public function test_guest_tracking_renewal_preserves_existing_tokens_when_blocked_by_allowlist(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_allowlist' => ['only-this@polinema.ac.id'],
        ]);
        Notification::fake();

        $fixture = $this->createInvoiceFixture([
            'guest_overrides' => [
                'email' => 'guest-not-allowed@example.test',
                'tracking_token_hash' => hash('sha256', 'old-valid-token-48chars-xxxxxxxxxxxxxxxxxxxxxxxx'),
            ],
            'booking_overrides' => ['pricing_snapshot' => ['production_demo' => true]],
        ]);

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'guest-not-allowed@example.test',
            ])->assertRedirect();

        Notification::assertNothingSent();
        $this->assertSame(
            hash('sha256', 'old-valid-token-48chars-xxxxxxxxxxxxxxxxxxxxxxxx'),
            $fixture['guest']->fresh()->tracking_token_hash
        );

        // New guest booking submission respects allowlist too
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withSession(['guest_submission_key' => $subKey = (string) Str::uuid()])
            ->post(route('guest.booking.store'), [
                'submission_key' => $subKey,
                'name' => 'Pemohon Demo',
                'email' => 'only-this@polinema.ac.id',
                'phone' => '081234567890',
                'identity_type' => 'ktp',
                'identity_number' => '3573010101010099',
                'institution_name' => 'Instansi Uji',
                'facility_id' => $fixture['facility']->id,
                'event_name' => 'Acara Uji Tracking Email',
                'purpose' => 'Menguji pengiriman link lacak',
                'participant_count' => 20,
                'booking_date' => now()->addDays(15)->toDateString(),
                'start_time' => '09:00',
                'end_time' => '11:00',
                'terms_accepted' => '1',
            ])->assertRedirect();

        Notification::assertSentOnDemandTimes(GuestTrackingLink::class, 1);
    }

    // -------------------------------------------------------------------------
    // 6, 8, 9. Guest email verification + unverified invoice waits + verified triggers send
    // -------------------------------------------------------------------------

    public function test_unverified_invoice_waits_and_is_sent_after_verification_ignoring_expired_invoices(): void
    {
        $spy = $this->installSpySmtpTransport();

        $token = Str::random(48);
        $fixture = $this->createInvoiceFixture([
            'guest_overrides' => [
                'email_verified_at' => null,
                'email_verification_token_hash' => hash('sha256', $token),
                'email_verification_expires_at' => now()->addDay(),
            ],
            'invoice_overrides' => ['email_status' => 'pending'],
        ]);

        SendGuestInvoiceEmail::dispatchSync($fixture['invoice']->id);
        $this->assertCount(0, $spy->sentMessages);
        $this->assertSame('waiting_verification', $fixture['invoice']->fresh()->email_status);

        // Verify guest email -> dispatches invoice send cleanly
        $this->get(route('guest.email.verify', $token))->assertRedirect();
        $this->assertNotNull($fixture['guest']->fresh()->email_verified_at);
        $this->assertSame('sent', $fixture['invoice']->fresh()->email_status);
        $this->assertCount(1, $spy->sentMessages);

        // Expired booking/invoice cannot be verified-retriggered for delivery
        $expiredToken = Str::random(48);
        $expiredFixture = $this->createInvoiceFixture([
            'guest_overrides' => [
                'email_verified_at' => null,
                'email_verification_token_hash' => hash('sha256', $expiredToken),
                'email_verification_expires_at' => now()->addDay(),
            ],
            'invoice_overrides' => [
                'status' => 'expired',
                'email_status' => 'waiting_verification',
                'due_at' => now()->subHour(),
            ],
            'booking_overrides' => ['status' => 'payment_expired'],
        ]);

        $this->get(route('guest.email.verify', $expiredToken))->assertRedirect();
        $this->assertCount(1, $spy->sentMessages);
        $this->assertSame('waiting_verification', $expiredFixture['invoice']->fresh()->email_status);
    }

    // -------------------------------------------------------------------------
    // 7. Approval BAU & Wadir II notifications + retry without approval rollback
    // -------------------------------------------------------------------------

    public function test_approval_notification_filters_allowlist_and_retries_only_failed_recipients(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_allowlist' => ['bau1@polinema.ac.id', 'bau2@polinema.ac.id'],
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
        ]);

        $facility = Facility::factory()->create(['code' => config('sifora.graha_facility_code')]);
        $booking = Booking::create([
            'facility_id' => $facility->id,
            'applicant_type' => 'external',
            'user_id' => null,
            'booking_code' => 'DEMO-EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Seminar Approval Uji',
            'purpose' => 'Uji Notifikasi Approval',
            'participant_count' => 50,
            'start_at' => now()->addDays(5)->setTime(8, 0),
            'end_at' => now()->addDays(5)->setTime(12, 0),
            'status' => 'submitted',
        ]);
        $approval = BookingApproval::create([
            'booking_id' => $booking->id,
            'role_name' => 'bau',
            'step_order' => 1,
            'status' => 'pending',
            'assigned_at' => now(),
            'step_name' => 'Verifikasi BAU',
        ]);

        $bau1 = User::factory()->create(['email' => 'bau1@polinema.ac.id', 'account_status' => 'active']);
        $bau1->assignRole('bau');
        $bau2 = User::factory()->create(['email' => 'bau2@polinema.ac.id', 'account_status' => 'active']);
        $bau2->assignRole('bau');
        $blocked = User::factory()->create(['email' => 'outsider@example.test', 'account_status' => 'active']);
        $blocked->assignRole('bau');

        $attempts = [];
        $transport = new class($attempts) implements TransportInterface
        {
            private bool $failedOnce = false;

            public function __construct(public array &$attempts) {}

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $env = $envelope ?? Envelope::create($message);
                foreach ($env->getRecipients() as $recipient) {
                    $addr = $recipient->getAddress();
                    $this->attempts[] = $addr;
                    if ($addr === 'bau2@polinema.ac.id' && ! $this->failedOnce) {
                        $this->failedOnce = true;
                        throw new TransportException('Temporary SMTP failure for bau2');
                    }
                }

                return new SentMessage($message, $env);
            }

            public function __toString(): string
            {
                return 'smtp://partial-fail.local';
            }
        };

        app()->forgetInstance(\Illuminate\Notifications\Channels\MailChannel::class);
        Mail::mailer('smtp')->setSymfonyTransport($transport);

        try {
            (new SendApprovalNotificationJob($approval->id))->handle(app(ApprovalNotificationService::class));
            $this->fail('Expected SendApprovalNotificationJob to rethrow for retry.');
        } catch (TransportException) {
            // Expected on first attempt when bau2 failed
        }

        // bau1 succeeded (cached); blocked outsider was never attempted
        $this->assertEqualsCanonicalizing(['bau1@polinema.ac.id', 'bau2@polinema.ac.id'], $attempts);

        // Retry should only target bau2, NOT duplicate bau1
        (new SendApprovalNotificationJob($approval->id))->handle(app(ApprovalNotificationService::class));
        $this->assertCount(3, $attempts);
        $this->assertSame(1, count(array_filter($attempts, fn (string $email) => $email === 'bau1@polinema.ac.id')));
        $this->assertSame(2, count(array_filter($attempts, fn (string $email) => $email === 'bau2@polinema.ac.id')));
        $this->assertSame('pending', $approval->fresh()->status);
    }

    public function test_reminder_partial_smtp_failure_retries_only_unsent_recipient(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'dynamic',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
        ]);

        $facility = Facility::factory()->create();
        $booking = Booking::create([
            'facility_id' => $facility->id, 'applicant_type' => 'external', 'user_id' => null,
            'booking_code' => 'DEMO-EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Audit Pengingat', 'purpose' => 'SMTP sintetis',
            'participant_count' => 10, 'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(2), 'status' => 'under_review',
        ]);
        $approval = BookingApproval::create([
            'booking_id' => $booking->id, 'role_name' => 'bau', 'step_order' => 1,
            'step_name' => 'Verifikasi BAU', 'status' => 'pending',
            'assigned_at' => now()->subDays(2), 'deadline_at' => now()->subHour(),
            'reminder_count' => 1,
        ]);
        foreach ([['A Auditor', 'p141-a@example.test'], ['B Auditor', 'p141-b@example.test']] as [$name, $email]) {
            $user = User::factory()->create(['name' => $name, 'email' => $email, 'account_status' => 'active']);
            $user->assignRole('bau');
        }

        // A simulated transport must not consume the successful-send dedup key.
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array']);
        Mail::purge('array');
        $job = new SendApprovalReminderJob($approval->id);
        $job->handle(app(ApprovalRecipientResolver::class));
        foreach (User::whereIn('email', ['p141-a@example.test', 'p141-b@example.test'])->get() as $user) {
            $this->assertFalse(Cache::has("sifora:approval_reminder_sent:{$approval->id}:1:{$user->id}"));
        }
        config(['mail.default' => 'smtp']);

        $attempts = [];
        $transport = new class($attempts) implements TransportInterface
        {
            private bool $failedOnce = false;

            public function __construct(public array &$attempts) {}

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $env = $envelope ?? Envelope::create($message);
                foreach ($env->getRecipients() as $recipient) {
                    $address = $recipient->getAddress();
                    $this->attempts[] = $address;
                    if ($address === 'p141-b@example.test' && ! $this->failedOnce) {
                        $this->failedOnce = true;
                        throw new TransportException('Synthetic temporary SMTP failure');
                    }
                }

                return new SentMessage($message, $env);
            }

            public function __toString(): string
            {
                return 'smtp://synthetic.local';
            }
        };
        app()->forgetInstance(\Illuminate\Notifications\Channels\MailChannel::class);
        Mail::mailer('smtp')->setSymfonyTransport($transport);

        try {
            $job->handle(app(ApprovalRecipientResolver::class));
            $this->fail('A temporary SMTP failure must trigger queue retry.');
        } catch (TransportException) {
            // The first accepted recipient remains deduplicated on retry.
        }
        $this->assertSame(['p141-a@example.test', 'p141-b@example.test'], $attempts);
        $job->handle(app(ApprovalRecipientResolver::class));
        $job->handle(app(ApprovalRecipientResolver::class));
        $this->assertSame(['p141-a@example.test', 'p141-b@example.test', 'p141-b@example.test'], $attempts);
    }

    // -------------------------------------------------------------------------
    // 10. Concurrent jobs, ShouldBeUnique, timeout/retry_after, and retry invoice
    // -------------------------------------------------------------------------

    public function test_concurrent_invoice_jobs_and_retry_prevent_duplicates(): void
    {
        $spy = $this->installSpySmtpTransport();

        $job = new SendGuestInvoiceEmail('test-uuid');
        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertLessThan((int) config('queue.connections.database.retry_after', 90), $job->timeout);
        $this->assertSame([30, 120, 300], $job->backoff());

        // Invoice already claimed as 'sending' recently by another concurrent worker -> skipped
        $inFlight = $this->createInvoiceFixture([
            'invoice_overrides' => ['email_status' => 'sending'],
        ]);
        SendGuestInvoiceEmail::dispatchSync($inFlight['invoice']->id);
        $this->assertCount(0, $spy->sentMessages);

        // Simulated or already-sent invoice -> never auto-resent
        $sentInvoice = $this->createInvoiceFixture(['invoice_overrides' => ['email_status' => 'sent', 'email_sent_at' => now()]]);
        $simInvoice = $this->createInvoiceFixture(['invoice_overrides' => ['email_status' => 'simulated']]);
        SendGuestInvoiceEmail::dispatchSync($sentInvoice['invoice']->id);
        SendGuestInvoiceEmail::dispatchSync($simInvoice['invoice']->id);
        $this->assertCount(0, $spy->sentMessages);
    }

    // -------------------------------------------------------------------------
    // 11. Payment notification retry
    // -------------------------------------------------------------------------

    public function test_payment_notice_retries_once_on_smtp_failure_and_prevents_duplicate(): void
    {
        config(['sifora.email_allowlist_enforced' => false]);

        $paid = $this->createPaidPermitFixture();
        $service = app(GuestPaymentNoticeService::class);
        $service->markPending($paid['payment']);

        $this->installFailingSmtpTransport('SMTP timeout');
        $first = $service->retryPending();
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 1], $first);
        $this->assertNull($paid['payment']->fresh()->last_notified_at);

        $spy = $this->installSpySmtpTransport();
        $second = $service->retryPending();
        $this->assertSame(['sent' => 1, 'waiting' => 0, 'failed' => 0], $second);
        $this->assertCount(1, $spy->sentMessages);
        $this->assertNotNull($paid['payment']->fresh()->last_notified_at);

        // Subsequent run is idempotent -> 0 sent
        $third = $service->retryPending();
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0], $third);
        $this->assertCount(1, $spy->sentMessages);
    }

    // -------------------------------------------------------------------------
    // 12. Production Demo labels on subject, HTML, and plain text across all mails
    // -------------------------------------------------------------------------

    public function test_all_production_demo_emails_carry_clear_subject_html_and_plain_text_disclaimers(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
        ]);

        $fixture = $this->createInvoiceFixture(['booking_overrides' => ['pricing_snapshot' => ['production_demo' => true]]]);
        $invoice = $fixture['invoice'];

        $invoiceMail = (new GuestInvoiceMail($invoice, 'https://sifora.web.id/lacak/tagihan/test'))->build();
        $this->assertStringStartsWith('[DEMONSTRASI] SIFORA', $invoiceMail->subject);
        $invoiceHtml = view('emails.guest-invoice', ['invoice' => $invoice, 'url' => 'https://sifora.web.id/lacak/tagihan/test'])->render();
        $invoiceText = view('emails.guest-invoice-text', ['invoice' => $invoice, 'url' => 'https://sifora.web.id/lacak/tagihan/test'])->render();
        foreach ([$invoiceHtml, $invoiceText] as $body) {
            $this->assertStringContainsString(ProductionDemo::INVOICE_LABEL, $body);
            $this->assertStringContainsString('Midtrans Sandbox', $body);
            $this->assertStringContainsString('uang sungguhan', $body);
        }

        $notifiable = (object) ['name' => 'Penguji Demo', 'email' => 'penguji@polinema.ac.id'];
        $notifications = [
            new GuestTrackingLink('DEMO-EXT-1', 'https://sifora.web.id/lacak/t', 'https://sifora.web.id/verify/t', false, true),
            new GuestTrackingLinkRenewed('DEMO-EXT-1', 'https://sifora.web.id/lacak/t', 'https://sifora.web.id/verify/t', false, true),
            new GuestBookingStatusUpdated('DEMO-EXT-1', 'awaiting_payment', true),
            new GuestPaymentConfirmed('DEMO-EXT-1', 'INV-1', '100000', 'Graha', 'https://sifora.web.id/permit', 'https://sifora.web.id/track', false, true),
        ];

        foreach ($notifications as $notif) {
            $msg = $notif->toMail($notifiable);
            $this->assertStringStartsWith('[DEMONSTRASI] SIFORA', $msg->subject);
            $html = view('emails.notification', $msg->viewData)->render();
            $text = view('emails.notification-text', $msg->viewData)->render();
            $this->assertStringContainsString('DEMONSTRASI', $html);
            $this->assertStringContainsString('DEMONSTRASI', $text);
            $this->assertStringContainsString(SiforaMail::DEMO_NOTICE, $text);
        }

        $approvalNotif = (new ApprovalActionRequired('id-1', 'DEMO-EXT-1', 'Verifikasi BAU', true))->toMail($notifiable);
        $this->assertStringStartsWith('[DEMONSTRASI] SIFORA', $approvalNotif->subject);
        $this->assertContains(ProductionDemo::TRANSACTION_LABEL, $approvalNotif->introLines);

        $reminderNotif = (new ApprovalReminder('DEMO-EXT-1', 'Persetujuan Wadir II', true))->toMail($notifiable);
        $this->assertStringStartsWith('[DEMONSTRASI] SIFORA', $reminderNotif->subject);
        $this->assertContains(ProductionDemo::TRANSACTION_LABEL, $reminderNotif->introLines);
    }

    // -------------------------------------------------------------------------
    // 13. Password reset & verification keep security clarity and respect allowlist
    // -------------------------------------------------------------------------

    public function test_password_reset_preserves_security_controls_and_respects_allowlist(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_allowlist' => ['ext-allowed@example.test'],
        ]);

        // Internal users, unknown emails, blocked external, and allowed external all return identical non-enumerating response
        $bau = User::factory()->create(['email' => 'bau@polinema.ac.id', 'account_status' => 'active']);
        $bau->assignRole('bau');
        $internalResp = $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/forgot-password', ['email' => 'bau@polinema.ac.id'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $unknownResp = $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/forgot-password', ['email' => 'nonexistent@example.test'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame($internalResp->getSession()->get('status'), $unknownResp->getSession()->get('status'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'bau@polinema.ac.id']);

        // Unallowlisted external user does NOT receive email
        $blockedExt = User::factory()->create(['email' => 'ext-blocked@example.test', 'account_status' => 'active']);
        $blockedExt->assignRole('external');
        Notification::fake();
        $blockedExt->sendPasswordResetNotification('reset-tok-1');
        Notification::assertNothingSent();

        // Allowlisted external user DOES receive security-clear ResetPassword notification
        $allowedExt = User::factory()->create(['email' => 'ext-allowed@example.test', 'account_status' => 'active']);
        $allowedExt->assignRole('external');
        $allowedExt->sendPasswordResetNotification('reset-tok-2');
        Notification::assertSentTo($allowedExt, \Illuminate\Auth\Notifications\ResetPassword::class);

        // Token completes reset & rotates remember_token (while logged out / guest)
        $token = Password::broker()->createToken($allowedExt);
        $oldRemember = $allowedExt->remember_token;
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post('/reset-password', [
                'token' => $token,
                'email' => 'ext-allowed@example.test',
                'password' => 'NewSecurePass123',
                'password_confirmation' => 'NewSecurePass123',
            ])->assertRedirect(route('login'));
        $this->assertNotSame($oldRemember, $allowedExt->fresh()->remember_token);

        // Verification resend for unallowlisted user does NOT falsely claim email sent
        $unverifiedBlocked = User::factory()->create([
            'email' => 'ext-blocked-verify@example.test',
            'account_status' => 'active',
            'email_verified_at' => null,
        ]);
        $unverifiedBlocked->assignRole('external');
        $verifyResp = $this->actingAs($unverifiedBlocked)
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post('/email/verification-notification')
            ->assertRedirect();
        $this->assertStringNotContainsString('telah dikirimkan', (string) $verifyResp->getSession()->get('status'));
        Notification::assertNotSentTo($unverifiedBlocked, \Illuminate\Auth\Notifications\VerifyEmail::class);
    }

    // -------------------------------------------------------------------------
    // 14. No automatic historical resend when switching mailer from array to smtp
    // -------------------------------------------------------------------------

    public function test_historical_simulated_invoices_and_notices_are_not_auto_resent_when_smtp_turns_on(): void
    {
        // Simulated phase
        config(['mail.default' => 'array', 'mail.mailers.array.transport' => 'array', 'sifora.email_allowlist_enforced' => false]);
        Mail::purge('array');

        $invoiceData = $this->createInvoiceFixture();
        SendGuestInvoiceEmail::dispatchSync($invoiceData['invoice']->id);
        $this->assertSame('simulated', $invoiceData['invoice']->fresh()->email_status);

        $paid = $this->createPaidPermitFixture();
        $service = app(GuestPaymentNoticeService::class);
        $service->markPending($paid['payment']);
        $this->assertFalse($service->sendIfReady($paid['booking']));

        // Now operator activates SMTP
        $spy = $this->installSpySmtpTransport();

        // Re-running job or scheduler does NOT automatically send historical simulated items
        SendGuestInvoiceEmail::dispatchSync($invoiceData['invoice']->id);
        $retryResult = $service->retryPending();

        $this->assertCount(0, $spy->sentMessages);
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0], $retryResult);
    }

    // -------------------------------------------------------------------------
    // 15. No regression on Production Demo Guard & Midtrans Sandbox lock
    // -------------------------------------------------------------------------

    public function test_production_demo_guard_rejects_live_midtrans_and_requires_demo_mode(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'services.midtrans.production' => true,
            'services.midtrans.production_merchant_verified' => true,
            'services.midtrans.server_key' => 'Mid-server-live-key',
            'services.midtrans.signature_secret_key' => 'live-sig',
        ]);

        $this->expectException(\RuntimeException::class);
        MidtransEnvironment::assertServerKeyMatchesEnvironment('Mid-server-live-key');
    }

    // -------------------------------------------------------------------------
    // 16. P12.6.2 Section A: Stale sending -> uncertain, failed() safety, operator confirmation
    // -------------------------------------------------------------------------

    public function test_p12_6_2_invoice_stale_sending_transitions_to_uncertain_and_requires_operator_confirmation(): void
    {
        $spy = $this->installSpySmtpTransport();
        config(['sifora.email_allowlist_enforced' => false]);

        $fixture = $this->createInvoiceFixture();
        $invoice = $fixture['invoice'];

        // Simulate worker killed mid-send 4 minutes ago (> 3 min window and > uniqueFor=120)
        DB::table('rental_invoices')->where('id', $invoice->id)->update([
            'email_status' => 'sending',
            'updated_at' => now()->subMinutes(4),
        ]);

        // Any new dispatch must transition to 'uncertain' and NOT resend automatically
        SendGuestInvoiceEmail::dispatchSync($invoice->id);
        $this->assertCount(0, $spy->sentMessages);
        $this->assertSame('uncertain', $invoice->fresh()->email_status);

        // Second dispatch while 'uncertain' is still a no-op
        SendGuestInvoiceEmail::dispatchSync($invoice->id);
        $this->assertCount(0, $spy->sentMessages);

        // External worker termination calling failed() while 'sending' transitions to 'uncertain', NEVER 'failed'
        $sendingFixture = $this->createInvoiceFixture(['invoice_overrides' => ['email_status' => 'sending']]);
        (new SendGuestInvoiceEmail($sendingFixture['invoice']->id))->failed(new \RuntimeException('Worker killed SIGKILL'));
        $this->assertSame('uncertain', $sendingFixture['invoice']->fresh()->email_status);

        // Operator resend on 'uncertain' FAILS without explicit confirmation checkbox
        $this->actingAs($fixture['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $invoice))
            ->assertSessionHasErrors('confirm_uncertain_resend');
        $this->assertCount(0, $spy->sentMessages);

        // Operator resend WITH explicit confirmation succeeds and writes audit log
        $this->actingAs($fixture['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $invoice), ['confirm_uncertain_resend' => '1'])
            ->assertRedirect();
        $this->assertSame('sent', $invoice->fresh()->email_status);
        $this->assertCount(1, $spy->sentMessages);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'invoice_email.uncertain_rescheduled',
            'subject_id' => $invoice->id,
        ]);
    }

    // -------------------------------------------------------------------------
    // 17. P12.6.2 Section B: CC/BCC allowlist, mixed failover, & MessageSending cancellation
    // -------------------------------------------------------------------------

    public function test_p12_6_2_global_guard_checks_cc_bcc_failover_mixed_and_cancellation_is_never_marked_sent(): void
    {
        // Mixed failover ['smtp', 'log'] MUST be fail-closed (not real transport)
        config([
            'mail.mailers.failover' => ['transport' => 'failover', 'mailers' => ['smtp', 'log']],
            'mail.mailers.roundrobin_mixed' => ['transport' => 'roundrobin', 'mailers' => ['smtp', 'array']],
            'mail.mailers.failover_real' => ['transport' => 'failover', 'mailers' => ['smtp']],
        ]);
        $this->assertFalse(EmailDeliveryGuard::isRealTransport('failover'));
        $this->assertFalse(EmailDeliveryGuard::isRealTransport('roundrobin_mixed'));
        $this->assertTrue(EmailDeliveryGuard::isRealTransport('failover_real'));

        // Mixed To (allowed) + CC/BCC (blocked) in Production Demo must abort entire send
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_allowlist' => ['allowed@polinema.ac.id'],
        ]);
        $spy = $this->installSpySmtpTransport();

        Mail::raw('Mixed CC test', fn ($m) => $m->to('allowed@polinema.ac.id')->cc('blocked-cc@example.test')->subject('CC'));
        Mail::raw('Mixed BCC test', fn ($m) => $m->to('allowed@polinema.ac.id')->bcc('blocked-bcc@example.test')->subject('BCC'));
        $this->assertCount(0, $spy->sentMessages);

        // MessageSending cancellation must NEVER be treated as 'sent' by invoice, payment notice, or approval job
        $this->app->detectEnvironment(fn () => 'testing');
        config(['sifora.demo_mode' => false, 'sifora.email_allowlist_enforced' => false]);

        Event::listen(MessageSending::class, fn () => false);

        $invFixture = $this->createInvoiceFixture();
        SendGuestInvoiceEmail::dispatchSync($invFixture['invoice']->id);
        $this->assertSame('blocked', $invFixture['invoice']->fresh()->email_status);
        $this->assertNull($invFixture['invoice']->fresh()->email_sent_at);

        $paid = $this->createPaidPermitFixture();
        $noticeService = app(GuestPaymentNoticeService::class);
        $noticeService->markPending($paid['payment']);
        $this->assertFalse($noticeService->sendIfReady($paid['booking']));
        $this->assertNull($paid['payment']->fresh()->last_notified_at);

        $bau = User::factory()->create(['email' => 'bau-cancel@polinema.ac.id', 'account_status' => 'active']);
        $bau->assignRole('bau');
        $pendingBooking = Booking::create([
            'facility_id' => $invFixture['facility']->id,
            'applicant_type' => 'external',
            'user_id' => null,
            'booking_code' => 'EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Cancel Check',
            'purpose' => 'Check dedup cache not set when MessageSending cancels',
            'participant_count' => 10,
            'start_at' => now()->addDays(7)->setTime(8, 0),
            'end_at' => now()->addDays(7)->setTime(10, 0),
            'status' => 'submitted',
        ]);
        $pendingApproval = BookingApproval::create([
            'booking_id' => $pendingBooking->id,
            'role_name' => 'bau',
            'step_order' => 1,
            'status' => 'pending',
            'assigned_at' => now(),
            'step_name' => 'Verifikasi BAU',
        ]);
        app(ApprovalNotificationService::class)->notifyActive($pendingApproval->id);
        $this->assertFalse(Cache::has("sifora:approval_notified:{$pendingApproval->id}:{$bau->id}"));
        $this->assertCount(0, $spy->sentMessages);
    }

    // -------------------------------------------------------------------------
    // 18. P12.6.2 Section C, D, E: Stale payment in_flight -> uncertain, obsolete approval skipped, renew token safe
    // -------------------------------------------------------------------------

    public function test_p12_6_2_payment_uncertain_prevents_retry_and_obsolete_approval_and_cancelled_renew_are_safe(): void
    {
        $spy = $this->installSpySmtpTransport();
        config(['sifora.email_allowlist_enforced' => false]);

        // Payment notice with stale in_flight (> 3 min) -> transitions to uncertain, scheduler does NOT resend
        $paid = $this->createPaidPermitFixture();
        $noticeService = app(GuestPaymentNoticeService::class);
        $noticeService->markPending($paid['payment']);
        $staleLog = ActivityLog::create([
            'action' => 'guest_payment_notice.in_flight',
            'subject_type' => Payment::class,
            'subject_id' => $paid['payment']->id,
            'description' => 'Stale in-flight test',
        ]);
        DB::table('activity_logs')->where('id', $staleLog->id)->update(['created_at' => now()->subMinutes(5)]);

        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0], $noticeService->retryPending());
        $this->assertFalse($noticeService->sendIfReady($paid['booking']));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'guest_payment_notice.uncertain',
            'subject_id' => $paid['payment']->id,
        ]);
        $this->assertCount(0, $spy->sentMessages);

        // Cancelled booking's still-pending approval row MUST NOT send obsolete approval email
        $cancelledBooking = Booking::create([
            'facility_id' => $paid['facility']->id,
            'applicant_type' => 'external',
            'user_id' => null,
            'booking_code' => 'EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Cancelled Booking',
            'purpose' => 'Check obsolete approval skipped',
            'participant_count' => 10,
            'start_at' => now()->addDays(9)->setTime(8, 0),
            'end_at' => now()->addDays(9)->setTime(10, 0),
            'status' => 'cancelled',
        ]);
        $obsoleteApproval = BookingApproval::create([
            'booking_id' => $cancelledBooking->id,
            'role_name' => 'bau',
            'step_order' => 1,
            'status' => 'pending',
            'assigned_at' => now(),
            'step_name' => 'Verifikasi BAU',
        ]);
        app(ApprovalNotificationService::class)->notifyActive($obsoleteApproval->id);
        $this->assertCount(0, $spy->sentMessages);

        // Database queue ShouldBeUnique deduplication + single worker dispatch
        config(['queue.default' => 'database']);
        $queuedFixture = $this->createInvoiceFixture();
        SendGuestInvoiceEmail::dispatch($queuedFixture['invoice']->id);
        SendGuestInvoiceEmail::dispatch($queuedFixture['invoice']->id);
        $this->assertSame(1, DB::table('jobs')->count());
        config(['queue.default' => 'sync']);

        // Explicit Mail::mailer('array') tracked via MessageSent reports 'simulated' even if default is 'smtp'
        config(['mail.mailers.array.transport' => 'array']);
        $explicitResult = EmailDeliveryGuard::trackMailDelivery(
            fn () => Mail::mailer('array')->raw('explicit array', fn ($m) => $m->to('pic@example.test')->subject('Arr')),
            'mail'
        );
        $this->assertSame('simulated', $explicitResult['outcome']);

        // Payment notice: Phase 3 DB update throws after SMTP acceptance -> scheduler does NOT auto-resend
        $paid2 = $this->createPaidPermitFixture();
        $noticeService->markPending($paid2['payment']);
        $failPaymentUpdate = true;
        Payment::updating(function (Payment $model) use ($paid2, &$failPaymentUpdate) {
            if ($failPaymentUpdate && $model->id === $paid2['payment']->id && $model->last_notified_at !== null) {
                throw new \RuntimeException('Simulated DB drop after payment notice SMTP');
            }
        });
        $beforeCount = count($spy->sentMessages);
        $this->assertFalse($noticeService->sendIfReady($paid2['booking']));
        $failPaymentUpdate = false;
        $this->assertCount($beforeCount + 1, $spy->sentMessages);
        $this->assertNull($paid2['payment']->fresh()->last_notified_at);
        // Scheduler retryPending excludes it because in_flight remained active after post-SMTP DB fail
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0], $noticeService->retryPending());
        $this->assertCount($beforeCount + 1, $spy->sentMessages);

        // renewTracking aborted by MessageSending MUST preserve old tracking_token_hash
        $oldHash = hash('sha256', 'still-valid-token-48-chars-xxxxxxxxxxxxxxxxxxxxx');
        $inv = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'pic@example.test', 'tracking_token_hash' => $oldHash],
        ]);

        // Concurrent renewTracking guarded by Cache::lock -> skips duplicate while locked
        $lock = Cache::lock("sifora:renew_tracking:{$inv['booking']->id}", 15);
        $this->assertTrue($lock->get());
        try {
            $this->withoutMiddleware(PreventRequestForgery::class)
                ->post(route('guest.track.renew'), [
                    'code' => $inv['booking']->booking_code,
                    'email' => 'pic@example.test',
                ])->assertRedirect();
            $this->assertSame($oldHash, $inv['guest']->fresh()->tracking_token_hash);
        } finally {
            $lock->release();
        }

        // Finally, simulate MessageSending cancellation on renewTracking -> preserves old token
        Event::listen(MessageSending::class, fn () => false);
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $inv['booking']->booking_code,
                'email' => 'pic@example.test',
            ])->assertRedirect();
        $this->assertSame($oldHash, $inv['guest']->fresh()->tracking_token_hash);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function installSpySmtpTransport(): object
    {
        $spy = new class implements TransportInterface
        {
            /** @var list<SentMessage> */
            public array $sentMessages = [];

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                $env = $envelope ?? Envelope::create($message);
                $sent = new SentMessage($message, $env);
                $this->sentMessages[] = $sent;

                return $sent;
            }

            public function __toString(): string
            {
                return 'smtp://spy.local';
            }
        };

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp']);
        app()->forgetInstance(\Illuminate\Notifications\Channels\MailChannel::class);
        Mail::mailer('smtp')->setSymfonyTransport($spy);

        return $spy;
    }

    private function installFailingSmtpTransport(string $message): void
    {
        $failing = new class($message) implements TransportInterface
        {
            public function __construct(private string $errorMessage) {}

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException($this->errorMessage);
            }

            public function __toString(): string
            {
                return 'smtp://fail.local';
            }
        };

        config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp']);
        app()->forgetInstance(\Illuminate\Notifications\Channels\MailChannel::class);
        Mail::mailer('smtp')->setSymfonyTransport($failing);
    }

    private function createInvoiceFixture(array $overrides = []): array
    {
        $category = (string) Str::uuid();
        DB::table('facility_categories')->insertOrIgnore(['id' => $category, 'name' => 'Gedung']);

        $facility = Facility::where('code', config('sifora.graha_facility_code'))->first()
            ?? Facility::factory()->create([
                'facility_category_id' => $category,
                'code' => config('sifora.graha_facility_code'),
                'allow_external' => true,
                'requires_payment' => true,
                'maintenance_duration_minutes' => 60,
            ]);

        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');

        $rate = FacilityDailyRate::create([
            'facility_id' => $facility->id,
            'daily_amount' => 150000,
            'effective_date' => now()->subDay()->toDateString(),
            'status' => 'approved',
            'proposed_by' => $bau->id,
            'approved_by' => $leader->id,
            'approved_at' => now()->subDay(),
        ]);

        $booking = Booking::create(array_merge([
            'facility_id' => $facility->id,
            'applicant_type' => 'external',
            'user_id' => null,
            'booking_code' => 'EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Seminar Graha Uji',
            'purpose' => 'Uji Pengiriman Email',
            'participant_count' => 100,
            'start_at' => now()->addDays(5)->setTime(8, 0),
            'end_at' => now()->addDays(5)->setTime(16, 0),
            'status' => 'awaiting_payment',
            'price_amount' => 150000,
            'payment_due_at' => now()->addHours(24),
        ], $overrides['booking_overrides'] ?? []));

        $guest = GuestApplicant::create(array_merge([
            'booking_id' => $booking->id,
            'name' => 'Pemohon Uji',
            'email' => 'pic.tamu@example.test',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '3573010101010001',
            'institution_name' => 'Komunitas Uji',
            'tracking_token_hash' => hash('sha256', Str::random(48)),
            'tracking_expires_at' => now()->addDays(90),
            'email_verified_at' => now(),
            'submission_key' => (string) Str::uuid(),
        ], $overrides['guest_overrides'] ?? []));

        BookingApproval::create([
            'booking_id' => $booking->id,
            'role_name' => 'bau',
            'status' => 'approved',
            'approver_id' => $bau->id,
            'decided_at' => now()->subMinute(),
            'assigned_at' => now()->subMinutes(5),
            'step_order' => 1,
            'step_name' => 'Verifikasi Administrasi & Tarif (BAU)',
        ]);

        $approval = BookingApproval::create([
            'booking_id' => $booking->id,
            'role_name' => 'leadership',
            'status' => 'approved',
            'approver_id' => $leader->id,
            'decided_at' => now(),
            'assigned_at' => now(),
            'step_order' => 2,
            'step_name' => 'Persetujuan Wadir II',
        ]);

        $payment = Payment::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'order_id' => 'PAY-'.$booking->booking_code.'-'.Str::upper(Str::random(6)),
            'payment_phase' => 'rental',
            'status' => 'pending',
            'gateway' => 'midtrans',
            'amount' => 150000,
            'currency' => 'IDR',
            'expires_at' => now()->addHours(24),
        ]);

        $invoice = RentalInvoice::create(array_merge([
            'invoice_number' => 'INV-'.now()->format('Y').'-'.$booking->booking_code,
            'booking_id' => $booking->id,
            'approval_id' => $approval->id,
            'facility_daily_rate_id' => $rate->id,
            'payment_id' => $payment->id,
            'revision' => 1,
            'daily_rate' => 150000,
            'billable_days' => 1,
            'subtotal' => 150000,
            'total' => 150000,
            'currency' => 'IDR',
            'status' => 'issued',
            'issued_at' => now(),
            'due_at' => now()->addHours(24),
            'issued_by' => $leader->id,
            'email_status' => 'pending',
            'pdf_path' => "private/invoices/{$booking->id}/invoice-{$booking->booking_code}.pdf",
        ], $overrides['invoice_overrides'] ?? []));

        return compact('facility', 'rate', 'booking', 'guest', 'approval', 'payment', 'invoice', 'bau', 'leader');
    }

    private function createPaidPermitFixture(): array
    {
        $fixture = $this->createInvoiceFixture([
            'booking_overrides' => ['status' => 'approved', 'approved_at' => now()],
            'invoice_overrides' => ['status' => 'paid', 'paid_at' => now()],
        ]);
        $fixture['payment']->update(['status' => 'paid', 'paid_at' => now()]);

        app(PermitService::class)->issueIfReady($fixture['booking']);

        return $fixture;
    }
}
