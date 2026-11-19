<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\GeneratedDocument;
use Illuminate\Support\Facades\Storage;

class GuestPermitAccess
{
    public function documentFor(Booking $booking): ?BookingDocument
    {
        if (! $booking->isGuestExternalRental() || $booking->status !== 'approved'
            || $booking->facility?->code !== config('sifora.graha_facility_code')) {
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
            || (int) $invoice->total <= 0
            || (int) $invoice->total !== (int) $invoice->payment->amount
            || (int) $invoice->total !== (int) $booking->price_amount) {
            return null;
        }

        $document = $booking->documents()->where('document_type', 'surat_izin')->first();
        $generated = $document ? GeneratedDocument::where('booking_id', $booking->id)
            ->where('document_type', 'Surat Izin Peminjaman Sarana')
            ->where('file_path', $document->file_path)->whereNull('revoked_at')->first() : null;
        if (! $document || ! $generated
            || ! str_starts_with($document->file_path, "private/booking_documents/{$booking->id}/")
            || ! Storage::disk('local')->exists($document->file_path)) {
            return null;
        }

        return $document;
    }
}
