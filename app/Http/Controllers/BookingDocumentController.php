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

        $filePath = $document->file_path;

        if (! Storage::disk('local')->exists($filePath)) {
            abort(404, 'File dokumen tidak ditemukan di server.');
        }

        return response()->download(
            Storage::disk('local')->path($filePath),
            $document->original_name
        );
    }
}