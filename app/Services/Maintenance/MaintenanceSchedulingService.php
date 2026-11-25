<?php

namespace App\Services\Maintenance;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\MaintenanceStatusHistory;
use App\Models\MaintenanceTask;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Layanan penjadwalan maintenance otomatis pasca-booking, blokir fasilitas, dan penyesuaian durasi. */
class MaintenanceSchedulingService
{
    public function __construct(
        private readonly MaintenanceAssignmentService $assignmentService,
    ) {}

    public function hasValidDuration(Facility $facility): bool
    {
        $minutes = $facility->maintenance_duration_minutes;

        return $minutes !== null && $minutes >= 15 && $minutes <= 1440;
    }

    public function assertFacilityConfigured(Facility $facility): void
    {
        if (! $this->hasValidDuration($facility)) {
            throw ValidationException::withMessages([
                'maintenance_duration_minutes' => ["Durasi maintenance {$facility->name} belum valid. Admin BAU harus mengisi 15 sampai 1440 menit sebelum peminjaman dikonfirmasi."],
            ]);
        }
    }

    /**
     * Buat jadwal maintenance otomatis untuk booking terkonfirmasi secara idempoten.
     *
     * @return array{tasks: array<int, MaintenanceTask>, tokens: array<string, string>}
     */
    public function scheduleForBooking(Booking $booking, ?User $actor = null): array
    {
        if ($booking->status !== 'approved') {
            return ['tasks' => [], 'tokens' => []];
        }

        return DB::transaction(function () use ($booking, $actor): array {
            $lockedBooking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $facility = Facility::whereKey($lockedBooking->facility_id)->lockForUpdate()->firstOrFail();

            $sessions = BookingSession::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('status', 'active')
                ->orderBy('session_number')
                ->get();

            $windows = $sessions->isNotEmpty()
                ? $sessions->map(fn (BookingSession $s) => [
                    'session_id' => $s->id,
                    'number' => $s->session_number,
                    'start_at' => CarbonImmutable::instance($s->start_at),
                    'end_at' => CarbonImmutable::instance($s->end_at),
                ])->all()
                : [[
                    'session_id' => null,
                    'number' => 1,
                    'start_at' => CarbonImmutable::instance($lockedBooking->start_at),
                    'end_at' => CarbonImmutable::instance($lockedBooking->end_at),
                ]];

            $createdTasks = [];
            $issuedTokens = [];

            foreach ($windows as $window) {
                $existing = MaintenanceTask::query()
                    ->where('booking_id', $lockedBooking->id)
                    ->where('task_type', 'post_booking')
                    ->where('status', '!=', 'cancelled')
                    ->when(
                        $window['session_id'] === null,
                        fn ($q) => $q->whereNull('booking_session_id'),
                        fn ($q) => $q->where('booking_session_id', $window['session_id']),
                    )
                    ->first();

                if ($existing) {
                    $createdTasks[] = $existing;
                    continue;
                }

                $this->assertFacilityConfigured($facility);

                $handoverMinutes = $facility->handover_minutes ?? 0;
                $durationMinutes = $facility->maintenance_duration_minutes;

                $handoverStart = $window['end_at'];
                $handoverEnd = $handoverMinutes > 0
                    ? $handoverStart->addMinutes($handoverMinutes)
                    : $handoverStart;
                $maintStart = $handoverEnd;
                $maintEnd = $maintStart->addMinutes($durationMinutes);

                $sessionSuffix = count($windows) > 1 ? " (Sesi {$window['number']})" : '';
                $task = MaintenanceTask::create([
                    'task_code' => $this->generateUniqueTaskCode(),
                    'facility_id' => $facility->id,
                    'booking_id' => $lockedBooking->id,
                    'booking_session_id' => $window['session_id'],
                    'title' => "Maintenance {$facility->name} — {$lockedBooking->booking_code}{$sessionSuffix}",
                    'task_type' => 'post_booking',
                    'handover_start_at' => $handoverMinutes > 0 ? $handoverStart : null,
                    'handover_end_at' => $handoverMinutes > 0 ? $handoverEnd : null,
                    'scheduled_start_at' => $maintStart,
                    'scheduled_end_at' => $maintEnd,
                    'handover_minutes' => $handoverMinutes,
                    'duration_minutes' => $durationMinutes,
                    'status' => 'scheduled',
                    'assignment_status' => 'unassigned',
                    'created_by' => $actor?->id,
                ]);

                if ($handoverMinutes > 0) {
                    FacilityBlock::create([
                        'facility_id' => $facility->id,
                        'start_at' => $handoverStart,
                        'end_at' => $handoverEnd,
                        'reason' => "Pengosongan & serah terima pasca {$lockedBooking->booking_code}{$sessionSuffix}",
                        'block_type' => 'handover',
                        'maintenance_task_id' => $task->id,
                        'is_active' => true,
                        'created_by' => $actor?->id,
                    ]);
                }

                FacilityBlock::create([
                    'facility_id' => $facility->id,
                    'start_at' => $maintStart,
                    'end_at' => $maintEnd,
                    'reason' => "Maintenance terjadwal pasca {$lockedBooking->booking_code}{$sessionSuffix}",
                    'block_type' => 'maintenance',
                    'maintenance_task_id' => $task->id,
                    'is_active' => true,
                    'created_by' => $actor?->id,
                ]);

                MaintenanceStatusHistory::create([
                    'maintenance_task_id' => $task->id,
                    'old_status' => null,
                    'new_status' => 'scheduled',
                    'actor_type' => $actor ? 'user' : 'system',
                    'actor_user_id' => $actor?->id,
                    'note' => "Maintenance otomatis dibuat dari peminjaman {$lockedBooking->booking_code}{$sessionSuffix}.",
                    'created_at' => now(),
                ]);

                // Alur MVP menggunakan pemeriksaan langsung oleh BAU. Penugasan lama tetap
                // dapat diaktifkan secara eksplisit untuk kompatibilitas data historis.
                $tokens = config('maintenance.auto_assign_staff', false)
                    ? $this->assignmentService->autoAssign($task, $actor)
                    : [];
                $issuedTokens += $tokens;
                $createdTasks[] = $task->fresh();
            }

            ActivityLog::create([
                'user_id' => $actor?->id,
                'action' => 'maintenance_task.auto_scheduled',
                'subject_type' => Booking::class,
                'subject_id' => $lockedBooking->id,
                'description' => 'Jadwal maintenance pasca peminjaman disinkronkan untuk '.count($createdTasks).' sesi.',
            ]);

            return [
                'tasks' => $createdTasks,
                'tokens' => $issuedTokens,
            ];
        });
    }

