<?php

namespace App\Support;

use App\Models\Facility;
use App\Models\Booking;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu-satunya tempat aturan "apakah fasilitas tersedia" untuk halaman publik.
 *
 * Semua pemeriksaan dilakukan di database (bukan JavaScript):
 *  - jam operasional fasilitas,
 *  - facility_blocks yang beririsan,
 *  - booking yang menahan slot.
 *
 * Aturan "menahan slot":
 *  - Booking dengan status di RELEASED_STATUSES tidak menahan slot.
 *  - Status lain menahan slot (sengaja konservatif: status yang belum dikenal
 *    dianggap menahan, supaya fasilitas tidak keliru ditawarkan).
 *  - awaiting_payment guest hanya menahan selama payment_due_at belum lewat.
 *    Booking internal lama tanpa tenggat tetap diperlakukan konservatif.
 */
final class FacilityAvailability
{
    /** Status booking yang TIDAK menahan slot. */
    public const RELEASED_STATUSES = ['draft', 'rejected', 'cancelled', 'expired', 'payment_expired'];

    public const AWAITING_PAYMENT = 'awaiting_payment';

    public const REASON_CLOSED_HOURS = 'closed_hours';
    public const REASON_INACTIVE = 'inactive';

    public const REASON_BLOCKED = 'blocked';

    public const REASON_BOOKED = 'booked';
    public const REASON_PENDING = 'pending';
    public const REASON_HELD = 'held';

    /**
     * Validasi input tanggal/jam publik menjadi jendela waktu.
     *
     * @return array{0: ?array{start: CarbonInterface, end: CarbonInterface}, 1: array<string, string>}
     *         [jendela|null, pesan error per field: date|start|end]
     */
    public static function parseWindow(?string $date, ?string $start, ?string $end): array
    {
        $date = trim((string) $date);
        $start = trim((string) $start);
        $end = trim((string) $end);

        if ($date === '' && $start === '' && $end === '') {
            return [null, []];
        }

        $errors = [];

        if ($date === '') {
            $errors['date'] = 'Pilih tanggal penggunaan.';
        } elseif (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $errors['date'] = 'Format tanggal tidak valid.';
        }

        foreach (['start' => [$start, 'jam mulai'], 'end' => [$end, 'jam selesai']] as $field => [$value, $label]) {
            if ($value === '') {
                $errors[$field] = 'Isi '.$label.'.';
            } elseif (! preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value)) {
                $errors[$field] = 'Format '.$label.' tidak valid.';
            }
        }

        if ($errors) {
            return [null, $errors];
        }

        $tz = config('app.timezone');
        $startAt = Carbon::createFromFormat('Y-m-d H:i', $date.' '.substr($start, 0, 5), $tz);
        $endAt = Carbon::createFromFormat('Y-m-d H:i', $date.' '.substr($end, 0, 5), $tz);

        if ($endAt->lessThanOrEqualTo($startAt)) {
            return [null, ['end' => 'Jam selesai harus setelah jam mulai.']];
        }

        if ($startAt->isPast()) {
            return [null, ['date' => 'Waktu yang dipilih sudah lewat.']];
        }

