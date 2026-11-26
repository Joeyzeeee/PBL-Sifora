<?php

namespace App\Services\Booking;

use App\Models\Payment;
use App\Services\Maintenance\MaintenanceSchedulingService;
use App\Support\MidtransEnvironment;
use App\Support\MidtransStagingUrls;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;

class MidtransSnapService
{
    public function initiate(Payment $payment): Payment
    {
        $serverKey = config('services.midtrans.server_key');
        if (! is_string($serverKey) || $serverKey === '') {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }
        MidtransEnvironment::assertServerKeyMatchesEnvironment($serverKey);
        if (app()->environment('staging')) {
            MidtransEnvironment::signatureSecretKey();
        }

        return DB::transaction(function () use ($payment, $serverKey): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status !== 'pending') {
                throw new \RuntimeException('Pembayaran ini sudah tidak menunggu checkout.');
            }
            $booking = $payment->booking->loadMissing('guestApplicant');
            if (! \App\Support\ProductionDemo::matches($booking)) {
                throw new \RuntimeException('Lingkungan pembayaran berbeda dari pengajuan.');
            }
            if (app(StagingDemoMode::class)->isDemoBooking($booking)) {
                app(StagingDemoMode::class)->assertSafe();
            }
            $stagingDemo = app()->environment('staging') && app(StagingDemoMode::class)->isDemoBooking($booking);
            $overrideUrl = $stagingDemo ? MidtransStagingUrls::notificationOverride() : null;
            if (! $booking->isGuestExternalRental()
                || ! $booking->facility?->isGraha()
                || ! $booking->facility?->allow_external) {
                throw new \RuntimeException('Checkout hanya tersedia untuk penyewaan eksternal Graha.');
            }
            if ($booking->status !== 'awaiting_payment' || ! $booking->payment_due_at?->isFuture()) {
                throw new \RuntimeException('Batas pembayaran sudah berakhir.');
            }
            $invoice = $payment->invoice;
            if (! $invoice || $invoice->status !== 'issued' || ! $invoice->due_at->isFuture()
                || (int) $invoice->total !== (int) $payment->amount) {
                throw new \RuntimeException('Invoice belum sah atau telah kedaluwarsa.');
            }
            if (! app(StagingDemoMode::class)->isDemoBooking($booking)
                && app(StagingDemoMode::class)->isSimulationRate($invoice->rate)) {
                throw new \RuntimeException('Tarif invoice tidak dapat digunakan untuk transaksi operasional.');
            }
            app(MaintenanceSchedulingService::class)->assertFacilityConfigured($booking->facility);
            $base = config('services.midtrans.production')
                ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
            if ($payment->redirect_url) {
                $this->assertRedirectUrl($payment->redirect_url, $base);
                return $payment;
            }

            $request = Http::timeout(15)->withoutRedirecting()->withBasicAuth($serverKey, '')->acceptJson();
            if ($overrideUrl !== null) {
                $request = $request->withHeaders(['X-Override-Notification' => $overrideUrl]);
            }
            if ($bundle = config('services.midtrans.ca_bundle')) {
                $path = preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $bundle) ? $bundle : base_path($bundle);
                if (is_file($path) && is_readable($path)) {
                    $request = $request->withOptions(['verify' => $path]);
                }
            }
            $response = $request->post($base.'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $payment->order_id,
                    'gross_amount' => (int) $payment->amount,
                ],
                // Callback memakai signed capability khusus invoice. Parameter status
                // browser tetap tidak pernah dipakai untuk melunasi transaksi.
                'callbacks' => [
                    'finish' => $this->finishUrl($payment),
                ],
                'customer_details' => [
                    'first_name' => $booking->guestApplicant?->name,
                    'email' => $booking->guestApplicant?->email,
                ],
                'expiry' => ['unit' => 'minute', 'duration' => max(1, (int) floor(now()->diffInMinutes($booking->payment_due_at)))],
            ]);
            if (! $response->successful()) {
                throw new \RuntimeException('Midtrans menolak permintaan checkout.', $response->status());
            }
            $url = (string) $response->json('redirect_url');
            $this->assertRedirectUrl($url, $base);
            $payment->update([
                'snap_token' => $response->json('token'),
                'redirect_url' => $url,
            ]);

            return $payment;
        });
    }

    private function assertRedirectUrl(string $url, string $base): void
    {
        if (! str_starts_with($url, $base.'/') || preg_match('/[[:cntrl:]\\\\]/', $url)) {
            throw new \RuntimeException('URL pembayaran Midtrans tidak valid.');
        }
    }

    public function syncPaymentStatus(Payment $payment): bool
    {
        if ($payment->status === 'paid') {
            return true;
        }

        try {
            $result = app(MidtransReconciliationService::class)->reconcile($payment);
        } catch (\Throwable $exception) {
            report($exception);

            return false;
        }

        return $result['status'] === 200 && $payment->fresh()->status === 'paid';
    }

    private function finishUrl(Payment $payment): string
    {
        if (app()->environment('staging') && app(StagingDemoMode::class)->isDemoBooking($payment->booking)) {
            // A generic public finish page contains no booking capability or personal data.
            // Only the signed webhook or authenticated Get Status can settle payment.
            return MidtransStagingUrls::finish();
        }

        $invoice = $payment->invoice;
        if (! $invoice) {
            throw new \RuntimeException('Invoice pembayaran Midtrans tidak ditemukan.');
        }

        $url = URL::temporarySignedRoute(
            'guest.payment.return',
            now()->addDays(max(1, (int) config('sifora.invoice_link_days', 7))),
            ['invoice' => $invoice->id],
        );
        $parts = parse_url($url);
        if (! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || empty($parts['host'])
            || in_array(strtolower($parts['host']), ['example.com', 'www.example.com'], true)) {
            throw new \RuntimeException('MIDTRANS_FINISH_URL harus berupa URL aplikasi yang valid.');
        }
        if (! app()->environment(['local', 'testing']) && $parts['scheme'] !== 'https') {
            throw new \RuntimeException('Callback pembayaran Midtrans wajib menggunakan HTTPS.');
        }

        $configured = (string) config('services.midtrans.finish_url');
        if ($configured !== '') {
            $configuredParts = parse_url($configured);
            if (! in_array($configuredParts['scheme'] ?? null, ['http', 'https'], true)
                || empty($configuredParts['host'])
                || strcasecmp((string) $configuredParts['host'], (string) $parts['host']) !== 0) {
                throw new \RuntimeException('Host MIDTRANS_FINISH_URL harus sama dengan host aplikasi SIFORA.');
            }
        }

        return $url;
    }
}
