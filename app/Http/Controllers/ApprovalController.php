<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\Payment;
use App\Notifications\GuestBookingStatusUpdated;
use App\Services\Booking\ApprovalNotificationService;
use App\Services\Booking\PermitService;
use App\Services\Booking\MidtransSnapService;
use App\Support\FacilityAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;


class ApprovalController extends Controller
{
    public function show(BookingApproval $approval): View
    {
        $booking = $approval->booking;
        Gate::authorize('view', $booking);

        if (! auth()->user()->hasRole($approval->role_name)) {
            abort(403);
        }

        $booking->load(['user', 'guestApplicant', 'facility', 'organization', 'partnerOrganization', 'documents', 'approvals']);
        $conflicts = $booking->guestApplicant ? FacilityAvailability::conflictCounts($booking) : null;

        return view('dashboard.approval-review', compact('approval', 'booking', 'conflicts'));
    }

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
            if (!$user->hasRole('advisor') || ! in_array($user->id, [
                $booking->organization?->advisor_user_id,
                $booking->partnerOrganization?->advisor_user_id,
            ], true)) {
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
            $approval = BookingApproval::whereKey($approval->id)->lockForUpdate()->firstOrFail();
            if ($approval->status !== 'pending' || $approval->assigned_at === null) {
                return response()->json(['message' => 'Tahap ini belum aktif atau sudah diproses.'], 403);
            }
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! in_array($booking->status, ['submitted', 'under_review'], true)) {
                return response()->json(['message' => 'Pengajuan ini tidak sedang menunggu persetujuan.'], 403);
            }
            $now = now();
            $status = $request->status;

            if ($status === 'revision' && $booking->applicant_type === 'external' && $booking->user_id === null) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Pengajuan tamu belum mendukung revisi berkas. Tolak dengan alasan agar pemohon dapat mengajukan ulang.'], 422)
                    : back()->withErrors(['status' => 'Pengajuan tamu belum mendukung revisi berkas. Tolak dengan alasan agar pemohon dapat mengajukan ulang.']);
            }

            if ($status === 'approved' && $booking->applicant_type === 'external' && $booking->user_id === null) {
                $facility = Facility::whereKey($booking->facility_id)->lockForUpdate()->firstOrFail();
                $reason = FacilityAvailability::reason($facility, $booking->start_at, $booking->end_at);
                if ($reason !== null && $reason !== FacilityAvailability::REASON_PENDING) {
                    $message = 'Pengajuan tidak dapat dilanjutkan karena jadwal fasilitas sedang ditahan atau sudah terisi.';
                    return $request->expectsJson()
                        ? response()->json(['message' => $message], 409)
                        : back()->withErrors(['schedule' => $message]);
                }
            }

            // Update status persetujuan
            $approval->update([
                'status' => $status,
                'note' => $request->notes,
                'approver_id' => $user->id,
                'decided_at' => $now,
            ]);

            // Tentukan status booking selanjutnya
            $newBookingStatus = $booking->status;

            if ($status === 'rejected') {
                $newBookingStatus = 'rejected';
            } elseif ($status === 'revision') {
                $newBookingStatus = 'revision_required';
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
                        'deadline_at' => $nextStep->deadline_hours ? $now->copy()->addHours($nextStep->deadline_hours) : null,
                    ]);
                    app(ApprovalNotificationService::class)->afterCommit($nextStep);
                    $newBookingStatus = 'under_review';
                } else {
                    // Tahap terakhir, cek apakah berbayar
                    $newBookingStatus = (float) $booking->price_amount > 0 ? 'awaiting_payment' : 'approved';
                    if ($newBookingStatus === 'awaiting_payment' && $booking->user_id === null) {
                        $booking->payment_due_at = $now->copy()->addDay();
                        $payment = Payment::create([
                            'id' => (string) Str::uuid(),
                            'booking_id' => $booking->id,
                            'order_id' => 'PAY-'.$booking->booking_code.'-'.Str::upper(Str::random(6)),
                            'payment_phase' => 'rental',
                            'amount' => $booking->price_amount,
                            'currency' => 'IDR',
                            'gateway' => 'midtrans',
                            'status' => 'pending',
                            'expires_at' => $booking->payment_due_at,
                        ]);
                        DB::afterCommit(function () use ($payment): void {
                            try {
                                app(MidtransSnapService::class)->initiate($payment);
                            } catch (\Throwable $exception) {
                                report($exception);
                            }
                        });
                    }
                    if ($newBookingStatus === 'approved') {
                        $booking->approved_at = $now;
                        DB::afterCommit(function () use ($booking): void {
                            try {
                                app(PermitService::class)->issueIfReady($booking);
                            } catch (\Throwable $exception) {
                                report($exception);
                            }
                        });
                    }
                }
            }

            // Update status booking jika ada perubahan
            if ($newBookingStatus !== $booking->status) {
                $oldStatus = $booking->status; // Simpan status lama jika ingin dicatat
                $booking->update(['status' => $newBookingStatus, 'approved_at' => $booking->approved_at,
                    'payment_due_at' => $booking->payment_due_at]);

                // Catat ke booking_status_histories
                DB::table('booking_status_histories')->insert([
                    'id' => (string) Str::uuid(),
                    'booking_id' => $booking->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newBookingStatus, // <-- Menggunakan kolom 'new_status' sesuai migrasi
                    'changed_by' => $user->id,
                    'note' => $request->notes ?: "Status diubah setelah keputusan tahap {$approval->step_name}.",
                    'created_at' => $now,
                ]);

                app(\App\Services\Booking\BookingWorkflowService::class)->syncMaintenanceSchedule(
                    $booking->fresh(),
                    $newBookingStatus,
                    $user,
                    $request->notes ?: "Keputusan tahap {$approval->step_name}: {$newBookingStatus}"
                );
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

            if ($booking->applicant_type === 'external' && $booking->user_id === null
                && in_array($newBookingStatus, ['awaiting_payment', 'approved', 'rejected'], true)) {
                $bookingId = $booking->id;
                DB::afterCommit(function () use ($bookingId): void {
                    try {
                        $fresh = Booking::with('guestApplicant')->find($bookingId);
                        if ($fresh?->guestApplicant?->email) {
                            Notification::route('mail', $fresh->guestApplicant->email)
                                ->notify(new GuestBookingStatusUpdated($fresh->booking_code, $fresh->status));
                        }
                    } catch (\Throwable $exception) {
                        report($exception);
                    }
                });
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Keputusan approval berhasil diproses.']);
            }

            return back()->with('status', 'Keputusan persetujuan berhasil disimpan.');
        });
    }
}
