<?php

namespace App\Services\Booking;

use App\Models\Payment;
use App\Support\MidtransEnvironment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class MidtransReconciliationService
{
    public function __construct(private MidtransPaymentProcessor $processor) {}

    /** @return array{status: int, message: string, transaction_status?: string} */
    public function reconcile(Payment $payment): array
    {
        if ($payment->gateway !== 'midtrans') {
            return ['status' => 409, 'message' => 'Payment gateway is not Midtrans'];
        }
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return ['status' => 503, 'message' => 'Payment gateway not configured'];
        }
        MidtransEnvironment::assertServerKeyMatchesEnvironment($serverKey);
        if (! $payment->booking || ! \App\Support\ProductionDemo::matches($payment->booking)) {
            return ['status' => 409, 'message' => 'Payment environment mismatch'];
        }
        if (app()->environment('staging')) {
            MidtransEnvironment::signatureSecretKey();
        }

        $base = config('services.midtrans.production')
            ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
        $response = $this->request($serverKey)
            ->get($base.'/v2/'.rawurlencode($payment->order_id).'/status');
        if (! $response->successful()) {
            throw new \RuntimeException('Midtrans menolak permintaan status.', $response->status());
        }
        $payload = $response->json();
        if (! is_array($payload) || ($payload['order_id'] ?? null) !== $payment->order_id) {
            return ['status' => 502, 'message' => 'Invalid response from payment gateway'];
        }

        $result = $this->processor->process($payload);
        $result['transaction_status'] = is_string($payload['transaction_status'] ?? null)
            ? $payload['transaction_status'] : null;
        return $result;
    }

    private function request(string $serverKey): PendingRequest
    {
        $request = Http::timeout(15)->withoutRedirecting()->withBasicAuth($serverKey, '')->acceptJson();
        if ($bundle = config('services.midtrans.ca_bundle')) {
            $path = preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $bundle) ? $bundle : base_path($bundle);
            if (! is_file($path) || ! is_readable($path)) {
                throw new \RuntimeException('CA bundle Midtrans tidak ditemukan.');
            }
            $request = $request->withOptions(['verify' => $path]);
        }
        return $request;
    }
}
