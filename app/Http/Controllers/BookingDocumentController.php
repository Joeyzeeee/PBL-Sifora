<?php

namespace App\Http\Controllers;

use App\Models\BookingDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BookingDocumentController
{
    public function download(Request $request, BookingDocument $document)
    {
        $booking = $document->booking;

        // Otorisasi: kalau user tidak berhak, Gate otomatis melempar 403 Forbidden!
        Gate::authorize('downloadDocument', $booking);
        if ($document->document_type === 'surat_izin') {
            Gate::authorize('downloadPermit', $booking);
        }

        $filePath = $document->file_path;

        if (! Storage::disk('local')->exists($filePath)) {
            abort(404, 'File dokumen tidak ditemukan di server.');
        }

        $fullPath = Storage::disk('local')->path($filePath);

        if ($request->boolean('preview')) {
            return response()->file(
                $fullPath,
                [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="'.$document->original_name.'"',
                ]
            );
        }

        return response()->download(
            $fullPath,
            $document->original_name
        );
    }
}
