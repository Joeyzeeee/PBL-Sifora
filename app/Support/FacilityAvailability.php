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
            })
            ->whereNotExists(function (QueryBuilder $sub) use ($startIso, $endIso, $now) {
                $sub->selectRaw('1')
                    ->from('bookings')
                    ->whereColumn('bookings.facility_id', 'facilities.id')
                    ->where('bookings.start_at', '<', $endIso)
                    ->where('bookings.end_at', '>', $startIso);
                self::applyHolding($sub, $now);
            });

        return $facilities;
    }

    /**
     * Alasan fasilitas tidak tersedia pada jendela waktu, atau null bila tersedia.
     */
    public static function reason(Facility $facility, CarbonInterface $start, CarbonInterface $end): ?string
    {
        if (! self::withinOperatingHours($facility, $start, $end)) {
            return self::REASON_CLOSED_HOURS;
        }

        $startIso = $start->toDateTimeString();
        $endIso = $end->toDateTimeString();

        $blocked = DB::table('facility_blocks')
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso)
            ->exists();

        if ($blocked) {
            return self::REASON_BLOCKED;
        }

        $bookingQuery = DB::table('bookings')
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso);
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

        $blocks = DB::table('facility_blocks')
            ->select(['start_at', 'end_at'])
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso)
            ->get();

        foreach ($blocks as $row) {
            $ranges[] = self::range($row, $dayStart, $dayEnd, self::REASON_BLOCKED, $tz);
        }

        $bookingQuery = DB::table('bookings')
            ->select(['start_at', 'end_at', 'status', 'applicant_type', 'user_id', 'payment_due_at'])
            ->where('facility_id', $facility->getKey())
            ->where('start_at', '<', $endIso)
            ->where('end_at', '>', $startIso);

        foreach ($bookingQuery->get() as $row) {
            if ($state = self::bookingState($row)) {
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
        $rows = DB::table('bookings')->where('facility_id', $booking->facility_id)
            ->where('id', '!=', $booking->id)
            ->where('start_at', '<', $end)->where('end_at', '>', $start)
            ->get(['status', 'applicant_type', 'user_id', 'payment_due_at']);
        foreach ($rows as $row) {
            if ($state = self::bookingState($row)) {
                $counts[$state]++;
            }
        }
        $counts['blocked'] = DB::table('facility_blocks')->where('facility_id', $booking->facility_id)
            ->where('start_at', '<', $end)->where('end_at', '>', $start)->count();

        return $counts;
    }

    /**
     * Status fasilitas pada satu waktu untuk banyak fasilitas sekaligus
     * (2 query, tanpa N+1): open | in_use | blocked | closed.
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

        $blocked = DB::table('facility_blocks')
            ->whereIn('facility_id', $ids)
            ->where('start_at', '<=', $atIso)
            ->where('end_at', '>', $atIso)
            ->pluck('facility_id')
            ->flip();

        $bookingQuery = DB::table('bookings')
            ->whereIn('facility_id', $ids)
            ->where('start_at', '<=', $atIso)
            ->where('end_at', '>', $atIso);
        self::applyHolding($bookingQuery, $atIso);
        $inUse = $bookingQuery->pluck('facility_id')->flip();

        $time = $at->format('H:i:s');
        $map = [];

        foreach ($facilities as $facility) {
            $open = $facility->opening_time ? substr($facility->opening_time, 0, 8) : null;
            $close = $facility->closing_time ? substr($facility->closing_time, 0, 8) : null;

            $map[$facility->getKey()] = match (true) {
                ($open !== null && $time < $open) || ($close !== null && $time >= $close) => 'closed',
                $blocked->has($facility->getKey()) => 'blocked',
                $inUse->has($facility->getKey()) => 'in_use',
                default => 'open',
            };
        }

        return $map;
    }

    /**
     * Terapkan aturan "booking yang menahan slot" pada query tabel bookings.
     */
    private static function applyHolding(QueryBuilder $query, string $nowIso): void
    {
        $query->whereNotIn('bookings.status', self::RELEASED_STATUSES)
            ->where(fn (QueryBuilder $w) => $w->whereNotIn('bookings.status', ['submitted', 'under_review'])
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
            && in_array($booking->status, ['submitted', 'under_review'], true)) {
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
