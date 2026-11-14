<?php

namespace App\Services\Maintenance;

use App\Models\ActivityLog;
use App\Models\FacilityBlock;
use App\Models\MaintenanceFinding;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceStatusHistory;
use App\Models\MaintenanceTask;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Layanan verifikasi Admin BAU atas laporan maintenance, persetujuan siap pakai, revisi, dan blokir perbaikan. */
class MaintenanceVerificationService
{
    /** BAU menyatakan siap tanpa laporan petugas; blokir waktu yang belum selesai tetap berlaku. */
    public function markReadyByBau(MaintenanceTask $task, User $admin, string $reason, bool $technicalClearanceConfirmed = false): MaintenanceTask
    {
        return DB::transaction(function () use ($task, $admin, $reason, $technicalClearanceConfirmed): MaintenanceTask {
            $locked = MaintenanceTask::with(['facility', 'booking'])->whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! $locked->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Maintenance sudah selesai atau dibatalkan.']]);
            }
            if ($locked->task_type === 'post_booking' && ! in_array($locked->booking?->status, ['approved', 'completed'], true)) {
                throw ValidationException::withMessages(['task' => ['Booking terkait belum terkonfirmasi. Tinjau pemulihan blokir historis bila diperlukan.']]);
            }
            if ($locked->scheduled_end_at->isFuture()) {
                throw ValidationException::withMessages(['task' => ['Periode maintenance belum selesai. Tandai siap setelah pemeriksaan pada akhir jadwal.']]);
            }
            $hasOpenSafetyFinding = $locked->findings()->where('is_safety_risk', true)->where('status', 'open')->exists();
            $hasOpenTechnicalFinding = $locked->facility?->requires_technical_clearance
                && $locked->findings()->where('status', 'open')->exists();
            if (($locked->safety_hold || $locked->status === 'repair_required' || $hasOpenSafetyFinding || $hasOpenTechnicalFinding)
                && ! $technicalClearanceConfirmed) {
                throw ValidationException::withMessages(['technical_clearance_confirmed' => ['Konfirmasi kelayakan teknis diperlukan sebelum fasilitas dinyatakan siap.']]);
            }

            $oldStatus = $locked->status;
            if ($technicalClearanceConfirmed) {
                $locked->findings()->where('status', 'open')->update(['status' => 'resolved']);
            }
            $locked->update([
                'status' => 'completed', 'safety_hold' => false,
                'verified_by' => $admin->id, 'verified_at' => now(), 'verification_note' => $reason,
            ]);
            $locked->activeAssignments()->update(['status' => 'completed', 'token_revoked_at' => now()]);
            $locked->blocks()->active()->where('end_at', '<=', now())->update([
                'is_active' => false, 'released_at' => now(), 'released_by' => $admin->id,
            ]);
            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $locked->id, 'old_status' => $oldStatus,
                'new_status' => 'completed', 'actor_type' => 'user',
                'actor_user_id' => $admin->id, 'note' => 'BAU menandai siap: '.$reason,
            ]);
            ActivityLog::create([
                'user_id' => $admin->id, 'action' => 'maintenance_task.bau_ready',
                'subject_type' => MaintenanceTask::class, 'subject_id' => $locked->id,
                'description' => "BAU menyatakan {$locked->task_code} siap. Alasan: {$reason}",
            ]);

