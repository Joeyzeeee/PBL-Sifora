<?php

namespace App\Services\Dashboard;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\MaintenanceTask;
use App\Support\FacilityAvailability;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BauDashboardMetricsService
{
    /**
     * Hitung seluruh metrik dashboard BAU secara akurat dari database.
     *
     * @return array<string, mixed>
     */
    public function getMetrics(string $period = '30d', ?array $visibleBookingIds = null): array
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = Carbon::now($tz);

        // 1. Validasi dan tentukan rentang tanggal periode
        $startDate = match ($period) {
            '7d' => $now->copy()->subDays(7)->startOfDay(),
            '90d' => $now->copy()->subDays(90)->startOfDay(),
            'semester' => $now->copy()->subMonths(6)->startOfDay(),
            default => $now->copy()->subDays(30)->startOfDay(),
        };

        // 2. Metrik 4 Kartu Utama
        $activeBookingsCount = Booking::whereIn('status', ['submitted', 'under_review', 'awaiting_payment'])->count();

        $pendingBauQueue = BookingApproval::where('role_name', 'bau')
            ->where('status', 'pending')
            ->whereNotNull('assigned_at')
            ->count();

        $activeFacilities = Facility::query()->active()->get();
        $statusMap = FacilityAvailability::statusMap($activeFacilities, $now);
        $availableFacilitiesCount = collect($statusMap)->filter(fn ($st) => $st === 'open')->count();
        $totalFacilitiesCount = $activeFacilities->count();

        $graha = Facility::where('code', config('sifora.graha_facility_code'))->first();
        $grahaRateIssue = $graha && ! FacilityDailyRate::where('facility_id', $graha->id)
            ->where('status', 'approved')
            ->whereDate('effective_date', '<=', $now->toDateString())
            ->exists();

        $overdueMaintenanceCount = 0;
        if (Schema::hasTable('maintenance_tasks')) {
            $overdueMaintenanceCount = MaintenanceTask::query()->open()
                ->where('scheduled_end_at', '<=', $now)
                ->count();
        }

        $missingMaintenanceConfigCount = Facility::query()->active()
            ->whereNull('maintenance_duration_minutes')
            ->count();

        $needsActionCount = $overdueMaintenanceCount + $missingMaintenanceConfigCount + ($grahaRateIssue ? 1 : 0);

        // 3. Grafik A — Tren Pengajuan (Internal vs Eksternal)
        $trendData = $this->buildTrendData($startDate, $now, $period, $visibleBookingIds);

        // 4. Grafik B — Status Pengajuan
        $statusData = $this->buildStatusData($startDate, $now, $visibleBookingIds);

        // 5. Grafik C — Penggunaan Fasilitas (Top 5 Fasilitas Teratas)
        $facilityUsageData = $this->buildFacilityUsageData($startDate, $now, $visibleBookingIds);

        // 6. Daftar "Perlu Ditindaklanjuti"
        $actionItems = $this->buildActionItems($now);

        return [
            'period' => $period,
            'kpi' => [
                'active_bookings' => $activeBookingsCount,
                'pending_bau' => $pendingBauQueue,
                'available_facilities' => $availableFacilitiesCount,
                'total_facilities' => $totalFacilitiesCount,
                'needs_action' => $needsActionCount,
                'graha_rate_issue' => $grahaRateIssue,
                'missing_config_count' => $missingMaintenanceConfigCount,
                'overdue_maintenance_count' => $overdueMaintenanceCount,
            ],
            'trendChart' => $trendData,
            'statusChart' => $statusData,
            'facilityChart' => $facilityUsageData,
            'actionItems' => $actionItems,
        ];
    }

    /**
     * @return array{labels: list<string>, internal: list<int>, external: list<int>, max: int, total: int}
     */
    private function buildTrendData(Carbon $startDate, Carbon $now, string $period, ?array $visibleBookingIds): array
    {
        $buckets = [];
        $format = 'd M';

        if ($period === 'semester') {
            // 6 bulan terakhir per bulan
            $cursor = $startDate->copy()->startOfMonth();
            while ($cursor->lte($now)) {
                $monthLabel = $cursor->translatedFormat('M Y');
                $bucketStart = $cursor->copy()->startOfMonth();
                $bucketEnd = $cursor->copy()->endOfMonth();
                $buckets[] = [
                    'label' => $monthLabel,
                    'start' => $bucketStart,
                    'end' => $bucketEnd,
                ];
                $cursor->addMonth();
            }
        } else {
            // Interval mingguan (4 atau 5 rentang)
            $stepDays = $period === '7d' ? 1 : ($period === '90d' ? 14 : 7);
            $cursor = $startDate->copy();
            while ($cursor->lte($now)) {
                $bStart = $cursor->copy();
                $bEnd = $cursor->copy()->addDays($stepDays)->subSecond();
                if ($bEnd->gt($now)) {
                    $bEnd = $now->copy();
                }
                $label = $period === '7d'
                    ? $bStart->translatedFormat('D, d M')
                    : $bStart->translatedFormat($format).' - '.$bEnd->translatedFormat($format);
                $buckets[] = [
                    'label' => $label,
                    'start' => $bStart,
                    'end' => $bEnd,
                ];
                $cursor->addDays($stepDays);
            }
        }

        $internalCounts = [];
        $externalCounts = [];
        $max = 0;
        $total = 0;

        foreach ($buckets as $b) {
            $internal = Booking::whereBetween('created_at', [$b['start'], $b['end']])
                ->when($visibleBookingIds !== null, fn ($query) => $query->whereIn('id', $visibleBookingIds))
                ->where('applicant_type', '!=', 'external')
                ->where('status', '!=', 'draft')
                ->count();

            $external = Booking::whereBetween('created_at', [$b['start'], $b['end']])
                ->when($visibleBookingIds !== null, fn ($query) => $query->whereIn('id', $visibleBookingIds))
                ->where('applicant_type', 'external')
                ->where('status', '!=', 'draft')
                ->count();

            $internalCounts[] = $internal;
            $externalCounts[] = $external;
            $sum = $internal + $external;
            $total += $sum;
            if ($sum > $max) {
                $max = $sum;
            }
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'internal' => $internalCounts,
            'external' => $externalCounts,
            'max' => max($max, 5),
            'total' => $total,
        ];
    }

    /**
     * @return array{pending: int, approved: int, rejected: int, cancelled: int, total: int, items: list<array{label: string, count: int, pct: float, color: string}>}
     */
    private function buildStatusData(Carbon $startDate, Carbon $now, ?array $visibleBookingIds): array
    {
        $base = Booking::whereBetween('created_at', [$startDate, $now])
            ->when($visibleBookingIds !== null, fn ($query) => $query->whereIn('id', $visibleBookingIds))
            ->where('status', '!=', 'draft');

        $pending = (clone $base)->whereIn('status', ['submitted', 'under_review', 'awaiting_payment'])->count();
        $approved = (clone $base)->where('status', 'approved')->count();
        $rejected = (clone $base)->where('status', 'rejected')->count();
        $cancelled = (clone $base)->whereIn('status', ['cancelled', 'expired', 'payment_expired'])->count();

        $total = $pending + $approved + $rejected + $cancelled;

        $items = [
            [
                'label' => 'Menunggu Persetujuan',
                'count' => $pending,
                'pct' => $total > 0 ? round(($pending / $total) * 100, 1) : 0,
                'color' => '#d97706', // amber-600
                'bg' => 'bg-amber-500',
            ],
            [
                'label' => 'Disetujui',
                'count' => $approved,
                'pct' => $total > 0 ? round(($approved / $total) * 100, 1) : 0,
                'color' => '#10b981', // emerald-500
                'bg' => 'bg-emerald-500',
            ],
            [
                'label' => 'Ditolak',
                'count' => $rejected,
                'pct' => $total > 0 ? round(($rejected / $total) * 100, 1) : 0,
                'color' => '#e11d48', // rose-600
                'bg' => 'bg-rose-500',
            ],
            [
                'label' => 'Dibatalkan / Kedaluwarsa',
                'count' => $cancelled,
                'pct' => $total > 0 ? round(($cancelled / $total) * 100, 1) : 0,
                'color' => '#64748b', // slate-500
                'bg' => 'bg-slate-400',
            ],
        ];

        return [
            'pending' => $pending,
            'approved' => $approved,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * @return array{items: list<array{name: string, count: int, pct: float}>, total_sessions: int}
     */
    private function buildFacilityUsageData(Carbon $startDate, Carbon $now, ?array $visibleBookingIds): array
    {
        $raw = DB::table('bookings')
            ->join('facilities', 'bookings.facility_id', '=', 'facilities.id')
            ->whereBetween('bookings.created_at', [$startDate, $now])
            ->when($visibleBookingIds !== null, fn ($query) => $query->whereIn('bookings.id', $visibleBookingIds))
            ->where('bookings.status', '!=', 'draft')
            ->select('facilities.name as facility_name', DB::raw('count(bookings.id) as booking_count'))
            ->groupBy('facilities.id', 'facilities.name')
            ->orderByDesc('booking_count')
            ->limit(5)
            ->get();

        $max = $raw->max('booking_count') ?: 1;
        $totalSessions = (int) $raw->sum('booking_count');

        $items = $raw->map(function ($row) use ($max) {
            $cnt = (int) $row->booking_count;
            return [
                'name' => (string) $row->facility_name,
                'count' => $cnt,
                'pct' => round(($cnt / $max) * 100, 1),
            ];
        })->all();

        return [
            'items' => $items,
            'total_sessions' => $totalSessions,
        ];
    }

    /**
     * Daftar item yang benar-benar memerlukan keputusan atau tindakan BAU saat ini.
     *
     * @return Collection<int, array{type: string, type_label: string, badge_class: string, title: string, subtitle: string, time_label: string, action_label: string, url: string}>
     */
    private function buildActionItems(Carbon $now): Collection
    {
        $items = collect();

        // 1. Antrean persetujuan BAU yang pending
        $pendingApprovals = BookingApproval::where('role_name', 'bau')
            ->where('status', 'pending')
            ->whereNotNull('assigned_at')
            ->with(['booking.facility', 'booking.user', 'booking.organization', 'booking.guestApplicant'])
            ->latest('assigned_at')
            ->limit(5)
            ->get();

        foreach ($pendingApprovals as $approval) {
            $booking = $approval->booking;
            if (! $booking) {
                continue;
            }
            $applicantName = $booking->guestApplicant?->name ?? $booking->user?->name ?? 'Pemohon';
            $items->push([
                'type' => 'approval',
                'type_label' => 'Verifikasi BAU',
                'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
                'title' => $booking->event_name ?: 'Pengajuan Fasilitas',
                'subtitle' => "{$booking->booking_code} · {$booking->facility?->name} ({$applicantName})",
                'time_label' => 'Ditugaskan: '.$approval->assigned_at?->diffForHumans($now),
                'action_label' => 'Tinjau Berkas',
                'url' => route('approval.review', $approval),
            ]);
        }

        // 2. Tugas maintenance yang lewat waktu jadwal selesai
        if (Schema::hasTable('maintenance_tasks')) {
            $overdueTasks = MaintenanceTask::query()->open()
                ->where('scheduled_end_at', '<=', $now)
                ->with(['facility', 'booking'])
                ->latest('scheduled_end_at')
                ->limit(5)
                ->get();

            foreach ($overdueTasks as $task) {
                $items->push([
                    'type' => 'maintenance',
                    'type_label' => 'Kesiapan Sarpras',
                    'badge_class' => 'bg-rose-50 text-rose-700 border-rose-200',
                    'title' => 'Pemeriksaan Kesiapan Fasilitas: '.$task->facility?->name,
                    'subtitle' => "{$task->task_code} · Selesai pemeliharaan: {$task->scheduled_end_at?->translatedFormat('d M Y, H:i')} WIB",
                    'time_label' => 'Lewat jadwal selesai',
                    'action_label' => 'Periksa Fasilitas',
                    'url' => route('admin.maintenance.automatic', ['facility' => $task->facility_id]),
                ]);
            }
        }

        // 3. Fasilitas tanpa durasi maintenance
        $unconfigured = Facility::query()->active()
            ->whereNull('maintenance_duration_minutes')
            ->limit(2)
            ->get();

        foreach ($unconfigured as $fac) {
            $items->push([
                'type' => 'config',
                'type_label' => 'Konfigurasi',
                'badge_class' => 'bg-violet-50 text-violet-700 border-violet-200',
                'title' => 'Durasi Maintenance Belum Diatur: '.$fac->name,
                'subtitle' => "Kode: {$fac->code} · Booking baru tertahan sampai durasi maintenance diisi.",
                'time_label' => 'Perlu konfigurasi',
                'action_label' => 'Atur Durasi',
                'url' => route('admin.fasilitas', ['edit' => $fac->code]),
            ]);
        }

        return $items;
    }
}
