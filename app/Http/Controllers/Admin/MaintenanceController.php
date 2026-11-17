<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceShiftHistory;
use App\Models\MaintenanceStaff;
use App\Models\MaintenanceStatusHistory;
use App\Models\MaintenanceTask;
use App\Models\MaintenanceTaskAssignment;
use App\Services\Maintenance\MaintenanceAssignmentService;
use App\Services\Maintenance\MaintenanceSchedulingService;
use App\Services\Maintenance\MaintenanceShiftService;
use App\Services\Maintenance\MaintenanceVerificationService;
use App\Support\FacilityAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Controller Admin BAU untuk Kalender Maintenance, Jadwal Piket, Penugasan, dan Verifikasi Laporan. */
class MaintenanceController extends Controller
{
    public function __construct(
        private readonly MaintenanceShiftService $shiftService,
        private readonly MaintenanceAssignmentService $assignmentService,
        private readonly MaintenanceSchedulingService $schedulingService,
        private readonly MaintenanceVerificationService $verificationService,
    ) {}

    /**
     * Guard agar halaman BAU menampilkan instruksi migrasi yang jelas (HTTP 503)
     * alih-alih QueryException mentah jika migrasi modul belum dijalankan pada DB aktif.
     */
    private function schemaGuardResponse(): ?Response
    {
        $requiredTables = [
            'maintenance_staff',
            'maintenance_shifts',
            'maintenance_shift_histories',
            'maintenance_tasks',
            'maintenance_task_assignments',
            'maintenance_reports',
            'maintenance_findings',
            'maintenance_report_photos',
            'maintenance_status_histories',
            'booking_sessions',
        ];

        $missing = [];
        foreach ($requiredTables as $table) {
            if (!Schema::hasTable($table)) {
                $missing[] = "Tabel {$table}";
            }
        }

        if (Schema::hasTable('facilities') && !Schema::hasColumn('facilities', 'maintenance_duration_minutes')) {
            $missing[] = 'Kolom facilities.maintenance_duration_minutes';
        }
        if (Schema::hasTable('facility_blocks') && !Schema::hasColumn('facility_blocks', 'is_active')) {
            $missing[] = 'Kolom facility_blocks.is_active';
        }

        if ($missing === []) {
            return null;
        }

        return response()->view('admin.maintenance.setup-required', [
            'missingItems' => $missing,
        ], 503);
    }

    /** Antrean maintenance otomatis MVP; tidak membutuhkan petugas atau laporan. */
    public function automatic(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }

