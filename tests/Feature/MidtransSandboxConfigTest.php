<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\GuestApplicant;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Services\Booking\MidtransPaymentProcessor;
use App\Services\Booking\MidtransReconciliationService;
use App\Services\Booking\MidtransSnapService;
use App\Support\MidtransEnvironment;
use App\Support\MidtransStagingUrls;
use App\Support\StagingDemoMode;
use App\Support\SystemRoles;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MidtransSandboxConfigTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->detectEnvironment(fn () => 'staging');
        config([
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => 'new-format-sandbox-server-key',
            'services.midtrans.signature_secret_key' => 'independent-new-format-signature-secret',
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.staging_override_enabled' => true,
            'services.midtrans.staging_override_url' => 'https://stage.example.test/midtrans/webhook',
            'services.midtrans.staging_override_host' => 'stage.example.test',
            'services.midtrans.staging_override_path' => '/midtrans/webhook',
            'services.midtrans.finish_url' => 'https://stage.example.test/finish',
            'services.midtrans.staging_finish_host' => 'stage.example.test',
            'services.midtrans.staging_finish_path' => '/finish',
        ]);
    }

    public function test_new_format_keys_are_not_rejected_by_legacy_prefix_check(): void
    {
        MidtransEnvironment::assertServerKeyMatchesEnvironment('new-format-sandbox-server-key');
        $this->assertSame('independent-new-format-signature-secret', MidtransEnvironment::signatureSecretKey());
        config(['sifora.staging_demo.enabled' => true]);
        app(StagingDemoMode::class)->assertSafe();
    }

    public function test_staging_rejects_missing_signature_even_if_legacy_mode_is_requested(): void
    {
        config([
            'services.midtrans.signature_secret_key' => null,
            'services.midtrans.legacy_server_key_signature' => true,
        ]);
        $this->expectException(\RuntimeException::class);
        MidtransEnvironment::signatureSecretKey();
    }

    public function test_missing_staging_secret_rejects_webhook_before_any_payment_write(): void
    {
        config(['services.midtrans.signature_secret_key' => null]);
        $payload = [
            'order_id' => 'STAGE-ORDER-1', 'status_code' => '200', 'gross_amount' => '100.00',
            'transaction_status' => 'settlement',
            'signature_key' => hash('sha512', 'STAGE-ORDER-1'.'200'.'100.00'.'new-format-sandbox-server-key'),
        ];

        $this->assertSame(503, app(MidtransPaymentProcessor::class)->process($payload)['status']);
    }

    public function test_known_production_key_is_rejected_in_sandbox(): void
    {
        $this->expectException(\RuntimeException::class);
        MidtransEnvironment::assertServerKeyMatchesEnvironment('Mid-server-production-example');
    }

    public function test_legacy_fallback_needs_explicit_opt_in_outside_staging(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['services.midtrans.server_key' => 'Mid-server-legacy', 'services.midtrans.signature_secret_key' => null]);
        $this->expectException(\RuntimeException::class);
        MidtransEnvironment::signatureSecretKey();
    }

    public function test_explicit_legacy_fallback_can_support_an_old_merchant_outside_staging(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'services.midtrans.server_key' => 'Mid-server-legacy',
            'services.midtrans.signature_secret_key' => null,
            'services.midtrans.legacy_server_key_signature' => true,
        ]);
        $this->assertSame('Mid-server-legacy', MidtransEnvironment::signatureSecretKey());
    }

    public function test_valid_public_https_urls_are_accepted_from_exact_allowlists(): void
    {
        $this->assertSame('https://stage.example.test/midtrans/webhook', MidtransStagingUrls::notificationOverride());
        $this->assertSame('https://stage.example.test/finish', MidtransStagingUrls::finish());
    }

    public function test_invalid_webhook_destinations_are_rejected_without_any_http_request(): void
    {
        foreach ([
            'http://stage.example.test/midtrans/webhook',
            'https://other.example.test/midtrans/webhook',
            'https://localhost/midtrans/webhook',
            'https://127.0.0.1/midtrans/webhook',
            'https://192.168.1.8/midtrans/webhook',
            'https://user:password@stage.example.test/midtrans/webhook',
            'https://stage.example.test/midtrans/webhook#fragment',
            'https://stage.example.test/other',
            'https://stage.example.test:8443/midtrans/webhook',
            'https://stage.example.test/midtrans/webhook?redirect=https://other.example.test',
        ] as $url) {
            config(['services.midtrans.staging_override_url' => $url]);
            try {
                MidtransStagingUrls::notificationOverride();
                $this->fail("Webhook override tidak aman diterima: {$url}");
            } catch (\RuntimeException) {
                $this->assertTrue(true);
            }
        }
        Http::assertNothingSent();
    }

    public function test_override_requires_explicit_enablement_and_correct_path_allowlist(): void
    {
        config(['services.midtrans.staging_override_enabled' => false]);
        $this->expectException(\RuntimeException::class);
        MidtransStagingUrls::notificationOverride();
    }

    public function test_override_rejects_a_different_path_allowlist(): void
    {
        config(['services.midtrans.staging_override_path' => '/other']);
        $this->expectException(\RuntimeException::class);
        MidtransStagingUrls::notificationOverride();
    }

    public function test_override_is_forbidden_in_production_even_when_configured(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['services.midtrans.production' => true]);
        $this->expectException(\RuntimeException::class);
        MidtransStagingUrls::notificationOverride();
    }

    public function test_finish_url_rejects_query_fragment_and_unapproved_host(): void
    {
        foreach ([
            'https://stage.example.test/finish?invoice=private',
            'https://stage.example.test/finish#token',
            'https://other.example.test/finish',
            'http://stage.example.test/finish',
        ] as $url) {
            config(['services.midtrans.finish_url' => $url]);
            try {
                MidtransStagingUrls::finish();
                $this->fail("Finish URL tidak aman diterima: {$url}");
            } catch (\RuntimeException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_p13_1_production_demo_sandbox_credential_matrix_handles_special_chars_and_rejects_unsafe_keys(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'services.midtrans.production' => false,
            'services.midtrans.legacy_server_key_signature' => false,
            // Real VPS-like signature secret may also start with SB-Mid-server-... (distinct from Server Key)
            'services.midtrans.signature_secret_key' => 'SB-Mid-server-ZyXwVu9876543210HgFeDcBa',
        ]);

        // Differential comparison against the exact pre-P13.1 P12 regex:
        $legacyRegex = '/^(?:SB-Mid-server-[A-Za-z0-9_+\/=-]{6,}|[A-Za-z0-9][A-Za-z0-9._+\/=-]{15,})$/';

        // Note: '.' was already accepted by the legacy generic alternative, so '.' alone was not the sole cause.
        $this->assertSame(1, preg_match($legacyRegex, 'SB-Mid-server-AbCdEf12.GhIjKl34MnOpQr56'));

        // Characters like '~', '$', '!' were genuinely rejected by legacyRegex but are valid opaque Basic Auth tokens:
        foreach ([
            'SB-Mid-server-AbCdEf123456~MnOpQrStUvW',
            'SB-Mid-server-AbCdEf123456$MnOpQrStUvW',
            'SB-Mid-server-AbCdEf123456!MnOpQrStUvW',
        ] as $syntheticKey) {
            $this->assertSame(38, strlen($syntheticKey));
            $this->assertSame(0, preg_match($legacyRegex, $syntheticKey), 'Legacy validator must reject synthetic key');
            MidtransEnvironment::assertServerKeyMatchesEnvironment($syntheticKey);
        }

        // Unprefixed generic branch remains narrow and does NOT accept arbitrary punctuation like '~':
        try {
            MidtransEnvironment::assertServerKeyMatchesEnvironment('unprefixed~sandbox~credential~key');
            $this->fail('Narrow generic branch should reject unprefixed punctuation.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Midtrans Sandbox', $exception->getMessage());
        }

        // Reject empty, whitespace (untrimmed), control chars, ':' delimiter, Production Live keys, Client keys, same-as-secret
        $invalidKeys = [
            '',
            '   ',
            ' SB-Mid-server-LeadingSpace1234567890',
            'SB-Mid-server-TrailingSpace123456789 ',
            "SB-Mid-server-Line\nBreak1234567890123",
            "SB-Mid-server-Null\0Byte1234567890123",
            'SB-Mid-server-Colon:Delimiter12345678',
            'Mid-server-ProductionLiveKey1234567890',
            'SB-Mid-client-SandboxClientKey1234567',
            'Mid-client-ProductionClientKey1234567',
            'test_placeholder_key_1234567890123456',
            'SB-Mid-server-ZyXwVu9876543210HgFeDcBa', // identical to Signature Secret Key
        ];

        foreach ($invalidKeys as $badKey) {
            try {
                MidtransEnvironment::assertServerKeyMatchesEnvironment($badKey);
                $this->fail("Invalid Sandbox Server Key accepted: [{$badKey}]");
            } catch (\RuntimeException $exception) {
                $this->assertStringNotContainsString($badKey !== '' ? $badKey : 'NO_EMPTY', $exception->getMessage());
            }
        }

        // Untrimmed signature secret must also fail without silent trimming
        config(['services.midtrans.signature_secret_key' => ' SB-Mid-server-ZyXwVu9876543210HgFeDcBa']);
        try {
            MidtransEnvironment::assertServerKeyMatchesEnvironment('SB-Mid-server-AbCdEf123456~MnOpQrStUvW');
            $this->fail('Whitespace-padded Signature Secret Key should not be silently trimmed.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('whitespace', strtolower($exception->getMessage()));
        }

        // Sandbox Server Key rejected in Production Live mode
        config([
            'sifora.demo_mode' => false,
            'services.midtrans.production' => true,
            'services.midtrans.production_merchant_verified' => true,
            'services.midtrans.signature_secret_key' => 'live-production-secret-2026!',
        ]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Sandbox Server Key tidak boleh dipakai');
        MidtransEnvironment::assertServerKeyMatchesEnvironment('SB-Mid-server-AbCdEf123456~MnOpQrStUvW');
    }

    public function test_p13_1_snap_checkout_webhook_and_reconciliation_with_synthetic_38_char_sandbox_key(): void
    {
        Storage::fake('local');
        foreach (SystemRoles::CORE as $role) {
            Role::findOrCreate($role, 'web');
        }

        // VPS-characteristic synthetic pair: both 38 chars, both SB-Mid-server-, distinct, Server Key has 1 special char rejected by old regex
        $syntheticServerKey = 'SB-Mid-server-AbCdEf123456~MnOpQrStUvW';
        $separateSignatureSecret = 'SB-Mid-server-ZyXwVu9876543210HgFeDcBa';
        $this->assertSame(38, strlen($syntheticServerKey));
        $this->assertSame(38, strlen($separateSignatureSecret));
        $this->assertNotSame($syntheticServerKey, $separateSignatureSecret);

        $this->app->detectEnvironment(fn () => 'production');
        config([
            'app.url' => 'https://sifora.web.id',
            'sifora.demo_mode' => true,
            'sifora.graha_facility_code' => 'GRH-UTM',
            'sifora.documents.public_base_url' => 'https://sifora.web.id',
            'sifora.documents.officially_approved' => false,
            'services.midtrans.production' => false,
            'services.midtrans.production_merchant_verified' => false,
            'services.midtrans.legacy_server_key_signature' => false,
            'services.midtrans.staging_override_enabled' => false,
            'services.midtrans.finish_url' => null,
            'services.midtrans.server_key' => $syntheticServerKey,
            'services.midtrans.signature_secret_key' => $separateSignatureSecret,
        ]);
        URL::forceRootUrl('https://sifora.web.id');
        URL::forceScheme('https');

        $category = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $category, 'name' => 'Gedung']);
        $facility = Facility::create([
            'facility_category_id' => $category,
            'code' => 'GRH-UTM',
            'name' => 'Graha Polinema',
            'capacity' => 200,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 500000,
            'opening_time' => '07:00',
            'closing_time' => '17:00',
            'maintenance_duration_minutes' => 60,
        ]);

        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $rate = FacilityDailyRate::create([
            'facility_id' => $facility->id,
            'daily_amount' => 500000,
            'effective_date' => now()->subDay()->toDateString(),
            'status' => 'approved',
            'proposed_by' => $bau->id,
            'approved_by' => $leader->id,
            'approved_at' => now()->subDay(),
        ]);

        $booking = Booking::create([
            'facility_id' => $facility->id,
            'applicant_type' => 'external',
            'user_id' => null,
            'booking_code' => 'EXT-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
            'event_name' => 'Seminar P13.1',
            'purpose' => 'Uji Checkout Sandbox',
            'participant_count' => 100,
            'start_at' => now()->addDays(5)->setTime(8, 0),
            'end_at' => now()->addDays(5)->setTime(14, 0),
            'status' => 'awaiting_payment',
            'price_amount' => 500000,
            'payment_due_at' => now()->addHours(24),
        ]);
        GuestApplicant::create([
            'booking_id' => $booking->id,
            'name' => 'PIC Penguji',
            'email' => 'pic-p13@example.test',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '3573010101010001',
            'institution_name' => 'Instansi Uji',
            'tracking_token_hash' => hash('sha256', Str::random(48)),
            'tracking_expires_at' => now()->addDays(90),
            'email_verified_at' => now(),
            'submission_key' => (string) Str::uuid(),
        ]);
        BookingApproval::create([
            'booking_id' => $booking->id,
            'role_name' => 'bau',
            'step_order' => 1,
            'status' => 'approved',
            'approver_id' => $bau->id,
            'decided_at' => now()->subMinute(),
            'assigned_at' => now()->subMinutes(5),
            'step_name' => 'BAU',
        ]);
        $wadirApproval = BookingApproval::create([
            'booking_id' => $booking->id,
            'role_name' => 'leadership',
            'step_order' => 2,
            'status' => 'approved',
            'approver_id' => $leader->id,
            'decided_at' => now(),
            'assigned_at' => now(),
            'step_name' => 'Wadir II',
        ]);
        $payment = Payment::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'order_id' => 'PAY-'.$booking->booking_code.'-ABC123',
            'payment_phase' => 'rental',
            'status' => 'pending',
            'gateway' => 'midtrans',
            'amount' => 500000,
            'currency' => 'IDR',
            'expires_at' => now()->addHours(24),
        ]);
        $invoice = RentalInvoice::create([
            'invoice_number' => 'INV-2026-'.$booking->booking_code,
            'booking_id' => $booking->id,
            'approval_id' => $wadirApproval->id,
            'facility_daily_rate_id' => $rate->id,
            'payment_id' => $payment->id,
            'revision' => 1,
            'daily_rate' => 500000,
            'billable_days' => 1,
            'subtotal' => 500000,
            'total' => 500000,
            'currency' => 'IDR',
            'status' => 'issued',
            'issued_at' => now(),
            'due_at' => now()->addHours(24),
            'issued_by' => $leader->id,
            'email_status' => 'sent',
            'email_sent_at' => now(),
            'pdf_path' => "private/invoices/{$booking->id}/invoice.pdf",
        ]);

        // Live redirect URL from Snap must be rejected
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::sequence()
                ->push(['token' => 'bad-live', 'redirect_url' => 'https://app.midtrans.com/snap/v2/vtweb/bad'], 201)
                ->push(['token' => 'snap-p13-ok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-p13-ok'], 201),
        ]);

        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(10), ['invoice' => $invoice->id]);

        // Rejected redirect keeps payment clean without partial token/redirect write
        $this->withoutMiddleware(PreventRequestForgery::class)->post($payUrl)->assertRedirect();
        $this->assertNull($payment->fresh()->snap_token);
        $this->assertNull($payment->fresh()->redirect_url);

        // Valid Sandbox checkout sets snap_token + sandbox redirect_url and sends exact Basic Auth
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->post($payUrl)
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-p13-ok');

        Http::assertSent(fn ($req) => $req->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $req->hasHeader('Authorization', 'Basic '.base64_encode($syntheticServerKey.':')));
        $this->assertSame('snap-p13-ok', $payment->fresh()->snap_token);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-p13-ok', $payment->fresh()->redirect_url);

        // Browser callback claiming settlement CANNOT mark payment as paid when server still says pending
        $pendingPayload = [
            'order_id' => $payment->order_id,
            'status_code' => '201',
            'gross_amount' => '500000.00',
            'currency' => 'IDR',
            'transaction_status' => 'pending',
            'transaction_id' => 'TRX-P13-001',
            'signature_key' => hash('sha512', $payment->order_id.'201500000.00'.$separateSignatureSecret),
        ];
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response($pendingPayload, 200)]);
        $returnUrl = URL::temporarySignedRoute('guest.payment.return', now()->addMinutes(10), ['invoice' => $invoice->id]);
        $this->get($returnUrl.'&transaction_status=settlement&status_code=200&order_id='.$payment->order_id)
            ->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);

        // Webhook with Server Key signature or invalid signature rejected (403); valid Signature Secret Key accepted (200)
        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '500000.00',
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'TRX-P13-001',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
        ];

        $this->withoutMiddleware(PreventRequestForgery::class)
            ->postJson('/midtrans/webhook', array_merge($payload, [
                'signature_key' => hash('sha512', $payment->order_id.'200500000.00'.$syntheticServerKey),
            ]))->assertStatus(403);
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->postJson('/midtrans/webhook', array_merge($payload, [
                'signature_key' => str_repeat('a', 128),
            ]))->assertStatus(403);
        $this->assertSame('pending', $payment->fresh()->status);

        // Direct webhook with valid separate Signature Secret Key settles payment, invoice, and booking
        $validStatusPayload = array_merge($payload, [
            'signature_key' => hash('sha512', $payment->order_id.'200500000.00'.$separateSignatureSecret),
        ]);
        $this->withoutMiddleware(PreventRequestForgery::class)
            ->postJson('/midtrans/webhook', $validStatusPayload)
            ->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);

        // Get Status API Sandbox reconciliation also runs idempotently using exact Basic Auth header
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake(['api.sandbox.midtrans.com/v2/*' => Http::response($validStatusPayload, 200)]);
        $reconcile = app(MidtransReconciliationService::class)->reconcile($payment->fresh());
        $this->assertSame(200, $reconcile['status']);
        $this->assertSame('settlement', $reconcile['transaction_status']);

        Http::assertSent(fn ($req) => str_starts_with($req->url(), 'https://api.sandbox.midtrans.com/v2/')
            && $req->hasHeader('Authorization', 'Basic '.base64_encode($syntheticServerKey.':')));

        // Production Live remains strictly blocked inside Demo Mode even when valid keys exist
        config(['services.midtrans.production' => true]);
        $this->expectException(\RuntimeException::class);
        MidtransEnvironment::assertServerKeyMatchesEnvironment($syntheticServerKey);
    }
}
