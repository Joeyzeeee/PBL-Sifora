<?php

namespace App\Http\Controllers;

use App\Models\BookingDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingDocumentController
{
    /**
     * Unduh dokumen pengajuan dengan otorisasi ketat.
     */
    public function download(Request $request, BookingDocument $document): StreamedResponse
    {
        $booking = $document->booking;

        // Otorisasi: hanya pemohon atau approver terkait yang diizinkan mengunduh dokumen
        Gate::authorize('downloadDocument', $booking);

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen tidak ditemukan di server.');
        }

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }
}