        return [['start' => $startAt, 'end' => $endAt], []];
    }

    /**
     * Batasi query Facility ke fasilitas yang tersedia pada jendela waktu.
     */
    public static function constrain(EloquentBuilder $facilities, CarbonInterface $start, CarbonInterface $end): EloquentBuilder
    {
        $startIso = $start->toDateTimeString();
        $endIso = $end->toDateTimeString();
        $startTime = $start->format('H:i:s');
        $endTime = $end->format('H:i:s');
        $now = Carbon::now()->toDateTimeString();

        $facilities
            ->where('facilities.status', Facility::STATUS_ACTIVE)
            ->where(fn ($q) => $q->whereNull('facilities.opening_time')
                ->orWhere('facilities.opening_time', '<=', $startTime))
            ->where(fn ($q) => $q->whereNull('facilities.closing_time')
                ->orWhere('facilities.closing_time', '>=', $endTime))
            ->whereNotExists(function (QueryBuilder $sub) use ($startIso, $endIso) {
                $sub->selectRaw('1')
                    ->from('facility_blocks')
                    ->whereColumn('facility_blocks.facility_id', 'facilities.id')
                    ->where('facility_blocks.start_at', '<', $endIso)
                    ->where('facility_blocks.end_at', '>', $startIso);
                self::applyActiveBlockFilter($sub);
            })
            ->whereNotExists(function (QueryBuilder $sub) use ($startIso, $endIso, $now) {
                $sub->selectRaw('1')
                    ->from('bookings')
                    ->whereColumn('bookings.facility_id', 'facilities.id');
                self::applyBookingWindowFilter($sub, $startIso, $endIso);
                self::applyHolding($sub, $now);
            });

        if (self::hasMaintenanceTasksTable()) {
            $facilities->whereNotExists(function (QueryBuilder $sub) use ($endIso, $now) {
                $sub->selectRaw('1')
                    ->from('maintenance_tasks')
                    ->whereColumn('maintenance_tasks.facility_id', 'facilities.id');
                self::applyBlockingMaintenanceFilter($sub, $endIso, $now);
            });
        }

        return $facilities;
    }

    /**
     * Alasan fasilitas tidak tersedia pada jendela waktu, atau null bila tersedia.
     */
    public static function reason(Facility $facility, CarbonInterface $start, CarbonInterface $end): ?string
    {
        if ($facility->status !== Facility::STATUS_ACTIVE) {
            return self::REASON_INACTIVE;
        }
        if (! self::withinOperatingHours($facility, $start, $end)) {
            return self::REASON_CLOSED_HOURS;
        }

        $startIso = $start->toDateTimeString();
        $endIso = $end->toDateTimeString();
        $nowIso = Carbon::now()->toDateTimeString();

        $blockQuery = DB::table('facility_blocks')
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso);
        self::applyActiveBlockFilter($blockQuery);

        if ($blockQuery->exists() || self::blockingMaintenanceTask($facility, $end, Carbon::now()) !== null) {
            return self::REASON_BLOCKED;
        }

        $bookingQuery = DB::table('bookings')
            ->where('facility_id', $facility->getKey());
        self::applyBookingWindowFilter($bookingQuery, $startIso, $endIso);
        $states = $bookingQuery->get(['status', 'applicant_type', 'user_id', 'payment_due_at'])
            ->map(fn ($row) => self::bookingState($row))
            ->filter();

        foreach ([self::REASON_BOOKED, self::REASON_HELD, self::REASON_PENDING] as $state) {
            if ($states->contains($state)) {
                return $state;
            }
        }

        return null;
    }

    public static function withinOperatingHours(Facility $facility, CarbonInterface $start, CarbonInterface $end): bool
    {
        $open = $facility->opening_time ? substr($facility->opening_time, 0, 8) : null;
        $close = $facility->closing_time ? substr($facility->closing_time, 0, 8) : null;

        if ($open !== null && $start->format('H:i:s') < $open) {
            return false;
        }

        if ($close !== null && $end->format('H:i:s') > $close) {
            return false;
        }

        return true;
    }

    /**
     * Rentang terisi pada satu hari. Hanya jam yang dikembalikan: tidak ada
     * identitas pemohon, nama kegiatan, maupun alasan pemblokiran.
     *
     * @return list<array{start: CarbonInterface, end: CarbonInterface, type: string}>
     */
    public static function busyRanges(Facility $facility, CarbonInterface $day): array
    {
        $tz = config('app.timezone');
        $dayStart = Carbon::parse($day->format('Y-m-d'), $tz)->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();
        $startIso = $dayStart->toDateTimeString();
        $endIso = $dayEnd->toDateTimeString();

        $ranges = [];

        $blockQuery = DB::table('facility_blocks')
            ->select(['start_at', 'end_at'])
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso);
        self::applyActiveBlockFilter($blockQuery);

        foreach ($blockQuery->get() as $row) {
            $ranges[] = self::range($row, $dayStart, $dayEnd, self::REASON_BLOCKED, $tz);
        }

        if (self::hasMaintenanceTasksTable()) {
            $now = Carbon::now($tz);
            $openHoldTasks = DB::table('maintenance_tasks')
                ->where('facility_id', $facility->getKey())
                ->whereIn('status', ['scheduled', 'in_progress', 'pending_verification', 'revision_required', 'repair_required']);
            self::excludeInvalidLegacyTasks($openHoldTasks, $now->toDateTimeString());
            $openHoldTasks = $openHoldTasks->get(['status', 'safety_hold', 'handover_start_at', 'scheduled_start_at', 'scheduled_end_at']);

            foreach ($openHoldTasks as $task) {
                $scheduledEnd = Carbon::parse($task->scheduled_end_at)->setTimezone($tz);
                $isSafetyOrRepair = (bool) $task->safety_hold || $task->status === 'repair_required';
                if (! $isSafetyOrRepair && $scheduledEnd->greaterThan($now)) {
                    continue;
                }

                $anchor = $isSafetyOrRepair
                    ? Carbon::parse($task->handover_start_at ?? $task->scheduled_start_at)->setTimezone($tz)->min($now->copy()->startOfDay())
                    : $scheduledEnd;

                if ($dayEnd->greaterThan($anchor)) {
                    $ranges[] = [
                        'start' => $anchor->lessThan($dayStart) ? $dayStart->copy() : $anchor,
                        'end' => $dayEnd->copy(),
                        'type' => self::REASON_BLOCKED,
                    ];
                }
            }
        }

        $bookingQuery = DB::table('bookings')
            ->select(['id', 'start_at', 'end_at', 'status', 'applicant_type', 'user_id', 'payment_due_at'])
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso);

        $rows = $bookingQuery->get();
        $sessionRows = collect();
        if (self::hasBookingSessionsTable() && $rows->isNotEmpty()) {
            $sessionRows = DB::table('booking_sessions')
                ->whereIn('booking_id', $rows->pluck('id')->all())
                ->where('status', 'active')
                ->get(['booking_id', 'start_at', 'end_at'])
                ->groupBy('booking_id');
        }

        foreach ($rows as $row) {
            $state = self::bookingState($row);
            if (! $state) {
                continue;
            }
            $sessions = $sessionRows->get($row->id);
            if ($sessions && $sessions->isNotEmpty()) {
                foreach ($sessions as $session) {
                    if ($session->start_at < $endIso && $session->end_at > $startIso) {
                        $ranges[] = self::range($session, $dayStart, $dayEnd, $state, $tz);
                    }
                }
            } else {
                $ranges[] = self::range($row, $dayStart, $dayEnd, $state, $tz);
            }
        }

        usort($ranges, fn ($a, $b) => $a['start'] <=> $b['start']);

        return $ranges;
    }

    /**
     * Slot satu jam untuk kalender publik; identitas peminjam tidak disertakan.
     *
     * @return list<array{start: string, end: string, status: string}>
     */
    public static function dailySlots(Facility $facility, CarbonInterface $day, ?array $busy = null): array
    {
        $date = $day->format('Y-m-d');
        $tz = config('app.timezone');
        $open = Carbon::createFromFormat('Y-m-d H:i', $date.' '.substr($facility->opening_time ?: '07:00', 0, 5), $tz);
        $close = Carbon::createFromFormat('Y-m-d H:i', $date.' '.substr($facility->closing_time ?: '17:00', 0, 5), $tz);
        $busy ??= self::busyRanges($facility, $day);
        $slots = [];

        for ($start = $open->copy(); $start->lessThan($close); $start->addHour()) {
            $end = $start->copy()->addHour();
            if ($end->greaterThan($close)) {
                $end = $close->copy();
            }

            $overlaps = collect($busy)->filter(fn (array $range) => $range['start']->lessThan($end) && $range['end']->greaterThan($start));
            $state = match (true) {
                $overlaps->contains('type', self::REASON_BLOCKED) => 'blocked',
                $overlaps->contains('type', self::REASON_BOOKED) => 'booked',
                $overlaps->contains('type', self::REASON_HELD) => 'held',
                $overlaps->contains('type', self::REASON_PENDING) => 'pending',
                $start->isPast() => 'past',
                default => 'available',
            };
            $slots[] = [
                'start' => $start->format('H:i'),
                'end' => $end->format('H:i'),
                'status' => $state,
            ];
        }

        return $slots;
    }

    /** Ringkasan overlap untuk reviewer tanpa mengungkap data pemohon lain. */
    public static function conflictCounts(Booking $booking): array
    {
        $counts = ['pending' => 0, 'held' => 0, 'booked' => 0, 'blocked' => 0];
        $start = $booking->start_at->toDateTimeString();
        $end = $booking->end_at->toDateTimeString();
        $bookingQuery = DB::table('bookings')->where('facility_id', $booking->facility_id)
            ->where('id', '!=', $booking->id);
        self::applyBookingWindowFilter($bookingQuery, $start, $end);
        $rows = $bookingQuery->get(['status', 'applicant_type', 'user_id', 'payment_due_at']);
        foreach ($rows as $row) {
            if ($state = self::bookingState($row)) {
                $counts[$state]++;
            }
        }
        $blockQuery = DB::table('facility_blocks')->where('facility_id', $booking->facility_id)
            ->where('start_at', '<', $end)->where('end_at', '>', $start);
        self::applyActiveBlockFilter($blockQuery);
        $counts['blocked'] = $blockQuery->count();

        if (self::blockingMaintenanceTask($booking->facility, $booking->end_at, Carbon::now()) !== null) {
            $counts['blocked']++;
        }

        return $counts;
    }

    /**
     * Status fasilitas pada satu waktu untuk banyak fasilitas sekaligus
     * (query batch, tanpa N+1): open | in_use | blocked | closed | inactive.
     *
     * @param  Collection<int, Facility>  $facilities
     * @return array<string, string> keyed by facility id
     */
    public static function statusMap(Collection $facilities, CarbonInterface $at): array
    {
        if ($facilities->isEmpty()) {
            return [];
        }

        $ids = $facilities->map(fn (Facility $f) => $f->getKey())->all();
        $atIso = $at->toDateTimeString();

        $blockQuery = DB::table('facility_blocks')
            ->whereIn('facility_id', $ids)
            ->where('start_at', '<=', $atIso)
            ->where('end_at', '>', $atIso);
        self::applyActiveBlockFilter($blockQuery);
        $blocked = $blockQuery->pluck('facility_id')->flip();

        if (self::hasMaintenanceTasksTable()) {
            $maintBlocked = DB::table('maintenance_tasks')
                ->whereIn('facility_id', $ids)
                ->whereIn('status', ['scheduled', 'in_progress', 'pending_verification', 'revision_required', 'repair_required'])
                ->where(function (QueryBuilder $w) use ($atIso) {
                    $w->where('safety_hold', true)
                        ->orWhere('status', 'repair_required')
                        ->orWhere('scheduled_end_at', '<=', $atIso);
                });
            self::excludeInvalidLegacyTasks($maintBlocked, $atIso);
            $maintBlocked = $maintBlocked->pluck('facility_id');

            foreach ($maintBlocked as $fid) {
                $blocked[$fid] = true;
            }
        }

        $bookingQuery = DB::table('bookings')
            ->whereIn('facility_id', $ids);
        self::applyBookingWindowFilter($bookingQuery, $atIso, $at->copy()->addSecond()->toDateTimeString());
        self::applyHolding($bookingQuery, $atIso);
        $inUse = $bookingQuery->pluck('facility_id')->flip();

        $time = $at->format('H:i:s');
        $map = [];

        foreach ($facilities as $facility) {
            $open = $facility->opening_time ? substr($facility->opening_time, 0, 8) : null;
            $close = $facility->closing_time ? substr($facility->closing_time, 0, 8) : null;

            $map[$facility->getKey()] = match (true) {
                $facility->status !== Facility::STATUS_ACTIVE => 'inactive',
                ($open !== null && $time < $open) || ($close !== null && $time >= $close) => 'closed',
                $blocked->has($facility->getKey()) => 'blocked',
                $inUse->has($facility->getKey()) => 'in_use',
                default => 'open',
            };
        }

        return $map;
    }

    public static function hasActiveBlockColumn(): bool
    {
        return Schema::hasTable('facility_blocks') && Schema::hasColumn('facility_blocks', 'is_active');
    }

    public static function hasMaintenanceTasksTable(): bool
    {
        return Schema::hasTable('maintenance_tasks');
    }

    public static function hasBookingSessionsTable(): bool
    {
        return Schema::hasTable('booking_sessions');
    }

    public static function applyActiveBlockFilter(QueryBuilder $query): void
    {
        if (self::hasActiveBlockColumn()) {
            $query->where('facility_blocks.is_active', true)
                ->whereNull('facility_blocks.released_at');
        }
    }

    public static function applyBookingWindowFilter(QueryBuilder $query, string $startIso, string $endIso): void
    {
        if (! self::hasBookingSessionsTable()) {
            $query->where('bookings.start_at', '<', $endIso)
                ->where('bookings.end_at', '>', $startIso);

            return;
        }

        $query->where(function (QueryBuilder $overlap) use ($startIso, $endIso) {
            $overlap->where(function (QueryBuilder $single) use ($startIso, $endIso) {
                $single->whereNotExists(function (QueryBuilder $bs) {
                    $bs->selectRaw('1')
                        ->from('booking_sessions')
                        ->whereColumn('booking_sessions.booking_id', 'bookings.id')
                        ->where('booking_sessions.status', 'active');
                })
                    ->where('bookings.start_at', '<', $endIso)
                    ->where('bookings.end_at', '>', $startIso);
            })->orWhereExists(function (QueryBuilder $bs) use ($startIso, $endIso) {
                $bs->selectRaw('1')
                    ->from('booking_sessions')
                    ->whereColumn('booking_sessions.booking_id', 'bookings.id')
                    ->where('booking_sessions.status', 'active')
                    ->where('booking_sessions.start_at', '<', $endIso)
                    ->where('booking_sessions.end_at', '>', $startIso);
            });
        });
    }

    public static function applyBlockingMaintenanceFilter(QueryBuilder $query, string $endIso, string $nowIso): void
    {
        $query->whereIn('maintenance_tasks.status', ['scheduled', 'in_progress', 'pending_verification', 'revision_required', 'repair_required'])
            ->where(function (QueryBuilder $cond) use ($nowIso) {
                $cond->where('maintenance_tasks.safety_hold', true)
                    ->orWhere('maintenance_tasks.status', 'repair_required')
                    ->orWhere('maintenance_tasks.scheduled_end_at', '<=', $nowIso);
            })
            ->where(function (QueryBuilder $timeCond) use ($endIso) {
                $timeCond->where('maintenance_tasks.safety_hold', true)
                    ->orWhere('maintenance_tasks.status', 'repair_required')
                    ->orWhereRaw('COALESCE(maintenance_tasks.handover_start_at, maintenance_tasks.scheduled_start_at) < ?', [$endIso]);
            });
        self::excludeInvalidLegacyTasks($query, $nowIso);
    }

    /** Tugas lama dari booking yang tidak pernah efektif tidak boleh menahan tanggal baru. */
    private static function excludeInvalidLegacyTasks(QueryBuilder $query, string $nowIso): void
    {
        if (! Schema::hasTable('maintenance_reports') || ! Schema::hasTable('maintenance_task_assignments')) {
            return;
        }
        $hasFindings = Schema::hasTable('maintenance_findings');

        $query->whereNotExists(function (QueryBuilder $invalid) use ($nowIso, $hasFindings) {
            $invalid->selectRaw('1')->from('bookings')
                ->whereColumn('bookings.id', 'maintenance_tasks.booking_id')
                ->where('maintenance_tasks.task_type', 'post_booking')
                ->where('maintenance_tasks.status', 'scheduled')
                ->where('maintenance_tasks.safety_hold', false)
                ->where(function (QueryBuilder $eligibility) use ($nowIso) {
                    $eligibility->where(function (QueryBuilder $unassigned) {
                        $unassigned->where('maintenance_tasks.assignment_status', 'unassigned')
                            ->whereNotExists(fn (QueryBuilder $assignment) => $assignment->selectRaw('1')->from('maintenance_task_assignments')
                                ->whereColumn('maintenance_task_assignments.maintenance_task_id', 'maintenance_tasks.id'));
                    })->orWhere('maintenance_tasks.scheduled_end_at', '<=', $nowIso);
                })
                ->whereNotExists(fn (QueryBuilder $report) => $report->selectRaw('1')->from('maintenance_reports')
                    ->whereColumn('maintenance_reports.maintenance_task_id', 'maintenance_tasks.id'))
                ->whereNotExists(fn (QueryBuilder $payment) => $payment->selectRaw('1')->from('payments')
                    ->whereColumn('payments.booking_id', 'bookings.id')->whereIn('payments.status', ['paid', 'paid_late']))
                ->where(function (QueryBuilder $booking) use ($nowIso) {
                    $booking->whereIn('bookings.status', self::RELEASED_STATUSES)
                        ->orWhere(fn (QueryBuilder $expired) => $expired->where('bookings.status', self::AWAITING_PAYMENT)
                            ->whereNotNull('bookings.payment_due_at')
                            ->where('bookings.payment_due_at', '<=', $nowIso));
                });
            if ($hasFindings) {
                $invalid->whereNotExists(fn (QueryBuilder $finding) => $finding->selectRaw('1')->from('maintenance_findings')
                    ->whereColumn('maintenance_findings.maintenance_task_id', 'maintenance_tasks.id'));
            }
        });
    }

    /** Kembalikan tugas maintenance aktif yang masih menahan pembukaan fasilitas pada waktu $end, atau null. */
    public static function blockingMaintenanceTask(Facility $facility, CarbonInterface $end, ?CarbonInterface $now = null): ?object
    {
        if (! self::hasMaintenanceTasksTable()) {
            return null;
        }

        $nowIso = ($now ?? Carbon::now())->toDateTimeString();
        $endIso = $end->toDateTimeString();

        $query = DB::table('maintenance_tasks')
            ->where('facility_id', $facility->getKey());
        self::applyBlockingMaintenanceFilter($query, $endIso, $nowIso);

        return $query->first(['id', 'task_code', 'status', 'safety_hold', 'scheduled_end_at']);
    }

    /**
     * Terapkan aturan "booking yang menahan slot" pada query tabel bookings.
     */
    private static function applyHolding(QueryBuilder $query, string $nowIso): void
    {
        $query->whereNotIn('bookings.status', self::RELEASED_STATUSES)
            ->where(fn (QueryBuilder $w) => $w->whereNotIn('bookings.status', ['submitted', 'under_review', 'revision_required'])
                ->orWhere('bookings.applicant_type', '!=', 'external')
                ->orWhereNotNull('bookings.user_id'))
            ->where(function (QueryBuilder $w) use ($nowIso) {
                $w->where('bookings.status', '!=', self::AWAITING_PAYMENT)
                    ->orWhere(fn (QueryBuilder $legacy) => $legacy->whereNull('bookings.payment_due_at')->whereNotNull('bookings.user_id'))
                    ->orWhere('bookings.payment_due_at', '>', $nowIso);
            });
    }

    private static function bookingState(object $booking): ?string
    {
        if (in_array($booking->status, self::RELEASED_STATUSES, true)) {
            return null;
        }
        if ($booking->status === self::AWAITING_PAYMENT) {
            return $booking->payment_due_at && Carbon::parse($booking->payment_due_at)->isFuture()
                ? self::REASON_HELD : null;
        }
        if ($booking->applicant_type === 'external' && $booking->user_id === null
            && in_array($booking->status, ['submitted', 'under_review', 'revision_required'], true)) {
            return self::REASON_PENDING;
        }

        return self::REASON_BOOKED;
    }

    private static function range(object $row, CarbonInterface $dayStart, CarbonInterface $dayEnd, string $type, string $tz): array
    {
        $start = Carbon::parse($row->start_at)->setTimezone($tz);
        $end = Carbon::parse($row->end_at)->setTimezone($tz);

        return [
            'start' => $start->lessThan($dayStart) ? $dayStart->copy() : $start,
            'end' => $end->greaterThan($dayEnd) ? $dayEnd->copy() : $end,
            'type' => $type,
        ];
    }
}
