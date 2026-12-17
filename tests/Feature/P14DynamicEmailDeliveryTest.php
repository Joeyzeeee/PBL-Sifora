<?php

namespace Tests\Feature;

use App\Jobs\SendApprovalReminderJob;
use App\Jobs\SendGuestInvoiceEmail;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\GuestApplicant;
use App\Models\OrganizationPosition;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Services\Booking\ApprovalNotificationService;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\PermitService;
use App\Support\EmailDeliveryGuard;
use App\Support\MidtransEnvironment;
use App\Support\SystemRoles;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class P14DynamicEmailDeliveryTest extends TestCase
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
    // 1. Policy modes & fail-closed resolution
    // -------------------------------------------------------------------------

    public function test_email_policy_modes_and_fail_closed_invalid_mode(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_allowlist' => ['tester@example.test'],
        ]);

        // Default / allowlist mode blocks personal gmail not in allowlist, even with legacy allowlist_enforced=true
        config(['sifora.email_recipient_mode' => 'allowlist', 'sifora.email_allowlist_enforced' => true]);
        $this->assertSame('allowlist', EmailDeliveryGuard::recipientMode());
        $this->assertTrue(EmailDeliveryGuard::requiresAllowlist());
        $this->assertTrue(EmailDeliveryGuard::isRecipientAllowed('tester@example.test'));
        $this->assertFalse(EmailDeliveryGuard::isRecipientAllowed('tamu.pribadi@gmail.com'));

        // Explicit dynamic mode MUST take precedence over legacy SIFORA_EMAIL_ALLOWLIST_ENFORCED=true
        config(['sifora.email_recipient_mode' => 'dynamic', 'sifora.email_allowlist_enforced' => true]);
        $this->assertSame('dynamic', EmailDeliveryGuard::recipientMode());
        $this->assertFalse(EmailDeliveryGuard::requiresAllowlist());
        $this->assertTrue(EmailDeliveryGuard::isRecipientAllowed('tamu.pribadi@gmail.com'));

        // Disabled mode blocks all recipients (emergency kill-switch)
        config(['sifora.email_recipient_mode' => 'disabled']);
        $this->assertSame('disabled', EmailDeliveryGuard::recipientMode());
        $this->assertFalse(EmailDeliveryGuard::isRecipientAllowed('tester@example.test'));
        $this->assertFalse(EmailDeliveryGuard::isRecipientAllowed('tamu.pribadi@gmail.com'));

        // Unknown / invalid mode MUST fail closed to 'disabled'
        foreach (['open', 'all', 'wildcard', '1', 'true', 'arbitrary'] as $invalidMode) {
            config(['sifora.email_recipient_mode' => $invalidMode]);
            $this->assertSame('disabled', EmailDeliveryGuard::recipientMode());
            $this->assertFalse(EmailDeliveryGuard::isRecipientAllowed('tester@example.test'));
            $blocked = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                'tester@example.test',
            );
            $this->assertFalse($blocked['allowed']);
            $this->assertSame('disabled', $blocked['code']);
        }
    }

    // -------------------------------------------------------------------------
    // 2. Dynamic end-to-end personal email: booking, verify, invoice, permit, QR
    // -------------------------------------------------------------------------

    public function test_dynamic_mode_delivers_to_personal_emails_from_submission_to_paid_permit(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'dynamic',
            'sifora.email_allowlist' => [], // deliberately empty on VPS
            'sifora.allow_external_registration' => false,
            'sifora.documents.public_base_url' => 'https://sifora.web.id',
            'services.midtrans.server_key' => 'SB-Mid-server-TestKeyForP14Sandbox_987',
            'services.midtrans.signature_secret_key' => 'SB-Mid-server-SeparateSigKeyP14Sandbox_123',
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.production' => false,
        ]);

        $spy = $this->installSpySmtpTransport();
        $facility = $this->createGrahaFacilityFixture();

        // Personal emails across Gmail/Outlook/Yahoo/Kampus work dynamically
        $personalEmail = 'mahasiswa.luar@gmail.com';

        $pageResp = $this->get(route('guest.booking.create'))->assertOk();
        // P11.9 yellow banner stays removed
        $pageResp->assertDontSee('bg-amber-50/90', false);
        // Registration remains closed unless explicitly enabled
        $this->get('/register')->assertNotFound();

        $submissionKey = (string) session('guest_submission_key');
        $date = now()->addDays(7)->toDateString();

        $postResp = $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.booking.store'), [
                'submission_key' => $submissionKey,
                'name' => 'Rafi Pratama',
                'email' => $personalEmail,
                'phone' => '081234567890',
                'identity_type' => 'ktp',
                'identity_number' => '3573010101010002',
                'institution_name' => 'Komunitas Riset Terbuka',
                'facility_id' => $facility->id,
                'event_name' => 'Simposium Terbuka P14',
                'purpose' => 'Pengujian end-to-end dynamic email delivery.',
                'participant_count' => 80,
                'booking_date' => $date,
                'start_time' => '08:00',
                'end_time' => '15:00',
                'terms_accepted' => '1',
            ])->assertRedirect();
        $postResp->assertSessionHasNoErrors();

        $booking = Booking::where('event_name', 'Simposium Terbuka P14')->firstOrFail();
        $guest = $booking->guestApplicant()->firstOrFail();
        $guestMessages = array_values(array_filter(
            $spy->sentMessages,
            fn (SentMessage $msg): bool => $msg->getEnvelope()->getRecipients()[0]->getAddress() === $personalEmail
        ));
        $this->assertCount(1, $guestMessages);

        // Extract verification URL & tracking link from sent message
        $bodyText = quoted_printable_decode($guestMessages[0]->getOriginalMessage()->toString());
        $this->assertMatchesRegularExpression('#/peminjaman/eksternal/email/([A-Za-z0-9]{48})#', $bodyText);
        preg_match('#(/peminjaman/eksternal/email/[A-Za-z0-9]{48})#', $bodyText, $matches);
        $verifyPath = $matches[1];

        // Also test BAU + Wadir II approve BEFORE guest clicks verification -> invoice waits in waiting_verification
        $bau = User::factory()->create(['email' => 'bau.dinamis@polinema.ac.id', 'account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['email' => 'wadir2.dinamis@outlook.com', 'account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);

        $bauApproval = $booking->approvals()->where('role_name', 'bau')->firstOrFail();
        $this->actingAs($bau)->postJson("/approvals/{$bauApproval->id}/process", ['status' => 'approved'])->assertOk();

        $leaderApproval = $booking->approvals()->where('role_name', 'leadership')->firstOrFail();
        $this->actingAs($leader)->postJson("/approvals/{$leaderApproval->id}/process", ['status' => 'approved'])->assertOk();

        $invoice = $booking->invoices()->firstOrFail();
        $this->assertSame('waiting_verification', $invoice->email_status);

        // Now guest verifies email -> waiting_verification invoice immediately dispatches via SMTP and marks sent
        $this->get($verifyPath)->assertRedirect();
        $this->assertNotNull($guest->fresh()->email_verified_at);
        $this->assertSame('sent', $invoice->fresh()->email_status);
        $this->assertNotNull($invoice->fresh()->email_sent_at);

        // Check Midtrans sandbox & permit issuance + QR verification still intact
        $this->assertFalse((bool) config('services.midtrans.production'));
        MidtransEnvironment::assertServerKeyMatchesEnvironment('SB-Mid-server-TestKeyForP14Sandbox_987');
        $payment = $booking->payments()->firstOrFail();
        $amount = number_format((float) $invoice->total, 2, '.', '');
        $signature = hash('sha512', $payment->order_id.'200'.$amount.'SB-Mid-server-SeparateSigKeyP14Sandbox_123');
        $webhookResp = $this->postJson('/midtrans/webhook', [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'p14-tx-001',
            'signature_key' => $signature,
        ])->assertOk();

        $this->assertSame('paid', $payment->fresh()->status, 'Webhook resp: '.$webhookResp->getContent());
        $this->assertSame('approved', $booking->fresh()->status);
        $actions = ActivityLog::where('subject_id', $payment->id)->pluck('action')->all();
        $this->assertNotNull($payment->fresh()->last_notified_at, 'Payment actions: '.implode(',', $actions));

        $generatedPermit = \App\Models\GeneratedDocument::where('booking_id', $booking->id)->firstOrFail();
        $this->assertNotNull($generatedPermit->verification_token_hash);
        $pdfContent = Storage::disk('local')->get($generatedPermit->file_path);
        $this->assertStringContainsString('DEMO', $pdfContent);

        // Payment confirmation email sent to personal guest email contains signed permit download URL
        $paidMail = collect($spy->sentMessages)->last(
            fn (SentMessage $m): bool => $m->getEnvelope()->getRecipients()[0]->getAddress() === $personalEmail
        );
        $this->assertNotNull($paidMail);
        $paidBody = quoted_printable_decode($paidMail->getOriginalMessage()->toString());
        $this->assertMatchesRegularExpression('#/lacak/dokumen/[^/\s]+/[^/\s]+/unduh#', $paidBody);
    }

    // -------------------------------------------------------------------------
    // 3. Existing unverified & blocked invoice recovery without bulk resend
    // -------------------------------------------------------------------------

    public function test_existing_unverified_booking_can_recover_via_lacak_and_operator_resend_without_bulk_resend(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'allowlist',
            'sifora.email_allowlist' => [],
        ]);
        $spy = $this->installSpySmtpTransport();

        // Historical blocked/waiting booking created during allowlist mode
        $oldToken = Str::random(48);
        $oldTokenHash = hash('sha256', $oldToken);
        $fixture = $this->createInvoiceFixture([
            'guest_overrides' => [
                'email' => 'tamu.lama@yahoo.com',
                'tracking_token_hash' => $oldTokenHash,
                'email_verified_at' => null,
            ],
            'invoice_overrides' => [
                'email_status' => 'blocked',
                'email_error' => 'Pengiriman diblokir oleh kebijakan pengiriman email.',
            ],
        ]);

        // Unrelated historical simulated invoice that MUST NOT be bulk-resent
        $historicalSim = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'hist.sim@gmail.com'],
            'invoice_overrides' => ['email_status' => 'simulated', 'email_sent_at' => null],
        ]);
        $histPayment = Payment::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $historicalSim['booking']->id,
            'order_id' => 'PAY-HIST-'.Str::upper(Str::random(6)),
            'payment_phase' => 'rental',
            'status' => 'paid',
            'paid_at' => now(),
            'gateway' => 'midtrans',
            'amount' => 150000,
            'currency' => 'IDR',
            'expires_at' => now()->addHours(24),
        ]);
        ActivityLog::create([
            'action' => 'guest_payment_notice.blocked',
            'subject_type' => Payment::class,
            'subject_id' => $histPayment->id,
            'description' => 'Blocked historical notice',
        ]);

        // Switch mode to dynamic
        config(['sifora.email_recipient_mode' => 'dynamic']);

        // Wrong email mismatch preserves old token and sends nothing
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'salah@yahoo.com',
            ])->assertRedirect();
        $this->assertCount(0, $spy->sentMessages);
        $this->assertSame($oldTokenHash, $fixture['guest']->fresh()->tracking_token_hash);

        // Matching request in disabled mode preserves old token
        config(['sifora.email_recipient_mode' => 'disabled']);
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'tamu.lama@yahoo.com',
            ])->assertRedirect();
        $this->assertSame($oldTokenHash, $fixture['guest']->fresh()->tracking_token_hash);
        config(['sifora.email_recipient_mode' => 'dynamic']);

        // Matching (code, email) on /lacak sends new tracking + email verification link
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'tamu.lama@yahoo.com',
            ])->assertRedirect();
        $this->assertCount(1, $spy->sentMessages);
        $this->assertNotSame($oldTokenHash, $fixture['guest']->fresh()->tracking_token_hash);
        $body = quoted_printable_decode($spy->sentMessages[0]->getOriginalMessage()->toString());
        preg_match('#(/peminjaman/eksternal/email/[A-Za-z0-9]{48})#', $body, $matches);
        $this->assertArrayHasKey(1, $matches);

        // Guest clicks verification link -> email verified
        $this->get($matches[1])->assertRedirect();
        $this->assertNotNull($fixture['guest']->fresh()->email_verified_at);

        // Operator targets resend on the specific previously-blocked invoice -> sent
        $this->actingAs($fixture['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $fixture['invoice']))
            ->assertRedirect();
        $this->assertSame('sent', $fixture['invoice']->fresh()->email_status);

        // Historical simulated invoice & blocked notice were NEVER touched automatically
        $this->assertSame('simulated', $historicalSim['invoice']->fresh()->email_status);
        $this->assertNull($histPayment->fresh()->last_notified_at);
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0], app(GuestPaymentNoticeService::class)->retryPending());
    }

    // -------------------------------------------------------------------------
    // 4. Context enforcement, CC/BCC, CRLF injection, worker cleanup
    // -------------------------------------------------------------------------

    public function test_dynamic_mode_blocks_arbitrary_mail_cc_bcc_crlf_and_clears_worker_context(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'dynamic',
        ]);
        $spy = $this->installSpySmtpTransport();

        // Arbitrary Mail::raw outside application context is blocked
        Mail::raw('Unauthorized test message', function ($message) {
            $message->to('arbitrary@gmail.com')->subject('Arbitrary');
        });
        $this->assertCount(0, $spy->sentMessages);

        // CC / BCC injection to unauthorized address inside authorized context is blocked
        EmailDeliveryGuard::withAuthorizedContext(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            ['victim@gmail.com'],
            function () {
                Mail::raw('Injected CC', function ($message) {
                    $message->to('victim@gmail.com')
                        ->cc('attacker@evil.example')
                        ->subject('Normal subject');
                });

                Mail::raw('Injected BCC', function ($message) {
                    $message->to('victim@gmail.com')
                        ->bcc('hidden@evil.example')
                        ->subject('Normal subject');
                });
            }
        );
        $this->assertCount(0, $spy->sentMessages);

        // CRLF header injection in email / subject is blocked
        $crlfQuota = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            "victim@gmail.com\r\nBcc: attacker@evil.example"
        );
        $this->assertFalse($crlfQuota['allowed']);
        $this->assertSame('invalid_email', $crlfQuota['code']);

        EmailDeliveryGuard::withAuthorizedContext(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            ['victim@gmail.com'],
            function () {
                Mail::raw('Bad subject', function ($message) {
                    $message->to('victim@gmail.com')
                        ->subject("Hello\r\nBcc: attacker@evil.example");
                });
            }
        );
        $this->assertCount(0, $spy->sentMessages);

        // Unknown purpose is rejected fail-closed at both quota and context boundaries
        $unknownPurpose = EmailDeliveryGuard::authorizeAndReserveQuota('arbitrary_custom_purpose', 'victim@gmail.com');
        $this->assertFalse($unknownPurpose['allowed']);
        $this->assertSame('invalid_purpose', $unknownPurpose['code']);
        EmailDeliveryGuard::withAuthorizedContext(
            'arbitrary_custom_purpose',
            ['victim@gmail.com'],
            function () {
                Mail::raw('Unknown purpose', fn ($m) => $m->to('victim@gmail.com')->subject('Bad Purpose'));
            }
        );
        $this->assertCount(0, $spy->sentMessages);

        // Missing quota authorization is rejected even if wrapped inside withAuthorizedContext
        EmailDeliveryGuard::withAuthorizedContext(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            ['noquota@gmail.com'],
            function () {
                Mail::raw('Missing quota reservation', fn ($m) => $m->to('noquota@gmail.com')->subject('No Quota'));
            }
        );
        $this->assertCount(0, $spy->sentMessages);

        // Nested context cannot expand recipient list beyond parent context
        $resNested = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            'victim@gmail.com',
            false,
            false
        );
        $this->assertTrue($resNested['allowed']);
        EmailDeliveryGuard::withAuthorizedContext(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            ['victim@gmail.com'],
            function () {
                EmailDeliveryGuard::withAuthorizedContext(
                    EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                    ['victim@gmail.com', 'widened@evil.example'],
                    function () {
                        Mail::raw('Widened attempt', fn ($m) => $m->to('widened@evil.example')->subject('Widened'));
                    }
                );
            }
        );
        $this->assertCount(0, $spy->sentMessages);

        // Clean matching context with valid quota reservation transmits ONCE; replay in same context is blocked
        $resSingle = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            'victim@gmail.com',
            false,
            false
        );
        $this->assertTrue($resSingle['allowed']);
        EmailDeliveryGuard::withAuthorizedContext(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            ['victim@gmail.com'],
            function () {
                Mail::raw('Clean authorized message', function ($message) {
                    $message->to('victim@gmail.com')->subject('Clean Invoice');
                });
                Mail::raw('Replay inside same context', function ($message) {
                    $message->to('victim@gmail.com')->subject('Replay Invoice');
                });
            }
        );
        $this->assertCount(1, $spy->sentMessages);

        // Exception inside authorized context cleans up context & unused reservation
        $resEx = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            'victim@gmail.com',
            false,
            false
        );
        $this->assertTrue($resEx['allowed']);
        try {
            EmailDeliveryGuard::withAuthorizedContext(
                EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                ['victim@gmail.com'],
                function () {
                    throw new \RuntimeException('Simulated failure before Mail::send');
                }
            );
        } catch (\RuntimeException) {
            // expected
        }
        Mail::raw('Leak after exception', fn ($m) => $m->to('victim@gmail.com')->subject('After Exception'));
        $this->assertCount(1, $spy->sentMessages);

        // Context does NOT leak after callback or queue JobProcessed lifecycle event
        $this->app['events']->dispatch(new JobProcessed('database', new class
        {
            public function resolveName(): string
            {
                return 'test';
            }
        }));
        Mail::raw('Post-job leak attempt', function ($message) {
            $message->to('victim@gmail.com')->subject('After Job');
        });
        $this->assertCount(1, $spy->sentMessages);
    }

    // -------------------------------------------------------------------------
    // 5. Public abuse protections: IP throttles, honeypot, cooldown, hourly/daily, budget
    // -------------------------------------------------------------------------

    public function test_public_rate_limits_honeypot_cooldown_and_two_tier_daily_budget(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'dynamic',
            'sifora.email_resend_cooldown_seconds' => 60,
            'sifora.email_recipient_hourly_limit' => 5,
            'sifora.email_recipient_daily_limit' => 10,
            'sifora.email_global_daily_budget' => 10,
            'sifora.email_internal_reserve' => 3, // public cap = 7, internal cap = 10
        ]);

        $spy = $this->installSpySmtpTransport();
        $facility = $this->createGrahaFacilityFixture();

        // Honeypot blocks guest submission
        $this->get(route('guest.booking.create'))->assertOk();
        $subKey = (string) session('guest_submission_key');
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.booking.store'), [
                'submission_key' => $subKey,
                'website_url' => 'https://spam.example',
                'name' => 'Bot Name',
                'email' => 'bot@gmail.com',
                'phone' => '08123',
                'identity_type' => 'ktp',
                'identity_number' => '12345',
                'institution_name' => 'Bot Corp',
                'facility_id' => $facility->id,
                'event_name' => 'Spam Event',
                'purpose' => 'Spamming endpoint.',
                'participant_count' => 10,
                'booking_date' => now()->addDays(10)->toDateString(),
                'start_time' => '08:00',
                'end_time' => '10:00',
                'terms_accepted' => '1',
            ])->assertStatus(422);
        $this->assertDatabaseMissing('bookings', ['event_name' => 'Spam Event']);

        // Cooldown of 60s on renewTracking across requests for same email
        $fixture = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'cooldown@gmail.com'],
        ]);
        Carbon::setTestNow(now());
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withServerVariables(['REMOTE_ADDR' => '10.1.1.1'])
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'cooldown@gmail.com',
            ])->assertRedirect();
        $this->assertCount(1, $spy->sentMessages);

        // Different IP within 60s -> blocked by per-recipient cooldown
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withServerVariables(['REMOTE_ADDR' => '10.1.1.2'])
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'cooldown@gmail.com',
            ])->assertRedirect();
        $this->assertCount(1, $spy->sentMessages);
        Carbon::setTestNow();

        // Per-recipient hourly limit (5) stops excessive public triggers for single recipient
        for ($i = 1; $i <= 5; $i++) {
            $res = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
                'flood@gmail.com',
                enforceCooldown: false,
                enforceRecipientRate: true,
            );
            $this->assertTrue($res['allowed'], "Attempt {$i} should be allowed");
        }
        $sixth = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
            'flood@gmail.com',
            enforceCooldown: false,
            enforceRecipientRate: true,
        );
        $this->assertFalse($sixth['allowed']);
        $this->assertSame('recipient_hourly_limit', $sixth['code']);

        // Global count is now 1 (cooldown) + 5 (flood) = 6 out of public cap 7
        $seventhPublic = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_AUTH_PASSWORD_RESET,
            'another@gmail.com',
            enforceCooldown: true,
            enforceRecipientRate: true,
        );
        $this->assertTrue($seventhPublic['allowed']);

        // 8th email if PUBLIC -> BLOCKED to protect 3-slot internal reserve!
        $eighthPublic = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_AUTH_PASSWORD_RESET,
            'third@gmail.com',
            enforceCooldown: true,
            enforceRecipientRate: true,
        );
        $this->assertFalse($eighthPublic['allowed']);
        $this->assertSame('public_budget_exhausted', $eighthPublic['code']);

        // Internal/critical emails CAN consume the reserved 3 slots (8, 9, 10)
        for ($slot = 8; $slot <= 10; $slot++) {
            $internal = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                "vip{$slot}@gmail.com",
                enforceCooldown: false,
                enforceRecipientRate: false,
            );
            $this->assertTrue($internal['allowed'], "Internal slot {$slot} should succeed");
        }

        // 11th email exceeds global daily budget (10) -> BLOCKED even for internal
        $eleventh = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            'vip11@gmail.com',
            enforceCooldown: false,
            enforceRecipientRate: false,
        );
        $this->assertFalse($eleventh['allowed']);
        $this->assertSame('global_budget_exhausted', $eleventh['code']);
        Cache::flush();

        // Named IP route throttle blocks 4th renewTracking request in 1 minute with 429
        for ($n = 1; $n <= 3; $n++) {
            $this->withoutMiddleware(PreventRequestForgery::class)
                ->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])
                ->post(route('guest.track.renew'), [
                    'code' => $fixture['booking']->booking_code,
                    'email' => "other{$n}@gmail.com",
                ])->assertRedirect();
        }
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.55'])
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'other4@gmail.com',
            ])->assertStatus(429);

        // Forgot-password route throttle (5/min) + non-enumeration
        for ($n = 1; $n <= 5; $n++) {
            $this->withoutMiddleware(PreventRequestForgery::class)
                ->withServerVariables(['REMOTE_ADDR' => '192.0.2.88'])
                ->post('/forgot-password', ['email' => "nobody{$n}@gmail.com"])
                ->assertRedirect();
        }
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withServerVariables(['REMOTE_ADDR' => '192.0.2.88'])
            ->post('/forgot-password', ['email' => 'nobody6@gmail.com'])
            ->assertStatus(429);
    }

    // -------------------------------------------------------------------------
    // 6. Simulated transport vs SMTP failure vs queued approval reminder
    // -------------------------------------------------------------------------

    public function test_simulated_transport_failure_sanitization_and_queued_reminder_in_dynamic_mode(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'dynamic',
            'mail.default' => 'array',
            'mail.mailers.array.transport' => 'array',
        ]);
        Mail::purge('array');

        $inv = $this->createInvoiceFixture(['guest_overrides' => ['email' => 'sim.guest@gmail.com']]);
        SendGuestInvoiceEmail::dispatchSync($inv['invoice']->id);
        $this->assertSame('simulated', $inv['invoice']->fresh()->email_status);
        $this->assertNull($inv['invoice']->fresh()->email_sent_at);

        // Real SMTP failure -> failed with sanitized error & no PII/URL/password leak
        $invFail = $this->createInvoiceFixture(['guest_overrides' => ['email' => 'secret.person@outlook.com']]);
        $this->installFailingSmtpTransport(
            '535 auth failed for user=siforapolinema@gmail.com password=SuperSecret123 sending to https://sifora.web.id/lacak/secret'
        );

        try {
            SendGuestInvoiceEmail::dispatchSync($invFail['invoice']->id);
            $this->fail('Expected TransportException');
        } catch (TransportException) {
            // expected
        }
        $failedInvoice = $invFail['invoice']->fresh();
        $this->assertSame('failed', $failedInvoice->email_status);
        $this->assertStringNotContainsString('secret.person@outlook.com', (string) $failedInvoice->email_error);
        $this->assertStringNotContainsString('SuperSecret123', (string) $failedInvoice->email_error);
        $this->assertStringNotContainsString('https://sifora.web.id', (string) $failedInvoice->email_error);

        // Approval reminder job sends under dynamic mode to active BAU & skips unrelated recipients
        $spy = $this->installSpySmtpTransport();
        $bauApprover = User::factory()->create(['email' => 'bau.reminder@gmail.com', 'account_status' => 'active']);
        $bauApprover->assignRole('bau');
        // A reminder is actionable only while the booking is under review.
        $inv['booking']->update(['status' => 'under_review']);
        $pendingApproval = BookingApproval::create([
            'booking_id' => $inv['booking']->id,
            'role_name' => 'bau',
            'status' => 'pending',
            'assigned_at' => now()->subDays(2),
            'deadline_at' => now()->subHours(2),
            'step_order' => 1,
            'step_name' => 'Verifikasi Administrasi & Tarif (BAU)',
        ]);
        SendApprovalReminderJob::dispatchSync($pendingApproval->id);
        $this->assertGreaterThanOrEqual(1, count($spy->sentMessages));

        // Authority enforcement for non-Wadir II leadership remains untouched
        $nonWadir = User::factory()->create(['account_status' => 'active']);
        $nonWadir->assignRole('leadership');
        $w2Approval = BookingApproval::create([
            'booking_id' => $inv['booking']->id,
            'role_name' => 'leadership',
            'status' => 'pending',
            'assigned_at' => now(),
            'step_order' => 2,
            'step_name' => 'Persetujuan Wadir II',
        ]);
        $this->actingAs($nonWadir)
            ->withoutMiddleware(PreventRequestForgery::class)
            ->postJson("/approvals/{$w2Approval->id}/process", ['status' => 'approved'])
            ->assertStatus(403);
    }

    // -------------------------------------------------------------------------
    // 7. P14.1 Deep Security Coverage: Disabled Explicit SMTP, Lock Failure,
    //    Plus-Address & X-Forwarded-For Resistance, BAU Recovery Auth, Quota Settlement
    // -------------------------------------------------------------------------

    public function test_disabled_blocks_explicit_smtp_cache_lock_fails_closed_and_aliases_or_forwarded_headers_do_not_bypass(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'disabled',
            'sifora.email_resend_cooldown_seconds' => 0,
            'sifora.email_recipient_hourly_limit' => 5,
            'sifora.email_recipient_daily_limit' => 10,
            'sifora.email_global_daily_budget' => 100,
        ]);
        $spy = $this->installSpySmtpTransport();

        // Explicit Mail::mailer('smtp') under disabled mode is aborted by MessageSending
        Mail::mailer('smtp')->raw('Disabled check', fn ($m) => $m->to('explicit@gmail.com')->subject('Should Block'));
        $this->assertCount(0, $spy->sentMessages);

        // Cache::lock exception fails closed ('quota_unavailable')
        config(['sifora.email_recipient_mode' => 'dynamic']);
        $prevDriver = config('cache.default');
        $failingLockStore = new class extends \Illuminate\Cache\ArrayStore
        {
            public function lock($name, $seconds = 0, $owner = null)
            {
                throw new \RuntimeException('Simulated lock failure');
            }
        };
        Cache::extend('failing_lock', static fn () => new \Illuminate\Cache\Repository($failingLockStore));
        config(['cache.stores.failing_lock' => ['driver' => 'failing_lock'], 'cache.default' => 'failing_lock']);
        Cache::forgetDriver('failing_lock');
        Cache::setDefaultDriver('failing_lock');
        try {
            $failClosed = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                'failclosed@gmail.com'
            );
            $this->assertFalse($failClosed['allowed']);
            $this->assertSame('quota_unavailable', $failClosed['code']);
        } finally {
            config(['cache.default' => $prevDriver]);
            Cache::setDefaultDriver($prevDriver);
        }

        // Gmail plus-address aliases share public per-recipient bucket without altering original address
        for ($i = 1; $i <= 5; $i++) {
            $ok = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
                "attacker+alias{$i}@gmail.com",
                enforceCooldown: false,
                enforceRecipientRate: true,
            );
            $this->assertTrue($ok['allowed']);
        }
        $aliasBypass = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
            'a.ttacker+alias6@gmail.com',
            enforceCooldown: false,
            enforceRecipientRate: true,
        );
        $this->assertFalse($aliasBypass['allowed']);
        $this->assertSame('recipient_hourly_limit', $aliasBypass['code']);

        // Arbitrary X-Forwarded-For spoofing does NOT bypass REMOTE_ADDR IP throttling
        $fixture = $this->createInvoiceFixture(['guest_overrides' => ['email' => 'xff@gmail.com']]);
        for ($n = 1; $n <= 3; $n++) {
            $this->withoutMiddleware(PreventRequestForgery::class)
                ->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
                ->withHeaders(['X-Forwarded-For' => "10.0.0.{$n}"])
                ->post(route('guest.track.renew'), [
                    'code' => $fixture['booking']->booking_code,
                    'email' => "xff{$n}@gmail.com",
                ])->assertRedirect();
        }
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->withHeaders(['X-Forwarded-For' => '10.0.0.99'])
            ->post(route('guest.track.renew'), [
                'code' => $fixture['booking']->booking_code,
                'email' => 'xff4@gmail.com',
            ])->assertStatus(429);
    }

    public function test_blocked_invoice_recovery_auth_validation_audit_log_and_payment_settlement_during_quota_exhaustion(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.email_recipient_mode' => 'dynamic',
            'sifora.documents.public_base_url' => 'https://sifora.web.id',
            'services.midtrans.server_key' => 'SB-Mid-server-TestKeyForP14Sandbox_987',
            'services.midtrans.signature_secret_key' => 'SB-Mid-server-SeparateSigKeyP14Sandbox_123',
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.production' => false,
        ]);
        $spy = $this->installSpySmtpTransport();

        // Tracking SMTP failure preserves old tracking & verification tokens
        $oldTrackHash = hash('sha256', Str::random(48));
        $oldVerifyHash = hash('sha256', Str::random(48));
        $failFixture = $this->createInvoiceFixture([
            'guest_overrides' => [
                'email' => 'smtpfail.track@gmail.com',
                'tracking_token_hash' => $oldTrackHash,
                'email_verification_token_hash' => $oldVerifyHash,
                'email_verified_at' => null,
            ],
        ]);
        $this->installFailingSmtpTransport('SMTP unreachable');
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $failFixture['booking']->booking_code,
                'email' => 'smtpfail.track@gmail.com',
            ])->assertRedirect();
        $this->assertSame($oldTrackHash, $failFixture['guest']->fresh()->tracking_token_hash);
        $this->assertSame($oldVerifyHash, $failFixture['guest']->fresh()->email_verification_token_hash);

        // Concurrent renewTracking lock prevents duplicate rotation
        Cache::flush();
        $spy = $this->installSpySmtpTransport();
        $lock = Cache::lock("sifora:renew_tracking:{$failFixture['booking']->id}", 30);
        $this->assertTrue($lock->get());
        try {
            $this->withoutMiddleware(PreventRequestForgery::class)
                ->post(route('guest.track.renew'), [
                    'code' => $failFixture['booking']->booking_code,
                    'email' => 'smtpfail.track@gmail.com',
                ])->assertRedirect();
            $this->assertCount(0, $spy->sentMessages);
            $this->assertSame($oldTrackHash, $failFixture['guest']->fresh()->tracking_token_hash);
        } finally {
            $lock->release();
        }

        // Blocked invoice recovery checks: non-BAU rejected (403), invalid states rejected (409), BAU recovers + ActivityLog
        $blocked = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'blocked.recover@gmail.com'],
            'invoice_overrides' => ['email_status' => 'blocked', 'email_error' => 'Blocked earlier'],
        ]);
        $student = User::factory()->create(['account_status' => 'active']);
        $student->assignRole('student');
        $this->actingAs($student)
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $blocked['invoice']))
            ->assertStatus(403);

        // Sent / unverified / expired / paid / void invoices CANNOT be resent via admin.invoices.resend
        $unverified = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'unver@gmail.com', 'email_verified_at' => null],
            'invoice_overrides' => ['email_status' => 'blocked'],
        ]);
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $unverified['invoice']))
            ->assertStatus(409);

        $expired = $this->createInvoiceFixture([
            'invoice_overrides' => ['email_status' => 'blocked', 'due_at' => now()->subMinute()],
        ]);
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $expired['invoice']))
            ->assertStatus(409);

        $paid = $this->createInvoiceFixture([
            'invoice_overrides' => ['status' => 'issued', 'email_status' => 'blocked'],
        ]);
        $paid['payment']->update(['status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $paid['invoice']))
            ->assertStatus(409);

        $voided = $this->createInvoiceFixture([
            'invoice_overrides' => ['status' => 'void', 'email_status' => 'blocked'],
        ]);
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $voided['invoice']))
            ->assertStatus(409);

        $alreadySent = $this->createInvoiceFixture([
            'invoice_overrides' => ['status' => 'issued', 'email_status' => 'sent', 'email_sent_at' => now()],
        ]);
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $alreadySent['invoice']))
            ->assertStatus(409);

        // Uncertain resend MUST require explicit operator confirmation checkbox
        $uncertain = $this->createInvoiceFixture([
            'guest_overrides' => ['email' => 'uncertain.recover@gmail.com'],
            'invoice_overrides' => ['status' => 'issued', 'email_status' => 'uncertain'],
        ]);
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $uncertain['invoice']))
            ->assertSessionHasErrors('confirm_uncertain_resend');
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $uncertain['invoice']), ['confirm_uncertain_resend' => '1'])
            ->assertRedirect();
        $this->assertSame('sent', $uncertain['invoice']->fresh()->email_status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'invoice_email.uncertain_rescheduled',
            'subject_id' => $uncertain['invoice']->id,
        ]);

        // Valid BAU resend for blocked invoice succeeds & logs invoice_email.resend_scheduled
        $this->actingAs($blocked['bau'])
            ->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('admin.invoices.resend', $blocked['invoice']))
            ->assertRedirect();
        $this->assertSame('sent', $blocked['invoice']->fresh()->email_status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $blocked['bau']->id,
            'action' => 'invoice_email.resend_scheduled',
            'subject_id' => $blocked['invoice']->id,
        ]);

        // Payment settlement & permit PDF STILL succeed when global daily SMTP quota is exhausted
        config(['sifora.email_global_daily_budget' => 1, 'sifora.email_internal_reserve' => 1]);
        Cache::flush();
        $this->assertTrue(EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            'burn@gmail.com',
            false,
            false
        )['allowed']);

        $settleFix = $this->createInvoiceFixture([
            'booking_overrides' => [
                'booking_code' => 'DEMO-EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'pricing_snapshot' => ['production_demo' => true],
                'start_at' => now()->addDays(19)->setTime(8, 0),
                'end_at' => now()->addDays(19)->setTime(16, 0),
            ],
            'guest_overrides' => ['email' => 'paid.exhausted@gmail.com'],
        ]);
        BookingApproval::create([
            'booking_id' => $settleFix['booking']->id,
            'role_name' => 'bau',
            'status' => 'approved',
            'approver_id' => $settleFix['bau']->id,
            'decided_at' => now()->subMinute(),
            'assigned_at' => now()->subMinutes(5),
            'step_order' => 1,
            'step_name' => 'BAU',
        ]);

        $amount = number_format((float) $settleFix['invoice']->total, 2, '.', '');
        $sig = hash('sha512', $settleFix['payment']->order_id.'200'.$amount.'SB-Mid-server-SeparateSigKeyP14Sandbox_123');
        $this->postJson('/midtrans/webhook', [
            'order_id' => $settleFix['payment']->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'p141-exhausted-tx',
            'signature_key' => $sig,
        ])->assertOk();

        $this->assertSame('paid', $settleFix['payment']->fresh()->status);
        $this->assertSame('approved', $settleFix['booking']->fresh()->status);
        $this->assertNotNull(\App\Models\GeneratedDocument::where('booking_id', $settleFix['booking']->id)->first());
        $this->assertNull($settleFix['payment']->fresh()->last_notified_at);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'guest_payment_notice.blocked',
            'subject_id' => $settleFix['payment']->id,
        ]);

        // P14.2 Preflight: Cache::put returning false (without exception) MUST fail closed
        config([
            'sifora.email_recipient_mode' => 'dynamic',
            'sifora.email_global_daily_budget' => 100,
            'sifora.email_internal_reserve' => 20,
        ]);
        $prevDriver2 = config('cache.default');
        $failingWriteStore = new class extends \Illuminate\Cache\ArrayStore
        {
            public function put($key, $value, $seconds)
            {
                return false;
            }
        };
        Cache::extend('failing_write', static fn () => new \Illuminate\Cache\Repository($failingWriteStore));
        config(['cache.stores.failing_write' => ['driver' => 'failing_write'], 'cache.default' => 'failing_write']);
        Cache::forgetDriver('failing_write');
        Cache::setDefaultDriver('failing_write');
        try {
            $putFailResult = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                'putfail@gmail.com',
                false,
                false
            );
            $this->assertFalse($putFailResult['allowed']);
            $this->assertSame('quota_unavailable', $putFailResult['code']);
        } finally {
            config(['cache.default' => $prevDriver2]);
            Cache::setDefaultDriver($prevDriver2);
        }

        // Switching recipient mode does NOT reset active daily quota counters
        Cache::flush();
        $first = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_TRACKING_SUBMISSION,
            'persist1@gmail.com',
            false,
            true
        );
        $this->assertTrue($first['allowed']);
        config(['sifora.email_recipient_mode' => 'disabled']);
        config(['sifora.email_recipient_mode' => 'dynamic', 'sifora.email_global_daily_budget' => 1, 'sifora.email_internal_reserve' => 0]);
        $exhaustedAfterToggle = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            'persist2@gmail.com',
            false,
            false
        );
        $this->assertFalse($exhaustedAfterToggle['allowed']);
        $this->assertSame('global_budget_exhausted', $exhaustedAfterToggle['code']);

        // Simulated transport (MAIL_MAILER=array) MUST preserve existing valid tracking token on renewTracking
        Cache::flush();
        config([
            'sifora.email_recipient_mode' => 'dynamic',
            'sifora.email_global_daily_budget' => 100,
            'mail.default' => 'array',
            'mail.mailers.array.transport' => 'array',
        ]);
        app()->forgetInstance(\Illuminate\Notifications\Channels\MailChannel::class);
        Mail::purge('array');
        $simPreserve = $this->createInvoiceFixture([
            'guest_overrides' => [
                'email' => 'sim.preserve@gmail.com',
                'tracking_token_hash' => $oldSimHash = hash('sha256', Str::random(48)),
            ],
        ]);
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post(route('guest.track.renew'), [
                'code' => $simPreserve['booking']->booking_code,
                'email' => 'sim.preserve@gmail.com',
            ])->assertRedirect();
        $this->assertSame($oldSimHash, $simPreserve['guest']->fresh()->tracking_token_hash);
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

    private function createGrahaFacilityFixture(): Facility
    {
        $category = (string) Str::uuid();
        DB::table('facility_categories')->insertOrIgnore(['id' => $category, 'name' => 'Gedung']);

        $facility = Facility::where('code', config('sifora.graha_facility_code'))->first()
            ?? Facility::factory()->create([
                'facility_category_id' => $category,
                'code' => config('sifora.graha_facility_code'),
                'capacity' => 500,
                'status' => 'available',
                'opening_time' => '07:00',
                'closing_time' => '22:00',
                'allow_external' => true,
                'requires_payment' => true,
                'maintenance_duration_minutes' => 60,
            ]);

        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');

        FacilityDailyRate::firstOrCreate(
            ['facility_id' => $facility->id, 'status' => 'approved'],
            [
                'daily_amount' => 150000,
                'effective_date' => now()->subDay()->toDateString(),
                'proposed_by' => $bau->id,
                'approved_by' => $leader->id,
                'approved_at' => now()->subDay(),
            ]
        );

        return $facility;
    }

    private function appointWadirII(User $user): void
    {
        OrganizationPosition::create([
            'user_id' => $user->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addYear(),
            'recorded_by' => User::factory()->create(['account_status' => 'active'])->id,
        ]);
    }

    private function createInvoiceFixture(array $overrides = []): array
    {
        $facility = $this->createGrahaFacilityFixture();
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $rate = FacilityDailyRate::where('facility_id', $facility->id)->where('status', 'approved')->firstOrFail();

        $booking = Booking::create(array_merge([
            'facility_id' => $facility->id,
            'applicant_type' => 'external',
            'user_id' => null,
            'booking_code' => 'EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Seminar Graha P14',
            'purpose' => 'Uji Email Dinamis',
            'participant_count' => 100,
            'start_at' => now()->addDays(5)->setTime(8, 0),
            'end_at' => now()->addDays(5)->setTime(16, 0),
            'status' => 'awaiting_payment',
            'price_amount' => 150000,
            'payment_due_at' => now()->addHours(24),
        ], $overrides['booking_overrides'] ?? []));

        $guest = GuestApplicant::create(array_merge([
            'booking_id' => $booking->id,
            'name' => 'Pemohon P14',
            'email' => 'pic.tamu@gmail.com',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '3573010101010001',
            'institution_name' => 'Komunitas Uji P14',
            'tracking_token_hash' => hash('sha256', Str::random(48)),
            'tracking_expires_at' => now()->addDays(90),
            'email_verified_at' => now(),
            'submission_key' => (string) Str::uuid(),
        ], $overrides['guest_overrides'] ?? []));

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
}
