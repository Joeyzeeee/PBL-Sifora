<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\User;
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
        User $uploader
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

        return BookingDocument::create([
            'booking_id' => $booking->id,
            'document_type' => $documentType,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'uploaded_by' => $uploader->id,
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
