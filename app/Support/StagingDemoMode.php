<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\FacilityDailyRate;
use Illuminate\Http\Request;
use RuntimeException;

class StagingDemoMode
{
    public const LABEL = 'SIMULASI / STAGING — BUKAN DOKUMEN ATAU TARIF RESMI POLINEMA';

    public function requested(): bool
    {
        return (bool) config('sifora.staging_demo.enabled', false);
    }

    public function enabled(): bool
    {
        try {
            $this->assertSafe();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function assertSafe(): void
    {
        if (! $this->requested()) {
            throw new RuntimeException('Mode demo staging tidak diaktifkan.');
        }
        if (! app()->environment('staging')) {
            throw new RuntimeException('Mode demo hanya boleh aktif pada APP_ENV=staging.');
        }
        if ((bool) config('services.midtrans.production', false)) {
            throw new RuntimeException('Mode demo staging tidak boleh menggunakan Midtrans Production.');
        }

        $serverKey = (string) config('services.midtrans.server_key');
        $signatureSecret = (string) (config('services.midtrans.signature_secret_key') ?: $serverKey);
        if (! str_starts_with($serverKey, 'SB-Mid-server-') || ! str_starts_with($signatureSecret, 'SB-Mid-')) {
            throw new RuntimeException('Mode demo staging memerlukan kredensial Midtrans Sandbox.');
        }
    }

    public function grant(Request $request): void
    {
        $this->assertSafe();
        $minutes = max(5, min(240, (int) config('sifora.staging_demo.access_minutes', 60)));
        $request->session()->put('sifora_staging_demo_until', now()->addMinutes($minutes)->getTimestamp());
    }

    public function authorized(Request $request): bool
    {
        return $this->enabled()
            && (int) $request->session()->get('sifora_staging_demo_until', 0) > now()->getTimestamp();
    }

    public function isDemoBooking(Booking $booking): bool
    {
        return ($booking->pricing_snapshot['staging_demo'] ?? false) === true
            && ($booking->pricing_snapshot['environment_label'] ?? null) === self::LABEL;
    }

    public function isSimulationRate(FacilityDailyRate $rate): bool
    {
        return str_contains((string) $rate->note, self::LABEL);
    }
}