        $status = in_array($request->query('status'), ['open', 'completed', 'repair_required', 'all'], true)
            ? $request->query('status') : 'open';
        $facilityId = $request->query('facility');
        $tasks = MaintenanceTask::query()
            ->with(['facility', 'booking', 'session', 'blocks', 'verifier'])
            ->when($status === 'open', fn ($q) => $q->open())
            ->when($status === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when($status === 'repair_required', fn ($q) => $q->where('status', 'repair_required'))
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId));
        if ($status === 'open') {
            $tasks->orderByRaw('CASE WHEN scheduled_end_at <= ? THEN 0 ELSE 1 END', [now()->toDateTimeString()])
                ->orderBy('scheduled_end_at');
        } else {
            $tasks->orderByDesc('scheduled_start_at');
        }
        $tasks = $tasks->paginate(15)->withQueryString();

        return view('admin.maintenance.automatic', [
            'tasks' => $tasks,
            'facilities' => Facility::query()->orderBy('name')->get(),
            'missingDuration' => Facility::query()->active()->whereNull('maintenance_duration_minutes')->get(),
            'status' => $status,
            'selectedFacilityId' => $facilityId,
        ]);
    }

    public function markReadyAutomatic(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:500',
            'technical_clearance_confirmed' => 'nullable|boolean',
        ]);
        $this->verificationService->markReadyByBau(
            $task, $request->user(), $data['reason'],
            (bool) ($data['technical_clearance_confirmed'] ?? false),
        );

        return back()->with('success', 'Fasilitas ditandai siap oleh BAU. Blokir waktu yang belum berakhir tetap berlaku.');
    }

    public function extendAutomatic(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $data = $request->validate([
            'new_end_at' => 'required|date|after:now',
            'reason' => 'required|string|min:5|max:500',
        ]);
        $this->verificationService->extendBlock(
            $task, $request->user(),
            CarbonImmutable::parse($data['new_end_at'], config('app.timezone', 'Asia/Jakarta')),
            $data['reason'], 'maintenance',
        );

        return back()->with('success', 'Maintenance diperpanjang dan waktu tambahan diblokir.');
    }

    public function markRepairAutomatic(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $data = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'block_until' => 'required|date|after:now',
        ]);
        $this->verificationService->markRepairRequired(
            $task, $request->user(), $data['reason'],
            CarbonImmutable::parse($data['block_until'], config('app.timezone', 'Asia/Jakarta')),
            null, true,
        );

        return back()->with('success', 'Perbaikan dicatat. Fasilitas tetap tertahan sampai BAU mengonfirmasi kelayakan.');
    }

    /** 1. Kalender Maintenance: jadwal kegiatan, maintenance, blokir pembersihan/perbaikan, dan kesiapan. */
    public function calendar(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }
        $tz = config('app.timezone', 'Asia/Jakarta');
        $monthParam = (string) $request->query('month', now($tz)->format('Y-m'));
        $rawView = (string) $request->query('view', 'month');
        $viewMode = in_array($rawView, ['month', 'week', 'list'], true) ? $rawView : 'month';
        $facilityId = $request->query('facility');
        $activity = in_array($request->query('activity'), ['booking', 'maintenance', 'block'], true)
            ? $request->query('activity') : '';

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

        $facilities = Facility::query()->orderBy('name')->get();
        $statusMap = FacilityAvailability::statusMap($facilities, now($tz));

        $bookings = Booking::query()
            ->with(['facility', 'sessions' => fn ($q) => $q->where('status', 'active'), 'user', 'guestApplicant', 'organization'])
            ->whereIn('status', ['submitted', 'under_review', 'approved', 'awaiting_payment', 'completed'])
            ->where(function ($q) {
                $q->where('status', '!=', 'awaiting_payment')
                    ->orWhere('payment_due_at', '>', now())
                    ->orWhere(fn ($legacy) => $legacy->whereNull('payment_due_at')->whereNotNull('user_id'));
            })
            ->when($activity && $activity !== 'booking', fn ($q) => $q->whereRaw('1 = 0'))
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('start_at', '<=', $rangeEnd->endOfDay())
            ->where('end_at', '>=', $rangeStart->startOfDay())
            ->orderBy('start_at')
            ->get();

        $tasks = MaintenanceTask::query()
            ->with(['facility'])
            ->when($activity && $activity !== 'maintenance', fn ($q) => $q->whereRaw('1 = 0'))
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('scheduled_start_at', '<=', $rangeEnd->endOfDay())
            ->where('scheduled_end_at', '>=', $rangeStart->startOfDay())
            ->orderBy('scheduled_start_at')
            ->get();

        $blocks = FacilityBlock::query()
            ->with(['facility', 'maintenanceTask'])
            ->when($activity && $activity !== 'block', fn ($q) => $q->whereRaw('1 = 0'))
            ->where('is_active', true)
            ->whereNull('released_at')
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('start_at', '<=', $rangeEnd->endOfDay())
            ->where('end_at', '>=', $rangeStart->startOfDay())
            ->orderBy('start_at')
            ->get();

        $heldFacilities = MaintenanceTask::query()
            ->with(['facility', 'booking'])
            ->open()
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where(function ($q) use ($tz) {
                $q->where('safety_hold', true)
                    ->orWhere('status', 'repair_required')
                    ->orWhere('scheduled_end_at', '<=', now($tz));
            })
            ->get()
            ->reject(fn (MaintenanceTask $task) => $this->isInvalidLegacyTask($task) && ! $task->assignments()->exists());

        $blockTypes = config('maintenance.block_types', [
            'cleaning' => 'Pembersihan',
            'repair' => 'Perbaikan',
            'manual' => 'Blokir Sementara BAU',
            'maintenance' => 'Pemeliharaan Teknis',
        ]);

        $reviewBlocks = FacilityBlock::query()->active()
            ->with(['facility', 'maintenanceTask.booking', 'maintenanceTask.assignments', 'maintenanceTask.reports'])
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->orderByDesc('end_at')->paginate(20, ['*'], 'blocks_page')->withQueryString();
        $legacyReviewIds = $reviewBlocks->getCollection()->pluck('maintenanceTask')->filter()
            ->filter(fn (MaintenanceTask $task) => $this->isInvalidLegacyTask($task))
            ->pluck('id')->all();

        // 3. Normalisasi semua event ke dalam satu daftar terpadu
        $eventsByDay = [];
        $unifiedList = [];

        foreach ($bookings as $b) {
            $isPending = in_array($b->status, ['submitted', 'under_review', 'awaiting_payment'], true);
            $applicantName = $b->guestApplicant?->name ?? $b->user?->name ?? 'Pemohon';
            $orgName = $b->organization?->name ?? ($b->guestApplicant?->institution_name ?: 'Mahasiswa Pribadi');

            $eventSessions = $b->sessions->isNotEmpty()
                ? $b->sessions
                : collect([[
                    'id' => $b->id,
                    'start_at' => $b->start_at,
                    'end_at' => $b->end_at,
                    'session_number' => 1,
                ]]);

            foreach ($eventSessions as $s) {
                $sStart = is_array($s) ? $s['start_at'] : $s->start_at;
                $sEnd = is_array($s) ? $s['end_at'] : $s->end_at;
                if (! $sStart || ! $sEnd) continue;

                $dayKey = $sStart->copy()->timezone($tz)->format('Y-m-d');
                $ev = [
                    'id' => 'booking_'.$b->id.'_'.($s['session_number'] ?? $s->session_number ?? 1),
                    'kind' => 'booking',
                    'kind_label' => $isPending ? 'Pengajuan / Hold' : 'Peminjaman Disetujui',
                    'color_type' => $isPending ? 'amber' : 'blue',
                    'bg_class' => $isPending ? 'bg-amber-50 text-amber-900 border-amber-200' : 'bg-blue-50 text-blue-900 border-blue-200',
                    'badge_pill' => $isPending ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800',
                    'title' => $b->event_name,
                    'facility_name' => $b->facility?->name,
                    'facility_id' => $b->facility_id,
                    'location' => $b->facility?->location,
                    'start_at' => $sStart,
                    'end_at' => $sEnd,
                    'time_str' => $sStart->copy()->timezone($tz)->format('H:i').' - '.$sEnd->copy()->timezone($tz)->format('H:i').' WIB',
                    'date_str' => $sStart->copy()->timezone($tz)->translatedFormat('l, d F Y'),
                    'day_key' => $dayKey,
                    'applicant' => $applicantName,
                    'institution' => $orgName,
                    'code' => $b->booking_code,
                    'status_label' => str_replace('_', ' ', $b->status),
                    'notes' => $b->purpose,
                    'detail_url' => route('admin.pengajuan.show', $b),
                    'can_release' => false,
                    'release_url' => null,
                    'can_verify' => false,
                ];
                $eventsByDay[$dayKey][] = $ev;
                $unifiedList[] = $ev;
            }
        }

        foreach ($tasks as $t) {
            if (! $t->scheduled_start_at || ! $t->scheduled_end_at) continue;
            $dayKey = $t->scheduled_start_at->copy()->timezone($tz)->format('Y-m-d');
            $ev = [
                'id' => 'task_'.$t->id,
                'kind' => 'maintenance',
                'kind_label' => 'Maintenance Pasca Acara',
                'color_type' => 'violet',
                'bg_class' => 'bg-violet-50 text-violet-900 border-violet-200',
                'badge_pill' => 'bg-violet-100 text-violet-800',
                'title' => $t->title,
                'facility_name' => $t->facility?->name,
                'facility_id' => $t->facility_id,
                'location' => $t->facility?->location,
                'start_at' => $t->scheduled_start_at,
                'end_at' => $t->scheduled_end_at,
                'time_str' => $t->scheduled_start_at->copy()->timezone($tz)->format('H:i').' - '.$t->scheduled_end_at->copy()->timezone($tz)->format('H:i').' WIB',
                'date_str' => $t->scheduled_start_at->copy()->timezone($tz)->translatedFormat('l, d F Y'),
                'day_key' => $dayKey,
                'applicant' => 'Sistem SIFORA',
                'institution' => 'Bagian Administrasi Umum',
                'code' => $t->task_code,
                'status_label' => str_replace('_', ' ', $t->status),
                'notes' => $t->notes ?: ($t->handover_minutes > 0 ? "Pengosongan: {$t->handover_minutes} menit" : 'Pemeliharaan rutin setelah kegiatan.'),
                'detail_url' => route('admin.maintenance.automatic', ['facility' => $t->facility_id]),
                'can_release' => false,
                'release_url' => null,
                'can_verify' => $t->isOpen(),
                'verify_url' => route('admin.maintenance.automatic.ready', $t),
            ];
            $eventsByDay[$dayKey][] = $ev;
            $unifiedList[] = $ev;
        }

        foreach ($blocks as $bl) {
            if (! $bl->start_at || ! $bl->end_at) continue;
            $dayKey = $bl->start_at->copy()->timezone($tz)->format('Y-m-d');
            $typeName = $blockTypes[$bl->block_type] ?? ucfirst($bl->block_type);
            $canRelease = $bl->is_active && (! $bl->maintenanceTask || ! $bl->maintenanceTask->isOpen());
            $ev = [
                'id' => 'block_'.$bl->id,
                'kind' => 'block',
                'kind_label' => 'Blokir Manual ('.$typeName.')',
                'color_type' => 'rose',
                'bg_class' => 'bg-rose-50 text-rose-900 border-rose-200',
                'badge_pill' => 'bg-rose-100 text-rose-800',
                'title' => $bl->reason ?: 'Blokir Jadwal '.$bl->facility?->name,
                'facility_name' => $bl->facility?->name,
                'facility_id' => $bl->facility_id,
                'location' => $bl->facility?->location,
                'start_at' => $bl->start_at,
                'end_at' => $bl->end_at,
                'time_str' => $bl->start_at->copy()->timezone($tz)->format('H:i').' - '.$bl->end_at->copy()->timezone($tz)->format('H:i').' WIB',
                'date_str' => $bl->start_at->copy()->timezone($tz)->translatedFormat('l, d F Y'),
                'day_key' => $dayKey,
                'applicant' => 'Admin BAU',
                'institution' => 'Kunci Slot Manual',
                'code' => 'BLK-'.substr($bl->id, 0, 8),
                'status_label' => $bl->is_active ? 'Aktif' : 'Dilepas',
                'notes' => $bl->reason,
                'detail_url' => null,
                'can_release' => $canRelease,
                'release_url' => route('admin.maintenance.blocks.release', $bl),
                'can_verify' => false,
            ];
            $eventsByDay[$dayKey][] = $ev;
            $unifiedList[] = $ev;
        }

        // Urutkan unified list berdasarkan waktu mulai
        usort($unifiedList, fn ($a, $b) => $a['start_at'] <=> $b['start_at']);

        // 4. Bangun Matriks Grid Kalender (Bulan & Minggu)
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
            // Month grid (Senin s.d. Minggu mencakup buffer awal & akhir bulan)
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

        // Navigasi prev/next
        $prevMonth = $monthStart->subMonth()->format('Y-m');
        $nextMonth = $monthStart->addMonth()->format('Y-m');
        $prevWeek = $anchor->subWeek()->toDateString();
        $nextWeek = $anchor->addWeek()->toDateString();

        return view('admin.maintenance.calendar', [
            'facilities' => $facilities,
            'statusMap' => $statusMap,
            'bookings' => $bookings,
            'tasks' => $tasks,
            'blocks' => $blocks,
            'heldFacilities' => $heldFacilities,
            'monthParam' => $monthStart->format('Y-m'),
            'viewMode' => $viewMode,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'selectedFacilityId' => $facilityId,
            'blockTypes' => $blockTypes,
            'reviewBlocks' => $reviewBlocks,
            'legacyReviewIds' => $legacyReviewIds,
            'activity' => $activity,
            'refDate' => $anchor->toDateString(),
            'gridDays' => $gridDays,
            'unifiedList' => $unifiedList,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
            'prevWeek' => $prevWeek,
            'nextWeek' => $nextWeek,
            'currentPeriodLabel' => $viewMode === 'week'
                ? $rangeStart->translatedFormat('d M').' - '.$rangeEnd->translatedFormat('d M Y')
                : $monthStart->translatedFormat('F Y'),
        ]);
    }

    private function isInvalidLegacyTask(MaintenanceTask $task): bool
    {
        $booking = $task->booking;
        $hasAssignments = $task->assignments()->exists();

        return $task->task_type === 'post_booking'
            && $task->status === 'scheduled'
            && (! $hasAssignments || $task->scheduled_end_at?->isPast())
            && ! $task->safety_hold
            && $booking !== null
            && (in_array($booking->status, FacilityAvailability::RELEASED_STATUSES, true)
                || ($booking->status === FacilityAvailability::AWAITING_PAYMENT
                    && $booking->payment_due_at !== null
                    && CarbonImmutable::parse($booking->payment_due_at)->lessThanOrEqualTo(now())))
            && ! $booking->payments()->whereIn('status', ['paid', 'paid_late'])->exists()
            && ! $task->reports()->exists()
            && ! $task->findings()->exists();
    }

    /** Batalkan satu tugas warisan yang tidak memiliki booking efektif, setelah BAU meninjaunya. */
    public function dismissInvalidLegacyTask(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate(['reason' => 'required|string|min:10|max:500']);

        DB::transaction(function () use ($task, $request, $validated): void {
            $locked = MaintenanceTask::whereKey($task->id)->lockForUpdate()->firstOrFail();
            $locked->load('booking');
            if (! $this->isInvalidLegacyTask($locked)) {
                throw ValidationException::withMessages(['task' => ['Tugas ini tidak memenuhi syarat pemulihan. Periksa status booking, penugasan, dan laporan terbaru.']]);
            }

            $locked->update(['status' => 'cancelled', 'assignment_status' => 'cancelled']);
            $locked->activeAssignments()->update([
                'status' => 'cancelled',
                'token_revoked_at' => now(),
                'change_reason' => 'Pemulihan blokir historis: '.$validated['reason'],
                'changed_by' => $request->user()->id,
                'changed_at' => now(),
            ]);
            FacilityBlock::where('maintenance_task_id', $locked->id)->active()->update([
                'is_active' => false,
                'released_at' => now(),
                'released_by' => $request->user()->id,
            ]);
            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $locked->id,
                'old_status' => 'scheduled',
                'new_status' => 'cancelled',
                'actor_type' => 'user',
                'actor_user_id' => $request->user()->id,
                'note' => 'Pemulihan blokir historis: '.$validated['reason'],
            ]);
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance_task.invalid_legacy_dismissed',
                'subject_type' => MaintenanceTask::class,
                'subject_id' => $locked->id,
                'description' => 'BAU membatalkan tugas historis '.$locked->task_code.'. Alasan: '.$validated['reason'],
            ]);
        });

        return back()->with('success', 'Tugas historis dan blokir terkait berhasil dilepas. Booking tetap tersimpan.');
    }

    /** Simpan blokir/tugas maintenance manual dari Kalender Maintenance BAU. */
    public function storeBlock(Request $request): RedirectResponse
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $allowedTypes = array_keys(config('maintenance.block_types', ['cleaning', 'repair', 'manual', 'maintenance']));

        $validated = $request->validate([
            'facility_id' => 'required|uuid|exists:facilities,id',
            'block_type' => ['required', Rule::in($allowedTypes)],
            'start_at' => 'required|date',
            'end_at' => 'required|date|after:start_at',
            'reason' => 'required|string|min:5|max:500',
            'create_task' => 'nullable|boolean',
        ]);

        $facility = Facility::findOrFail($validated['facility_id']);

        $this->schedulingService->createManualMaintenanceOrBlock(
            $facility,
            CarbonImmutable::parse($validated['start_at'], $tz),
            CarbonImmutable::parse($validated['end_at'], $tz),
            $validated['block_type'],
            $validated['reason'],
            $request->user(),
            (bool) ($validated['create_task'] ?? in_array($validated['block_type'], ['maintenance', 'cleaning', 'repair'], true)),
        );

        return back()->with('success', "Blokir {$validated['block_type']} untuk {$facility->name} berhasil ditambahkan.");
    }

    /** Lepas blokir manual yang tidak terikat pada tugas maintenance yang belum diverifikasi. */
    public function releaseBlock(Request $request, FacilityBlock $block): RedirectResponse
    {
        $validated = $request->validate(['reason' => 'required|string|min:10|max:500']);
        $block->load('maintenanceTask');
        if ($block->maintenanceTask && $block->maintenanceTask->isOpen()) {
            return back()->withErrors([
                'block' => "Blokir terkait tugas {$block->maintenanceTask->task_code} hanya dapat dilepas setelah pemeriksaan BAU di menu Maintenance.",
            ]);
        }

        DB::transaction(function () use ($block, $request, $validated): void {
            $locked = FacilityBlock::whereKey($block->id)->lockForUpdate()->firstOrFail();
            if (! $locked->is_active || $locked->released_at !== null) {
                throw ValidationException::withMessages(['block' => ['Blokir sudah dilepas.']]);
            }
            if ($locked->maintenanceTask?->isOpen()) {
                throw ValidationException::withMessages(['block' => ['Tugas maintenance masih terbuka. Selesaikan verifikasi atau gunakan pemulihan historis yang memenuhi syarat.']]);
            }
            $locked->update([
                'is_active' => false,
                'released_at' => now(),
                'released_by' => $request->user()->id,
            ]);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'facility_block.released',
                'subject_type' => FacilityBlock::class,
                'subject_id' => $locked->id,
                'description' => "Blokir {$locked->block_type} pada fasilitas {$locked->facility?->name} dilepas oleh BAU. Alasan: {$validated['reason']}",
            ]);
        });

        return back()->with('success', 'Blokir jadwal berhasil dilepas.');
    }

    /** Konfigurasi durasi serah terima, durasi maintenance default, checklist khusus, dan kelayakan teknis per fasilitas. */
    public function updateFacilityConfig(Request $request, Facility $facility): RedirectResponse
    {
        $validated = $request->validate([
            'handover_minutes' => 'required|integer|min:0|max:240',
            'maintenance_duration_minutes' => 'required|integer|min:15|max:1440',
            'requires_technical_clearance' => 'nullable|boolean',
            'checklist_lines' => 'nullable|string|max:2000',
        ]);

        $payload = [
            'handover_minutes' => (int) $validated['handover_minutes'],
            'maintenance_duration_minutes' => (int) $validated['maintenance_duration_minutes'],
            'requires_technical_clearance' => (bool) ($validated['requires_technical_clearance'] ?? false),
        ];

        if ($request->exists('checklist_lines')) {
            $payload['checklist_template'] = $this->parseChecklistLines($validated['checklist_lines'] ?? null);
        }

        $facility->update($payload);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'facility.maintenance_config_updated',
            'subject_type' => Facility::class,
            'subject_id' => $facility->id,
            'description' => "Konfigurasi maintenance {$facility->name} diatur (handover {$facility->handover_minutes}m, maintenance {$facility->maintenance_duration_minutes}m).",
        ]);

        return back()->with('success', "Konfigurasi maintenance untuk {$facility->name} berhasil diperbarui.");
    }

    /**
     * Ubah daftar item checklist per baris menjadi struktur JSON template fasilitas.
     * Mengembalikan null jika kosong sehingga sistem kembali memakai checklist default.
     *
     * @return array<int, array<string, string>>|null
     */
    private function parseChecklistLines(?string $raw): ?array
    {
        $lines = collect(preg_split('/\r\n|\r|\n/', (string) $raw) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter(fn (string $line) => $line !== '')
            ->values();

        if ($lines->isEmpty()) {
            return null;
        }

        $usedKeys = [];

        return $lines->map(function (string $label, int $index) use (&$usedKeys): array {
            $baseKey = Str::slug($label, '_') ?: 'item_'.($index + 1);
            $key = $baseKey;
            $suffix = 2;
            while (isset($usedKeys[$key])) {
                $key = $baseKey.'_'.$suffix++;
            }
            $usedKeys[$key] = true;

            return [
                'key' => $key,
                'label' => $label,
                'category' => 'Khusus',
            ];
        })->all();
    }

    /** 2. Jadwal Piket: kalender bulanan/mingguan, daftar petugas, rotasi fasilitas, bentrokan, dan riwayat. */
    public function shifts(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $viewMode = $request->query('view', 'month') === 'week' ? 'week' : 'month';
        $monthParam = (string) $request->query('month', now($tz)->format('Y-m'));
        $facilityId = $request->query('facility');
        $staffId = $request->query('staff');

        try {
            $monthStart = CarbonImmutable::createFromFormat('Y-m', $monthParam, $tz)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now($tz)->toImmutable()->startOfMonth();
        }

        if ($viewMode === 'week') {
            try {
                $anchor = CarbonImmutable::parse((string) $request->query('ref_date', now($tz)->toDateString()), $tz);
            } catch (\Throwable) {
                $anchor = now($tz)->toImmutable();
            }
            $rangeStart = $anchor->startOfWeek();
            $rangeEnd = $anchor->endOfWeek();
        } else {
            $rangeStart = $monthStart;
            $rangeEnd = $monthStart->endOfMonth();
        }

        $facilities = Facility::query()->orderBy('name')->get();
        $staffList = MaintenanceStaff::query()->orderBy('name')->get();

        $shifts = MaintenanceShift::query()
            ->with(['staff', 'facility'])
            ->whereBetween('shift_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->when($staffId, fn ($q) => $q->where('maintenance_staff_id', $staffId))
            ->orderBy('shift_date')
            ->orderBy('start_time')
            ->get();

        $conflictShiftIds = [];
        $activeShiftsByStaff = $shifts->where('status', 'scheduled')->groupBy('maintenance_staff_id');
        foreach ($activeShiftsByStaff as $staffShifts) {
            foreach ($staffShifts as $a) {
                foreach ($staffShifts as $b) {
                    if ($a->id !== $b->id && $a->overlapsWindow($b->windowStart(), $b->windowEnd())) {
                        $conflictShiftIds[$a->id] = true;
                    }
                }
            }
        }

        $histories = MaintenanceShiftHistory::query()
            ->with(['shift.staff', 'shift.facility', 'changedByUser'])
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return view('admin.maintenance.shifts', [
            'facilities' => $facilities,
            'staffList' => $staffList,
            'shifts' => $shifts,
            'conflictShiftIds' => $conflictShiftIds,
            'histories' => $histories,
            'viewMode' => $viewMode,
            'monthParam' => $monthStart->format('Y-m'),
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'selectedFacilityId' => $facilityId,
            'selectedStaffId' => $staffId,
            'refDate' => $viewMode === 'week' ? $anchor->toDateString() : now($tz)->toDateString(),
        ]);
    }

    /** Master petugas terpisah dari form rotasi; tanpa akun login. */
    public function staff(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }

        return view('admin.maintenance.staff', [
            'staffList' => MaintenanceStaff::query()->withCount(['shifts', 'assignments'])->orderBy('name')->get(),
            'selectedStaff' => $request->filled('detail')
                ? MaintenanceStaff::with(['assignments.task.facility', 'shifts.facility'])->findOrFail($request->query('detail'))
                : null,
        ]);
    }

    /** Tambah petugas maintenance baru (tanpa mewajibkan akun Laravel atau penempatan permanen). */
    public function storeStaff(Request $request): RedirectResponse
    {
        $request->merge(['staff_code' => strtoupper(trim((string) $request->input('staff_code')))]);
        $validated = $request->validate([
            'staff_code' => 'required|string|max:30|unique:maintenance_staff,staff_code',
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'specialty' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);

        $staff = MaintenanceStaff::create([
            'staff_code' => strtoupper(trim($validated['staff_code'])),
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'is_active' => $request->boolean('is_active', true),
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'maintenance_staff.created',
            'subject_type' => MaintenanceStaff::class,
            'subject_id' => $staff->id,
            'description' => "Petugas {$staff->name} ({$staff->staff_code}) didaftarkan oleh BAU.",
        ]);

        return redirect()->route('admin.maintenance.staff')->with('success', "Petugas {$staff->name} berhasil ditambahkan.");
    }

    /** Perbarui status aktif atau kontak petugas maintenance. */
    public function updateStaff(Request $request, MaintenanceStaff $staff): RedirectResponse
    {
        $request->merge(['staff_code' => strtoupper(trim((string) $request->input('staff_code', $staff->staff_code)))]);
        $validated = $request->validate([
            'staff_code' => ['required', 'string', 'max:30', Rule::unique('maintenance_staff', 'staff_code')->ignore($staff->id)],
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'specialty' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
            'notes' => 'nullable|string|max:500',
        ]);

        $staff->update([
            'staff_code' => $validated['staff_code'],
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'maintenance_staff.updated',
            'subject_type' => MaintenanceStaff::class,
            'subject_id' => $staff->id,
            'description' => "Data/status petugas {$staff->name} diperbarui oleh BAU.",
        ]);

        return redirect()->route('admin.maintenance.staff', ['detail' => $staff->id])->with('success', "Data petugas {$staff->name} diperbarui.");
    }

    /** Tambah jadwal piket petugas pada fasilitas dan tanggal tertentu dengan validasi bentrokan. */
    public function storeShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_staff_id' => ['required', 'uuid', Rule::exists('maintenance_staff', 'id')->where('is_active', true)],
            'facility_id' => 'required|uuid|exists:facilities,id',
            'shift_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'shift_name' => 'nullable|string|max:60',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $shift = $this->shiftService->createShift(
                $validated,
                $request->user(),
                'Penambahan jadwal piket oleh Admin BAU',
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return back()->with('success', "Jadwal piket {$shift->staff?->name} di {$shift->facility?->name} tersimpan.");
    }

    /** Ubah petugas, fasilitas, atau jam piket sambil menyimpan alasan dan riwayat perubahan. */
    public function updateShift(Request $request, MaintenanceShift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_staff_id' => ['required', 'uuid', Rule::exists('maintenance_staff', 'id')->where('is_active', true)],
            'facility_id' => 'required|uuid|exists:facilities,id',
            'shift_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'shift_name' => 'nullable|string|max:60',
            'reason' => 'required|string|min:3|max:500',
        ]);

        try {
            $updated = $this->shiftService->updateShift($shift, $validated, $request->user(), $validated['reason']);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return back()->with('success', "Jadwal piket {$updated->staff?->name} berhasil diubah.");
    }

    /** Batalkan jadwal piket beserta pencatatan alasan. */
    public function cancelShift(Request $request, MaintenanceShift $shift): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:3|max:500',
        ]);

        $this->shiftService->cancelShift($shift, $request->user(), $validated['reason']);

        return back()->with('success', 'Jadwal piket telah dibatalkan dan tercatat pada riwayat.');
    }

    /** 3. Penugasan Maintenance: antrean tugas dengan tab filter status operasional. */
    public function tasks(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }

        $filter = (string) $request->query('filter', 'all');
        $facilityId = $request->query('facility');
        $q = trim((string) $request->query('q', ''));
        $now = now();

        $baseQuery = MaintenanceTask::query()
            ->with(['facility', 'booking', 'activeAssignments.staff'])
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('task_code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%");
            }));

        $stats = [
            'all' => MaintenanceTask::query()->count(),
            'unassigned' => MaintenanceTask::query()->open()->where('assignment_status', 'unassigned')->count(),
            'in_progress' => MaintenanceTask::query()->whereIn('status', ['scheduled', 'in_progress'])
                ->where('scheduled_start_at', '<=', $now)
                ->where('scheduled_end_at', '>=', $now)->count(),
            'overdue' => MaintenanceTask::query()->whereIn('status', ['scheduled', 'in_progress', 'revision_required'])
                ->where('scheduled_end_at', '<', $now)->count(),
            'awaiting_report' => MaintenanceTask::query()->whereIn('status', ['scheduled', 'in_progress', 'revision_required'])->count(),
            'pending_verification' => MaintenanceTask::query()->whereIn('status', ['pending_verification', 'repair_required'])->count(),
        ];

        match ($filter) {
            'unassigned' => $baseQuery->open()->where('assignment_status', 'unassigned'),
            'in_progress' => $baseQuery->whereIn('status', ['scheduled', 'in_progress'])
                ->where('scheduled_start_at', '<=', $now)
                ->where('scheduled_end_at', '>=', $now),
            'overdue' => $baseQuery->whereIn('status', ['scheduled', 'in_progress', 'revision_required'])
                ->where('scheduled_end_at', '<', $now),
            'awaiting_report' => $baseQuery->whereIn('status', ['scheduled', 'in_progress', 'revision_required']),
            'pending_verification' => $baseQuery->whereIn('status', ['pending_verification', 'repair_required']),
            default => null,
        };

        return view('admin.maintenance.tasks', [
            'tasks' => $baseQuery->orderByDesc('scheduled_start_at')->paginate(15)->withQueryString(),
            'facilities' => Facility::query()->orderBy('name')->get(),
            'filter' => $filter,
            'stats' => $stats,
        ]);
    }

    /** Detail penugasan maintenance, riwayat pergantian petugas, durasi, dan penerbitan token privat. */
    public function showTask(MaintenanceTask $task): View
    {
        $task->load([
            'facility',
            'booking',
            'session',
            'blocks.releaser',
            'assignments.staff',
            'assignments.shift',
            'assignments.replacedByStaff',
            'assignments.changedByUser',
            'statusHistories.actorUser',
            'statusHistories.actorStaff',
            'reports.staff',
        ]);

        $staffList = MaintenanceStaff::query()->active()->orderBy('name')->get();
        $matchingShifts = $this->shiftService->listMatchingShifts(
            $task->facility_id,
            $task->scheduled_start_at,
            $task->scheduled_end_at,
        );
        $staffChoices = $staffList->map(function (MaintenanceStaff $staff) use ($task, $matchingShifts): array {
            $onShift = $matchingShifts->contains(fn (MaintenanceShift $shift) => $shift->maintenance_staff_id === $staff->id
                && $shift->coversWindow($task->scheduled_start_at, $task->scheduled_end_at));
            $conflict = $onShift
                ? $this->shiftService->detectAssignmentConflict($staff->id, $task->scheduled_start_at, $task->scheduled_end_at)
                : $this->shiftService->detectStaffConflict($staff->id, $task->scheduled_start_at, $task->scheduled_end_at);

            return ['staff' => $staff, 'on_shift' => $onShift, 'conflict' => $conflict['message'] ?? null];
        })->sortBy(fn (array $choice) => $choice['conflict'] ? 2 : ($choice['on_shift'] ? 0 : 1))->values();

        return view('admin.maintenance.task-show', [
            'task' => $task,
            'staffList' => $staffList,
            'matchingShifts' => $matchingShifts,
            'staffChoices' => $staffChoices,
        ]);
    }

    /** Tetapkan petugas pada tugas maintenance yang belum ditugaskan / split shift. */
    public function assignTask(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_staff_id' => 'required|uuid|exists:maintenance_staff,id',
            'reason' => [$request->boolean('allow_off_shift') ? 'required' : 'nullable', 'string', 'min:5', 'max:500'],
            'allow_off_shift' => 'nullable|boolean',
        ]);

        $staff = MaintenanceStaff::findOrFail($validated['maintenance_staff_id']);

        try {
            $result = $this->assignmentService->assignManual(
                $task,
                $staff,
                $request->user(),
                $validated['reason'] ?? 'Penugasan manual BAU',
                null,
                null,
                ! (bool) ($validated['allow_off_shift'] ?? false),
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()
            ->with('success', "Petugas {$staff->name} berhasil ditugaskan ke {$task->task_code}.")
            ->with('issued_invite_url', route('maintenance.public.show', ['token' => $result['plain_token']]))
            ->with('issued_plain_token', $result['plain_token']);
    }

    /** Ganti petugas aktif dengan alasan, pencabutan token lama, dan penerbitan token baru. */
    public function reassignTask(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'assignment_id' => 'required|uuid|exists:maintenance_task_assignments,id',
            'maintenance_staff_id' => 'required|uuid|exists:maintenance_staff,id',
            'reason' => 'required|string|min:3|max:500',
            'allow_off_shift' => 'nullable|boolean',
        ]);

        $assignment = MaintenanceTaskAssignment::where('maintenance_task_id', $task->id)
            ->findOrFail($validated['assignment_id']);
        $newStaff = MaintenanceStaff::findOrFail($validated['maintenance_staff_id']);

        try {
            $result = $this->assignmentService->reassign(
                $assignment,
                $newStaff,
                $request->user(),
                $validated['reason'],
                ! (bool) ($validated['allow_off_shift'] ?? false),
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()
            ->with('success', "Petugas diganti ke {$newStaff->name}; akses petugas sebelumnya telah dicabut.")
            ->with('issued_invite_url', route('maintenance.public.show', ['token' => $result['plain_token']]))
            ->with('issued_plain_token', $result['plain_token']);
    }

    /** Sesuaikan durasi handover/maintenance oleh Admin BAU dengan alasan tercatat. */
    public function adjustDuration(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'duration_minutes' => 'required|integer|min:15|max:1440',
            'handover_minutes' => 'nullable|integer|min:0|max:240',
            'reason' => 'required|string|min:3|max:500',
        ]);

        try {
            $this->schedulingService->adjustDuration(
                $task,
                (int) $validated['duration_minutes'],
                $request->user(),
                $validated['reason'],
                isset($validated['handover_minutes']) ? (int) $validated['handover_minutes'] : null,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "Durasi tugas {$task->task_code} berhasil disesuaikan.");
    }

    /** Terbitkan token tautan undangan privat baru dan cabut token lama untuk assignment ini. */
    public function regenerateToken(Request $request, MaintenanceTaskAssignment $assignment): RedirectResponse
    {
        $token = $this->assignmentService->regenerateToken($assignment, $request->user());

        return back()
            ->with('success', 'Tautan undangan privat baru telah dibuat (tautan lama otomatis dicabut).')
            ->with('issued_invite_url', route('maintenance.public.show', ['token' => $token]))
            ->with('issued_plain_token', $token);
    }

    /** Cabut token akses petugas aktif secara eksplisit. */
    public function revokeToken(Request $request, MaintenanceTaskAssignment $assignment): RedirectResponse
    {
        $this->assignmentService->revokeToken($assignment, $request->user(), 'Token akses dicabut manual oleh BAU');

        return back()->with('success', 'Token akses tugas berhasil dicabut.');
    }

    /** 4. Laporan & Verifikasi: antrean laporan masuk & status verifikasi kesiapan akhir BAU. */
    public function reports(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }

        $status = (string) $request->query('status', '');
        $facilityId = $request->query('facility');
        $q = trim((string) $request->query('q', ''));

        $tasks = MaintenanceTask::query()
            ->with(['facility', 'booking', 'latestReport.staff', 'latestReport.findings', 'activeAssignments.staff'])
            ->where(function ($query) {
                $query->whereHas('reports')
                    ->orWhereIn('status', ['pending_verification', 'repair_required', 'revision_required', 'completed']);
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('task_code', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%");
            }))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending_verification' => MaintenanceTask::where('status', 'pending_verification')->count(),
            'repair_required' => MaintenanceTask::where('status', 'repair_required')->count(),
            'safety_hold' => MaintenanceTask::open()->where('safety_hold', true)->count(),
            'completed' => MaintenanceTask::where('status', 'completed')->count(),
        ];

        return view('admin.maintenance.reports', [
            'tasks' => $tasks,
            'facilities' => Facility::query()->orderBy('name')->get(),
            'stats' => $stats,
        ]);
    }

    /** Detail laporan, temuan kerusakan, foto privat, dan aksi verifikasi Admin BAU. */
    public function showReport(MaintenanceTask $task): View
    {
        $task->load([
            'facility',
            'booking',
            'verifier',
            'blocks' => fn ($q) => $q->orderByDesc('is_active')->orderByDesc('end_at'),
            'reports.staff',
            'reports.reviewer',
            'reports.findings',
            'reports.photos',
            'statusHistories.actorUser',
            'statusHistories.actorStaff',
        ]);

        return view('admin.maintenance.report-show', [
            'task' => $task,
            'checklistStatuses' => config('maintenance.checklist_statuses', []),
            'inspectionResults' => config('maintenance.inspection_results', []),
            'severityLevels' => config('maintenance.severity_levels', []),
        ]);
    }

    /** Verifikasi laporan & nyatakan fasilitas siap digunakan kembali. */
    public function verifyTask(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'verification_note' => 'nullable|string|max:1000',
            'technical_clearance_confirmed' => 'nullable|boolean',
        ]);

        try {
            $this->verificationService->verifyAndMarkReady(
                $task,
                $request->user(),
                $validated['verification_note'] ?? null,
                null,
                (bool) ($validated['technical_clearance_confirmed'] ?? false),
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', "Tugas {$task->task_code} terverifikasi. Blokir terkait dilepas dan fasilitas dinyatakan siap.");
    }

    /** Minta revisi laporan petugas sambil mempertahankan blokir fasilitas. */
    public function requestRevision(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        try {
            $this->verificationService->requestRevision($task, $request->user(), $validated['reason']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Permintaan revisi dikirim. Fasilitas tetap dalam status terblokir hingga verifikasi selesai.');
    }

    /** Tandai fasilitas perlu perbaikan lanjutan & aktifkan blokir perbaikan. */
    public function markRepairRequired(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
            'block_until' => 'required|date|after:now',
            'safety_hold' => 'nullable|boolean',
        ]);

        try {
            $this->verificationService->markRepairRequired(
                $task,
                $request->user(),
                $validated['reason'],
                CarbonImmutable::parse($validated['block_until'], $tz),
                null,
                (bool) ($validated['safety_hold'] ?? true),
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Status perlu perbaikan dicatat dan blokir perbaikan fasilitas diaktifkan.');
    }

    /** Perpanjang durasi blokir fasilitas untuk tugas maintenance/perbaikan terkait. */
    public function extendBlock(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $validated = $request->validate([
            'new_end_at' => 'required|date|after:now',
            'block_type' => ['required', Rule::in(['repair', 'cleaning', 'maintenance', 'manual'])],
            'reason' => 'required|string|min:5|max:500',
        ]);

        $this->verificationService->extendBlock(
            $task,
            $request->user(),
            CarbonImmutable::parse($validated['new_end_at'], $tz),
            $validated['reason'],
            $validated['block_type'],
        );

        return back()->with('success', 'Blokir fasilitas berhasil diperpanjang.');
    }
}