            return $locked->fresh(['blocks', 'verifier']);
        });
    }

    /** Verifikasi laporan & nyatakan fasilitas siap digunakan kembali, lalu lepas blokir terkait secara atomik. */
    public function verifyAndMarkReady(
        MaintenanceTask $task,
        User $admin,
        ?string $note = null,
        ?MaintenanceReport $report = null,
        bool $technicalClearanceConfirmed = false,
    ): MaintenanceTask {
        return DB::transaction(function () use ($task, $admin, $note, $report, $technicalClearanceConfirmed): MaintenanceTask {
            $lockedTask = MaintenanceTask::with(['facility', 'findings'])
                ->whereKey($task->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Tugas sudah berada pada status akhir dan tidak perlu diverifikasi ulang.']]);
            }
            if ($lockedTask->scheduled_end_at->isFuture()) {
                throw ValidationException::withMessages(['task' => ['Periode maintenance belum selesai. Blokir tidak dapat dilepas lebih awal.']]);
            }

            $needsSafetyClearance = $lockedTask->safety_hold
                || $lockedTask->status === 'repair_required'
                || $lockedTask->findings()->where('is_safety_risk', true)->where('status', 'open')->exists()
                || ($lockedTask->facility?->requires_technical_clearance && $lockedTask->findings()->where('status', 'open')->exists());

            if ($needsSafetyClearance && ! $technicalClearanceConfirmed) {
                throw ValidationException::withMessages([
                    'technical_clearance_confirmed' => ['Terdapat indikasi risiko keselamatan / temuan teknis terbuka. Centang konfirmasi kelayakan teknis sebelum membuka kembali fasilitas.'],
                ]);
            }

            $targetReport = $report
                ? MaintenanceReport::whereKey($report->id)->lockForUpdate()->first()
                : $lockedTask->reports()->lockForUpdate()->first();

            if (! $targetReport) {
                throw ValidationException::withMessages([
                    'report' => ['Laporan petugas belum tersedia. Tugas tidak dapat diverifikasi selesai tanpa laporan pemeriksaan.'],
                ]);
            }

            $targetReport->update([
                'review_status' => 'verified',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
                'review_note' => $note ?: 'Terverifikasi oleh Admin BAU; fasilitas siap digunakan kembali.',
            ]);

            if ($technicalClearanceConfirmed) {
                $lockedTask->findings()->where('status', 'open')->update(['status' => 'resolved']);
            }

            $oldStatus = $lockedTask->status;
            $lockedTask->update([
                'status' => 'completed',
                'safety_hold' => false,
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'verification_note' => $note,
            ]);

            $lockedTask->activeAssignments()->update([
                'status' => 'completed',
                'token_revoked_at' => now(),
            ]);

            $lockedTask->blocks()->active()->where('end_at', '<=', now())->update([
                'is_active' => false,
                'released_at' => now(),
                'released_by' => $admin->id,
            ]);

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $oldStatus,
                'new_status' => 'completed',
                'actor_type' => 'user',
                'actor_user_id' => $admin->id,
                'note' => $note ?: 'Verifikasi selesai; fasilitas dinyatakan siap.',
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'maintenance_task.verified_ready',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $lockedTask->id,
                'description' => "Tugas {$lockedTask->task_code} diverifikasi selesai dan blokir fasilitas dilepas.",
            ]);

            return $lockedTask->fresh(['blocks', 'reports', 'verifier']);
        });
    }

    /** Minta revisi laporan petugas sambil mempertahankan blokir fasilitas tetap aktif. */
    public function requestRevision(
        MaintenanceTask $task,
        User $admin,
        string $reason,
        ?MaintenanceReport $report = null,
    ): MaintenanceTask {
        return DB::transaction(function () use ($task, $admin, $reason, $report): MaintenanceTask {
            $lockedTask = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Tugas sudah ditutup.']]);
            }

            $targetReport = $report
                ? MaintenanceReport::whereKey($report->id)->lockForUpdate()->first()
                : $lockedTask->reports()->lockForUpdate()->first();

            if ($targetReport) {
                $targetReport->update([
                    'review_status' => 'revision_required',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'review_note' => $reason,
                ]);
            }

            $oldStatus = $lockedTask->status;
            $lockedTask->update([
                'status' => 'revision_required',
                'verification_note' => $reason,
            ]);

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $oldStatus,
                'new_status' => 'revision_required',
                'actor_type' => 'user',
                'actor_user_id' => $admin->id,
                'note' => "Revisi diminta BAU: {$reason}",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'maintenance_task.revision_requested',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $lockedTask->id,
                'description' => "Revisi laporan diminta untuk {$lockedTask->task_code}: {$reason}",
            ]);

            return $lockedTask->fresh(['reports', 'blocks']);
        });
    }

    /** Tandai fasilitas perlu perbaikan dan aktifkan/perpanjang blokir perbaikan. */
    public function markRepairRequired(
        MaintenanceTask $task,
        User $admin,
        string $reason,
        CarbonInterface $blockUntil,
        ?MaintenanceReport $report = null,
        bool $safetyHold = true,
    ): MaintenanceTask {
        return DB::transaction(function () use ($task, $admin, $reason, $blockUntil, $report, $safetyHold): MaintenanceTask {
            $lockedTask = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Tugas sudah ditutup.']]);
            }

            $targetReport = $report
                ? MaintenanceReport::whereKey($report->id)->lockForUpdate()->first()
                : $lockedTask->reports()->lockForUpdate()->first();

            if ($targetReport) {
                $targetReport->update([
                    'review_status' => 'repair_required',
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                    'review_note' => $reason,
                ]);
            }

            $oldStatus = $lockedTask->status;
            $lockedTask->update([
                'status' => 'repair_required',
                'safety_hold' => $safetyHold,
                'verification_note' => $reason,
            ]);

            $repairBlock = $lockedTask->blocks()
                ->where('block_type', 'repair')
                ->where('is_active', true)
                ->first();

            $startAt = $lockedTask->scheduled_end_at?->gt(now())
                ? $lockedTask->scheduled_end_at
                : now();

            if ($blockUntil->lessThanOrEqualTo($startAt)
                || ($repairBlock && $blockUntil->lessThanOrEqualTo($repairBlock->end_at))) {
                throw ValidationException::withMessages(['block_until' => ['Akhir blokir perbaikan harus setelah jadwal maintenance dan lebih lama dari blokir yang sudah ada.']]);
            }

            if ($repairBlock) {
                $repairBlock->update([
                    'end_at' => $blockUntil,
                    'reason' => "Perbaikan diperlukan: {$reason}",
                ]);
            } else {
                FacilityBlock::create([
                    'facility_id' => $lockedTask->facility_id,
                    'start_at' => $startAt,
                    'end_at' => $blockUntil,
                    'reason' => "Perbaikan diperlukan ({$lockedTask->task_code}): {$reason}",
                    'block_type' => 'repair',
                    'maintenance_task_id' => $lockedTask->id,
                    'is_active' => true,
                    'created_by' => $admin->id,
                ]);
            }

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $oldStatus,
                'new_status' => 'repair_required',
                'actor_type' => 'user',
                'actor_user_id' => $admin->id,
                'note' => "Ditandai perlu perbaikan s.d. {$blockUntil->format('d/m/Y H:i')}: {$reason}",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'maintenance_task.repair_required',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $lockedTask->id,
                'description' => "Blokir perbaikan diaktifkan untuk {$lockedTask->task_code}: {$reason}",
            ]);

            return $lockedTask->fresh(['blocks', 'reports']);
        });
    }

    /** Perpanjang blokir aktif fasilitas dari tugas maintenance terkait. */
    public function extendBlock(
        MaintenanceTask $task,
        User $admin,
        CarbonInterface $newEndAt,
        string $reason,
        string $blockType = 'repair',
    ): FacilityBlock {
        return DB::transaction(function () use ($task, $admin, $newEndAt, $reason, $blockType): FacilityBlock {
            $lockedTask = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Maintenance yang selesai atau dibatalkan tidak dapat diperpanjang.']]);
            }

            $block = $lockedTask->blocks()
                ->where('is_active', true)
                ->orderByDesc('end_at')
                ->first();
            if ($newEndAt->lessThanOrEqualTo(now()) || ($block && $newEndAt->lessThanOrEqualTo($block->end_at))) {
                throw ValidationException::withMessages(['new_end_at' => ['Waktu baru harus setelah akhir blokir yang sedang berlaku.']]);
            }

            if ($block && $block->block_type === $blockType) {
                $block->update([
                    'end_at' => $newEndAt,
                    'reason' => $reason,
                ]);
            } else {
                $block = FacilityBlock::create([
                    'facility_id' => $lockedTask->facility_id,
                    'start_at' => now(),
                    'end_at' => $newEndAt,
                    'reason' => $reason,
                    'block_type' => $blockType,
                    'maintenance_task_id' => $lockedTask->id,
                    'is_active' => true,
                    'created_by' => $admin->id,
                ]);
            }

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $lockedTask->status,
                'new_status' => $lockedTask->status,
                'actor_type' => 'user',
                'actor_user_id' => $admin->id,
                'note' => "Blokir {$blockType} diperpanjang s.d. {$newEndAt->format('d/m/Y H:i')}: {$reason}",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'maintenance_task.block_extended',
                'subject_type' => FacilityBlock::class,
                'subject_id' => $block->id,
                'description' => "Blokir {$lockedTask->task_code} diperpanjang s.d. {$newEndAt->format('d/m/Y H:i')}.",
            ]);

            return $block->fresh();
        });
    }
}

