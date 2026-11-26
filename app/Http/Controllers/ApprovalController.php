<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\GuestBookingStatusUpdated;
use App\Services\Booking\ApprovalNotificationService;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\GrahaInvoiceService;
use App\Services\Booking\MidtransSnapService;
use App\Services\Booking\OrganizationApprovalService;
use App\Services\Booking\PermitService;
use App\Support\FacilityAvailability;
use App\Support\StagingDemoMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ApprovalController extends Controller
{
    public function show(BookingApproval $approval): View
    {
        $booking = $approval->booking;
        if ($booking->applicant_type === 'organization') {
            abort_unless(app(OrganizationApprovalService::class)->canReview($approval, auth()->user())
                || (auth()->user()->hasRole('advisor') && in_array(auth()->id(), [
                    $booking->organization?->advisor_user_id,
                    $booking->partnerOrganization?->advisor_user_id,
                ], true)), 403);
        } else {
            Gate::authorize('view', $booking);
            abort_unless(auth()->user()->hasRole($approval->role_name), 403);
        }

        $booking->load(['user', 'guestApplicant', 'facility', 'organization', 'partnerOrganization', 'documents', 'approvals.approver', 'statusHistories']);
        $conflicts = $booking->guestApplicant ? FacilityAvailability::conflictCounts($booking) : null;
        $organizationWorkflow = $booking->applicant_type === 'organization' ? app(OrganizationApprovalService::class) : null;
        $canDecide = $organizationWorkflow
            ? $organizationWorkflow->canDecide($approval, auth()->user())
            : $approval->status === 'pending' && $approval->assigned_at;
        $officerMissing = $organizationWorkflow && $approval->status === 'pending'
            && ! $organizationWorkflow->hasEligibleOfficer($approval);
        $legacyWorkflow = $organizationWorkflow && ! $organizationWorkflow->isCanonical($booking);

        return view('dashboard.approval-review', compact('approval', 'booking', 'conflicts', 'canDecide', 'officerMissing', 'legacyWorkflow'));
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

        /** @var User $user */
        $user = Auth::user();
        $booking = $approval->booking;
        if ($booking->applicant_type === 'organization') {
            app(OrganizationApprovalService::class)->process($approval, $user, $request->status, $request->notes);

            return $request->expectsJson()
                ? response()->json(['message' => 'Keputusan persetujuan organisasi tersimpan.'])
                : back()->with('status', 'Keputusan persetujuan organisasi tersimpan.');
        }
        Gate::authorize('view', $booking);
        if (! \App\Support\ProductionDemo::matches($booking)) {
            return response()->json(['message' => 'Lingkungan pengajuan berbeda dari mode aplikasi aktif.'], 409);
        }

        $decisionNote = $request->notes;
        if (app(StagingDemoMode::class)->isDemoBooking($booking)) {
            app(StagingDemoMode::class)->assertSafe();
            $decisionNote = StagingDemoMode::LABEL.($decisionNote ? "\n{$decisionNote}" : '');
        }

        // 1. Validasi Urutan (Pastikan tahap ini adalah tahap yang sedang aktif/pending)
        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'Tahap ini sudah diproses atau tidak aktif.'], 403);
        }

        // 2. Otorisasi berdasarkan Role & Scope
        $roleName = $approval->role_name;

        // Cek spesifik untuk Dosen Pembina
        if ($roleName === 'advisor') {
            if ($booking->user_id === null || ! $user->hasRole('advisor') || ! in_array($user->id, [
                $booking->organization?->advisor_user_id,
                $booking->partnerOrganization?->advisor_user_id,
            ], true)) {
                return response()->json(['message' => 'Akses ditolak. Anda bukan dosen pembina organisasi ini.'], 403);
            }
        }
        // Cek spesifik untuk Ketua Organisasi
        elseif ($roleName === 'organization_lead') {
            if (! $user->isOrganizationLead($booking->organization_id)) {
                return response()->json(['message' => 'Akses ditolak. Anda bukan ketua/PJ organisasi ini.'], 403);
            }
        }
        // Cek untuk BAU & Pimpinan
        elseif (in_array($roleName, ['bau', 'leadership'])) {
            if (! $user->hasRole($roleName)) {
                return response()->json(['message' => "Akses ditolak. Membutuhkan role {$roleName}."], 403);
            }
            if ($roleName === 'leadership') {
                $authority = app(OrganizationApprovalService::class);
                if (! $authority->hasActiveAppointment($user, ['wadir_ii'])) {
                    return response()->json(['message' => 'Akses ditolak. Persetujuan fasilitas dan sewa merupakan kewenangan Wakil Direktur II.'], 403);
                }
            }
        } else {
            return response()->json(['message' => 'Role approval tidak dikenali.'], 403);
        }

        // 3. Proses Transaksi Database
        return DB::transaction(function () use ($request, $approval, $booking, $user, $decisionNote) {
            $approval = BookingApproval::whereKey($approval->id)->lockForUpdate()->firstOrFail();
            if ($approval->status !== 'pending' || $approval->assigned_at === null) {
                return response()->json(['message' => 'Tahap ini belum aktif atau sudah diproses.'], 403);
            }
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if (! in_array($booking->status, ['submitted', 'under_review'], true)) {
                return response()->json(['message' => 'Pengajuan ini tidak sedang menunggu persetujuan.'], 403);
            }
            if ($booking->applicant_type === 'student' && $booking->approvals()
                ->where('step_order', '<', $approval->step_order)->where('status', '!=', 'approved')->exists()) {
                return response()->json(['message' => 'Tahap persetujuan sebelumnya belum selesai.'], 403);
            }
            if ($booking->applicant_type === 'external'
                && $approval->role_name === 'leadership'
                && ! $booking->approvals()->where('role_name', 'bau')->where('status', 'approved')->exists()) {
                return response()->json(['message' => 'Verifikasi BAU belum selesai.'], 403);
            }
            $now = now();
            $status = $request->status;

            if ($status === 'revision' && $booking->applicant_type === 'external' && $booking->user_id === null
                && $approval->role_name !== 'bau') {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Revisi administratif hanya dapat diminta BAU.'], 422)
                    : back()->withErrors(['status' => 'Revisi administratif hanya dapat diminta BAU.']);
            }

            if ($status === 'approved' && $booking->applicant_type === 'external' && $booking->user_id === null) {
                $facility = Facility::whereKey($booking->facility_id)->lockForUpdate()->firstOrFail();
                $windows = $booking->sessions()->where('status', '!=', 'cancelled')->get();
                if ($windows->isEmpty()) {
                    $windows = collect([(object) ['start_at' => $booking->start_at, 'end_at' => $booking->end_at]]);
                }
                foreach ($windows as $window) {
                    $reason = FacilityAvailability::reason($facility, $window->start_at, $window->end_at);
                    if ($reason !== null && $reason !== FacilityAvailability::REASON_PENDING) {
                        $message = 'Pengajuan tidak dapat dilanjutkan karena jadwal fasilitas sedang ditahan atau sudah terisi.';

                        return $request->expectsJson()
                            ? response()->json(['message' => $message], 409)
                            : back()->withErrors(['schedule' => $message]);
                    }
                }
            }

            // Update status persetujuan
            $approval->update([
                'status' => $status,
                'note' => $decisionNote,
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
                // Pengajuan tamu lama bisa masih memiliki satu tahap BAU saja.
                // Lengkapi tahap pimpinan saat BAU memverifikasi tanpa memigrasi data historis.
                if ($booking->applicant_type === 'external' && $booking->user_id === null
                    && $approval->role_name === 'bau'
                    && ! $booking->approvals()->where('role_name', 'leadership')->exists()) {
                    BookingApproval::create([
                        'booking_id' => $booking->id,
                        'step_order' => $approval->step_order + 1,
                        'role_name' => 'leadership',
                        'step_name' => 'Persetujuan Wadir II',
                        'deadline_hours' => 48,
                        'status' => 'waiting',
                    ]);
                }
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
                    if ($booking->applicant_type === 'external' && $booking->user_id === null) {
                        $invoice = app(GrahaInvoiceService::class)->issue($booking, $approval);
                        $booking->price_amount = $invoice->total;
                        $booking->payment_due_at = $invoice->due_at;
                        $newBookingStatus = 'awaiting_payment';
                        $paymentId = $invoice->payment_id;
                        DB::afterCommit(function () use ($paymentId): void {
                            try {
                                app(MidtransSnapService::class)->initiate(Payment::findOrFail($paymentId));
                            } catch (\Throwable $exception) {
                                report($exception);
                            }
                        });
                    } else {
                        if ($booking->isInternalStudent()) {
                            $booking->price_amount = 0;
                            $booking->payment_due_at = null;
                            $newBookingStatus = 'approved';
                        } else {
                            // Hanya jalur tamu Graha menerbitkan tagihan melalui GrahaInvoiceService.
                            abort(409, 'Jalur pembayaran untuk jenis pemohon ini tidak tersedia.');
                        }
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
                    'payment_due_at' => $booking->payment_due_at, 'price_amount' => $booking->price_amount]);

                // Catat ke booking_status_histories
                DB::table('booking_status_histories')->insert([
                    'id' => (string) Str::uuid(),
                    'booking_id' => $booking->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newBookingStatus, // <-- Menggunakan kolom 'new_status' sesuai migrasi
                    'changed_by' => $user->id,
                    'note' => $decisionNote ?: "Status diubah setelah keputusan tahap {$approval->step_name}.",
                    'created_at' => $now,
                ]);

                app(BookingWorkflowService::class)->syncMaintenanceSchedule(
                    $booking->fresh(),
                    $newBookingStatus,
                    $user,
                    $decisionNote ?: "Keputusan tahap {$approval->step_name}: {$newBookingStatus}"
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
                && in_array($newBookingStatus, ['under_review', 'awaiting_payment', 'approved', 'rejected', 'revision_required'], true)) {
                $bookingId = $booking->id;
                DB::afterCommit(function () use ($bookingId): void {
                    try {
                        $fresh = Booking::with('guestApplicant')->find($bookingId);
                        if ($fresh?->guestApplicant?->email && $fresh->guestApplicant->email_verified_at) {
                            $quota = \App\Support\EmailDeliveryGuard::authorizeAndReserveQuota(
                                \App\Support\EmailDeliveryGuard::PURPOSE_GUEST_BOOKING_STATUS,
                                $fresh->guestApplicant->email,
                                enforceCooldown: false,
                                enforceRecipientRate: false,
                            );
                            if ($quota['allowed']) {
                                \App\Support\EmailDeliveryGuard::withAuthorizedContext(
                                    \App\Support\EmailDeliveryGuard::PURPOSE_GUEST_BOOKING_STATUS,
                                    [$fresh->guestApplicant->email],
                                    fn () => Notification::route('mail', $fresh->guestApplicant->email)
                                        ->notify(new GuestBookingStatusUpdated(
                                            $fresh->booking_code,
                                            $fresh->status,
                                            \App\Support\ProductionDemo::marked($fresh),
                                        ))
                                );
                            }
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
