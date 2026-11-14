<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/** Batalkan hold pembayaran yang melewati tenggat tanpa memalsukan pelunasan. */
class BookingPaymentExpiryService
{
    public function expireDue(): int
    {
        $expired = 0;

        Booking::query()
            ->where('status', 'awaiting_payment')
            ->whereNotNull('payment_due_at')
            ->where('payment_due_at', '<=', now())
            ->select('id')
            ->chunkById(100, function ($bookings) use (&$expired): void {
                foreach ($bookings as $booking) {
                    if (DB::transaction(fn (): bool => $this->expireOne($booking->id), 3)) {
                        $expired++;
                    }
                }
            });

        return $expired;
    }

    private function expireOne(string $bookingId): bool
    {
        // Webhook mengunci payment sebelum booking. Urutan yang sama mencegah
        // pembatalan bersaing dengan callback pembayaran yang sedang diproses.
        $payments = Payment::query()->where('booking_id', $bookingId)->orderBy('id')->lockForUpdate()->get();
        $booking = Booking::whereKey($bookingId)->lockForUpdate()->first();
        if (! $booking || $booking->status !== 'awaiting_payment'
            || ! $booking->payment_due_at || $booking->payment_due_at->isFuture()
            || $payments->contains(fn (Payment $payment) => in_array($payment->status, ['paid', 'paid_late'], true))) {
            return false;
        }

        $guest = $booking->applicant_type === 'external' && $booking->user_id === null;
        app(BookingWorkflowService::class)->changeStatus(
            $booking,
            $guest ? 'payment_expired' : 'expired',
            null,
            'Pengajuan dibatalkan otomatis karena pembayaran tidak diterima sampai tenggat; slot dilepas.',
        );
        $booking->update(['cancelled_at' => now()]);
        $booking->payments()->where('status', 'pending')->update(['status' => 'expired']);
        $booking->invoices()->where('status', 'issued')->update(['status' => 'expired']);

        return true;
    }
}
