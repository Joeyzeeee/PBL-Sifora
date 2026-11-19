<?php

namespace App\Services\Booking;

use App\Models\Payment;
use App\Support\MidtransEnvironment;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MidtransSnapService
{
    public function initiate(Payment $payment): Payment
    {
        $serverKey = config('services.midtrans.server_key');
        if (! $serverKey) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }
        MidtransEnvironment::assertServerKeyMatchesEnvironment($serverKey);

        return DB::transaction(function () use ($payment, $serverKey): Payment {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->redirect_url || $payment->status !== 'pending') {
                return $payment;
            }
            $booking = $payment->booking->loadMissing('guestApplicant');
            if (app(StagingDemoMode::class)->isDemoBooking($booking)) {
                app(StagingDemoMode::class)->assertSafe();
            }
            if (! $booking->isGuestExternalRental()
                || $booking->facility?->code !== config('sifora.graha_facility_code')) {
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

            $base = config('services.midtrans.production')
                ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
            $request = Http::timeout(15)->withBasicAuth($serverKey, '')->acceptJson();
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
                // Redirect ini hanya membawa pengguna ke halaman lacak generik.
                // Status browser tidak pernah dipakai untuk melunasi transaksi.
                'callbacks' => [
                    'finish' => $this->finishUrl(),
                ],
                'customer_details' => [
                    'first_name' => $booking->guestApplicant?->name,
                    'email' => $booking->guestApplicant?->email,
                ],
                'expiry' => ['unit' => 'minute', 'duration' => max(1, (int) floor(now()->diffInMinutes($booking->payment_due_at)))],
            ]);
            $response->throw();
            $url = (string) $response->json('redirect_url');
            $host = parse_url($url, PHP_URL_HOST);
            if (! in_array($host, ['app.midtrans.com', 'app.sandbox.midtrans.com'], true)
                || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                throw new \RuntimeException('URL pembayaran Midtrans tidak valid.');
            }
            $payment->update([
                'snap_token' => $response->json('token'),
                'redirect_url' => $url,
            ]);

            return $payment;
        });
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

    private function finishUrl(): string
    {
        $url = (string) (config('services.midtrans.finish_url') ?: route('guest.track.index'));
        $parts = parse_url($url);
        if (! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || empty($parts['host'])
            || in_array(strtolower($parts['host']), ['example.com', 'www.example.com'], true)) {
            throw new \RuntimeException('MIDTRANS_FINISH_URL harus berupa URL aplikasi yang valid.');
        }

        return $url;
    }
}
