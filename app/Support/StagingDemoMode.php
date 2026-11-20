<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\FacilityDailyRate;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Isolasi katalog bersifat fail-closed hanya di staging ketika demo diminta.
     * Production tidak berubah walaupun flag demo tersetel keliru.
     */
    public function shouldHideGrahaFromVisitor(Request $request): bool
    {
        if (! app()->environment('staging') || ! $this->requested()) {
            return false;
        }

        if ($this->authorized($request)) {
            return false;
        }

        $user = $request->user();

        return ! $user?->hasAnyRole(['student', 'advisor', 'bau', 'leadership']);
    }

    public function constrainVisitorFacilities(Builder $query, Request $request): Builder
    {
        if ($this->shouldHideGrahaFromVisitor($request)) {
            $table = $query->getModel()->getTable();
            $grahaCode = strtoupper((string) (config('sifora.graha_facility_code') ?: 'GRH-01'));
            $query->whereRaw("UPPER({$table}.code) <> ?", [$grahaCode]);
        }

        return $query;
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
