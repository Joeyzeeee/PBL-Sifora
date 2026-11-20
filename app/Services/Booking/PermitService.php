<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\GeneratedDocument;
use App\Support\DocumentNumber;
use App\Support\PublicDocumentUrl;
use App\Support\SimplePdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PermitService
{
    /** Peminjaman mahasiswa gratis; penyewaan eksternal memerlukan pembayaran terverifikasi. */
    public function issueIfReady(Booking $booking): ?GeneratedDocument
    {
        if (app()->environment('production') && $booking->applicant_type === 'organization') {
            $required = [
                config('sifora.documents.officially_approved'),
                config('sifora.documents.public_base_url'),
                config('sifora.documents.signatory_name'),
                config('sifora.documents.signatory_nip'),
                config('sifora.documents.organization_application_recipient'),
                PublicDocumentUrl::verification('configuration-check'),
            ];
            if (in_array(false, $required, true) || in_array(null, $required, true)
                || in_array('', $required, true)) {
                throw new \RuntimeException('Penerbitan Surat Izin belum diaktifkan: konfigurasi dokumen resmi kampus belum lengkap.');
            }
        }
        $path = null;
        try {
            return DB::transaction(function () use ($booking, &$path): ?GeneratedDocument {
                $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($booking->applicant_type === 'organization'
                    && ! app(OrganizationApprovalService::class)->isComplete($booking)) {
                    return null;
                }
                $guestApprovalsComplete = $booking->applicant_type === 'organization'
                    ? app(OrganizationApprovalService::class)->isComplete($booking)
                    : ($booking->applicant_type === 'external' && $booking->user_id === null
                    ? $booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->value('status') === 'approved'
                        && $booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->value('status') === 'approved'
                    : ! $booking->approvals()->where('status', '!=', 'approved')->exists());
                if ($booking->status !== 'approved'
                    || ! $booking->approvals()->exists()
                    || ! $guestApprovalsComplete
                    || ! $this->paymentRuleSatisfied($booking)) {
                    return null;
                }

                $existing = GeneratedDocument::where('booking_id', $booking->id)->first();
                if ($existing) {
                    return $existing;
                }

                $booking->load(['user', 'guestApplicant', 'facility', 'approvals.approver', 'sessions']);
                $approvedVersion = $booking->applicant_type === 'organization'
                    ? $booking->approvals->where('document_version', $booking->document_version)->sortBy('step_order')
                    : $booking->approvals;
                $number = DocumentNumber::forBooking(config('sifora.documents.permit_number_format'), $booking);
                $verificationToken = Str::random(32);
                $lastApprover = $approvedVersion->last()?->approver;
                $issuedAt = now(config('app.timezone', 'Asia/Jakarta'));
                $pdf = SimplePdf::renderPermit(app(OfficialDocumentDataFactory::class)->permit(
                    $booking,
                    $number,
                    $issuedAt,
                    PublicDocumentUrl::verification($verificationToken),
                ));

                $path = "private/booking_documents/{$booking->id}/surat-izin.pdf";
                if (! Storage::disk('local')->put($path, $pdf)) {
                    throw new \RuntimeException('PDF Surat Izin gagal disimpan.');
                }

                $document = GeneratedDocument::create([
                    'booking_id' => $booking->id,
                    'document_number' => $number,
                    'document_type' => 'Surat Izin Peminjaman Sarana',
                    'file_path' => $path,
                    'verification_token_hash' => hash('sha256', $verificationToken),
                    'generated_by' => $lastApprover?->id,
                    'generated_at' => $issuedAt,
                ]);

                BookingDocument::create([
                    'booking_id' => $booking->id,
                    'document_type' => 'surat_izin',
                    'original_name' => 'Surat-Izin-'.$booking->booking_code.'.pdf',
                    'file_path' => $path,
                    'uploaded_by' => $lastApprover?->id,
                ]);

                return $document;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    private function paymentRuleSatisfied(Booking $booking): bool
    {
        if ($booking->isInternalStudent()) {
            return true;
        }
        if ($booking->isGuestExternalRental()) {
            if ($booking->facility?->code !== config('sifora.graha_facility_code')) {
                return false;
            }
            $invoice = $booking->invoices()->where('status', 'paid')
                ->whereHas('payment', fn ($query) => $query->where('status', 'paid'))
                ->with('payment')->first();

            return $invoice !== null && (float) $invoice->total > 0
                && (int) $invoice->total === (int) $booking->price_amount
                && (int) $invoice->payment->amount === (int) $invoice->total
                && $invoice->payment->booking_id === $booking->id;
        }

        // Akun eksternal lama tetap harus mempunyai pelunasan backend.
        return $booking->applicant_type === 'external' && (float) $booking->price_amount > 0
            && DB::table('payments')->where('booking_id', $booking->id)->where('status', 'paid')->exists();
    }
}
