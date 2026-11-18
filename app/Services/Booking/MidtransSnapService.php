<?php

namespace App\Services\Booking;

use App\Models\Payment;
use App\Support\MidtransEnvironment;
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

    public function checkStatus(Payment $payment): ?array
    {
        $serverKey = config('services.midtrans.server_key');
        if (! $serverKey) {
            return null;
        }

        $base = config('services.midtrans.production')
            ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        $request = Http::timeout(10)->withBasicAuth($serverKey, '')->acceptJson();
        if ($bundle = config('services.midtrans.ca_bundle')) {
            $path = preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $bundle) ? $bundle : base_path($bundle);
            if (is_file($path) && is_readable($path)) {
                $request = $request->withOptions(['verify' => $path]);
            }
        }

        try {
            $response = $request->get($base.'/v2/'.$payment->order_id.'/status');
            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return null;
    }

    public function syncPaymentStatus(Payment $payment): bool
    {
        if ($payment->status === 'paid') {
            return true;
        }

        $data = $this->checkStatus($payment);
        if (! $data) {
            return false;
        }

        $transactionStatus = $data['transaction_status'] ?? null;
        $statusCode = (string) ($data['status_code'] ?? '');
        $fraudStatus = $data['fraud_status'] ?? null;

        $isSuccessful = in_array($transactionStatus, ['settlement', 'capture'], true)
            && $statusCode === '200'
            && ($fraudStatus === null || $fraudStatus === 'accept');

        if (! $isSuccessful) {
            return false;
        }

        return DB::transaction(function () use ($payment, $data) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'paid') {
                return true;
            }

            $payment->update([
                'status' => 'paid',
                'transaction_id' => $data['transaction_id'] ?? null,
                'payment_type' => $data['payment_type'] ?? null,
                'fraud_status' => $data['fraud_status'] ?? null,
                'paid_at' => now(),
            ]);

            $invoice = $payment->invoice;
            if ($invoice && $invoice->status !== 'paid') {
                $invoice->update(['status' => 'paid', 'paid_at' => now()]);
            }

            $booking = $payment->booking;
            if ($booking && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)) {
                app(\App\Services\Booking\BookingWorkflowService::class)->changeStatus(
                    $booking,
                    'approved',
                    null,
                    'Pembayaran terverifikasi via sinkronisasi status Midtrans.'
                );
                $booking->update(['approved_at' => now()]);

                $fresh = \App\Models\Booking::with(['guestApplicant', 'facility', 'approvals.approver', 'sessions'])->find($booking->id);
                $permit = app(\App\Services\Booking\PermitService::class)->issueIfReady($fresh);

                if ($fresh->guestApplicant?->email) {
                    $paidInvoice = $fresh->invoices()->where('status', 'paid')->latest()->first();
                    if ($paidInvoice) {
                        \Illuminate\Support\Facades\Notification::route('mail', $fresh->guestApplicant->email)->notify(
                            new \App\Notifications\GuestPaymentConfirmed(
                                $fresh->booking_code,
                                $paidInvoice->invoice_number,
                                (string) $paidInvoice->total,
                                $permit !== null,
                            )
                        );
                    }
                }
            }

            return true;
        });
    }
}
