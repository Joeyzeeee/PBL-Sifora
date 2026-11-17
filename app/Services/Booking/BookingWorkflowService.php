<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingStatusHistory;
use App\Models\User;
use App\Services\Maintenance\MaintenanceSchedulingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingWorkflowService
{
    /**
     * Inisialisasi alur persetujuan, riwayat status, dan log aktivitas saat booking diajukan.
     */
    public function initializeBookingWorkflow(Booking $booking, User $applicant, ?string $note = null): void
    {
        if ($booking->applicant_type === 'organization') {
            // Seluruh pengajuan organisasi WAJIB melewati OrganizationApprovalService::initialize
            // yang menghasilkan 5–6 tahap canonical. Fallback 3-step lama tidak boleh dipakai.
            app(OrganizationApprovalService::class)->initialize($booking);
            BookingStatusHistory::create([
                'booking_id' => $booking->id, 'old_status' => null, 'new_status' => $booking->status,
                'changed_by' => $applicant->id, 'note' => $note ?? 'Pengajuan organisasi masuk ke alur persetujuan berjenjang.',
                'created_at' => now(),
            ]);
            ActivityLog::create([
                'user_id' => $applicant->id, 'action' => 'booking.submitted',
                'subject_type' => Booking::class, 'subject_id' => $booking->id,
                'description' => 'Pengajuan organisasi '.$booking->booking_code.' dikirim untuk persetujuan berjenjang.',
                'ip_address' => request()?->ip(), 'created_at' => now(),
            ]);
            return;
        }
        // 1. Dapatkan workflow yang cocok dari database
        $workflow = $this->resolveWorkflow($booking);

        $steps = $workflow?->steps ?? collect();

        // Jika belum ada workflow tersimpan di DB, bangun default dinamis sesuai tipe pemohon
        if ($steps->isEmpty()) {
            $steps = $this->resolveFallbackSteps($booking->applicant_type, $booking->partner_organization_id !== null);
        } elseif ($booking->applicant_type === 'external') {
            $hasPartner = $booking->partner_organization_id !== null;
            $expected = $hasPartner ? ['bau', 'advisor', 'leadership'] : ['bau', 'leadership'];
            if ($steps->pluck('role_name')->values()->all() !== $expected) {
                // Konfigurasi lama tidak boleh mengubah urutan eksternal yang telah disepakati.
                $steps = $this->resolveFallbackSteps('external', $hasPartner);
            }
        }

        // 2. Buat record booking_approvals sesuai urutan step
        $isFirst = true;
        foreach ($steps as $step) {
            $deadlineHours = $step->deadline_hours ?? 48;
            $now = Carbon::now();

            $createdApproval = BookingApproval::create([
                'booking_id' => $booking->id,
                'workflow_step_id' => $step instanceof ApprovalWorkflowStep ? $step->id : null,
                'approver_id' => null,
                'step_order' => $step->step_order,
                'role_name' => $step->role_name,
                'step_name' => $step->step_name,
                'deadline_hours' => $deadlineHours,
                'status' => $isFirst ? 'pending' : 'waiting',
                'assigned_at' => $isFirst ? $now : null,
                'deadline_at' => $isFirst && $deadlineHours ? $now->copy()->addHours($deadlineHours) : null,
            ]);

            if ($isFirst) {
                app(ApprovalNotificationService::class)->afterCommit($createdApproval);
            }

            $isFirst = false;
        }

        // 3. Catat status awal di booking_status_histories
        BookingStatusHistory::create([
            'booking_id' => $booking->id,
            'old_status' => null,
            'new_status' => $booking->status,
            'changed_by' => $applicant->id,
            'note' => $note ?? 'Pengajuan fasilitas berhasil diajukan dan masuk ke antrean verifikasi.',
            'created_at' => Carbon::now(),
        ]);

        // 4. Catat aktivitas di activity_logs
        ActivityLog::create([
            'user_id' => $applicant->id,
            'action' => 'booking.submitted',
            'subject_type' => Booking::class,
            'subject_id' => $booking->id,
            'description' => "Pengajuan peminjaman fasilitas {$booking->facility?->name} ({$booking->booking_code}) berhasil diajukan.",
            'ip_address' => request()?->ip(),
            'created_at' => Carbon::now(),
        ]);

        // 5. Dokumen otomatis untuk pemohon mahasiswa pribadi
        if ($booking->applicant_type === 'student' && ! $booking->documents()->where('document_type', 'surat_permohonan')->exists()) {
            try {
                app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking, $applicant);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Cari workflow aktif yang paling spesifik untuk fasilitas & tipe pemohon,
     * atau fallback ke workflow umum untuk tipe pemohon tersebut.
     */
    public function resolveWorkflow(Booking $booking): ?ApprovalWorkflow
    {
        // Cari yang spesifik fasilitas dulu
        $workflow = ApprovalWorkflow::where('is_active', true)
            ->where('applicant_type', $booking->applicant_type)
            ->where('facility_id', $booking->facility_id)
            ->with(['steps' => fn ($q) => $q->orderBy('step_order')])
            ->first();

        if ($workflow && $workflow->steps->isNotEmpty()) {
            return $workflow;
        }

        // Cari yang umum (facility_id null)
        return ApprovalWorkflow::where('is_active', true)
            ->where('applicant_type', $booking->applicant_type)
            ->whereNull('facility_id')
            ->with(['steps' => fn ($q) => $q->orderBy('step_order')])
            ->first();
    }

    /**
     * Mengubah status booking dan mencatat riwayat serta log-nya.
     */
    public function changeStatus(Booking $booking, string $newStatus, ?User $actor = null, ?string $note = null): void
    {
        DB::transaction(function () use ($booking, $newStatus, $actor, $note): void {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($lockedBooking->isInternalStudent()
                && in_array($newStatus, ['awaiting_payment', 'waiting_payment'], true)) {
                abort(409, 'Peminjaman mahasiswa internal tidak memiliki tahap pembayaran.');
            }
            if ($newStatus === 'approved' && $lockedBooking->applicant_type === 'organization') {
                abort_unless(app(OrganizationApprovalService::class)->isComplete($lockedBooking), 409,
                    'Seluruh persetujuan organisasi versi aktif harus lengkap sebelum pengajuan dikonfirmasi.');
            }
            if ($newStatus === 'approved' && $lockedBooking->isGuestExternalRental()) {
                abort_unless($lockedBooking->invoices()->where('status', 'paid')
                    ->whereHas('payment', fn ($query) => $query->where('status', 'paid'))->exists(), 409,
                    'Penyewaan eksternal membutuhkan invoice dan pembayaran terverifikasi.');
            }
            $oldStatus = $lockedBooking->status;
            $lockedBooking->update(['status' => $newStatus]);

            BookingStatusHistory::create([
                'booking_id' => $lockedBooking->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'changed_by' => $actor?->id,
                'note' => $note ?? "Status booking diubah dari {$oldStatus} menjadi {$newStatus}.",
                'created_at' => Carbon::now(),
            ]);

            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => 'booking.status_changed',
                'subject_type' => Booking::class,
                'subject_id' => $lockedBooking->id,
                'description' => "Status booking {$lockedBooking->booking_code} diperbarui menjadi {$newStatus}.",
                'ip_address' => request()?->ip(),
                'created_at' => Carbon::now(),
            ]);

            $this->syncMaintenanceSchedule($lockedBooking->fresh(), $newStatus, $actor, $note);
        });
        $booking->refresh();
    }

    /** Sinkronkan jadwal maintenance pasca-booking saat status booking dikonfirmasi atau dibatalkan/kedaluwarsa. */
    public function syncMaintenanceSchedule(Booking $booking, string $status, ?User $actor = null, ?string $note = null): void
    {
        if (! Schema::hasTable('maintenance_tasks')) {
            return;
        }

        $scheduler = app(MaintenanceSchedulingService::class);

        if ($status === 'approved') {
            $scheduler->scheduleForBooking($booking, $actor);

            return;
        }

        if (in_array($status, ['rejected', 'cancelled', 'expired', 'payment_expired'], true)) {
            $scheduler->handleBookingCancelled($booking, $actor, $note ?? "Status peminjaman berubah ke {$status}");
        }
    }

    /**
     * Mencatat log aktivitas terkait booking atau approval.
     */
    public function log(?User $actor, string $action, string $bookingId, ?string $stepName = null): void
    {
        ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => Booking::class,
            'subject_id' => $bookingId,
            'description' => $stepName ? "Aktivitas pada langkah: {$stepName}" : "Pembaruan status atau pengingat booking.",
            'ip_address' => request()?->ip(),
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Skema default langkah persetujuan jika database workflow belum di-seed oleh admin.
     * Tidak di-hardcode di controller/booking, melainkan disediakan sebagai fallback collection objek.
     */
    protected function resolveFallbackSteps(string $applicantType, bool $hasPartner = false): \Illuminate\Support\Collection
    {
        $steps = match ($applicantType) {
            // Pengajuan organisasi SELALU diinisialisasi melalui OrganizationApprovalService::initialize,
            // bukan melalui fallback ini. Cabang ini hanya disertakan untuk menghindari error jika
            // dipanggil secara tidak langsung; ia tidak menghasilkan tahap canonical organisasi.
            'organization' => [],
            'external' => [
                (object) ['step_order' => 1, 'role_name' => 'bau', 'step_name' => 'Verifikasi Administrasi & Tarif (BAU)', 'deadline_hours' => 48],
                ...($hasPartner ? [(object) ['step_order' => 2, 'role_name' => 'advisor', 'step_name' => 'Persetujuan Dosen Pembimbing Pendamping', 'deadline_hours' => 48]] : []),
                (object) ['step_order' => $hasPartner ? 3 : 2, 'role_name' => 'leadership', 'step_name' => 'Persetujuan Wadir', 'deadline_hours' => 72],
            ],
            default => [ // student personal
                (object) ['step_order' => 1, 'role_name' => 'bau', 'step_name' => 'Verifikasi Sarpras (BAU)', 'deadline_hours' => 48],
                (object) ['step_order' => 2, 'role_name' => 'leadership', 'step_name' => 'Persetujuan Pimpinan Kampus', 'deadline_hours' => 72],
            ],
        };

        return collect($steps);
    }
}
