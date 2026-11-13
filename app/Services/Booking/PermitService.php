<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\GeneratedDocument;
use App\Support\SimplePdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PermitService
{
    /** Terbitkan PDF izin hanya setelah keputusan akhir dan pembayaran, bila ada. */
    public function issueIfReady(Booking $booking): ?GeneratedDocument
    {
        $path = null;
        try {
            return DB::transaction(function () use ($booking, &$path): ?GeneratedDocument {
                $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                $guestApprovalsComplete = $booking->applicant_type === 'external' && $booking->user_id === null
                    ? $booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->value('status') === 'approved'
                        && $booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->value('status') === 'approved'
                    : ! $booking->approvals()->where('status', '!=', 'approved')->exists();
                if ($booking->status !== 'approved'
                    || ! $booking->approvals()->exists()
                    || ! $guestApprovalsComplete
                    || ((float) $booking->price_amount > 0 && ! DB::table('payments')
                        ->where('booking_id', $booking->id)->where('status', 'paid')->exists())) {
                    return null;
                }

                $existing = GeneratedDocument::where('booking_id', $booking->id)->first();
                if ($existing) {
                    return $existing;
                }

                $booking->load(['user', 'guestApplicant', 'facility', 'approvals.approver']);
                $number = 'SIP/SIFORA/'.now()->year.'/'.$booking->booking_code;
                $verificationToken = Str::random(32);
                $lastApprover = $booking->approvals->last()?->approver;
                $pdf = SimplePdf::render('Surat Izin Peminjaman Fasilitas', [
                    'Nomor: '.$number,
                    'Diterbitkan: '.now()->format('d-m-Y H:i').' WIB',
                    '',
                    'Dengan ini SIFORA mencatat persetujuan peminjaman fasilitas:',
                    'Pemohon: '.($booking->guestApplicant?->name ?? $booking->user?->name),
                    'Fasilitas: '.$booking->facility?->name,
                    'Kegiatan: '.$booking->event_name,
                    'Tujuan: '.($booking->purpose ?: '-'),
                    'Mulai: '.$booking->start_at?->format('d-m-Y H:i').' WIB',
                    'Selesai: '.$booking->end_at?->format('d-m-Y H:i').' WIB',
                    '',
                    'Seluruh tahapan persetujuan telah selesai.',
                    'Persetujuan akhir: '.($lastApprover?->name ?: 'Pimpinan Kampus'),
                    'Pemakaian fasilitas mengikuti aturan kampus yang berlaku.',
                    'Dokumen digital dibuat otomatis oleh SIFORA.',
                    'Verifikasi dokumen:',
                    route('document.verify', $verificationToken),
                ]);

                $path = "private/booking_documents/{$booking->id}/surat-izin.pdf";
                if (! Storage::disk('local')->put($path, $pdf)) {
                    throw new \RuntimeException('PDF Surat Izin gagal disimpan.');
                }

                $document = GeneratedDocument::create([
                    'booking_id' => $booking->id,
                    'document_number' => $number,
                    'document_type' => 'Surat Izin Peminjaman Sarana',
                    'file_path' => $path,
                    'verification_token_hash' => hash('sha256', $verificationToken),
                    'generated_by' => $lastApprover?->id,
                    'generated_at' => now(),
                ]);

                BookingDocument::create([
                    'booking_id' => $booking->id,
                    'document_type' => 'surat_izin',
                    'original_name' => 'Surat-Izin-'.$booking->booking_code.'.pdf',
                    'file_path' => $path,
                    'uploaded_by' => $lastApprover?->id,
                ]);

                return $document;
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
    }
}
