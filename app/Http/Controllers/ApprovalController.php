<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;


class ApprovalController extends Controller
{
    /**
     * Memproses keputusan persetujuan (Approve, Revision, Reject).
     */
    public function process(Request $request, BookingApproval $approval)
    {
        $request->validate([
            'status' => 'required|in:approved,revision,rejected',
            'notes' => 'required_if:status,revision,rejected|string|nullable', // Catatan wajib jika revisi/tolak
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();
        $booking = $approval->booking;

        // 1. Validasi Urutan (Pastikan tahap ini adalah tahap yang sedang aktif/pending)
        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'Tahap ini sudah diproses atau tidak aktif.'], 403);
        }

        // 2. Otorisasi berdasarkan Role & Scope
        $roleName = $approval->role_name;
        
        // Cek spesifik untuk Dosen Pembina
        if ($roleName === 'advisor') {
            if (!$user->hasRole('advisor') || $booking->organization?->advisor_user_id !== $user->id) {
                return response()->json(['message' => 'Akses ditolak. Anda bukan dosen pembina organisasi ini.'], 403);
            }
        } 
        // Cek spesifik untuk Ketua Organisasi
        elseif ($roleName === 'organization_lead') {
            if (!$user->isOrganizationLead($booking->organization_id)) {
                return response()->json(['message' => 'Akses ditolak. Anda bukan ketua/PJ organisasi ini.'], 403);
            }
        }
        // Cek untuk BAU & Pimpinan
        elseif (in_array($roleName, ['bau', 'leadership'])) {
            if (!$user->hasRole($roleName)) {
                return response()->json(['message' => "Akses ditolak. Membutuhkan role {$roleName}."], 403);
            }
        } else {
            return response()->json(['message' => 'Role approval tidak dikenali.'], 403);
        }

        // 3. Proses Transaksi Database
        return DB::transaction(function () use ($request, $approval, $booking, $user) {
            $now = now();
            $status = $request->status;

            // Update status persetujuan
            $approval->update([
                'status' => $status,
                'notes' => $request->notes,
                'acted_by' => $user->id,
                'acted_at' => $now,
            ]);

            // Tentukan status booking selanjutnya
            $newBookingStatus = $booking->status;

            if ($status === 'rejected') {
                $newBookingStatus = 'rejected';
            } elseif ($status === 'revision') {
                $newBookingStatus = 'revision';
            } elseif ($status === 'approved') {
                // Cek apakah ini tahap terakhir
                $nextStep = BookingApproval::where('booking_id', $booking->id)
                    ->where('step_order', '>', $approval->step_order)
                    ->orderBy('step_order', 'asc')
                    ->first();

                if ($nextStep) {
                    // Maju ke tahap berikutnya
                    $nextStep->update([
                        'status' => 'pending',
                        'assigned_at' => $now,
                    ]);
                } else {
                    // Tahap terakhir, cek apakah berbayar
                    $newBookingStatus = $booking->is_paid ? 'awaiting_payment' : 'approved';
                }
            }

            // Update status booking jika ada perubahan
            if ($newBookingStatus !== $booking->status) {
                $oldStatus = $booking->status; // Simpan status lama jika ingin dicatat
                $booking->update(['status' => $newBookingStatus]);

                // Catat ke booking_status_histories
                DB::table('booking_status_histories')->insert([
                    'id' => (string) Str::uuid(),
                    'booking_id' => $booking->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newBookingStatus, // <-- Menggunakan kolom 'new_status' sesuai migrasi
                    'changed_by' => $user->id,
                    'note' => "Status diubah otomatis setelah approval tahap {$approval->step_name}.", // <-- Menggunakan 'note'
                    'created_at' => $now,
                ]);
            }

            // Catat ke activity_logs
            DB::table('activity_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => "booking_approval_{$status}",
                'subject_type' => get_class($booking), // atau 'Booking'
                'subject_id' => $booking->id,
                'description' => "Pengguna memproses tahap {$approval->step_name} dengan status {$status}.",
                'ip_address' => request()->ip(),
                'created_at' => $now,
            ]);

            return response()->json(['message' => 'Keputusan approval berhasil diproses.']);
        });
    }
}