    /** Ubah durasi handover/maintenance oleh Admin BAU dengan alasan tercatat serta sinkronisasi blokir. */
    public function adjustDuration(
        MaintenanceTask $task,
        int $newDurationMinutes,
        User $actor,
        string $reason,
        ?int $newHandoverMinutes = null,
    ): MaintenanceTask {
        if ($newDurationMinutes < 15 || $newDurationMinutes > 1440) {
            throw ValidationException::withMessages([
                'duration_minutes' => ['Durasi maintenance harus antara 15 menit hingga 1440 menit (24 jam).'],
            ]);
        }

        return DB::transaction(function () use ($task, $newDurationMinutes, $actor, $reason, $newHandoverMinutes): MaintenanceTask {
            $lockedTask = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            if (! $lockedTask->isOpen()) {
                throw ValidationException::withMessages(['task' => ['Durasi tugas yang sudah selesai/dibatalkan tidak dapat diubah.']]);
            }

            $handoverMinutes = $newHandoverMinutes !== null ? max(0, $newHandoverMinutes) : $lockedTask->handover_minutes;
            $baseEnd = $lockedTask->handover_start_at
                ? CarbonImmutable::instance($lockedTask->handover_start_at)
                : CarbonImmutable::instance($lockedTask->scheduled_start_at)->subMinutes($lockedTask->handover_minutes);

            $handoverEnd = $handoverMinutes > 0 ? $baseEnd->addMinutes($handoverMinutes) : $baseEnd;
            $maintStart = $handoverEnd;
            $maintEnd = $maintStart->addMinutes($newDurationMinutes);

            $lockedTask->update([
                'handover_start_at' => $handoverMinutes > 0 ? $baseEnd : null,
                'handover_end_at' => $handoverMinutes > 0 ? $handoverEnd : null,
                'scheduled_start_at' => $maintStart,
                'scheduled_end_at' => $maintEnd,
                'handover_minutes' => $handoverMinutes,
                'duration_minutes' => $newDurationMinutes,
                'duration_adjustment_reason' => $reason,
            ]);

            $handoverBlock = $lockedTask->blocks()->where('block_type', 'handover')->where('is_active', true)->first();
            if ($handoverMinutes > 0) {
                if ($handoverBlock) {
                    $handoverBlock->update(['start_at' => $baseEnd, 'end_at' => $handoverEnd]);
                } else {
                    FacilityBlock::create([
                        'facility_id' => $lockedTask->facility_id,
                        'start_at' => $baseEnd,
                        'end_at' => $handoverEnd,
                        'reason' => "Pengosongan & serah terima {$lockedTask->task_code}",
                        'block_type' => 'handover',
                        'maintenance_task_id' => $lockedTask->id,
                        'is_active' => true,
                        'created_by' => $actor->id,
                    ]);
                }
            } elseif ($handoverBlock) {
                $handoverBlock->update([
                    'is_active' => false,
                    'released_at' => now(),
                    'released_by' => $actor->id,
                ]);
            }

            $maintBlock = $lockedTask->blocks()->where('block_type', 'maintenance')->where('is_active', true)->first();
            if ($maintBlock) {
                $maintBlock->update(['start_at' => $maintStart, 'end_at' => $maintEnd]);
            }

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $lockedTask->status,
                'new_status' => $lockedTask->status,
                'actor_type' => 'user',
                'actor_user_id' => $actor->id,
                'note' => "Durasi diubah menjadi {$newDurationMinutes} menit (handover {$handoverMinutes} menit). Alasan: {$reason}",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'maintenance_task.duration_adjusted',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $lockedTask->id,
                'description' => "Durasi {$lockedTask->task_code} disesuaikan ke {$newDurationMinutes} menit: {$reason}",
            ]);

            return $lockedTask->fresh(['blocks', 'activeAssignments']);
        });
    }

    /** Buat blokir/tugas maintenance manual oleh BAU dari Kalender Maintenance. */
    public function createManualMaintenanceOrBlock(
        Facility $facility,
        CarbonInterface $startAt,
        CarbonInterface $endAt,
        string $blockType,
        string $reason,
        User $actor,
        bool $withTask = true,
    ): array {
        return DB::transaction(function () use ($facility, $startAt, $endAt, $blockType, $reason, $actor, $withTask): array {
            $start = CarbonImmutable::instance($startAt);
            $end = CarbonImmutable::instance($endAt);
            if ($end->lte($start)) {
                throw ValidationException::withMessages(['end_at' => ['Waktu selesai harus setelah waktu mulai.']]);
            }

            $task = null;
            $tokens = [];

            if ($withTask || in_array($blockType, ['maintenance', 'cleaning', 'repair'], true)) {
                $task = MaintenanceTask::create([
                    'task_code' => $this->generateUniqueTaskCode(),
                    'facility_id' => $facility->id,
                    'title' => ($blockType === 'repair' ? 'Perbaikan ' : ($blockType === 'cleaning' ? 'Pembersihan ' : 'Maintenance ')).$facility->name,
                    'task_type' => $blockType === 'repair' ? 'repair' : 'preventive',
                    'scheduled_start_at' => $start,
                    'scheduled_end_at' => $end,
                    'handover_minutes' => 0,
                    'duration_minutes' => max(15, (int) $start->diffInMinutes($end)),
                    'status' => $blockType === 'repair' ? 'repair_required' : 'scheduled',
                    'assignment_status' => 'unassigned',
                    'safety_hold' => $blockType === 'repair',
                    'notes' => $reason,
                    'created_by' => $actor->id,
                ]);

                MaintenanceStatusHistory::create([
                    'maintenance_task_id' => $task->id,
                    'old_status' => null,
                    'new_status' => $task->status,
                    'actor_type' => 'user',
                    'actor_user_id' => $actor->id,
                    'note' => "Dibuat manual dari kalender BAU: {$reason}",
                    'created_at' => now(),
                ]);

                $tokens = config('maintenance.auto_assign_staff', false)
                    ? $this->assignmentService->autoAssign($task, $actor)
                    : [];
            }

            $block = FacilityBlock::create([
                'facility_id' => $facility->id,
                'start_at' => $start,
                'end_at' => $end,
                'reason' => $reason,
                'block_type' => $blockType,
                'maintenance_task_id' => $task?->id,
                'is_active' => true,
                'created_by' => $actor->id,
            ]);

            ActivityLog::create([
                'user_id' => $actor->id,
                'action' => 'facility_block.created',
                'subject_type' => FacilityBlock::class,
                'subject_id' => $block->id,
                'description' => "Blokir {$blockType} ditambahkan pada {$facility->name}: {$reason}",
            ]);

            return [
                'block' => $block,
                'task' => $task?->fresh(),
                'tokens' => $tokens,
            ];
        });
    }

    /** Batalkan tugas maintenance belum dimulai saat booking batal/expired tanpa menghapus riwayat terverifikasi. */
    public function handleBookingCancelled(Booking $booking, ?User $actor = null, string $reason = 'Peminjaman dibatalkan'): void
    {
        DB::transaction(function () use ($booking, $actor, $reason): void {
            $tasks = MaintenanceTask::query()
                ->where('booking_id', $booking->id)
                ->lockForUpdate()
                ->get();

            foreach ($tasks as $task) {
                $hasReports = $task->reports()->exists();
                if ($task->status !== 'scheduled' || $hasReports
                    || ($task->session?->start_at ?? $booking->start_at)->lessThanOrEqualTo(now())) {
                    continue;
                }

                $oldStatus = $task->status;
                $task->update([
                    'status' => 'cancelled',
                    'assignment_status' => 'cancelled',
                ]);

                $task->activeAssignments()->update([
                    'status' => 'cancelled',
                    'token_revoked_at' => now(),
                    'change_reason' => $reason,
                    'changed_by' => $actor?->id,
                    'changed_at' => now(),
                ]);

                $task->blocks()->where('is_active', true)->update([
                    'is_active' => false,
                    'released_at' => now(),
                    'released_by' => $actor?->id,
                ]);

                MaintenanceStatusHistory::create([
                    'maintenance_task_id' => $task->id,
                    'old_status' => $oldStatus,
                    'new_status' => 'cancelled',
                    'actor_type' => $actor ? 'user' : 'system',
                    'actor_user_id' => $actor?->id,
                    'note' => $reason,
                    'created_at' => now(),
                ]);
            }
        });
    }

    /** Sinkronkan ulang maintenance saat jadwal booking diubah tanpa merusak riwayat yang sudah berjalan. */
    public function handleBookingRescheduled(Booking $booking, ?User $actor = null, string $reason = 'Jadwal peminjaman diperbarui'): array
    {
        $started = MaintenanceTask::query()->where('booking_id', $booking->id)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($booking) {
                $query->where('scheduled_start_at', '<=', now())
                    ->orWhereHas('reports')
                    ->orWhereHas('session', fn ($session) => $session->where('start_at', '<=', now()));
                if ($booking->start_at?->lessThanOrEqualTo(now())) {
                    $query->orWhereNull('booking_session_id');
                }
            })->exists();
        if ($started) {
            throw ValidationException::withMessages(['booking' => ['Jadwal tidak dapat diubah karena pemeriksaan maintenance telah dimulai atau memiliki laporan.']]);
        }
        return DB::transaction(function () use ($booking, $actor, $reason): array {
            $this->handleBookingCancelled($booking, $actor, $reason);

            return $this->scheduleForBooking($booking->fresh(), $actor);
        });
    }

    public function generateUniqueTaskCode(): string
    {
        do {
            $code = 'MNT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (MaintenanceTask::where('task_code', $code)->exists());

        return $code;
    }
}

