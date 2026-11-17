<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GeneratedDocument;
use App\Services\Booking\PermitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentVerificationController extends Controller
{
    /**
     * Penerbitan dokumen digital (Surat Izin) setelah approval dan pembayaran selesai.
     */
    public function issueDocument(Booking $booking)
    {
        abort_unless(Auth::user()?->hasAnyRole(['bau', 'leadership']), 403);
        Gate::authorize('view', $booking);
        $document = app(PermitService::class)->issueIfReady($booking);

        return $document
            ? response()->json(['document_number' => $document->document_number], 200)
            : response()->json(['message' => 'Persetujuan atau pembayaran belum lengkap.'], 422);
    }

    /**
     * Halaman verifikasi publik (hanya menampilkan informasi minimum/non-sensitif).
     */
    public function verify(Request $request, $token)
    {
        // Hash token dari input publik untuk dicocokkan dengan database
        $tokenHash = hash('sha256', $token);

        $document = GeneratedDocument::with('booking.facility')->where('verification_token_hash', $tokenHash)->first();

        if (!$document) {
            if ($request->query('view') === 'html') {
                return response()->view('public.verification-result', ['status' => 'invalid'], 404);
            }
            return response()->json([
                'status' => 'invalid',
                'message' => 'Dokumen tidak valid atau tidak ditemukan.'
            ], 404);
        }
        if ($document->booking->applicant_type === 'organization'
            && ($document->booking->status !== 'approved'
                || ! app(\App\Services\Booking\OrganizationApprovalService::class)->isComplete($document->booking))) {
            if ($request->query('view') === 'html') {
                return response()->view('public.verification-result', ['status' => 'invalid'], 409);
            }
            return response()->json(['status' => 'invalid', 'message' => 'Persetujuan organisasi versi aktif belum lengkap.'], 409);
        }

        $payload = [
            'status' => 'valid',
            'document_number' => $document->document_number,
            'document_type' => $document->document_type,
            'is_revoked' => !is_null($document->revoked_at),
            'valid_from' => $document->generated_at->toIso8601String(),
            'revoked_at' => $document->revoked_at?->toIso8601String(),
            'activity_info' => [
                'facility_name' => $document->booking->facility->name ?? 'Fasilitas Kampus',
                'start_time' => $document->booking->start_at?->toIso8601String(),
                'end_time' => $document->booking->end_at?->toIso8601String(),
            ]
        ];

        // Pastikan mengembalikan JSON untuk kompatibilitas API & test, atau HTML jika diminta via query
        return $request->query('view') === 'html'
            ? response()->view('public.verification-result', $payload, 200)
            : response()->json($payload, 200);
    }

    /**
     * Proteksi pengunduhan file asli dengan authorization.
     */
    public function downloadOriginal(Request $request, $id)
    {
        $document = GeneratedDocument::with('booking')->findOrFail($id);

        Gate::authorize('downloadPermit', $document->booking);
        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File Surat Izin tidak ditemukan.');
        }

        return response()->download(Storage::disk('local')->path($document->file_path),
            'Surat-Izin-'.$document->booking->booking_code.'.pdf');
    }
}
