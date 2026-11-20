<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentWebhookEvent;
use App\Support\FacilityAvailability;
use App\Support\MidtransEnvironment;
use App\Support\StagingDemoMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MidtransPaymentProcessor
{
    /** @return array{status: int, message: string} */
    public function process(array $payload, bool $trustedDirectCall = false): array
    {
        $orderId = $payload['order_id'] ?? null;
        $statusCode = $payload['status_code'] ?? null;
        $grossAmount = $payload['gross_amount'] ?? null;
        $signatureKey = $payload['signature_key'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;

        if (! is_string($orderId) || $orderId === ''
            || ! is_string($signatureKey) || ! preg_match('/^[a-f0-9]{128}$/iD', $signatureKey)
            || ! is_string($statusCode) || $statusCode === ''
            || ! is_string($grossAmount) || ! is_numeric($grossAmount)
            || ! is_string($transactionStatus) || $transactionStatus === '') {
            return $this->result(400, 'Invalid payload format');
        }

        $signatureSecret = config('services.midtrans.signature_secret_key')
            ?: config('services.midtrans.server_key');
        if (! $signatureSecret) {
            return $this->result(503, 'Payment gateway not configured');
        }
        try {
            MidtransEnvironment::assertServerKeyMatchesEnvironment($signatureSecret);
        } catch (\RuntimeException $exception) {
            Log::error($exception->getMessage());

            return $this->result(503, 'Payment gateway environment mismatch');
        }

        $calculatedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$signatureSecret);
        $serverKeySignature = hash('sha512', $orderId.$statusCode.$grossAmount.(string) config('services.midtrans.server_key'));

        $signatureMatches = hash_equals($calculatedSignature, $signatureKey)
            || ($trustedDirectCall && hash_equals($serverKeySignature, $signatureKey));

        if (! $signatureMatches) {
            Log::warning('Midtrans notification signature tidak valid.', ['order_id' => $orderId]);

            return $this->result(403, 'Invalid signature');
        }

        if (! in_array($transactionStatus, [
            'pending', 'capture', 'settlement', 'deny', 'cancel', 'expire', 'failure',
            'refund', 'partial_refund', 'chargeback', 'partial_chargeback', 'authorize',
        ], true)) {
            return $this->result(422, 'Unsupported transaction status');
        }

        $fraudStatus = $payload['fraud_status'] ?? null;
        $successfulPayment = in_array($transactionStatus, ['settlement', 'capture'], true)
            && $statusCode === '200'
            && ($fraudStatus === null || $fraudStatus === 'accept');
        $eventHash = hash('sha256', $orderId.$transactionStatus.$statusCode
            .($payload['transaction_id'] ?? '').($payload['fraud_status'] ?? ''));

        return DB::transaction(function () use (
            $payload, $orderId, $transactionStatus, $eventHash, $grossAmount, $successfulPayment
        ): array {
            if (PaymentWebhookEvent::where('event_hash', $eventHash)->lockForUpdate()->exists()) {
                return $this->result(200, 'Payment event already processed (idempotent)');
            }

            $payment = Payment::where('order_id', $orderId)->lockForUpdate()->first();
            if (! $payment) {
                return $this->result(404, 'Payment record not found');
            }
            if ($this->normalizedAmount((string) $grossAmount) === null
                || $this->normalizedAmount((string) $grossAmount) !== $this->normalizedAmount((string) $payment->amount)) {
                return $this->result(422, 'Payment amount mismatch');
            }

            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->first();
            if ($booking && app(StagingDemoMode::class)->isDemoBooking($booking)) {
                try {
                    app(StagingDemoMode::class)->assertSafe();
                } catch (\RuntimeException) {
                    return $this->result(409, 'Staging demo environment mismatch');
                }
            }
            if (! $booking?->isGuestExternalRental()
                || ! $booking->facility?->isGraha()
                || ! $booking->facility?->allow_external) {
                return $this->result(409, 'Payment route is only available for external Graha rental');
            }
            if (in_array($payment->status, ['paid', 'paid_late'], true)
                && in_array($transactionStatus, ['settlement', 'capture', 'cancel', 'deny', 'expire'], true)) {
                return $this->result(200, 'Payment already settled');
            }

            $invoice = $payment->invoice;
            $approvalsComplete = $this->approvalsComplete($booking);
            $settledAt = $successfulPayment ? $this->settledAt($payload) : null;
            $dueAt = $booking->payment_due_at ?: $invoice?->due_at;
            $settledByDeadline = $successfulPayment
                && (! $dueAt || $dueAt->isFuture() || ($settledAt && $settledAt->lessThanOrEqualTo($dueAt)));
            $requiresRecoveryCheck = $successfulPayment
                && ($booking->status === 'payment_expired' || ($dueAt && $dueAt->isPast()));
            $hasConflict = $requiresRecoveryCheck && $this->hasExclusiveConflict($booking);
            $priceConsistent = $booking->price_amount === null
                || (float) $booking->price_amount <= 0
                || (int) round((float) $booking->price_amount) === (int) $invoice?->total;
            $normalSettlement = $successfulPayment
                && in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true)
                && $payment->status === 'pending'
                && $invoice?->status === 'issued'
                && (int) $invoice->total === (int) $payment->amount
                && $priceConsistent
                && $approvalsComplete && $settledByDeadline && ! $hasConflict;
            $automaticExpiryRecovery = $successfulPayment
                && $booking->status === 'payment_expired'
                && $payment->status === 'expired'
                && $invoice?->status === 'expired'
                && (int) $invoice->total === (int) $payment->amount
                && $priceConsistent
                && $approvalsComplete && $settledAt
                && $dueAt
                && $settledAt->lessThanOrEqualTo($dueAt)
                && ! $hasConflict;

            if ($successfulPayment && ! $normalSettlement && ! $automaticExpiryRecovery) {
                $this->recordEvent($payment, $payload, $eventHash);
                $payment->update([
                    'status' => 'paid_late',
                    'transaction_id' => $payload['transaction_id'] ?? null,
                    'payment_type' => $payload['payment_type'] ?? null,
                    'fraud_status' => $payload['fraud_status'] ?? null,
                    'paid_at' => $settledAt ?? now(),
                ]);
                if ($invoice && $invoice->status === 'issued') {
                    $invoice->update(['status' => 'expired']);
                }
                Log::warning('Pembayaran diterima tetapi booking tidak dipulihkan otomatis.', [
                    'order_id' => $orderId,
                    'booking_id' => $booking->id,
                    'booking_status' => $booking->status,
                    'conflict' => $hasConflict,
                ]);

                return $this->result(200, 'Payment requires manual reconciliation');
            }

            if (! $successfulPayment && in_array($transactionStatus, ['capture', 'settlement'], true)) {
                return $this->result(409, 'Payment has not passed success and fraud checks');
            }

            $this->recordEvent($payment, $payload, $eventHash);

            if ($normalSettlement || $automaticExpiryRecovery) {
                $paidAt = $settledAt ?? now();
                $payment->update([
                    'status' => 'paid',
                    'transaction_id' => $payload['transaction_id'] ?? null,
                    'payment_type' => $payload['payment_type'] ?? null,
                    'fraud_status' => $payload['fraud_status'] ?? null,
                    'paid_at' => $paidAt,
                ]);
                $invoice->update(['status' => 'paid', 'paid_at' => $paidAt]);
                app(BookingWorkflowService::class)->changeStatus(
                    $booking,
                    'approved',
                    null,
                    $automaticExpiryRecovery
                        ? 'Pembayaran sebelum tenggat diverifikasi melalui rekonsiliasi Midtrans; expiry otomatis dipulihkan.'
                        : 'Pembayaran terverifikasi oleh Midtrans.',
                );
                $bookingUpdates = [
                    'approved_at' => now(),
                    'cancelled_at' => null,
                ];
                if ($booking->price_amount === null || (float) $booking->price_amount <= 0) {
                    $bookingUpdates['price_amount'] = $invoice->total;
                }
                $booking->update($bookingUpdates);
                app(GuestPaymentNoticeService::class)->markPending($payment);
                $this->afterCommit($booking->id);

                DB::table('activity_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $booking->user_id,
                    'action' => $automaticExpiryRecovery ? 'payment_reconciled' : 'payment_settled',
                    'subject_type' => Booking::class,
                    'subject_id' => $booking->id,
                    'description' => "Pembayaran untuk booking {$booking->booking_code} telah lunas melalui Midtrans.",
                    'ip_address' => app()->runningInConsole() ? null : request()->ip(),
                    'created_at' => now(),
                ]);
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire', 'failure'], true)) {
                $payment->update([
                    'status' => $transactionStatus === 'expire' ? 'expired' : 'failed',
                    'transaction_id' => $payload['transaction_id'] ?? null,
                ]);
                if ($invoice && $invoice->status === 'issued') {
                    $invoice->update(['status' => 'expired']);
                }
                if ($booking->status === 'awaiting_payment') {
                    app(BookingWorkflowService::class)->changeStatus(
                        $booking, 'payment_expired', null, 'Pembayaran gagal atau kedaluwarsa; slot dilepas.'
                    );
                }
            }

            return $this->result(200, 'Payment event processed successfully');
        }, 3);
    }

    private function approvalsComplete(Booking $booking): bool
    {
        return $booking->approvals()->where('role_name', 'bau')->where('status', 'approved')->exists()
            && $booking->approvals()->where('role_name', 'leadership')->where('status', 'approved')->exists();
    }

    private function hasExclusiveConflict(Booking $booking): bool
    {
        $counts = FacilityAvailability::conflictCounts($booking);

        return ($counts['held'] + $counts['booked'] + $counts['blocked']) > 0;
    }

    private function settledAt(array $payload): ?CarbonImmutable
    {
        foreach (['settlement_time', 'transaction_time'] as $field) {
            if (! is_string($payload[$field] ?? null) || $payload[$field] === '') {
                continue;
            }
            try {
                return CarbonImmutable::createFromFormat(
                    'Y-m-d H:i:s', $payload[$field], config('app.timezone', 'Asia/Jakarta')
                );
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    private function recordEvent(Payment $payment, array $payload, string $eventHash): void
    {
        PaymentWebhookEvent::create([
            'id' => (string) Str::uuid(),
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'transaction_status' => $payload['transaction_status'],
            'event_hash' => $eventHash,
            'payload' => $payload,
            'received_at' => now(),
            'processed_at' => now(),
        ]);
    }

    private function afterCommit(string $bookingId): void
    {
        DB::afterCommit(function () use ($bookingId): void {
            $fresh = null;
            try {
                $fresh = Booking::with('guestApplicant')->findOrFail($bookingId);
                app(PermitService::class)->issueIfReady($fresh);
            } catch (\Throwable $exception) {
                report($exception);
            }
            try {
                if ($fresh) {
                    app(GuestPaymentNoticeService::class)->sendIfReady($fresh);
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        });
    }

    private function normalizedAmount(string $amount): ?string
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $amount)) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (ltrim($whole, '0') ?: '0').'.'.str_pad($fraction, 2, '0');
    }

    /** @return array{status: int, message: string} */
    private function result(int $status, string $message): array
    {
        return compact('status', 'message');
    }
}
