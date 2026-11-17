<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Booking;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\PermitService;
use App\Models\PaymentWebhookEvent;
use App\Support\MidtransEnvironment;
use App\Notifications\GuestPaymentConfirmed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->all();

        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;

        if (!is_string($orderId) || $orderId === ''
            || !is_string($signatureKey) || !preg_match('/^[a-f0-9]{128}$/iD', $signatureKey)
            || !is_string($statusCode) || $statusCode === ''
            || !is_string($grossAmount) || !is_numeric($grossAmount)
            || !is_string($transactionStatus) || $transactionStatus === '') {
            return response()->json(['message' => 'Invalid payload format'], 400);
        }

        // General Credentials dapat mempunyai secret notifikasi yang berbeda
        // dari Server Key yang dipakai untuk mengautentikasi Snap API.
        $signatureSecret = config('services.midtrans.signature_secret_key')
            ?: config('services.midtrans.server_key');
        if (!$signatureSecret) {
            return response()->json(['message' => 'Payment gateway not configured'], 503);
        }
        try {
            MidtransEnvironment::assertServerKeyMatchesEnvironment($signatureSecret);
        } catch (\RuntimeException $exception) {
            Log::error($exception->getMessage());
            return response()->json(['message' => 'Payment gateway environment mismatch'], 503);
        }
        $calculatedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $signatureSecret);

        if (!hash_equals($calculatedSignature, (string) $signatureKey)) {
            Log::warning('Midtrans Webhook: Invalid signature detected', ['order_id' => $orderId]);
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        // Hanya status transaksi Midtrans yang dikenal boleh dicatat. Status yang
        // tidak dikenal tidak boleh berubah menjadi respons sukses diam-diam.
        if (!in_array($transactionStatus, [
            'pending', 'capture', 'settlement', 'deny', 'cancel', 'expire', 'failure',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'authorize',
        ], true)) {
            return response()->json(['message' => 'Unsupported transaction status'], 422);
        }

        // Midtrans menyatakan pelunasan sah hanya untuk kode 200 dan fraud
        // accept (bila fraud_status dikirim), selain status capture/settlement.
        $fraudStatus = $payload['fraud_status'] ?? null;
        $successfulPayment = in_array($transactionStatus, ['settlement', 'capture'], true)
            && $statusCode === '200'
            && ($fraudStatus === null || $fraudStatus === 'accept');

        // 2. Buat event_hash unik untuk memastikan Idempotency
        $eventHash = hash('sha256', $orderId . $transactionStatus . $statusCode
            . ($payload['transaction_id'] ?? '') . ($payload['fraud_status'] ?? ''));

        try {
            return DB::transaction(function () use ($payload, $orderId, $transactionStatus, $eventHash, $grossAmount, $successfulPayment) {
                // Cek apakah webhook dengan event_hash yang sama sudah pernah diproses
                $existingEvent = PaymentWebhookEvent::where('event_hash', $eventHash)->lockForUpdate()->first();

                if ($existingEvent) {
                    return response()->json(['message' => 'Webhook already processed (Idempotent)'], 200);
                }

                $payment = Payment::where('order_id', $orderId)->lockForUpdate()->first();

                if (!$payment) {
                    return response()->json(['message' => 'Payment record not found'], 404);
                }
                if ($this->normalizedAmount((string) $grossAmount) === null
                    || $this->normalizedAmount((string) $grossAmount) !== $this->normalizedAmount((string) $payment->amount)) {
                    return response()->json(['message' => 'Payment amount mismatch'], 422);
                }
                $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->first();
                if (! $booking?->isGuestExternalRental()
                    || $booking->facility?->code !== config('sifora.graha_facility_code')) {
                    return response()->json(['message' => 'Payment route is only available for external Graha rental'], 409);
                }
                if ($payment->status === 'paid' && in_array($transactionStatus, ['settlement', 'capture'], true)) {
                    return response()->json(['message' => 'Payment already settled'], 200);
                }
                $guest = true;
                $invoice = $guest ? $payment->invoice : null;
                if ($guest && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)
                    && (! $invoice || $invoice->status !== 'issued' || (int) $invoice->total !== (int) $payment->amount)) {
                    return response()->json(['message' => 'Valid invoice required'], 409);
                }
                if ($guest && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)
                    && (! $booking->approvals()->where('role_name', 'bau')->where('status', 'approved')->exists()
                        || ! $booking->approvals()->where('role_name', 'leadership')->where('status', 'approved')->exists())) {
                    return response()->json(['message' => 'Approval required before payment'], 409);
                }
                $lateSettlement = $successfulPayment && $guest
                    && ($booking->status !== 'awaiting_payment' || !$booking->payment_due_at?->isFuture());
                if ($payment->status === 'paid' && in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
                    return response()->json(['message' => 'Payment already settled'], 200);
                }

                // Catat event webhook ke tabel payment_webhook_events
                PaymentWebhookEvent::create([
                    'id' => (string) Str::uuid(),
                    'payment_id' => $payment->id,
                    'order_id' => $orderId,
                    'transaction_status' => $transactionStatus,
                    'event_hash' => $eventHash,
                    'payload' => json_encode($payload),
                    'received_at' => now(),
                    'processed_at' => now(),
                ]);

                if ($lateSettlement) {
                    $payment->update([
                        'status' => 'paid_late',
                        'transaction_id' => $payload['transaction_id'] ?? null,
                        'payment_type' => $payload['payment_type'] ?? null,
                        'fraud_status' => $payload['fraud_status'] ?? null,
                        'paid_at' => now(),
                    ]);
                    if ($invoice && $invoice->status === 'issued') $invoice->update(['status' => 'expired']);
                    Log::warning('Pembayaran guest diterima setelah hold berakhir; perlu rekonsiliasi manual.', [
                        'order_id' => $orderId, 'booking_id' => $booking->id,
                    ]);
                    return response()->json(['message' => 'Payment requires manual reconciliation'], 200);
                }

                // Update status payment berdasarkan status transaksi dari Midtrans
                if ($successfulPayment) {
                    $payment->update([
                        'status' => 'paid',
                        'transaction_id' => $payload['transaction_id'] ?? null,
                        'payment_type' => $payload['payment_type'] ?? null,
                        'fraud_status' => $payload['fraud_status'] ?? null,
                        'paid_at' => now(),
                    ]);
                    if ($invoice) $invoice->update(['status' => 'paid', 'paid_at' => now()]);

                    // Jika pembayaran lunas, update status booking menjadi approved
                    if ($booking && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)) {
                        app(BookingWorkflowService::class)->changeStatus($booking, 'approved', null, 'Pembayaran terverifikasi oleh Midtrans.');
                        $booking->update(['approved_at' => now()]);
                        $bookingId = $booking->id;
                        DB::afterCommit(function () use ($bookingId): void {
                            $document = null;
                            $fresh = null;
                            try {
                                $fresh = Booking::with('guestApplicant')->findOrFail($bookingId);
                                $document = app(PermitService::class)->issueIfReady($fresh);
                            } catch (\Throwable $exception) {
                                report($exception);
                            }
                            try {
                                if ($fresh && $fresh->user_id === null && $fresh->guestApplicant?->email_verified_at && $fresh->guestApplicant?->email) {
                                    $paidInvoice = $fresh->invoices()->where('status', 'paid')->latest()->first();
                                    if ($paidInvoice) {
                                        Notification::route('mail', $fresh->guestApplicant->email)->notify(new GuestPaymentConfirmed(
                                            $fresh->booking_code, $paidInvoice->invoice_number, (string) $paidInvoice->total, $document !== null,
                                        ));
                                    }
                                }
                            } catch (\Throwable $exception) {
                                report($exception);
                            }
                        });

                        // Catat perubahan ke activity_logs
                        DB::table('activity_logs')->insert([
                            'id' => (string) Str::uuid(),
                            'user_id' => $booking->user_id,
                            'action' => 'payment_settled',
                            'subject_type' => \App\Models\Booking::class, // <-- Tambahkan ini
                            'subject_id' => $booking->id,
                            'description' => "Pembayaran untuk booking {$booking->booking_code} telah lunas melalui Midtrans.",
                            'ip_address' => request()->ip(),
                            'created_at' => now(),
                            //'updated_at' => now(),
                        ]);
                    }
                } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire', 'failure'], true)) {
                    $payment->update([
                        'status' => $transactionStatus === 'expire' ? 'expired' : 'failed',
                        'transaction_id' => $payload['transaction_id'] ?? null,
                    ]);
                    if ($invoice && $invoice->status === 'issued') $invoice->update(['status' => 'expired']);
                    if ($guest && $booking->status === 'awaiting_payment') {
                        app(BookingWorkflowService::class)->changeStatus($booking, 'payment_expired', null, 'Pembayaran gagal atau kedaluwarsa; slot dilepas.');
                    }
                }

                return response()->json(['message' => 'Webhook processed successfully'], 200);
            }, 3);
        } catch (\Exception $e) {
            throw $e;
        }
    }

    private function normalizedAmount(string $amount): ?string
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (ltrim($whole, '0') ?: '0').'.'.str_pad($fraction, 2, '0');
    }
}
