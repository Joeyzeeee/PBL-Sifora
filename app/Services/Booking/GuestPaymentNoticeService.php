<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\GuestPaymentConfirmed;
use App\Support\EmailDeliveryGuard;
use App\Support\ProductionDemo;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class GuestPaymentNoticeService
{
    private const PENDING_ACTION = 'guest_payment_notice.pending';

    private const IN_FLIGHT_ACTION = 'guest_payment_notice.in_flight';

    private const UNCERTAIN_ACTION = 'guest_payment_notice.uncertain';

    private const SIMULATED_ACTION = 'guest_payment_notice.simulated';

    private const BLOCKED_ACTION = 'guest_payment_notice.blocked';

    /** Called in the same transaction that verifies settlement, never by a browser callback. */
    public function markPending(Payment $payment): void
    {
        if ($payment->status !== 'paid' || ! $payment->booking?->isGuestExternalRental()
            || $payment->booking->facility?->code !== config('sifora.graha_facility_code')) {
            return;
        }

        ActivityLog::firstOrCreate([
            'action' => self::PENDING_ACTION,
            'subject_type' => Payment::class,
            'subject_id' => $payment->id,
        ], [
            'description' => 'Pemberitahuan pelunasan menunggu Surat Izin dan pengiriman email.',
        ]);
    }

    public function sendIfReady(Booking $booking): bool
    {
        if (! $booking->isGuestExternalRental()
            || $booking->facility?->code !== config('sifora.graha_facility_code')) {
            return false;
        }

        $payment = $booking->payments()->where('status', 'paid')->whereNull('last_notified_at')->first();
        if (! $payment || ! $this->hasMarker($payment, self::PENDING_ACTION)) {
            return false;
        }

        $booking->loadMissing(['facility', 'guestApplicant']);
        $recipientEmail = $booking->guestApplicant?->email;
        if (! $booking->guestApplicant?->email_verified_at || ! $recipientEmail) {
            return false;
        }

        // Issue permit PDF independently of email delivery outcome.
        if (! app(GuestPermitAccess::class)->documentFor($booking)) {
            app(PermitService::class)->issueIfReady($booking);
        }

        if (! EmailDeliveryGuard::isRecipientAllowed($recipientEmail)) {
            EmailDeliveryGuard::logBlocked('GuestPaymentNoticeService', $recipientEmail, 'Penerima tidak diizinkan oleh kebijakan pengiriman email.');
            $this->replacePendingWithTerminal($payment, self::BLOCKED_ACTION, 'Pemberitahuan pelunasan diblokir oleh kebijakan pengiriman email.');

            return false;
        }

        // Phase 1: Short atomic claim committed before SMTP transmission.
        $claimData = DB::transaction(function () use ($payment): ?array {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'paid' || $locked->last_notified_at || ! $this->hasMarker($locked, self::PENDING_ACTION)) {
                return null;
            }

            if ($this->hasMarker($locked, self::UNCERTAIN_ACTION)
                || $this->hasMarker($locked, self::SIMULATED_ACTION)
                || $this->hasMarker($locked, self::BLOCKED_ACTION)) {
                return null;
            }

            $inFlight = $this->findMarker($locked, self::IN_FLIGHT_ACTION);
            if ($inFlight) {
                if ($inFlight->created_at && $inFlight->created_at->gt(now()->subMinutes(3))) {
                    return null;
                }

                // Stale in-flight (> 3 min): transition safely to uncertain and do not auto-resend.
                $this->recordMarker($locked, self::UNCERTAIN_ACTION, 'Status notifikasi pelunasan tidak pasti setelah timeout transmisi; perlu rekonsiliasi manual.');
                $this->clearMarker($locked, self::IN_FLIGHT_ACTION);

                return null;
            }

            $freshBooking = Booking::with(['facility', 'guestApplicant'])->findOrFail($locked->booking_id);
            $document = app(GuestPermitAccess::class)->documentFor($freshBooking);
            $guest = $freshBooking->guestApplicant;
            $invoice = $locked->invoice;
            if (! $document || ! $guest?->email_verified_at || ! $guest->email
                || ! $invoice || $invoice->status !== 'paid') {
                return null;
            }

            $this->recordMarker($locked, self::IN_FLIGHT_ACTION, 'Sedang memproses pengiriman notifikasi pelunasan.');

            return [
                'payment' => $locked,
                'booking' => $freshBooking,
                'document' => $document,
                'invoice' => $invoice,
            ];
        }, 3);

        if (! $claimData) {
            return false;
        }

        /** @var Payment $claimedPayment */
        $claimedPayment = $claimData['payment'];
        /** @var Booking $claimedBooking */
        $claimedBooking = $claimData['booking'];
        $document = $claimData['document'];
        $invoice = $claimData['invoice'];

        $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_PAYMENT_CONFIRMED,
            $recipientEmail,
            enforceCooldown: false,
            enforceRecipientRate: false,
        );
        if (! $quota['allowed']) {
            $this->clearMarker($claimedPayment, self::IN_FLIGHT_ACTION);
            $this->replacePendingWithTerminal($claimedPayment, self::BLOCKED_ACTION, $quota['reason'] ?? 'Notifikasi pelunasan diblokir oleh kebijakan pengiriman email.');

            return false;
        }

        // Phase 2: Execute transport outside lock and track actual MessageSent acceptance.
        try {
            $expiresAt = now()->addDays(7);
            $delivery = EmailDeliveryGuard::withAuthorizedContext(
                EmailDeliveryGuard::PURPOSE_GUEST_PAYMENT_CONFIRMED,
                [$recipientEmail],
                fn () => EmailDeliveryGuard::trackMailDelivery(
                    fn () => Notification::route('mail', $recipientEmail)->notify(new GuestPaymentConfirmed(
                        $claimedBooking->booking_code,
                        $invoice->invoice_number,
                        (string) $invoice->total,
                        $claimedBooking->facility->name,
                        URL::temporarySignedRoute('guest.public.permit.download', $expiresAt, [
                            'booking' => $claimedBooking->id,
                            'document' => $document->id,
                        ]),
                        URL::temporarySignedRoute('guest.track.email', $expiresAt, ['booking' => $claimedBooking->id]),
                        app(StagingDemoMode::class)->isDemoBooking($claimedBooking),
                        ProductionDemo::marked($claimedBooking),
                    )),
                    'notification'
                )
            );
        } catch (\Throwable $exception) {
            // Transport threw prior to acceptance: release in_flight so retryPending may try again.
            $this->clearMarker($claimedPayment, self::IN_FLIGHT_ACTION);
            throw $exception;
        }

        if ($delivery['outcome'] === 'blocked') {
            $this->clearMarker($claimedPayment, self::IN_FLIGHT_ACTION);
            $this->replacePendingWithTerminal($claimedPayment, self::BLOCKED_ACTION, 'Notifikasi pelunasan dibatalkan oleh penjaga pengiriman email.');

            return false;
        }

        if ($delivery['outcome'] === 'simulated') {
            $this->clearMarker($claimedPayment, self::IN_FLIGHT_ACTION);
            $this->replacePendingWithTerminal($claimedPayment, self::SIMULATED_ACTION, 'Notifikasi pelunasan diproses melalui transport simulasi.');

            return false;
        }

        // Phase 3: Transport accepted; persist last_notified_at. On DB commit failure, NEVER revert
        // in_flight -> pending so scheduler does not cause uncontrolled duplicate emails.
        $notifiedAt = now();
        try {
            DB::transaction(function () use ($claimedPayment, $notifiedAt): void {
                $locked = Payment::whereKey($claimedPayment->id)->lockForUpdate()->firstOrFail();
                $locked->update(['last_notified_at' => $notifiedAt]);
                $this->clearMarker($locked, self::IN_FLIGHT_ACTION);
            }, 3);

            return true;
        } catch (\Throwable $dbException) {
            $persisted = false;
            if (DB::connection()->getDriverName() !== 'sqlite' && DB::transactionLevel() === 0) {
                try {
                    DB::reconnect();
                    Payment::whereKey($claimedPayment->id)->update(['last_notified_at' => $notifiedAt]);
                    $this->clearMarker($claimedPayment, self::IN_FLIGHT_ACTION);
                    $persisted = true;
                } catch (\Throwable $retryDbException) {
                    report($retryDbException);
                }
            }

            if ($persisted) {
                return true;
            }

            Log::critical('GuestPaymentNoticeService: notifikasi pelunasan diterima transport tetapi pembaruan DB gagal; in_flight dipertahankan untuk mencegah resend otomatis.', [
                'payment_id' => $claimedPayment->id,
                'booking_id' => $claimedPayment->booking_id,
            ]);
            report($dbException);

            return false;
        }
    }

    /** Only payments marked pending without uncertain/in-flight/simulated/blocked exclusions are retried. */
    public function retryPending(int $limit = 50): array
    {
        $excludedIds = ActivityLog::query()->select('subject_id')
            ->where('subject_type', Payment::class)
            ->whereIn('action', [
                self::IN_FLIGHT_ACTION,
                self::UNCERTAIN_ACTION,
                self::SIMULATED_ACTION,
                self::BLOCKED_ACTION,
            ]);

        $payments = Payment::query()
            ->where('status', 'paid')
            ->whereNull('last_notified_at')
            ->whereIn('id', ActivityLog::query()->select('subject_id')
                ->where('action', self::PENDING_ACTION)->where('subject_type', Payment::class))
            ->whereNotIn('id', $excludedIds)
            ->orderBy('paid_at')->limit(max(1, min($limit, 200)))->get();

        $result = ['sent' => 0, 'waiting' => 0, 'failed' => 0];
        foreach ($payments as $payment) {
            try {
                $this->sendIfReady($payment->booking)
                    ? $result['sent']++ : $result['waiting']++;
            } catch (\Throwable $exception) {
                report($exception);
                $result['failed']++;
            }
        }

        return $result;
    }

    private function hasMarker(Payment $payment, string $action): bool
    {
        return ActivityLog::query()->where('action', $action)
            ->where('subject_type', Payment::class)->where('subject_id', $payment->id)->exists();
    }

    private function findMarker(Payment $payment, string $action): ?ActivityLog
    {
        return ActivityLog::query()->where('action', $action)
            ->where('subject_type', Payment::class)->where('subject_id', $payment->id)->latest('created_at')->first();
    }

    private function recordMarker(Payment $payment, string $action, string $description): void
    {
        ActivityLog::firstOrCreate([
            'action' => $action,
            'subject_type' => Payment::class,
            'subject_id' => $payment->id,
        ], [
            'description' => $description,
        ]);
    }

    private function clearMarker(Payment $payment, string $action): void
    {
        ActivityLog::query()->where('action', $action)
            ->where('subject_type', Payment::class)
            ->where('subject_id', $payment->id)
            ->delete();
    }

    private function replacePendingWithTerminal(Payment $payment, string $targetAction, string $description): void
    {
        $this->recordMarker($payment, $targetAction, $description);
        $this->clearMarker($payment, self::PENDING_ACTION);
    }
}
