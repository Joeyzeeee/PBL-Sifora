<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Support\StagingDemoMode;

/** Classifies a permit from persisted booking and invoice data, never request input. */
class PermitDocumentIdentity
{
    public const SIMULATION = 'simulation';
    public const OPERATIONAL = 'operational';
    public const INVALID = 'invalid';
    public const TEST_NUMBER_PREFIX = 'UJI-SIFORA/';
    public const PDF_MARKER = 'DOKUMEN UJI SIFORA - SIMULASI';

    public function classify(Booking $booking): string
    {
        $snapshot = $booking->pricing_snapshot ?? [];
        $hasDemoMarker = ($snapshot['staging_demo'] ?? false) !== false
            || ($snapshot['environment_label'] ?? null) !== null;
        $demo = app(StagingDemoMode::class)->isDemoBooking($booking);
        if ($hasDemoMarker && ! $demo) {
            return self::INVALID;
        }

        $invoices = $booking->invoices()->with('rate')->get();
        $paidInvoice = $invoices->firstWhere('status', 'paid');
        if ($booking->isGuestExternalRental() && $paidInvoice
            && (! $paidInvoice->rate || $paidInvoice->rate->status !== 'approved')) {
            return self::INVALID;
        }
        $hasSimulationRate = $invoices->contains(fn ($invoice) => $invoice->rate
            && app(StagingDemoMode::class)->isSimulationRate($invoice->rate));
        $paidSimulationRate = $paidInvoice?->rate
            && app(StagingDemoMode::class)->isSimulationRate($paidInvoice->rate);

        if ($demo) {
            return $booking->isGuestExternalRental() && $paidSimulationRate
                ? self::SIMULATION : self::INVALID;
        }

        if (\App\Support\ProductionDemo::marked($booking)) {
            return $hasSimulationRate ? self::INVALID : self::SIMULATION;
        }
        return $hasSimulationRate ? self::INVALID : self::OPERATIONAL;
    }

    public function numberFor(Booking $booking): string
    {
        return self::TEST_NUMBER_PREFIX.$booking->booking_code;
    }

    public function matchesStoredFile(string $kind, string $number, string $pdf): bool
    {
        if ($kind === self::SIMULATION) {
            if (str_starts_with($number, self::TEST_NUMBER_PREFIX.'DEMO-')) {
                return str_contains($pdf, iconv('UTF-8', 'Windows-1252', \App\Support\ProductionDemo::LABEL));
            }
            return str_starts_with($number, self::TEST_NUMBER_PREFIX)
                && str_contains($pdf, self::PDF_MARKER);
        }

        return $kind === self::OPERATIONAL
            && ! str_starts_with($number, self::TEST_NUMBER_PREFIX)
            && ! str_contains($pdf, 'BUKAN SURAT IZIN RESMI')
            && ! str_contains($pdf, self::PDF_MARKER);
    }
}
