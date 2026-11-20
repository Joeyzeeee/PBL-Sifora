<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;

class GuestPaymentReturnAccess
{
    private const SESSION_KEY = 'sifora_guest_payment_return';

    public function grant(Request $request, Payment $payment): void
    {
        $payment->loadMissing('booking');
        if (! $payment->booking?->isGuestExternalRental()) {
            throw new \RuntimeException('Akses kembali pembayaran hanya tersedia untuk penyewaan tamu eksternal.');
        }

        $request->session()->put(self::SESSION_KEY, [
            'booking_id' => $payment->booking_id,
            'payment_id' => $payment->id,
            'expires_at' => now()->addMinutes(120)->getTimestamp(),
        ]);
    }

    public function booking(Request $request): ?Booking
    {
        $access = $request->session()->get(self::SESSION_KEY);
        if (! is_array($access)
            || ! is_string($access['booking_id'] ?? null)
            || ! is_string($access['payment_id'] ?? null)
            || ! is_int($access['expires_at'] ?? null)
            || $access['expires_at'] <= now()->getTimestamp()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $payment = Payment::query()
            ->whereKey($access['payment_id'])
            ->where('booking_id', $access['booking_id'])
            ->with('booking.guestApplicant')
            ->first();

        if (! $payment?->booking?->isGuestExternalRental() || ! $payment->booking->guestApplicant) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $payment->booking;
    }
}
