<?php

namespace App\Services\Maintenance;

use App\Models\ActivityLog;
use App\Models\MaintenanceFinding;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceReportPhoto;
use App\Models\MaintenanceStatusHistory;
use App\Models\MaintenanceTask;
use App\Models\MaintenanceTaskAssignment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Layanan akses, verifikasi identitas, dan pelaporan maintenance tanpa login bagi petugas terdaftar. */
class MaintenanceAccessService
{
    public const SUBMITTABLE_STATUSES = ['scheduled', 'in_progress', 'revision_required'];

    public function __construct(
        private readonly MaintenanceAssignmentService $assignmentService,
    ) {}

    /** Resolve assignment aktif dari token plain yang hash-nya tersimpan, atau null jika tidak valid/kedaluwarsa/dicabut. */
    public function resolveValidAssignment(string $plainToken, ?string $requiredTaskCode = null): ?MaintenanceTaskAssignment
    {
        $hash = $this->assignmentService->hashToken($plainToken);

        $assignment = MaintenanceTaskAssignment::query()
            ->with(['task.facility', 'staff'])
            ->where('access_token_hash', $hash)
            ->first();

        if (! $assignment || ! $assignment->hasUsableToken() || ! $assignment->staff?->is_active) {
            return null;
        }

        if ($requiredTaskCode !== null && strcasecmp($assignment->task?->task_code ?? '', trim($requiredTaskCode)) !== 0) {
            return null;
        }

        return $assignment;
    }

