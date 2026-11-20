<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;

class GuestPaymentReturnAccess
{
    private const SESSION_KEY = 'sifora_guest_payment_return';

    /**
     * Akses kembali pembayaran tidak lagi disimpan di session persisten
     * untuk mencegah kebocoran data pemohon ke halaman /lacak umum.
     */
    public function grant(Request $request, Payment $payment): void
    {
        $payment->loadMissing('booking');
        if (! $payment->booking?->isGuestExternalRental()
            || $payment->booking->facility?->code !== config('sifora.graha_facility_code')) {
            throw new \RuntimeException('Akses kembali pembayaran hanya tersedia untuk penyewaan tamu eksternal.');
        }

        // Pastikan tidak ada sisa session yang tersimpan
        $request->session()->forget(self::SESSION_KEY);
    }

    /**
     * Halaman /lacak umum tidak pernah membaca booking dari session.
     * Mengembalikan null dan membersihkan sisa session lama jika ada.
     */
    public function booking(Request $request): ?Booking
    {
        if ($request->session()->has(self::SESSION_KEY)) {
            $request->session()->forget(self::SESSION_KEY);
        }

        return null;
    }

    /**
     * Bersihkan session return jika ada.
     */
    public function clear(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}
