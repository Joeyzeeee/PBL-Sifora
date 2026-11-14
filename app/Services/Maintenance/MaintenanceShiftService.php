<?php

namespace App\Services\Maintenance;

use App\Models\ActivityLog;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceShiftHistory;
use App\Models\MaintenanceTaskAssignment;
use App\Models\MaintenanceStaff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Layanan pengelolaan jadwal piket bulanan/mingguan dan deteksi konflik petugas. */
class MaintenanceShiftService
{
    /**
     * Ambil jadwal piket aktif pada fasilitas yang bersinggungan dengan rentang waktu tugas.
     *
     * @return Collection<int, MaintenanceShift>
     */
    public function listMatchingShifts(string $facilityId, CarbonInterface $start, CarbonInterface $end): Collection
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $startLocal = CarbonImmutable::instance($start)->setTimezone($tz);
        $endLocal = CarbonImmutable::instance($end)->setTimezone($tz);

        $fromDate = $startLocal->subDay()->toDateString();
        $toDate = $endLocal->toDateString();

        return MaintenanceShift::query()
            ->with(['staff', 'facility'])
            ->where('facility_id', $facilityId)
            ->where('status', 'scheduled')
            ->whereDate('shift_date', '>=', $fromDate)
            ->whereDate('shift_date', '<=', $toDate)
            ->whereHas('staff', fn ($q) => $q->where('is_active', true))
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (MaintenanceShift $shift) => $shift->overlapsWindow($startLocal, $endLocal))
            ->values();
    }

    /**
     * Periksa bentrokan jadwal piket atau penugasan tugas aktif bagi petugas pada jendela waktu tertentu.
     *
     * @return array{type: string, message: string}|null
     */
    public function detectStaffConflict(
        string $staffId,
        CarbonInterface $start,
        CarbonInterface $end,
        ?string $ignoreShiftId = null,
        ?string $ignoreAssignmentId = null,
    ): ?array {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $startLocal = CarbonImmutable::instance($start)->setTimezone($tz);
        $endLocal = CarbonImmutable::instance($end)->setTimezone($tz);

        $overlappingShift = MaintenanceShift::query()
            ->with('facility')
            ->where('maintenance_staff_id', $staffId)
            ->where('status', 'scheduled')
            ->when($ignoreShiftId, fn ($q) => $q->where('id', '!=', $ignoreShiftId))
            ->whereDate('shift_date', '>=', $startLocal->subDay()->toDateString())
            ->whereDate('shift_date', '<=', $endLocal->toDateString())
            ->get()
            ->first(fn (MaintenanceShift $shift) => $shift->overlapsWindow($startLocal, $endLocal));

        if ($overlappingShift) {
            return [
                'type' => 'shift_conflict',
                'message' => sprintf(
                    'Bentrok dengan jadwal piket di %s (%s %s–%s).',
                    $overlappingShift->facility?->name ?? 'fasilitas lain',
                    $overlappingShift->shift_date->format('d/m/Y'),
                    substr($overlappingShift->start_time, 0, 5),
                    substr($overlappingShift->end_time, 0, 5),
                ),
            ];
        }

        $overlappingAssignment = MaintenanceTaskAssignment::query()
            ->with('task.facility')
            ->where('maintenance_staff_id', $staffId)
            ->where('status', 'active')
            ->when($ignoreAssignmentId, fn ($q) => $q->where('id', '!=', $ignoreAssignmentId))
            ->where('slot_start_at', '<', $endLocal)
            ->where('slot_end_at', '>', $startLocal)
            ->whereHas('task', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->first();

        if ($overlappingAssignment) {
            return [
                'type' => 'assignment_conflict',
                'message' => sprintf(
                    'Petugas sudah memegang tugas %s (%s) pada rentang waktu yang sama.',
                    $overlappingAssignment->task?->task_code ?? '-',
                    $overlappingAssignment->task?->facility?->name ?? 'fasilitas',
                ),
            ];
        }

        return null;
    }

    /**
     * Periksa apakah petugas memiliki bentrokan penugasan tugas maintenance lain pada rentang waktu slot.
     *
     * @return array{type: string, message: string}|null
     */
    public function detectAssignmentConflict(
        string $staffId,
        CarbonInterface $start,
        CarbonInterface $end,
        ?string $ignoreAssignmentId = null,
    ): ?array {
        $overlappingAssignment = MaintenanceTaskAssignment::query()
            ->with('task.facility')
            ->where('maintenance_staff_id', $staffId)
            ->where('status', 'active')
            ->when($ignoreAssignmentId, fn ($q) => $q->where('id', '!=', $ignoreAssignmentId))
            ->where('slot_start_at', '<', $end)
            ->where('slot_end_at', '>', $start)
            ->whereHas('task', fn ($q) => $q->where('status', '!=', 'cancelled'))
            ->first();

        if (! $overlappingAssignment) {
            return null;
        }

        return [
            'type' => 'assignment_conflict',
            'message' => sprintf(
                'Petugas sedang ditugaskan pada %s (%s) pada waktu tersebut.',
                $overlappingAssignment->task?->task_code ?? '-',
                $overlappingAssignment->task?->facility?->name ?? 'fasilitas lain',
            ),
        ];
    }

    /** Simpan jadwal piket baru dengan validasi bentrokan petugas dan riwayat perubahan. */
    public function createShift(array $data, User $actor, string $reason = 'Penjadwalan piket baru oleh BAU'): MaintenanceShift
    {
        return DB::transaction(function () use ($data, $actor, $reason): MaintenanceShift {
            if (! MaintenanceStaff::active()->whereKey($data['maintenance_staff_id'])->exists()) {
                throw ValidationException::withMessages(['maintenance_staff_id' => ['Pilih petugas yang masih aktif.']]);
            }
            [$windowStart, $windowEnd] = $this->resolveWindow(
                $data['shift_date'],
                $data['start_time'],
                $data['end_time'],
            );

            $conflict = $this->detectStaffConflict($data['maintenance_staff_id'], $windowStart, $windowEnd);
            if ($conflict) {
                throw ValidationException::withMessages(['shift_conflict' => [$conflict['message']]]);
            }

            $shift = MaintenanceShift::create([
                'maintenance_staff_id' => $data['maintenance_staff_id'],
                'facility_id' => $data['facility_id'],
                'shift_date' => $data['shift_date'],
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
                'shift_name' => $data['shift_name'] ?? null,
                'status' => $data['status'] ?? 'scheduled',
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->recordHistory($shift, 'created', null, $this->snapshot($shift), $reason, $actor);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_shift.created',
                'subject_type' => MaintenanceShift::class,
                'subject_id' => $shift->id,
                'description' => "Jadwal piket dibuat pada {$shift->shift_date->format('Y-m-d')} {$shift->start_time}-{$shift->end_time}.",
            ]);

            return $shift->fresh(['staff', 'facility']);
        });
    }

    /** Ubah fasilitas, petugas, atau jam piket dengan pemeriksaan bentrokan dan audit history. */
    public function updateShift(MaintenanceShift $shift, array $data, User $actor, string $reason): MaintenanceShift
    {
        return DB::transaction(function () use ($shift, $data, $actor, $reason): MaintenanceShift {
            $locked = MaintenanceShift::whereKey($shift->id)->lockForUpdate()->firstOrFail();
            $oldSnapshot = $this->snapshot($locked);

            $staffId = $data['maintenance_staff_id'] ?? $locked->maintenance_staff_id;
            $shiftDate = $data['shift_date'] ?? $locked->shift_date->toDateString();
            $startTime = $data['start_time'] ?? $locked->start_time;
            $endTime = $data['end_time'] ?? $locked->end_time;
            $status = $data['status'] ?? $locked->status;

            if ($status === 'scheduled') {
                if (! MaintenanceStaff::active()->whereKey($staffId)->exists()) {
                    throw ValidationException::withMessages(['maintenance_staff_id' => ['Petugas yang tidak aktif tidak dapat dijadwalkan.']]);
                }
                [$windowStart, $windowEnd] = $this->resolveWindow($shiftDate, $startTime, $endTime);
                $conflict = $this->detectStaffConflict($staffId, $windowStart, $windowEnd, $locked->id);
                if ($conflict) {
                    throw ValidationException::withMessages(['shift_conflict' => [$conflict['message']]]);
                }
            }

            $locked->update([
                'maintenance_staff_id' => $staffId,
                'facility_id' => $data['facility_id'] ?? $locked->facility_id,
                'shift_date' => $shiftDate,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'shift_name' => $data['shift_name'] ?? $locked->shift_name,
                'status' => $status,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $locked->notes,
                'updated_by' => $actor->id,
            ]);

            $this->recordHistory($locked, 'updated', $oldSnapshot, $this->snapshot($locked), $reason, $actor);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_shift.updated',
                'subject_type' => MaintenanceShift::class,
                'subject_id' => $locked->id,
                'description' => "Jadwal piket diperbarui oleh BAU: {$reason}",
            ]);

            return $locked->fresh(['staff', 'facility']);
        });
    }

    /** Batalkan jadwal piket tanpa menghapus jejak riwayatnya. */
    public function cancelShift(MaintenanceShift $shift, User $actor, string $reason): MaintenanceShift
    {
        return $this->updateShift($shift, ['status' => 'cancelled'], $actor, $reason);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    private function resolveWindow(string $shiftDate, string $startTime, string $endTime): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $start = CarbonImmutable::parse($shiftDate.' '.$startTime, $tz);
        $end = CarbonImmutable::parse($shiftDate.' '.$endTime, $tz);

        if ($end->lessThanOrEqualTo($start)) {
            $end = $end->addDay();
        }

        return [$start, $end];
    }

    private function snapshot(MaintenanceShift $shift): array
    {
        return [
            'maintenance_staff_id' => $shift->maintenance_staff_id,
            'facility_id' => $shift->facility_id,
            'shift_date' => $shift->shift_date?->toDateString(),
            'start_time' => $shift->start_time,
            'end_time' => $shift->end_time,
            'shift_name' => $shift->shift_name,
            'status' => $shift->status,
        ];
    }

    private function recordHistory(
        MaintenanceShift $shift,
        string $action,
        ?array $oldValues,
        ?array $newValues,
        string $reason,
        User $actor,
    ): void {
        MaintenanceShiftHistory::create([
            'maintenance_shift_id' => $shift->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'changed_by' => $actor->id,
            'created_at' => now(),
        ]);
    }
}

