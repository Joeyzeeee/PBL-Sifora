<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Facility;
use App\Support\StagingDemoMode;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicCalendarController
{
    /**
     * Tampilkan kalender peminjaman fasilitas yang sudah disetujui (read-only) untuk pengunjung & mitra eksternal.
     */
    public function __invoke(Request $request, StagingDemoMode $demo): View
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $monthParam = (string) $request->query('month', now($tz)->format('Y-m'));
        $rawView = (string) $request->query('view', 'month');
        $viewMode = in_array($rawView, ['month', 'week', 'list'], true) ? $rawView : 'month';
        $facilityId = $request->query('facility');

        try {
            $monthStart = CarbonImmutable::createFromFormat('Y-m', $monthParam, $tz)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now($tz)->toImmutable()->startOfMonth();
        }

        $refDate = (string) $request->query('ref_date', now($tz)->toDateString());
        try {
            $anchor = CarbonImmutable::parse($refDate, $tz);
        } catch (\Throwable) {
            $anchor = now($tz)->toImmutable();
        }

        if ($viewMode === 'week') {
            $rangeStart = $anchor->startOfWeek();
            $rangeEnd = $anchor->endOfWeek();
        } else {
            $rangeStart = $monthStart;
            $rangeEnd = $monthStart->endOfMonth();
        }

        $facilitiesQuery = Facility::query()->active()->orderBy('name');
        $demo->constrainVisitorFacilities($facilitiesQuery, $request);
        $facilities = $facilitiesQuery->get(['id', 'code', 'name', 'location']);

        $allowedFacilityIds = $facilities->pluck('id')->all();
        if ($facilityId && ! in_array($facilityId, $allowedFacilityIds, true)) {
            $facilityId = null;
        }

        $bookings = Booking::query()
            ->with([
                'facility:id,code,name,location',
                'sessions' => fn ($q) => $q->where('status', 'active')->orderBy('start_at'),
            ])
            ->whereIn('status', ['approved', 'completed'])
            ->whereIn('facility_id', $allowedFacilityIds ?: [''])
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('start_at', '<=', $rangeEnd->endOfDay())
            ->where('end_at', '>=', $rangeStart->startOfDay())
            ->orderBy('start_at')
            ->get();

        $eventsByDay = [];
        $unifiedList = [];

        foreach ($bookings as $booking) {
            $eventSessions = $booking->sessions->isNotEmpty()
                ? $booking->sessions
                : collect([[
                    'start_at' => $booking->start_at,
                    'end_at' => $booking->end_at,
                    'session_number' => 1,
                ]]);

            foreach ($eventSessions as $session) {
                $sStart = is_array($session) ? $session['start_at'] : $session->start_at;
                $sEnd = is_array($session) ? $session['end_at'] : $session->end_at;
                if (! $sStart || ! $sEnd) {
                    continue;
                }

                $localStart = $sStart->copy()->timezone($tz);
                $localEnd = $sEnd->copy()->timezone($tz);

                if ($localEnd->lt($rangeStart->startOfDay()) || $localStart->gt($rangeEnd->endOfDay())) {
                    continue;
                }

                $dayKey = $localStart->format('Y-m-d');
                $ev = [
                    'id' => 'booking_'.$booking->id.'_'.($session['session_number'] ?? $session->session_number ?? 1),
                    'kind_label' => 'Peminjaman Disetujui',
                    'title' => $booking->event_name,
                    'facility_name' => $booking->facility?->name ?? '-',
                    'location' => $booking->facility?->location,
                    'start_at' => $localStart,
                    'time_str' => $localStart->format('H:i').' - '.$localEnd->format('H:i').' WIB',
                    'date_str' => $localStart->translatedFormat('l, d F Y'),
                    'day_key' => $dayKey,
                ];

                $eventsByDay[$dayKey][] = $ev;
                $unifiedList[] = $ev;
            }
        }

        usort($unifiedList, fn ($a, $b) => $a['start_at'] <=> $b['start_at']);

        $todayStr = now($tz)->toDateString();
        $gridDays = [];

        if ($viewMode === 'week') {
            $cursor = $rangeStart->copy();
            while ($cursor->lte($rangeEnd)) {
                $dk = $cursor->format('Y-m-d');
                $gridDays[] = [
                    'date' => $cursor,
                    'date_str' => $dk,
                    'day_num' => $cursor->format('j'),
                    'day_name' => $cursor->translatedFormat('D'),
                    'is_current_month' => true,
                    'is_today' => ($dk === $todayStr),
                    'events' => $eventsByDay[$dk] ?? [],
                ];
                $cursor = $cursor->addDay();
            }
        } else {
            $gridStart = $monthStart->startOfWeek();
            $gridEnd = $monthStart->endOfMonth()->endOfWeek();
            $cursor = $gridStart->copy();
            while ($cursor->lte($gridEnd)) {
                $dk = $cursor->format('Y-m-d');
                $gridDays[] = [
                    'date' => $cursor,
                    'date_str' => $dk,
                    'day_num' => $cursor->format('j'),
                    'day_name' => $cursor->translatedFormat('D'),
                    'is_current_month' => ($cursor->month === $monthStart->month),
                    'is_today' => ($dk === $todayStr),
                    'events' => $eventsByDay[$dk] ?? [],
                ];
                $cursor = $cursor->addDay();
            }
        }

        return view('public.calendar', [
            'facilities' => $facilities,
            'monthParam' => $monthStart->format('Y-m'),
            'viewMode' => $viewMode,
            'selectedFacilityId' => $facilityId,
            'refDate' => $anchor->toDateString(),
            'gridDays' => $gridDays,
            'unifiedList' => $unifiedList,
            'prevMonth' => $monthStart->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->addMonth()->format('Y-m'),
            'prevWeek' => $anchor->subWeek()->toDateString(),
            'nextWeek' => $anchor->addWeek()->toDateString(),
            'currentPeriodLabel' => $viewMode === 'week'
                ? $rangeStart->translatedFormat('d M').' - '.$rangeEnd->translatedFormat('d M Y')
                : $monthStart->translatedFormat('F Y'),
        ]);
    }
}
