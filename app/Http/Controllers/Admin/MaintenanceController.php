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

    /** 1. Kalender Maintenance: jadwal kegiatan, maintenance, blokir pembersihan/perbaikan, dan kesiapan. */
    public function calendar(Request $request): View|Response
    {
        if ($guard = $this->schemaGuardResponse()) {
            return $guard;
        }
        $tz = config('app.timezone', 'Asia/Jakarta');
        $monthParam = (string) $request->query('month', now($tz)->format('Y-m'));
        $viewMode = $request->query('view', 'month') === 'week' ? 'week' : 'month';
        $facilityId = $request->query('facility');

        try {
            $monthStart = CarbonImmutable::createFromFormat('Y-m', $monthParam, $tz)->startOfMonth();
        } catch (\Throwable) {
            $monthStart = now($tz)->toImmutable()->startOfMonth();
        }

        if ($viewMode === 'week') {
            $refDate = (string) $request->query('ref_date', now($tz)->toDateString());
            try {
                $anchor = CarbonImmutable::parse($refDate, $tz);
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
        $statusMap = FacilityAvailability::statusMap($facilities, now($tz));

        $bookings = Booking::query()
            ->with(['facility', 'sessions' => fn ($q) => $q->where('status', 'active')])
            ->whereIn('status', ['approved', 'awaiting_payment', 'completed'])
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('start_at', '<=', $rangeEnd)
            ->where('end_at', '>=', $rangeStart)
            ->orderBy('start_at')
            ->get();

        $tasks = MaintenanceTask::query()
            ->with(['facility', 'activeAssignments.staff'])
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('scheduled_start_at', '<=', $rangeEnd)
            ->where('scheduled_end_at', '>=', $rangeStart)
            ->orderBy('scheduled_start_at')
            ->get();

        $blocks = FacilityBlock::query()
            ->with(['facility', 'maintenanceTask'])
            ->where('is_active', true)
            ->whereNull('released_at')
            ->when($facilityId, fn ($q) => $q->where('facility_id', $facilityId))
            ->where('start_at', '<=', $rangeEnd)
            ->where('end_at', '>=', $rangeStart)
            ->orderBy('start_at')
            ->get();

        $heldFacilities = MaintenanceTask::query()
            ->with('facility')
            ->open()
            ->where(function ($q) use ($tz) {
                $q->where('safety_hold', true)
                    ->orWhere('status', 'repair_required')
                    ->orWhere('scheduled_end_at', '<=', now($tz));
            })
            ->get();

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
            'blockTypes' => config('maintenance.block_types', []),
        ]);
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
        $block->load('maintenanceTask');
        if ($block->maintenanceTask && $block->maintenanceTask->isOpen()) {
            return back()->withErrors([
                'block' => "Blokir terkait tugas {$block->maintenanceTask->task_code} hanya dapat dilepas setelah verifikasi BAU di menu Laporan & Verifikasi.",
            ]);
        }

        DB::transaction(function () use ($block, $request): void {
            $locked = FacilityBlock::whereKey($block->id)->lockForUpdate()->firstOrFail();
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
                'description' => "Blokir {$locked->block_type} pada fasilitas {$locked->facility?->name} dilepas oleh BAU.",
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
        ]);
    }

    /** Tambah petugas maintenance baru (tanpa mewajibkan akun Laravel atau penempatan permanen). */
    public function storeStaff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'staff_code' => 'required|string|max:30|unique:maintenance_staff,staff_code',
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'specialty' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $staff = MaintenanceStaff::create([
            'staff_code' => strtoupper(trim($validated['staff_code'])),
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
        ]);

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'maintenance_staff.created',
            'subject_type' => MaintenanceStaff::class,
            'subject_id' => $staff->id,
            'description' => "Petugas {$staff->name} ({$staff->staff_code}) didaftarkan oleh BAU.",
        ]);

        return back()->with('success', "Petugas {$staff->name} berhasil ditambahkan.");
    }

    /** Perbarui status aktif atau kontak petugas maintenance. */
    public function updateStaff(Request $request, MaintenanceStaff $staff): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:150',
            'specialty' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ]);

        $staff->update([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'specialty' => $validated['specialty'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return back()->with('success', "Data petugas {$staff->name} diperbarui.");
    }

    /** Tambah jadwal piket petugas pada fasilitas dan tanggal tertentu dengan validasi bentrokan. */
    public function storeShift(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_staff_id' => 'required|uuid|exists:maintenance_staff,id',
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
            'maintenance_staff_id' => 'required|uuid|exists:maintenance_staff,id',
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

        return view('admin.maintenance.task-show', [
            'task' => $task,
            'staffList' => MaintenanceStaff::query()->active()->orderBy('name')->get(),
            'matchingShifts' => $this->shiftService->listMatchingShifts(
                $task->facility_id,
                $task->scheduled_start_at,
                $task->scheduled_end_at,
            ),
        ]);
    }

    /** Tetapkan petugas pada tugas maintenance yang belum ditugaskan / split shift. */
    public function assignTask(Request $request, MaintenanceTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'maintenance_staff_id' => 'required|uuid|exists:maintenance_staff,id',
            'reason' => 'nullable|string|max:500',
            'allow_off_shift' => 'nullable|boolean',
        ]);

        $staff = MaintenanceStaff::findOrFail($validated['maintenance_staff_id']);

        try {
            $result = $this->assignmentService->assignManual(
                $task,
                $staff,
                $request->user(),
                $validated['reason'] ?: 'Penugasan manual BAU',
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

