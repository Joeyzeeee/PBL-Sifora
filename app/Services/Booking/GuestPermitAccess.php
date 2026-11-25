<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\GeneratedDocument;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\Storage;

class GuestPermitAccess
{
    public function documentFor(Booking $booking): ?BookingDocument
    {
        $identity = app(PermitDocumentIdentity::class);
        $kind = $identity->classify($booking);
        if (! $booking->isGuestExternalRental() || $booking->status !== 'approved'
            || $kind === PermitDocumentIdentity::INVALID
            || $booking->facility?->code !== config('sifora.graha_facility_code')
            || ! app(PermitService::class)->officialConfigurationReady($booking)) {
            return null;
        }

        $bau = $booking->approvals()->where('role_name', 'bau')->orderByDesc('step_order')->first();
        $leader = $booking->approvals()->where('role_name', 'leadership')->orderByDesc('step_order')->first();
        if ($bau?->status !== 'approved' || $leader?->status !== 'approved'
            || $leader->step_order <= $bau->step_order) {
            return null;
        }

        $invoice = $booking->invoices()->where('status', 'paid')
            ->whereHas('payment', fn ($query) => $query->where('status', 'paid'))
            ->with('payment')->first();
        if (! $invoice || $invoice->payment?->booking_id !== $booking->id
            || ! $invoice->rate
            || (app(StagingDemoMode::class)->isDemoBooking($booking)
                !== app(StagingDemoMode::class)->isSimulationRate($invoice->rate))
            || (int) $invoice->total <= 0
            || (int) $invoice->total !== (int) $invoice->payment->amount
            || (int) $invoice->total !== (int) $booking->price_amount) {
            return null;
        }

        $document = $booking->documents()->where('document_type', 'surat_izin')->first();
        $generated = $document ? GeneratedDocument::where('booking_id', $booking->id)
            ->where('document_type', $kind === PermitDocumentIdentity::SIMULATION
                ? 'Dokumen Uji SIFORA - Simulasi' : 'Surat Izin Peminjaman Sarana')
            ->where('file_path', $document->file_path)->whereNull('revoked_at')->first() : null;
        if (! $document || ! $generated
            || ! str_starts_with($document->file_path, "private/booking_documents/{$booking->id}/")
            || ! Storage::disk('local')->exists($document->file_path)
            || ! $identity->matchesStoredFile(
                $kind,
                $generated->document_number,
                Storage::disk('local')->get($document->file_path),
            )) {
            return null;
        }

        return $document;
    }
}
