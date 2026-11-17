<?php

namespace App\Support;

use App\Models\Booking;
use InvalidArgumentException;

final class DocumentNumber
{
    public static function forBooking(string $format, Booking $booking, bool $requireVersion = false): string
    {
        if (! str_contains($format, '{booking_code}')
            || ($requireVersion && ! str_contains($format, '{version}'))) {
            throw new InvalidArgumentException('Format nomor surat harus memuat kode pengajuan dan, untuk dokumen berulang, versi.');
        }

        $number = strtr($format, [
            '{booking_code}' => $booking->booking_code,
            '{version}' => (string) ($booking->document_version ?: 1),
            '{year}' => (string) ($booking->submitted_at?->year ?? now()->year),
        ]);
        if (mb_strlen($number) > 100) {
            throw new InvalidArgumentException('Nomor surat melebihi batas 100 karakter.');
        }

        return $number;
    }
}
