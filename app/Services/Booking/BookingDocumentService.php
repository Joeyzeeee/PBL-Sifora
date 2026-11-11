<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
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

    /** Buat PDF permohonan eksternal sebelum alur approval dimulai. */
    public function storeApplicationForm(Booking $booking, ?User $uploader, ?string $path = null): BookingDocument
    {
        $booking->loadMissing(['facility', 'partnerOrganization', 'user.externalProfile', 'documents']);
        $guest = $booking->user_id === null ? $booking->guestApplicant : null;
        $pdf = SimplePdf::render('Formulir Permohonan Peminjaman', [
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
