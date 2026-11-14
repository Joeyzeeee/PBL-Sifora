<?php

namespace App\Services\Maintenance;

use App\Models\ActivityLog;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceStaff;
use App\Models\MaintenanceStatusHistory;
use App\Models\MaintenanceTask;
use App\Models\MaintenanceTaskAssignment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Layanan pencocokan petugas piket, penggantian petugas, dan token akses tugas privat. */
class MaintenanceAssignmentService
{
    public function __construct(
        private readonly MaintenanceShiftService $shiftService,
    ) {}

    public function hashToken(string $plainToken): string
    {
        return hash('sha256', trim($plainToken));
    }

    public function generatePlainToken(): string
    {
        return Str::random(48);
    }

    /**
     * Cocokkan petugas otomatis berdasarkan fasilitas dan jendela waktu piket.
     * Tidak pernah menugaskan petugas di luar jam piket atau saat sedang bentrok.
     *
     * @return array<string, string> Map assignment_id => plain_token
     */
    public function autoAssign(MaintenanceTask $task, ?User $actor = null): array
    {
        return DB::transaction(function () use ($task, $actor): array {
            $lockedTask = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            $start = CarbonImmutable::instance($lockedTask->scheduled_start_at);
            $end = CarbonImmutable::instance($lockedTask->scheduled_end_at);

            $shifts = $this->shiftService->listMatchingShifts($lockedTask->facility_id, $start, $end);
            if ($shifts->isEmpty()) {
                $lockedTask->update(['assignment_status' => 'unassigned']);

                return [];
            }

            // 1. Prioritaskan satu shift yang mencakup penuh jendela waktu dan petugas tersedia.
            foreach ($shifts as $shift) {
                if (! $shift->coversWindow($start, $end)) {
                    continue;
                }
                if ($this->shiftService->detectAssignmentConflict($shift->maintenance_staff_id, $start, $end)) {
                    continue;
                }

                $created = $this->createAssignmentRow(
                    $lockedTask,
                    $shift->staff,
                    $shift,
                    $start,
                    $end,
                    'primary',
                    $actor,
                );
                $lockedTask->update([
                    'assignment_status' => 'assigned',
                    'requires_handover_split' => false,
                ]);

                return [$created['assignment']->id => $created['plain_token']];
            }

            // 2. Dukungan multi-shift / estafet serah terima bila maintenance melintasi >1 shift.
            $segments = $this->buildMultiShiftSegments($shifts, $start, $end);
            if ($segments === []) {
                $lockedTask->update(['assignment_status' => 'unassigned']);

                return [];
            }

            $tokens = [];
            $totalCoverage = 0;
            foreach ($segments as $index => $segment) {
                $created = $this->createAssignmentRow(
                    $lockedTask,
                    $segment['shift']->staff,
                    $segment['shift'],
                    $segment['start'],
                    $segment['end'],
                    $index === 0 ? 'primary' : 'handover_shift',
                    $actor,
                );
                $tokens[$created['assignment']->id] = $created['plain_token'];
                $totalCoverage += $segment['start']->diffInMinutes($segment['end']);
            }

            $taskMinutes = max(1, $start->diffInMinutes($end));
            $lockedTask->update([
                'assignment_status' => $totalCoverage >= $taskMinutes ? 'assigned' : 'partial',
                'requires_handover_split' => count($segments) > 1,
            ]);

            return $tokens;
        });
    }

