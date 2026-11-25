<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\BookingApproval;
use App\Models\User;
use App\Support\SimplePdf;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookingDocumentService
{
    /**
     * Ekstensi dan MIME types yang diizinkan untuk dokumen pengajuan.
     */
    public const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
    public const MAX_FILE_SIZE_KB = 5120; // 5 MB

    /**
     * Validasi dan simpan file dokumen pengajuan ke storage privat.
     */
    public function storeDocument(
        Booking $booking,
        UploadedFile $file,
        string $documentType,
        ?User $uploader
    ): BookingDocument {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'document' => 'Format file tidak didukung. Format yang diizinkan: '.implode(', ', self::ALLOWED_EXTENSIONS),
            ]);
        }

        if ($file->getSize() > (self::MAX_FILE_SIZE_KB * 1024)) {
            throw ValidationException::withMessages([
                'document' => 'Ukuran file melebihi batas maksimal 5 MB.',
            ]);
        }

        // Simpan ke storage privat (disk local, bukan public disk)
        $folder = "private/booking_documents/{$booking->id}";
        $path = $file->store($folder, 'local');

        try {
            return BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => $documentType,
                'original_name' => $file->getClientOriginalName(),
                'file_path' => $path,
                'uploaded_by' => $uploader?->id,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    /**
     * Sinkronkan dokumen digital mahasiswa otomatis (Surat Permohonan, Surat Pernyataan, dan Lampiran Jadwal jika multi-sesi).
     * @return list<BookingDocument>
     */
    public function syncStudentApplicationDocuments(Booking $booking, ?User $actor = null): array
    {
        $snapshot = $booking->organization_snapshot ?? [];
        if (! isset($snapshot['facility_name'])) {
            $snapshot['facility_name'] = $booking->facility?->name;
        }
        $version = $booking->document_version ?: 1;
        if (! isset($snapshot['document_content_hashes'][(string) $version])) {
            $snapshot['student_phone'] ??= $booking->user?->phone;
            $snapshot['student_email'] ??= $booking->user?->email;
        }
        if (! isset($snapshot['document_policy'])) {
            $snapshot['document_policy'] = [
                'application_number_format' => config('sifora.documents.application_number_format'),
                'statement_number_format' => config('sifora.documents.statement_number_format'),
                'organization_application_recipient' => config('sifora.documents.organization_application_recipient'),
            ];
            $booking->update(['organization_snapshot' => $snapshot]);
        }
        $booking->loadMissing(['facility', 'organization.advisor', 'user', 'sessions', 'approvals.approver']);
        $snapshot = $booking->organization_snapshot ?? [];
        $hashes = $snapshot['document_content_hashes'] ?? [];
        $currentHash = $this->contentHash($booking);
        if (isset($hashes[(string) $version]) && ! hash_equals($hashes[(string) $version], $currentHash)) {
            abort(409, 'Versi dokumen sudah terkunci; perubahan isi memerlukan revisi resmi.');
        }
        $hashes[(string) $version] = $currentHash;
        $snapshot['document_content_hashes'] = $hashes;
        $contentSnapshots = $snapshot['document_content_snapshots'] ?? [];
        $contentSnapshots[(string) $version] = $this->contentData($booking);
        $snapshot['document_content_snapshots'] = $contentSnapshots;
        $booking->update(['organization_snapshot' => $snapshot]);
        $factory = app(OfficialDocumentDataFactory::class);
        $folder = "private/booking_documents/{$booking->id}";
        $createdDocs = [];

        // 1. Surat Permohonan Peminjaman Fasilitas
        $permData = $factory->applicationForm($booking);
        $permPdf = SimplePdf::renderApplicationForm($permData);
        $permPath = "{$folder}/surat-permohonan-v{$version}.pdf";
        if (! Storage::disk('local')->exists($permPath)) {
            Storage::disk('local')->put($permPath, $permPdf);
        }

        $permDoc = BookingDocument::updateOrCreate(
            [
                'booking_id' => $booking->id,
                'document_type' => 'surat_permohonan',
                'original_name' => "Surat-Permohonan-{$booking->booking_code}-v{$version}.pdf",
            ],
            [
                'file_path' => $permPath,
                'uploaded_by' => $actor?->id ?? $booking->user_id,
            ]
        );
        $createdDocs[] = $permDoc;

        // 2. Surat Pernyataan Tanggung Jawab
        $respData = $factory->responsibilityStatement($booking);
        $respPdf = SimplePdf::renderResponsibilityStatement($respData);
        $respPath = "{$folder}/surat-pernyataan-v{$version}.pdf";
        if (! Storage::disk('local')->exists($respPath)) {
            Storage::disk('local')->put($respPath, $respPdf);
        }

        $respDoc = BookingDocument::updateOrCreate(
            [
                'booking_id' => $booking->id,
                'document_type' => 'surat_pernyataan',
                'original_name' => "Surat-Pernyataan-{$booking->booking_code}-v{$version}.pdf",
            ],
            [
                'file_path' => $respPath,
                'uploaded_by' => $actor?->id ?? $booking->user_id,
            ]
        );
        $createdDocs[] = $respDoc;

        // 3. Lampiran Jadwal (hanya dibuat jika lebih dari 1 sesi / multi-tanggal)
        if ($booking->sessions->count() > 1) {
            $schedData = $factory->scheduleAttachment($booking);
            $schedPdf = SimplePdf::renderScheduleAttachment($schedData);
            $schedPath = "{$folder}/lampiran-jadwal-v{$version}.pdf";
            if (! Storage::disk('local')->exists($schedPath)) {
                Storage::disk('local')->put($schedPath, $schedPdf);
            }

            $schedDoc = BookingDocument::updateOrCreate(
                [
                    'booking_id' => $booking->id,
                    'document_type' => 'lampiran_jadwal',
                    'original_name' => "Lampiran-Jadwal-{$booking->booking_code}-v{$version}.pdf",
                ],
                [
                    'file_path' => $schedPath,
                    'uploaded_by' => $actor?->id ?? $booking->user_id,
                ]
            );
            $createdDocs[] = $schedDoc;
        }

        return $createdDocs;
    }

    public function assertVersionContentUnchanged(Booking $booking): void
    {
        $expected = $booking->organization_snapshot['document_content_hashes'][(string) ($booking->document_version ?: 1)] ?? null;
        if ($expected && ! hash_equals($expected, $this->contentHash($booking))) {
            abort(409, 'Isi pengajuan berubah tanpa versi dokumen baru. Minta revisi resmi sebelum persetujuan dilanjutkan.');
        }
    }

    private function contentHash(Booking $booking): string
    {
        return hash('sha256', json_encode($this->contentData($booking),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private function contentData(Booking $booking): array
    {
        $booking->loadMissing('sessions');
        $snapshot = $booking->organization_snapshot ?? [];
        return [
            'applicant_type' => $booking->applicant_type,
            'student_name' => $snapshot['student_name'] ?? null,
            'nim' => $snapshot['nim'] ?? null,
            'student_phone' => $snapshot['student_phone'] ?? null,
            'student_email' => $snapshot['student_email'] ?? null,
            'organization_id' => $booking->organization_id,
            'organization_name' => $snapshot['name'] ?? null,
            'committee_role' => $snapshot['committee_role'] ?? null,
            'facility_id' => $booking->facility_id,
            'facility_name' => $snapshot['facility_name'] ?? null,
            'event_name' => $booking->event_name,
            'event_description' => $booking->event_description,
            'purpose' => $booking->purpose,
            'participant_count' => $booking->participant_count,
            'submitted_at' => $booking->submitted_at?->toIso8601String(),
            'has_external_partner' => (bool) $booking->has_external_partner,
            'is_commercial' => (bool) $booking->is_commercial,
            'sessions' => $booking->sessions->sortBy('session_number')->map(fn ($session) => [
                $session->start_at?->toIso8601String(), $session->end_at?->toIso8601String(), $session->status,
            ])->values()->all(),
        ];
    }

    /** Simpan snapshot baru sesudah keputusan tanpa menimpa PDF yang pernah ditinjau. */
    public function refreshApplicationDocuments(Booking $booking, BookingApproval $decision): void
    {
        $this->assertVersionContentUnchanged($booking);
        if ($decision->booking_id !== $booking->id
            || (int) $decision->document_version !== (int) $booking->document_version
            || ! in_array($decision->status, ['approved', 'rejected', 'revision'], true)) {
            throw new \InvalidArgumentException('Keputusan tidak cocok dengan versi aktif pengajuan.');
        }
        $booking->loadMissing(['facility', 'organization.advisor', 'user', 'sessions', 'approvals.approver']);
        $version = $booking->document_version ?: 1;
        $folder = "private/booking_documents/{$booking->id}";
        $factory = app(OfficialDocumentDataFactory::class);
        $name = "Surat-Permohonan-{$booking->booking_code}-v{$version}-t{$decision->step_order}.pdf";
        if (BookingDocument::where('booking_id', $booking->id)->where('document_type', 'surat_permohonan')
            ->where('original_name', $name)->exists()) {
            return;
        }
        $permData = $factory->applicationForm($booking);
        $permPdf = SimplePdf::renderApplicationForm($permData);
        $permPath = "{$folder}/surat-permohonan-v{$version}-t{$decision->step_order}.pdf";
        if (! Storage::disk('local')->put($permPath, $permPdf)) {
            throw new \RuntimeException('Snapshot surat permohonan gagal disimpan.');
        }
        try {
            BookingDocument::create([
                'booking_id' => $booking->id,
                'document_type' => 'surat_permohonan',
                'original_name' => $name,
                'file_path' => $permPath,
                'uploaded_by' => $booking->user_id,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($permPath);
            throw $exception;
        }
    }

    /** Buat PDF permohonan eksternal sebelum alur approval dimulai. */
    public function storeApplicationForm(Booking $booking, ?User $uploader, ?string $path = null): BookingDocument
    {
        $booking->loadMissing(['facility', 'partnerOrganization', 'user.externalProfile', 'documents']);
        $guest = $booking->user_id === null ? $booking->guestApplicant : null;
        $demoLines = \App\Support\ProductionDemo::marked($booking)
            ? [\App\Support\ProductionDemo::TRANSACTION_LABEL, \App\Support\ProductionDemo::LABEL, '']
            : [];
        $pdf = SimplePdf::render('Formulir Permohonan Peminjaman', [
            ...$demoLines,
            'Status: Menunggu Verifikasi - bukan Surat Izin.',
            'Nomor: '.$booking->booking_code,
            'Diajukan: '.$booking->submitted_at?->format('d-m-Y H:i').' WIB',
            '',
            'PEMOHON',
            'Nama: '.($guest?->name ?? $booking->user?->name),
            'Institusi: '.($guest?->institution_name ?? $booking->user?->externalProfile?->institution_name ?: '-'),
            'Email: '.($guest?->email ?? $booking->user?->email ?: '-'),
            'Telepon: '.($guest?->phone ?? $booking->user?->phone ?: '-'),
            'Identitas: '.($guest ? $guest->identity_type.' / '.$guest->identity_number : '-'),
            'Organisasi pendamping: '.($booking->partnerOrganization?->name ?: 'Tidak ada'),
            '',
            'RENCANA KEGIATAN',
            'Fasilitas: '.$booking->facility?->name,
            'Kegiatan: '.$booking->event_name,
            'Deskripsi: '.($booking->event_description ?: '-'),
            'Tujuan: '.$booking->purpose,
            'Peserta: '.($booking->participant_count ?: '-'),
            'Mulai: '.$booking->start_at?->format('d-m-Y H:i').' WIB',
            'Selesai: '.$booking->end_at?->format('d-m-Y H:i').' WIB',
            '',
            ...($booking->documents->isNotEmpty()
                ? ['LAMPIRAN', ...$booking->documents->map(fn (BookingDocument $document) => '- '.$document->original_name)->all()]
                : []),
            '',
            'Dokumen ini dihasilkan secara otomatis oleh SIFORA.',
            'Surat Izin diterbitkan terpisah setelah persetujuan dan pembayaran jika berlaku.',
        ]);

        $path ??= "private/booking_documents/{$booking->id}/permohonan-{$booking->booking_code}.pdf";
        if (! Storage::disk('local')->put($path, $pdf)) {
            throw new \RuntimeException('PDF permohonan gagal disimpan.');
        }

        return BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => 'application_form',
            'original_name' => "Permohonan-{$booking->booking_code}.pdf",
            'file_path' => $path,
            'uploaded_by' => $uploader?->id,
        ]);
    }

    /**
     * Hapus dokumen dari storage fisik dan database.
     */
    public function deleteDocument(BookingDocument $document): bool
    {
        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        return (bool) $document->delete();
    }
}
