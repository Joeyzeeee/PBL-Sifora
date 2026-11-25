<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\GeneratedDocument;
use App\Support\DocumentNumber;
use App\Support\PublicDocumentUrl;
use App\Support\SimplePdf;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PermitService
{
    /** Peminjaman mahasiswa gratis; penyewaan eksternal memerlukan pembayaran terverifikasi. */
    public function issueIfReady(Booking $booking): ?GeneratedDocument
    {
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

                if (! $this->officialConfigurationReady($booking)) {
                    throw new \RuntimeException('Penerbitan Surat Izin belum diaktifkan: konfigurasi dokumen resmi kampus belum lengkap.');
                }

                $identity = app(PermitDocumentIdentity::class);
                $kind = $identity->classify($booking);
                if ($kind === PermitDocumentIdentity::INVALID
                    || ($kind === PermitDocumentIdentity::SIMULATION && app()->environment('production')
                        && ! \App\Support\ProductionDemo::marked($booking))) {
                    throw new \RuntimeException('Identitas dokumen pengujian tidak konsisten atau tidak diizinkan.');
                }

                $existing = GeneratedDocument::where('booking_id', $booking->id)->first();
                if ($existing && \App\Support\ProductionDemo::marked($booking)
                    && ($existing->document_number !== $identity->numberFor($booking)
                        || $existing->document_type !== 'Dokumen Uji SIFORA - Simulasi')) {
                    throw new \RuntimeException('Identitas dokumen historis berbeda dari pengajuan demonstrasi.');
                }
                $expectedPath = "private/booking_documents/{$booking->id}/surat-izin.pdf";
                if ($existing && $existing->file_path !== $expectedPath) {
                    throw new \RuntimeException('Lokasi Surat Izin historis memerlukan pemeriksaan administratif.');
                }
                if ($existing && $kind === PermitDocumentIdentity::OPERATIONAL
                    && (str_starts_with($existing->document_number, PermitDocumentIdentity::TEST_NUMBER_PREFIX)
                        || $existing->document_type === 'Dokumen Uji SIFORA - Simulasi')) {
                    throw new \RuntimeException('Catatan dokumen operasional bercampur dengan identitas simulasi.');
                }
                if ($existing && $kind === PermitDocumentIdentity::OPERATIONAL
                    && Storage::disk('local')->exists($expectedPath)
                    && str_contains(Storage::disk('local')->get($expectedPath), PermitDocumentIdentity::PDF_MARKER)) {
                    throw new \RuntimeException('File simulasi tidak boleh dipulihkan sebagai Surat Izin operasional.');
                }
                if ($existing && Storage::disk('local')->exists($expectedPath)
                    && $existing->document_type === ($kind === PermitDocumentIdentity::SIMULATION
                        ? 'Dokumen Uji SIFORA - Simulasi' : 'Surat Izin Peminjaman Sarana')
                    && $identity->matchesStoredFile(
                        $kind,
                        $existing->document_number,
                        Storage::disk('local')->get($expectedPath),
                    )) {
                    $this->ensureDownloadRecord($booking, $existing, $expectedPath);

                    return $existing;
                }

                $booking->load(['user', 'guestApplicant', 'facility', 'approvals.approver', 'sessions']);
                $approvedVersion = $booking->applicant_type === 'organization'
                    ? $booking->approvals->where('document_version', $booking->document_version)->sortBy('step_order')
                    : $booking->approvals;
                $number = $kind === PermitDocumentIdentity::SIMULATION
                    ? $identity->numberFor($booking)
                    : ($existing?->document_number
                        ?? DocumentNumber::forBooking(config('sifora.documents.permit_number_format'), $booking));
                $verificationToken = Str::random(32);
                $lastApprover = $approvedVersion->last()?->approver;
                $issuedAt = $existing?->generated_at ?? now(config('app.timezone', 'Asia/Jakarta'));
                $pdf = SimplePdf::renderPermit(app(OfficialDocumentDataFactory::class)->permit(
                    $booking,
                    $number,
                    $issuedAt,
                    PublicDocumentUrl::verification($verificationToken),
                    $kind,
                ));

                $path = $expectedPath;
                if (! Storage::disk('local')->put($path, $pdf)) {
                    throw new \RuntimeException('PDF Surat Izin gagal disimpan.');
                }

                if ($existing) {
                    $existing->update([
                        'document_number' => $number,
                        'document_type' => $kind === PermitDocumentIdentity::SIMULATION
                            ? 'Dokumen Uji SIFORA - Simulasi' : 'Surat Izin Peminjaman Sarana',
                        'verification_token_hash' => hash('sha256', $verificationToken),
                    ]);
                    $document = $existing;
                } else {
                    $document = GeneratedDocument::create([
                        'booking_id' => $booking->id,
                        'document_number' => $number,
                        'document_type' => $kind === PermitDocumentIdentity::SIMULATION
                            ? 'Dokumen Uji SIFORA - Simulasi' : 'Surat Izin Peminjaman Sarana',
                        'file_path' => $path,
                        'verification_token_hash' => hash('sha256', $verificationToken),
                        'generated_by' => $lastApprover?->id,
                        'generated_at' => $issuedAt,
                    ]);
                }
                $this->ensureDownloadRecord($booking, $document, $path);

                return $document;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }

    public function officialConfigurationReady(Booking $booking): bool
    {
        if (app()->environment('production')
            && ((($booking->pricing_snapshot ?? [])['staging_demo'] ?? false) !== false
                || (($booking->pricing_snapshot ?? [])['environment_label'] ?? null) !== null)) {
            return false;
        }
        if (! app()->environment('production')) {
            return true;
        }
        if (\App\Support\ProductionDemo::enabled() || \App\Support\ProductionDemo::marked($booking)) {
            return \App\Support\ProductionDemo::enabled() && \App\Support\ProductionDemo::marked($booking)
                && config('services.midtrans.production') === false
                && PublicDocumentUrl::verification('configuration-check') !== null;
        }

        $required = [
            config('sifora.documents.public_base_url'),
            config('sifora.documents.signatory_title'),
            config('sifora.documents.signatory_name'),
            config('sifora.documents.signatory_nip'),
            PublicDocumentUrl::verification('configuration-check'),
        ];
        if ($booking->applicant_type === 'organization') {
            $required[] = config('sifora.documents.organization_application_recipient');
        }

        return config('sifora.documents.officially_approved') === true
            && collect($required)->every(fn ($value) => is_string($value) && trim($value) !== '');
    }

    /** Read-only counterpart of the issuance gate for public token verification. */
    public function verificationRequirementsMet(Booking $booking): bool
    {
        return $booking->status === 'approved'
            && $booking->approvals()->exists()
            && ($booking->applicant_type === 'organization'
                ? app(OrganizationApprovalService::class)->isComplete($booking)
                : ! $booking->approvals()->where('status', '!=', 'approved')->exists())
            && $this->paymentRuleSatisfied($booking)
            && $this->officialConfigurationReady($booking);
    }

    private function ensureDownloadRecord(Booking $booking, GeneratedDocument $generated, string $path): void
    {
        $document = BookingDocument::where('booking_id', $booking->id)
            ->where('document_type', 'surat_izin')->first();
        if ($document && $document->file_path !== $path) {
            throw new \RuntimeException('Catatan Surat Izin historis memerlukan pemeriksaan administratif.');
        }
        if (! $document) {
            BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => 'surat_izin',
                'original_name' => $generated->document_type === 'Dokumen Uji SIFORA - Simulasi'
                    ? 'Dokumen-Uji-SIFORA-'.$booking->booking_code.'.pdf'
                    : 'Surat-Izin-'.$booking->booking_code.'.pdf',
                'file_path' => $path,
                'uploaded_by' => $generated->generated_by,
            ]);
        } elseif ($generated->document_type === 'Dokumen Uji SIFORA - Simulasi'
            && ! str_starts_with($document->original_name, 'Dokumen-Uji-SIFORA-')) {
            $document->update(['original_name' => 'Dokumen-Uji-SIFORA-'.$booking->booking_code.'.pdf']);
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
                && $invoice->rate !== null
                && (app(StagingDemoMode::class)->isDemoBooking($booking)
                    === app(StagingDemoMode::class)->isSimulationRate($invoice->rate))
                && (int) $invoice->total === (int) $booking->price_amount
                && (int) $invoice->payment->amount === (int) $invoice->total
                && $invoice->payment->booking_id === $booking->id;
        }

        // Akun eksternal lama tetap harus mempunyai pelunasan backend.
        return $booking->applicant_type === 'external' && (float) $booking->price_amount > 0
            && DB::table('payments')->where('booking_id', $booking->id)->where('status', 'paid')->exists();
    }
}
