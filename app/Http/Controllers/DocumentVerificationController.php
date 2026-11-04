<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GeneratedDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DocumentVerificationController extends Controller
{
    /**
     * Penerbitan dokumen digital (Surat Izin) setelah approval dan pembayaran selesai.
     */
    public function issueDocument(Booking $booking)
    {
        // 1. Validasi syarat: Booking harus approved / selesai
        if ($booking->status !== 'approved') {
            return response()->json(['message' => 'Booking belum disetujui sepenuhnya.'], 422);
        }

        // 2. Jika berbayar, pastikan payment status sudah 'paid'
        if ($booking->is_paid && $booking->payments()->where('status', 'paid')->exists() === false) {
            return response()->json(['message' => 'Pembayaran wajib diselesaikan terlebih dahulu.'], 422);
        }

        // Cek apakah dokumen sudah pernah diterbitkan
        if (GeneratedDocument::where('booking_id', $booking->id)->exists()) {
            return response()->json(['message' => 'Dokumen untuk booking ini sudah pernah diterbitkan.'], 409);
        }

        return DB::transaction(function () use ($booking) {
            // Generate token acak yang kuat
            $plainToken = Str::random(64);
            $tokenHash = hash('sha256', $plainToken);

            $documentNumber = 'SK/' . date('Y') . '/' . strtoupper(Str::random(65)); // atau format nomor surat kampus

            $document = GeneratedDocument::create([
                'booking_id' => $booking->id,
                'document_number' => $documentNumber,
                'document_type' => 'Surat Izin Peminjaman Sarana',
                'file_path' => 'documents/surat_izin_' . $booking->id . '.pdf', // Path penyimpanan file asli
                'verification_token_hash' => $tokenHash,
                'generated_by' => Auth::id(),
                'generated_at' => now(),
            ]);

            // Catat ke activity_logs
            DB::table('activity_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => Auth::id(),
                'action' => 'document_issued',
                'description' => "Dokumen izin {$documentNumber} diterbitkan untuk booking {$booking->booking_code}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Kembalikan response beserta plain token (hanya ditampilkan sekali saat generate atau dikirim ke sistem)
            return response()->json([
                'message' => 'Dokumen berhasil diterbitkan.',
                'document_number' => $documentNumber,
                'verification_token' => $plainToken, // Token asli untuk dicetak sebagai QR Code / URL verifikasi
            ], 201);
        });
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
            return response()->json([
                'status' => 'invalid',
                'message' => 'Dokumen tidak valid atau tidak ditemukan.'
            ], 404);
        }

        // Pastikan hanya menampilkan informasi minimum dan non-sensitif sesuai instruksi
        return response()->json([
            'status' => 'valid',
            'document_number' => $document->document_number,
            'document_type' => $document->document_type,
            'is_revoked' => !is_null($document->revoked_at),
            'valid_from' => $document->generated_at->toIso8601String(),
            'revoked_at' => $document->revoked_at?->toIso8601String(),
            'activity_info' => [
                'facility_name' => $document->booking->facility->name ?? 'Fasilitas Kampus',
                'start_time' => $document->booking->start_time ?? null,
                'end_time' => $document->booking->end_time ?? null,
            ]
        ], 200);
    }

    /**
     * Proteksi pengunduhan file asli dengan authorization.
     */
    public function downloadOriginal(Request $request, $id)
    {
        $document = GeneratedDocument::with('booking')->findOrFail($id);

        // Otorisasi: Hanya pemilik booking atau admin/BAU/pimpinan yang berwenang
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user || ($user->id !== $document->booking->user_id && !$user->hasAnyRole(['bau', 'leadership', 'admin']))) {
            return response()->json(['message' => 'Akses ditolak. Anda tidak berwenang mengunduh dokumen ini.'], 403);
        }

        // Catat aktivitas unduh jika diperlukan, lalu proses file download
        // return Storage::download($document->file_path);
        return response()->json(['message' => 'File asli siap diunduh dengan otorisasi valid.'], 200);
    }
}