    /**
     * Verifikasi identitas petugas terdaftar sebelum membuka formulir pelaporan.
     * Mencatat jumlah kegagalan dan mengunci sementara bila melewati batas percobaan.
     */
    public function verifyStaffIdentity(
        MaintenanceTaskAssignment $assignment,
        string $staffCode,
        ?string $phoneDigits = null,
    ): bool {
        return DB::transaction(function () use ($assignment, $staffCode, $phoneDigits): bool {
            $locked = MaintenanceTaskAssignment::with('staff')
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->hasUsableToken()) {
                throw ValidationException::withMessages(['token' => ['Tautan tugas sudah kedaluwarsa, dicabut, atau tidak lagi aktif.']]);
            }

            if ($locked->isLockedOut()) {
                throw ValidationException::withMessages([
                    'verification' => ['Terlalu banyak percobaan verifikasi gagal. Silakan tunggu beberapa menit atau hubungi BAU.'],
                ]);
            }

            $staff = $locked->staff;
            $codeMatch = $staff !== null && strcasecmp(trim($staffCode), trim($staff->staff_code)) === 0;

            $phoneMatch = true;
            $storedDigits = preg_replace('/\D+/', '', (string) ($staff?->phone ?? ''));
            if ($storedDigits !== '') {
                $inputDigits = preg_replace('/\D+/', '', (string) ($phoneDigits ?? ''));
                $expectedTail = substr($storedDigits, -4);
                $phoneMatch = $inputDigits !== '' && (
                    $inputDigits === $storedDigits
                    || (strlen($inputDigits) >= 4 && substr($inputDigits, -4) === $expectedTail)
                );
            }

            if ($codeMatch && $phoneMatch) {
                $locked->update([
                    'failed_attempts' => 0,
                    'locked_until' => null,
                ]);

                return true;
            }

            $attempts = $locked->failed_attempts + 1;
            $maxAttempts = max(1, (int) config('maintenance.max_verification_attempts', 5));
            $lockoutMinutes = max(1, (int) config('maintenance.verification_lockout_minutes', 15));

            $locked->update([
                'failed_attempts' => $attempts,
                'locked_until' => $attempts >= $maxAttempts ? now()->addMinutes($lockoutMinutes) : null,
            ]);

            return false;
        });
    }

    /**
     * Simpan laporan maintenance dari petugas terverifikasi ke antrean verifikasi BAU.
     * Menolak pengiriman ganda apabila tugas sudah diverifikasi/menunggu verifikasi.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, UploadedFile>  $photos
     */
    public function submitReport(
        MaintenanceTaskAssignment $assignment,
        array $payload,
        array $photos = [],
        ?string $clientIp = null,
    ): MaintenanceReport {
        return DB::transaction(function () use ($assignment, $payload, $photos, $clientIp): MaintenanceReport {
            $lockedAssignment = MaintenanceTaskAssignment::with('staff')
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedAssignment->hasUsableToken()) {
                throw ValidationException::withMessages(['token' => ['Akses tugas sudah tidak berlaku atau telah diganti ke petugas lain.']]);
            }

            $lockedTask = MaintenanceTask::whereKey($lockedAssignment->maintenance_task_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedTask->status, self::SUBMITTABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'report' => ['Laporan untuk tugas ini sudah dikirim atau sedang dalam tahap verifikasi/selesai.'],
                ]);
            }

            $inspectionResult = (string) $payload['inspection_result'];
            $hasFindingData = ! empty($payload['damage_type']) && ! empty($payload['damage_description']);

            $report = MaintenanceReport::create([
                'maintenance_task_id' => $lockedTask->id,
                'assignment_id' => $lockedAssignment->id,
                'maintenance_staff_id' => $lockedAssignment->maintenance_staff_id,
                'checklist' => $payload['checklist'] ?? [],
                'inspection_result' => $inspectionResult,
                'summary_note' => $payload['summary_note'] ?? null,
                'actions_taken' => $payload['actions_taken'] ?? null,
                'submitted_at' => now(),
                'submitted_ip' => $clientIp,
                'review_status' => 'pending_verification',
            ]);

            $finding = null;
            $hasSafetyRisk = $inspectionResult === 'unsafe';

            if ($hasFindingData || in_array($inspectionResult, ['needs_repair', 'unsafe'], true)) {
                $severity = (string) ($payload['severity'] ?? ($inspectionResult === 'unsafe' ? 'critical' : 'medium'));
                $isSafetyRisk = $severity === 'critical'
                    || $inspectionResult === 'unsafe'
                    || (bool) ($payload['is_safety_risk'] ?? false);

                if ($isSafetyRisk) {
                    $hasSafetyRisk = true;
                }

                $finding = MaintenanceFinding::create([
                    'maintenance_report_id' => $report->id,
                    'maintenance_task_id' => $lockedTask->id,
                    'damage_type' => $payload['damage_type'] ?: 'Temuan Pemeriksaan',
                    'description' => $payload['damage_description'] ?: ($payload['summary_note'] ?? 'Perlu tindak lanjut BAU.'),
                    'location' => $payload['damage_location'] ?? null,
                    'severity' => $severity,
                    'action_taken' => $payload['actions_taken'] ?? null,
                    'follow_up_recommendation' => $payload['follow_up_recommendation'] ?? null,
                    'is_safety_risk' => $isSafetyRisk,
                    'status' => 'open',
                ]);
            }

            $disk = (string) config('maintenance.photo_disk', 'local');
            foreach ($photos as $photo) {
                if (! $photo instanceof UploadedFile || ! $photo->isValid()) {
                    continue;
                }

                $extension = strtolower($photo->getClientOriginalExtension() ?: $photo->extension() ?: 'jpg');
                $path = "maintenance-reports/{$lockedTask->id}/".Str::uuid().".{$extension}";
                Storage::disk($disk)->putFileAs(
                    "maintenance-reports/{$lockedTask->id}",
                    $photo,
                    basename($path),
                );

                MaintenanceReportPhoto::create([
                    'maintenance_report_id' => $report->id,
                    'maintenance_finding_id' => $finding?->id,
                    'file_path' => $path,
                    'original_name' => Str::limit($photo->getClientOriginalName(), 170, ''),
                    'mime_type' => $photo->getMimeType() ?: 'image/jpeg',
                    'file_size' => (int) ($photo->getSize() ?: 0),
                    'uploaded_at' => now(),
                ]);
            }

            $oldStatus = $lockedTask->status;
            $lockedTask->update([
                'status' => 'pending_verification',
                'safety_hold' => $lockedTask->safety_hold || $hasSafetyRisk,
            ]);

            MaintenanceStatusHistory::create([
                'maintenance_task_id' => $lockedTask->id,
                'old_status' => $oldStatus,
                'new_status' => 'pending_verification',
                'actor_type' => 'staff',
                'actor_staff_id' => $lockedAssignment->maintenance_staff_id,
                'note' => "Laporan dikirim oleh petugas {$lockedAssignment->staff?->name} (hasil: {$inspectionResult}). Menunggu verifikasi BAU.",
                'created_at' => now(),
            ]);

            ActivityLog::create([
                'user_id' => null,
                'action' => 'maintenance_report.submitted',
                'subject_type' => MaintenanceReport::class,
                'subject_id' => $report->id,
                'description' => "Laporan tugas {$lockedTask->task_code} dikirim petugas {$lockedAssignment->staff?->name}.",
            ]);

            return $report->fresh(['findings', 'photos']);
        });
    }
}