    /**
     * Tugaskan petugas secara manual oleh BAU dengan validasi piket & konflik.
     *
     * @return array{assignment: MaintenanceTaskAssignment, plain_token: string}
     */
    public function assignManual(
        MaintenanceTask $task,
        MaintenanceStaff $staff,
        User $actor,
        string $reason = 'Penugasan manual oleh BAU',
        ?CarbonInterface $slotStart = null,
        ?CarbonInterface $slotEnd = null,
        bool $requireShiftMatch = true,
        string $roleLabel = 'primary',
    ): array {
        return DB::transaction(function () use (
            $task,
            $staff,
            $actor,
            $reason,
            $slotStart,
            $slotEnd,
            $requireShiftMatch,
            $roleLabel,
        ): array {
            $lockedTask = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Tugas yang sudah selesai atau dibatalkan tidak dapat ditugaskan ulang.']]);
            }
            if (! $staff->is_active) {
                throw ValidationException::withMessages(['maintenance_staff_id' => ['Petugas tidak dalam status aktif.']]);
            }

            $start = CarbonImmutable::instance($slotStart ?? $lockedTask->scheduled_start_at);
            $end = CarbonImmutable::instance($slotEnd ?? $lockedTask->scheduled_end_at);

            $matchingShift = $this->findCoveringShiftForStaff($lockedTask->facility_id, $staff->id, $start, $end);
            if ($requireShiftMatch && ! $matchingShift) {
                throw ValidationException::withMessages([
                    'maintenance_staff_id' => ['Petugas tidak memiliki jadwal piket pada fasilitas dan jam tugas ini. Perbarui Jadwal Piket terlebih dahulu.'],
                ]);
            }
            if (! $requireShiftMatch && ! $matchingShift) {
                $shiftConflict = $this->shiftService->detectStaffConflict($staff->id, $start, $end);
                if ($shiftConflict) {
                    throw ValidationException::withMessages(['maintenance_staff_id' => [$shiftConflict['message']]]);
                }
            }

            $conflict = $this->shiftService->detectAssignmentConflict($staff->id, $start, $end);
            if ($conflict) {
                throw ValidationException::withMessages(['maintenance_staff_id' => [$conflict['message']]]);
            }

            $created = $this->createAssignmentRow(
                $lockedTask,
                $staff,
                $matchingShift,
                $start,
                $end,
                $roleLabel,
                $actor,
            );

            $lockedTask->update(['assignment_status' => 'assigned']);

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $lockedTask->status,
                'new_status' => $lockedTask->status,
                'actor_type' => 'user',
                'actor_user_id' => $actor->id,
                'note' => "Petugas {$staff->name} ditugaskan ({$reason}).",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_assignment.assigned',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $lockedTask->id,
                'description' => "Petugas {$staff->name} ditugaskan pada {$lockedTask->task_code}.",
            ]);

