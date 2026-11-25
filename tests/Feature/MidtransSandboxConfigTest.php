<?php

namespace Tests\Feature;

use App\Services\Booking\MidtransPaymentProcessor;
use App\Support\MidtransEnvironment;
use App\Support\MidtransStagingUrls;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransSandboxConfigTest extends TestCase
{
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
}
