<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingDisposition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DispositionController extends Controller
{
    /**
     * Memastikan hanya BAU yang dapat mengakses controller ini.
     */
    public function __construct()
    {
        // $this->middleware(['auth', 'role:bau']);
    }

    /**
     * Membuat disposisi ke unit terkait (misal: Keamanan, Kebersihan, Teknisi).
     */
    public function store(Request $request, Booking $booking)
    {
        $this->authorizeRole();

        $validated = $request->validate([
            'assigned_unit' => 'required|string|max:255', // Nama unit/pihak tujuan disposisi
            'notes' => 'required|string', // Instruksi/catatan disposisi
        ]);

        DB::transaction(function () use ($validated, $booking) {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            // 1. Simpan data disposisi ke tabel booking_dispositions
            BookingDisposition::create([
                // Sesuaikan nama kolom dengan struktur migration Anda jika berbeda
                'booking_id' => $booking->id,
                'dispositioned_by' => $user->id,
                'assigned_unit' => $validated['assigned_unit'],
                'notes' => $validated['notes'],
                'status' => 'pending', // Status awal disposisi
            ]);

            // 2. Catat tindakan disposisi ke activity_logs
            DB::table('activity_logs')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'action' => 'booking_disposition_created',
                'description' => "BAU mendisposisikan booking {$booking->booking_code} ke unit {$validated['assigned_unit']}.",
                'ip_address' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Disposisi pengajuan berhasil dikirim ke unit terkait.');
    }

    /**
     * Helper otorisasi internal.
     */
    private function authorizeRole()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        
        if (!$user || !$user->hasRole('bau')) {
            abort(403, 'Akses ditolak. Hanya Admin Sarpras (BAU) yang berhak membuat disposisi.');
        }
    }
}