            return $created;
        });
    }

    /**
     * Ganti petugas pada penugasan aktif, catat riwayat & alasan, dan cabut token petugas lama.
     *
     * @return array{assignment: MaintenanceTaskAssignment, plain_token: string}
     */
    public function reassign(
        MaintenanceTaskAssignment $currentAssignment,
        MaintenanceStaff $newStaff,
        User $actor,
        string $reason,
        bool $requireShiftMatch = true,
    ): array {
        return DB::transaction(function () use ($currentAssignment, $newStaff, $actor, $reason, $requireShiftMatch): array {
            $lockedOld = MaintenanceTaskAssignment::whereKey($currentAssignment->id)->lockForUpdate()->firstOrFail();
            $lockedTask = MaintenanceTask::whereKey($lockedOld->maintenance_task_id)->lockForUpdate()->firstOrFail();

            if ($lockedOld->status !== 'active') {
                throw ValidationException::withMessages(['assignment' => ['Penugasan ini sudah tidak aktif sehingga tidak dapat diganti ulang.']]);
            }
            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Tugas sudah ditutup.']]);
            }
            if (! $newStaff->is_active) {
                throw ValidationException::withMessages(['maintenance_staff_id' => ['Petugas pengganti tidak aktif.']]);
            }

            $start = CarbonImmutable::instance($lockedOld->slot_start_at);
            $end = CarbonImmutable::instance($lockedOld->slot_end_at);

            $matchingShift = $this->findCoveringShiftForStaff($lockedTask->facility_id, $newStaff->id, $start, $end);
            if ($requireShiftMatch && ! $matchingShift) {
                throw ValidationException::withMessages([
                    'maintenance_staff_id' => ['Petugas pengganti tidak sedang piket di fasilitas dan jam tugas tersebut.'],
                ]);
            }
            if (! $requireShiftMatch && ! $matchingShift) {
                $shiftConflict = $this->shiftService->detectStaffConflict($newStaff->id, $start, $end, null, $lockedOld->id);
                if ($shiftConflict) {
                    throw ValidationException::withMessages(['maintenance_staff_id' => [$shiftConflict['message']]]);
                }
            }

            $conflict = $this->shiftService->detectAssignmentConflict($newStaff->id, $start, $end, $lockedOld->id);
            if ($conflict) {
                throw ValidationException::withMessages(['maintenance_staff_id' => [$conflict['message']]]);
            }

            $oldStaffName = $lockedOld->staff?->name ?? 'Petugas sebelumnya';

            $lockedOld->update([
                'status' => 'reassigned',
                'replaced_by_staff_id' => $newStaff->id,
                'change_reason' => $reason,
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'token_revoked_at' => now(),
            ]);

            $created = $this->createAssignmentRow(
                $lockedTask,
                $newStaff,
                $matchingShift,
                $start,
                $end,
                $lockedOld->role_label,
                $actor,
            );

            $lockedTask->update(['assignment_status' => 'assigned']);

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $lockedTask->status,
                'new_status' => $lockedTask->status,
                'actor_type' => 'user',
                'actor_user_id' => $actor->id,
                'note' => "Penggantian petugas dari {$oldStaffName} ke {$newStaff->name}. Alasan: {$reason}",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_assignment.reassigned',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $lockedTask->id,
                'description' => "Petugas {$lockedTask->task_code} diganti dari {$oldStaffName} ke {$newStaff->name}: {$reason}",
            ]);

            return $created;
        });
    }

    /** Buat ulang token undangan privat baru dan otomatis cabut token lama pada penugasan ini. */
    public function regenerateToken(MaintenanceTaskAssignment $assignment, User $actor, string $reason = 'Pembuatan ulang tautan tugas'): string
    {
        return DB::transaction(function () use ($assignment, $actor, $reason): string {
            $locked = MaintenanceTaskAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'active') {
                throw ValidationException::withMessages(['assignment' => ['Hanya penugasan aktif yang dapat diterbitkan tautan aksesnya.']]);
            }

            $plain = $this->generatePlainToken();
            $locked->update([
                'access_token_hash' => $this->hashToken($plain),
                'token_expires_at' => now()->addDays((int) config('maintenance.token_ttl_days', 7)),
                'token_revoked_at' => null,
                'failed_attempts' => 0,
                'locked_until' => null,
            ]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_assignment.token_regenerated',
                'subject_type' => MaintenanceTaskAssignment::class,
                'subject_id' => $locked->id,
                'description' => $reason,
            ]);

            return $plain;
        });
    }

    /** Cabut token akses tugas aktif secara permanen. */
    public function revokeToken(MaintenanceTaskAssignment $assignment, User $actor, string $reason = 'Dicabut oleh BAU'): void
    {
        DB::transaction(function () use ($assignment, $actor, $reason): void {
            $locked = MaintenanceTaskAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'token_revoked_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_assignment.token_revoked',
                'subject_type' => MaintenanceTaskAssignment::class,
                'subject_id' => $locked->id,
                'description' => $reason,
            ]);
        });
    }

    private function findCoveringShiftForStaff(
        string $facilityId,
        string $staffId,
        CarbonInterface $start,
        CarbonInterface $end,
    ): ?MaintenanceShift {
        return $this->shiftService
            ->listMatchingShifts($facilityId, $start, $end)
            ->first(fn (MaintenanceShift $shift) => $shift->maintenance_staff_id === $staffId && $shift->coversWindow($start, $end));
    }

    /**
     * @param  iterable<int, MaintenanceShift>  $shifts
     * @return array<int, array{shift: MaintenanceShift, start: CarbonImmutable, end: CarbonImmutable}>
     */
    private function buildMultiShiftSegments(iterable $shifts, CarbonImmutable $taskStart, CarbonImmutable $taskEnd): array
    {
        $cursor = $taskStart;
        $segments = [];

        foreach ($shifts as $shift) {
            if ($cursor->gte($taskEnd)) {
                break;
            }

            $shiftStart = $shift->windowStart();
            $shiftEnd = $shift->windowEnd();

            if ($shiftEnd->lte($cursor) || $shiftStart->gt($cursor)) {
                continue;
            }

            $segEnd = $shiftEnd->lt($taskEnd) ? $shiftEnd : $taskEnd;
            if ($segEnd->lte($cursor)) {
                continue;
            }

            if ($this->shiftService->detectAssignmentConflict($shift->maintenance_staff_id, $cursor, $segEnd)) {
                continue;
            }

            $segments[] = [
                'shift' => $shift,
                'start' => $cursor,
                'end' => $segEnd,
            ];
            $cursor = $segEnd;
        }

        return $segments;
    }

    /** @return array{assignment: MaintenanceTaskAssignment, plain_token: string} */
    private function createAssignmentRow(
        MaintenanceTask $task,
        MaintenanceStaff $staff,
        ?MaintenanceShift $shift,
        CarbonInterface $slotStart,
        CarbonInterface $slotEnd,
        string $roleLabel,
        ?User $actor,
    ): array {
        $plain = $this->generatePlainToken();
        $ttlDays = max(1, (int) config('maintenance.token_ttl_days', 7));
        $expiresAt = CarbonImmutable::instance($slotEnd)->addDays($ttlDays);

        $assignment = MaintenanceTaskAssignment::create([
            'maintenance_task_id' => $task->id,
            'maintenance_staff_id' => $staff->id,
            'maintenance_shift_id' => $shift?->id,
            'role_label' => $roleLabel,
            'slot_start_at' => $slotStart,
            'slot_end_at' => $slotEnd,
            'status' => 'active',
            'assigned_by' => $actor?->id,
            'access_token_hash' => $this->hashToken($plain),
            'token_expires_at' => $expiresAt,
        ]);

        return [
            'assignment' => $assignment,
            'plain_token' => $plain,
        ];
    }
}

