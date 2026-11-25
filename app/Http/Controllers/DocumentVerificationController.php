<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GeneratedDocument;
use App\Services\Booking\GuestPermitAccess;
use App\Services\Booking\PermitDocumentIdentity;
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
        $booking = $document->booking;
        $kind = app(PermitDocumentIdentity::class)->classify($booking);
        $expectedType = $kind === PermitDocumentIdentity::SIMULATION
            ? 'Dokumen Uji SIFORA - Simulasi' : 'Surat Izin Peminjaman Sarana';
        if ($kind === PermitDocumentIdentity::INVALID
            || $document->document_type !== $expectedType
            || ($kind === PermitDocumentIdentity::SIMULATION
                && $document->document_number !== app(PermitDocumentIdentity::class)->numberFor($booking))
            || ($kind === PermitDocumentIdentity::OPERATIONAL
                && str_starts_with($document->document_number, PermitDocumentIdentity::TEST_NUMBER_PREFIX))) {
            if ($request->query('view') === 'html') {
                return response()->view('public.verification-result', ['status' => 'invalid'], 409);
            }
            return response()->json(['status' => 'invalid', 'message' => 'Dokumen belum dapat diverifikasi.'], 409);
        }
        if ($document->revoked_at !== null) {
            $payload = ['status' => 'revoked', 'is_simulation' => $kind === PermitDocumentIdentity::SIMULATION,
                'demo_label' => \App\Support\ProductionDemo::marked($booking) ? \App\Support\ProductionDemo::LABEL : null];
            return $request->query('view') === 'html'
                ? response()->view('public.verification-result', $payload, 200)
                : response()->json($payload, 200);
        }
        if (! app(PermitService::class)->verificationRequirementsMet($booking)
            || ($booking->isGuestExternalRental()
                && ! app(GuestPermitAccess::class)->documentFor($booking))) {
            if ($request->query('view') === 'html') {
                return response()->view('public.verification-result', ['status' => 'invalid'], 409);
            }
            return response()->json(['status' => 'invalid', 'message' => 'Persetujuan atau pembayaran belum lengkap.'], 409);
        }

        $payload = [
            'status' => $kind === PermitDocumentIdentity::SIMULATION ? 'simulation' : 'valid',
            'is_simulation' => $kind === PermitDocumentIdentity::SIMULATION,
            'demo_label' => \App\Support\ProductionDemo::marked($booking) ? \App\Support\ProductionDemo::LABEL : null,
            'message' => $kind === PermitDocumentIdentity::SIMULATION
                ? 'Catatan pengujian terverifikasi. Bukan Surat Izin resmi.'
                : 'Dokumen operasional terverifikasi.',
            'document_number' => $document->document_number,
            'document_type' => $document->document_type,
            'is_revoked' => false,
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

        $kind = app(PermitDocumentIdentity::class)->classify($document->booking);
        abort_if($kind === PermitDocumentIdentity::INVALID, 404);
        abort_unless(app(PermitDocumentIdentity::class)->matchesStoredFile(
            $kind, $document->document_number, Storage::disk('local')->get($document->file_path),
        ), 404);
        if ($document->booking->isGuestExternalRental()) {
            abort_unless(app(GuestPermitAccess::class)->documentFor($document->booking), 404);
        }

        return response()->download(Storage::disk('local')->path($document->file_path),
            ($kind === PermitDocumentIdentity::SIMULATION ? 'Dokumen-Uji-SIFORA-' : 'Surat-Izin-')
                .$document->booking->booking_code.'.pdf');
    }
}
