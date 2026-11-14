<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

final class GuestBookingWindows
{
    public static function minimumBookingDate(): string
    {
        return CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'))->startOfDay()->addDays(7)->toDateString();
    }

    /** @return list<array{start: CarbonImmutable, end: CarbonImmutable}> */
    public static function fromInput(array $data): array
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $first = CarbonImmutable::createFromFormat('!Y-m-d', $data['booking_date'], $timezone);
        $last = CarbonImmutable::createFromFormat('!Y-m-d', $data['end_date'] ?? $data['booking_date'], $timezone);
        if ($first->toDateString() < self::minimumBookingDate()) {
            throw ValidationException::withMessages([
                'booking_date' => 'Pengajuan eksternal harus dilakukan minimal H-7. Pilih tanggal '.self::minimumBookingDate().' atau sesudahnya.',
            ]);
        }
        $count = $first->diffInDays($last) + 1;
        if ($last->lessThan($first) || $count > 30) {
            throw ValidationException::withMessages(['end_date' => 'Rentang penggunaan harus 1 sampai 30 hari.']);
        }
        if ($data['end_time'] <= $data['start_time']) {
            throw ValidationException::withMessages(['end_time' => 'Jam selesai harus setelah jam mulai pada setiap tanggal.']);
        }

        $windows = [];
        for ($day = $first; $day->lessThanOrEqualTo($last); $day = $day->addDay()) {
            $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $day->toDateString().' '.$data['start_time'], $timezone);
            $end = CarbonImmutable::createFromFormat('Y-m-d H:i', $day->toDateString().' '.$data['end_time'], $timezone);
            if ($start->isPast()) {
                throw ValidationException::withMessages(['booking_date' => 'Tanggal atau jam penggunaan sudah berlalu.']);
            }
            $windows[] = compact('start', 'end');
        }
        return $windows;
    }
}
