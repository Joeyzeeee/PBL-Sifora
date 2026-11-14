<?php

namespace App\Support;

class MidtransEnvironment
{
    public static function assertServerKeyMatchesEnvironment(string $serverKey): void
    {
        $production = (bool) config('services.midtrans.production', false);
        if (! $production && str_starts_with($serverKey, 'Mid-server-')) {
            throw new \RuntimeException('Production Server Key tidak boleh dipakai untuk Midtrans Sandbox. Atur MIDTRANS_SERVER_KEY dari dashboard Sandbox.');
        }
        if ($production && str_starts_with($serverKey, 'SB-Mid-server-')) {
            throw new \RuntimeException('Sandbox Server Key tidak boleh dipakai untuk Midtrans Production.');
        }
    }
}
