<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Payment;
use App\Notifications\GuestPaymentConfirmed;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class GuestPaymentNoticeService
{
    private const PENDING_ACTION = 'guest_payment_notice.pending';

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
        if (! $payment || ! $this->hasPendingMarker($payment)) {
            return false;
        }

        $booking->loadMissing(['facility', 'guestApplicant']);
        if (! $booking->guestApplicant?->email_verified_at || ! $booking->guestApplicant->email) {
            return false;
        }

        // A failed PDF generation leaves the marker pending. Later retries may issue it once.
        if (! app(GuestPermitAccess::class)->documentFor($booking)) {
            app(PermitService::class)->issueIfReady($booking);
        }

        return DB::transaction(function () use ($payment): bool {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'paid' || $locked->last_notified_at || ! $this->hasPendingMarker($locked)) {
                return false;
            }

            $booking = Booking::with(['facility', 'guestApplicant'])->findOrFail($locked->booking_id);
            $document = app(GuestPermitAccess::class)->documentFor($booking);
            $guest = $booking->guestApplicant;
            $invoice = $locked->invoice;
            if (! $document || ! $guest?->email_verified_at || ! $guest->email
                || ! $invoice || $invoice->status !== 'paid') {
                return false;
            }

            $expiresAt = now()->addDays(7);
            Notification::route('mail', $guest->email)->notify(new GuestPaymentConfirmed(
                $booking->booking_code,
                $invoice->invoice_number,
                (string) $invoice->total,
                $booking->facility->name,
                URL::temporarySignedRoute('guest.public.permit.download', $expiresAt, [
                    'booking' => $booking->id,
                    'document' => $document->id,
                ]),
                URL::temporarySignedRoute('guest.track.email', $expiresAt, ['booking' => $booking->id]),
                app(StagingDemoMode::class)->isDemoBooking($booking),
                \App\Support\ProductionDemo::marked($booking),
            ));
            $locked->update(['last_notified_at' => now()]);

            return true;
        });
    }

    /** Only payments marked by this deployment are retried; historical paid bookings are untouched. */
    public function retryPending(int $limit = 50): array
    {
        $payments = Payment::query()
            ->where('status', 'paid')
            ->whereNull('last_notified_at')
            ->whereIn('id', ActivityLog::query()->select('subject_id')
                ->where('action', self::PENDING_ACTION)->where('subject_type', Payment::class))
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

    private function hasPendingMarker(Payment $payment): bool
    {
        return ActivityLog::query()->where('action', self::PENDING_ACTION)
            ->where('subject_type', Payment::class)->where('subject_id', $payment->id)->exists();
    }
}
