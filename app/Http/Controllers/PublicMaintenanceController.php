<?php

namespace App\Http\Controllers;

use App\Models\MaintenanceReportPhoto;
use App\Models\MaintenanceTaskAssignment;
use App\Services\Maintenance\MaintenanceAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Portal pelaporan maintenance tanpa login berbasis token privat & verifikasi identitas petugas. */
class PublicMaintenanceController extends Controller
{
    private const SESSION_KEY = 'maintenance_portal_verified';

    public function __construct(
        private readonly MaintenanceAccessService $accessService,
    ) {}

    /** Halaman publik "Laporan Maintenance" dari header landing SIFORA. */
    public function index(Request $request): View
    {
        return view('public.maintenance.index', [
            'prefillCode' => (string) $request->query('kode', ''),
        ]);
    }

    /** Validasi kode tugas + token privat + identitas petugas dari halaman publik. */
    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'task_code' => 'required|string|max:40',
            'access_token' => 'required|string|max:120',
            'staff_code' => 'required|string|max:40',
            'phone_verification' => 'nullable|string|max:30',
        ], [
            'task_code.required' => 'Kode tugas maintenance wajib diisi.',
            'access_token.required' => 'Token akses privat dari BAU wajib diisi.',
            'staff_code.required' => 'Kode petugas terdaftar wajib diisi.',
        ]);

        $assignment = $this->accessService->resolveValidAssignment(
            $validated['access_token'],
            $validated['task_code'],
        );

        if (! $assignment) {
            return back()
                ->withInput($request->except('access_token'))
                ->withErrors(['access_token' => 'Kode tugas atau token akses tidak valid, sudah dicabut, atau kedaluwarsa.']);
        }

        try {
            $verified = $this->accessService->verifyStaffIdentity(
                $assignment,
                $validated['staff_code'],
                $validated['phone_verification'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()
                ->withInput($request->except('access_token'))
                ->withErrors($e->errors());
        }

        if (! $verified) {
            return back()
                ->withInput($request->except('access_token'))
                ->withErrors(['staff_code' => 'Verifikasi identitas petugas gagal. Pastikan kode petugas dan nomor HP terdaftar sesuai.']);
        }

        $this->markVerifiedInSession($request, $assignment);

        return redirect()->route('maintenance.public.show', ['token' => trim($validated['access_token'])]);
    }

    /** Buka tautan tugas khusus: tampilkan gerbang verifikasi terlebih dahulu bila sesi belum terverifikasi. */
    public function show(Request $request, string $token): View
    {
        $assignment = $this->accessService->resolveValidAssignment($token);
        if (! $assignment) {
            abort(403, 'Tautan tugas tidak valid, telah dicabut karena penggantian petugas, atau sudah kedaluwarsa.');
        }

        if (! $this->isVerifiedInSession($request, $assignment)) {
            return view('public.maintenance.verify', [
                'token' => $token,
                'requiresPhoneDigits' => ! empty($assignment->staff?->phone),
            ]);
        }

        $task = $assignment->task()->with(['facility', 'reports.findings', 'reports.photos'])->firstOrFail();

        return view('public.maintenance.form', [
            'token' => $token,
            'assignment' => $assignment,
            'task' => $task,
            'checklistItems' => $task->facility?->effectiveChecklistItems() ?? config('maintenance.default_checklist_items', []),
            'checklistStatuses' => config('maintenance.checklist_statuses', []),
            'inspectionResults' => config('maintenance.inspection_results', []),
            'severityLevels' => config('maintenance.severity_levels', []),
            'canSubmit' => in_array($task->status, MaintenanceAccessService::SUBMITTABLE_STATUSES, true),
        ]);
    }

    /** Proses verifikasi identitas petugas saat membuka langsung tautan tugas khusus. */
    public function verifyToken(Request $request, string $token): RedirectResponse
    {
        $assignment = $this->accessService->resolveValidAssignment($token);
        if (! $assignment) {
            abort(403, 'Tautan tugas tidak valid, sudah dicabut, atau kedaluwarsa.');
        }

        $validated = $request->validate([
            'staff_code' => 'required|string|max:40',
            'phone_verification' => 'nullable|string|max:30',
        ], [
            'staff_code.required' => 'Kode petugas wajib diisi untuk verifikasi.',
        ]);

        try {
            $verified = $this->accessService->verifyStaffIdentity(
                $assignment,
                $validated['staff_code'],
                $validated['phone_verification'] ?? null,
            );
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        if (! $verified) {
            return back()->withErrors([
                'staff_code' => 'Kode petugas atau verifikasi nomor HP terdaftar tidak sesuai.',
            ]);
        }

        $this->markVerifiedInSession($request, $assignment);

        return redirect()->route('maintenance.public.show', ['token' => $token]);
    }

    /** Terima pengisian checklist, temuan kerusakan, dan foto dokumentasi dari petugas terverifikasi. */
    public function submit(Request $request, string $token): RedirectResponse
    {
        $assignment = $this->accessService->resolveValidAssignment($token);
        if (! $assignment) {
            abort(403, 'Tautan tugas sudah dicabut atau kedaluwarsa.');
        }

        if (! $this->isVerifiedInSession($request, $assignment)) {
            return redirect()->route('maintenance.public.show', ['token' => $token])
                ->withErrors(['staff_code' => 'Silakan verifikasi identitas petugas terlebih dahulu.']);
        }

        $task = $assignment->task()->with('facility')->firstOrFail();

        if (! in_array($task->status, MaintenanceAccessService::SUBMITTABLE_STATUSES, true)) {
            return back()
                ->withErrors(['report' => 'Laporan untuk tugas ini sudah dikirim atau sedang dalam tahap verifikasi/selesai.']);
        }

        $checklistKeys = collect($task->facility?->effectiveChecklistItems() ?? config('maintenance.default_checklist_items', []))
            ->pluck('key')
            ->filter()
            ->values()
            ->all();

        $allowedStatuses = array_keys(config('maintenance.checklist_statuses', []));
        $allowedResults = array_keys(config('maintenance.inspection_results', []));
        $allowedSeverities = array_keys(config('maintenance.severity_levels', []));
        $maxKb = (int) config('maintenance.photo_max_kb', 4096);
        $maxFiles = (int) config('maintenance.photo_max_files', 6);

        $rules = [
            'checklist' => 'required|array|min:1',
            'inspection_result' => ['required', Rule::in($allowedResults)],
            'summary_note' => 'nullable|string|max:2000',
            'actions_taken' => 'nullable|string|max:2000',
            'damage_type' => 'nullable|string|max:100',
            'damage_description' => 'nullable|string|max:2000',
            'damage_location' => 'nullable|string|max:150',
            'severity' => ['nullable', Rule::in($allowedSeverities)],
            'follow_up_recommendation' => 'nullable|string|max:2000',
            'is_safety_risk' => 'nullable|boolean',
            'photos' => "nullable|array|max:{$maxFiles}",
            'photos.*' => "file|mimes:jpg,jpeg,png,webp|max:{$maxKb}",
        ];

        foreach ($checklistKeys as $key) {
            $rules["checklist.{$key}.status"] = ['required', Rule::in($allowedStatuses)];
            $rules["checklist.{$key}.note"] = 'nullable|string|max:500';
        }

        $validated = $request->validate($rules, [
            'checklist.required' => 'Checklist pemeriksaan wajib diisi.',
            'inspection_result.required' => 'Pilih hasil pemeriksaan akhir.',
            'photos.*.mimes' => 'Foto dokumentasi hanya boleh berformat JPG, JPEG, PNG, atau WEBP.',
        ]);

        if (in_array($validated['inspection_result'], ['needs_repair', 'unsafe'], true)
            && empty($validated['damage_description'])) {
            return back()
                ->withInput()
                ->withErrors(['damage_description' => 'Deskripsi kerusakan wajib diisi jika fasilitas perlu perbaikan atau tidak aman digunakan.']);
        }

        $photos = $request->file('photos', []);

        try {
            $this->accessService->submitReport(
                $assignment,
                $validated,
                is_array($photos) ? $photos : [],
                $request->ip(),
            );
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()
            ->route('maintenance.public.show', ['token' => $token])
            ->with('maintenance_submitted', 'Laporan maintenance berhasil dikirim dan sedang menunggu verifikasi Admin BAU.');
    }

    /** Unduh/tampilkan foto dokumentasi privat hanya untuk BAU atau pemilik token tugas terverifikasi. */
    public function photo(Request $request, MaintenanceReportPhoto $photo): BinaryFileResponse|StreamedResponse
    {
        $photo->load('report');
        $taskId = $photo->report?->maintenance_task_id;

        $user = $request->user();
        $isBau = $user && $user->hasRole('bau');

        if (! $isBau) {
            $token = (string) $request->query('token', '');
            $assignment = $token !== '' ? $this->accessService->resolveValidAssignment($token) : null;

            if (! $assignment || $assignment->maintenance_task_id !== $taskId || ! $this->isVerifiedInSession($request, $assignment)) {
                abort(403, 'Anda tidak berwenang mengakses dokumentasi laporan ini.');
            }
        }

        $disk = (string) config('maintenance.photo_disk', 'local');
        if (! Storage::disk($disk)->exists($photo->file_path)) {
            abort(404);
        }

        return Storage::disk($disk)->response(
            $photo->file_path,
            basename($photo->original_name ?: 'dokumentasi.jpg'),
            [
                'Content-Type' => $photo->mime_type ?: 'image/jpeg',
                'Cache-Control' => 'private, max-age=300',
            ],
        );
    }

    private function markVerifiedInSession(Request $request, MaintenanceTaskAssignment $assignment): void
    {
        $request->session()->put(self::SESSION_KEY, [
            'assignment_id' => $assignment->id,
            'token_hash' => $assignment->access_token_hash,
            'verified_at' => now()->timestamp,
        ]);
    }

    private function isVerifiedInSession(Request $request, MaintenanceTaskAssignment $assignment): bool
    {
        $state = $request->session()->get(self::SESSION_KEY);
        if (! is_array($state)) {
            return false;
        }

        return ($state['assignment_id'] ?? null) === $assignment->id
            && hash_equals((string) ($state['token_hash'] ?? ''), (string) $assignment->access_token_hash);
    }
}
