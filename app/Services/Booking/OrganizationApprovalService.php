<?php

namespace App\Services\Booking;

use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingStatusHistory;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Support\SystemRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Canonical organization approval sequence; legacy three-step rows never satisfy it. */
final class OrganizationApprovalService
{
    public const CHAIR = 'organization_chair';
    public const ADVISOR = 'organization_advisor';
    public const BEM = 'bem_president';
    public const WADIR_III = 'wadir_iii';
    public const BAU = 'bau';
    public const WADIR_II = 'wadir_ii';

    public function requiredRoles(Booking $booking): array
    {
        $snapshotRoles = $booking->organization_snapshot['approval_roles'] ?? null;
        if (is_array($snapshotRoles)
            && in_array($snapshotRoles, [
                [self::CHAIR, self::ADVISOR, self::BEM, self::WADIR_III, self::BAU],
                [self::CHAIR, self::ADVISOR, self::BEM, self::WADIR_III, self::BAU, self::WADIR_II],
            ], true)) {
            return $snapshotRoles;
        }
        $roles = [self::CHAIR, self::ADVISOR, self::BEM, self::WADIR_III, self::BAU];
        $codes = config('sifora.organization_wadir_ii_facility_codes', []);
        if (in_array($booking->facility?->code, $codes, true)) {
            $roles[] = self::WADIR_II;
        }
        return $roles;
    }

    public function label(string $role): string
    {
        return match ($role) {
            self::CHAIR => 'Ketua Umum Organisasi',
            self::ADVISOR => 'Dosen Pembina Organisasi',
            self::BEM => 'Presiden BEM',
            self::WADIR_III => 'Wakil Direktur III',
            self::BAU => 'Verifikasi Admin BAU',
            self::WADIR_II => 'Wakil Direktur II',
            default => $role,
        };
    }

    public function hasActiveAppointment(User $user, array $positions): bool
    {
        if (in_array('advisor', $positions, true) && $user->hasRole('advisor')) {
            if (\App\Models\Organization::where('advisor_user_id', $user->id)->where('is_active', true)->exists()) {
                return true;
            }
        }
        if (! Schema::hasTable('organization_positions')) {
            return false;
        }
        $authority = app(OrganizationAuthorityService::class);
        return OrganizationPosition::where('user_id', $user->id)->whereIn('position', $positions)->get()
            ->contains(fn ($position) => $authority->hasPosition($user, $position->position, $position->organization_id, now()));
    }

    public function initialize(Booking $booking): void
    {
        $roles = $this->requiredRoles($booking);
        $booking->update(['organization_snapshot' => array_merge($booking->organization_snapshot ?? [], ['approval_roles' => $roles])]);
        foreach ($roles as $index => $role) {
            $now = now();
            $approval = BookingApproval::create([
                'booking_id' => $booking->id, 'step_order' => $index + 1,
                'role_name' => $role, 'step_name' => $this->label($role),
                'deadline_hours' => 48, 'status' => $index === 0 ? 'pending' : 'waiting',
                'assigned_at' => $index === 0 ? $now : null,
                'deadline_at' => $index === 0 ? $now->copy()->addHours(48) : null,
                'document_version' => $booking->document_version ?: 1,
            ]);
            if ($index === 0) {
                app(ApprovalNotificationService::class)->afterCommit($approval);
            }
        }
    }

    public function isCanonical(Booking $booking): bool
    {
        $rows = $booking->approvals()->where('document_version', $booking->document_version ?: 1)
            ->orderBy('step_order')->get();
        $expected = $this->requiredRoles($booking);
        return $rows->pluck('role_name')->all() === $expected
            && $rows->pluck('step_order')->all() === range(1, count($rows));
    }

    public function isComplete(Booking $booking): bool
    {
        if (! $this->isCanonical($booking)) {
            return false;
        }
        // Preserve already completed historical records, but never complete a new
        // decision chain whose required independent reviewer cannot be established.
        if ($booking->status !== 'approved' && $this->hasUnresolvedReviewer($booking)) {
            return false;
        }
        return $booking->approvals()->where('document_version', $booking->document_version ?: 1)
            ->where(function ($query) {
                $query->where('status', '!=', 'approved')->orWhereNull('approver_id')
                    ->orWhereNull('decided_at')->orWhereNull('position_snapshot');
            })->doesntExist();
    }

    /** Returns the real appointment recorded for this decision, or null. */
    public function actingPosition(BookingApproval $approval, User $user): ?string
    {
        $booking = $approval->booking;
        if ($booking->applicant_type !== 'organization' || $user->account_status !== 'active'
            || $booking->user_id === $user->id || ! $this->isCanonical($booking)
            || (int) $approval->document_version !== (int) $booking->document_version
            || ($booking->status !== 'approved' && $this->hasUnresolvedReviewer($booking))) {
            return null;
        }
        $authority = app(OrganizationAuthorityService::class);
        $at = now();
        return match ($approval->role_name) {
            self::CHAIR => $this->organizationPosition($authority, $booking, $user, 'chair', 'vice_chair', $at),
            self::ADVISOR => $user->hasRole('advisor') && ($authority->hasPosition($user, 'advisor', $booking->organization_id, $at) || $booking->organization?->advisor_user_id === $user->id || $booking->partnerOrganization?->advisor_user_id === $user->id) ? 'advisor' : null,
            self::BEM => $this->campusPosition($authority, $booking, $user, 'bem_president', 'bem_vice_president', $at),
            self::WADIR_III => $user->hasRole('leadership') && $authority->hasPosition($user, 'wadir_iii', null, $at) ? 'wadir_iii' : null,
            self::BAU => $user->hasRole('bau') ? 'bau' : null,
            self::WADIR_II => $user->hasRole('leadership') && $authority->hasPosition($user, 'wadir_ii', null, $at) ? 'wadir_ii' : null,
            default => null,
        };
    }

    private function organizationPosition(OrganizationAuthorityService $authority, Booking $booking, User $user, string $primary, string $vice, $at): ?string
    {
        if (! $user->hasRole('student')) {
            return null;
        }
        $requirement = $this->chairReviewerRequirement($booking);
        if ($requirement === 'unresolved') return null;
        $required = $requirement === 'vice' ? $vice : $primary;
        return $authority->hasPosition($user, $required, $booking->organization_id, $at) ? $required : null;
    }

    private function campusPosition(OrganizationAuthorityService $authority, Booking $booking, User $user, string $primary, string $vice, $at): ?string
    {
        if (! $user->hasRole('student')) {
            return null;
        }
        $requirement = $this->bemReviewerRequirement($booking);
        if ($requirement === 'unresolved') return null;
        $required = $requirement === 'vice' ? $vice : $primary;
        return $authority->hasPosition($user, $required, null, $at) ? $required : null;
    }

    public function applicantNeedsViceChair(Booking $booking): bool
    {
        return $this->chairReviewerRequirement($booking) === 'vice';
    }

    public function applicantNeedsBemVicePresident(Booking $booking): bool
    {
        return $this->bemReviewerRequirement($booking) === 'vice';
    }

    public function chairReviewerRequirement(Booking $booking): string
    {
        return $this->reviewerRequirement($booking, 'chair', $booking->organization_id,
            'applicant_chair_at_submission');
    }

    public function bemReviewerRequirement(Booking $booking): string
    {
        return $this->reviewerRequirement($booking, 'bem_president', null,
            'applicant_bem_president_at_submission');
    }

    public function hasUnresolvedReviewer(Booking $booking): bool
    {
        return $this->chairReviewerRequirement($booking) === 'unresolved'
            || $this->bemReviewerRequirement($booking) === 'unresolved';
    }

    public function reviewerRequirementForStage(BookingApproval $approval): ?string
    {
        return match ($approval->role_name) {
            self::CHAIR => $this->chairReviewerRequirement($approval->booking),
            self::BEM => $this->bemReviewerRequirement($approval->booking),
            default => null,
        };
    }

    /** A missing historical appointment proves neither ordinary nor vice review. */
    private function reviewerRequirement(Booking $booking, string $position, ?string $organizationId, string $snapshotKey): string
    {
        $applicant = $booking->user;
        if (! $applicant) {
            return 'unresolved';
        }
        $snapshot = $booking->organization_snapshot[$snapshotKey] ?? null;
        if ($snapshot === true) {
            return 'vice';
        }
        if ($snapshot === false && app(OrganizationAuthorityService::class)
            ->hasPosition($applicant, $position, $organizationId, now())) {
            return 'vice';
        }
        $submittedAt = $booking->submitted_at;
        if ($submittedAt) {
            $historical = OrganizationPosition::query()
                ->where('user_id', $applicant->id)->where('position', $position)
                ->where('organization_id', $organizationId)
                ->whereDate('starts_on', '<=', $submittedAt->toDateString())
                ->whereDate('ends_on', '>=', $submittedAt->toDateString())
                ->where(fn ($query) => $query->whereNull('revoked_at')->orWhere('revoked_at', '>', $submittedAt));
            // A server snapshot can conservatively preserve independent review
            // after later appointments. Legacy bookings need a record made by submission.
            if (($snapshot === false && (clone $historical)->exists())
                || (clone $historical)->where('created_at', '<=', $submittedAt)->exists()) {
                return 'vice';
            }
        }
        return $snapshot === false ? 'ordinary' : 'unresolved';
    }

    public function canReview(BookingApproval $approval, User $user): bool
    {
        if ($user->account_status !== 'active') {
            return false;
        }
        if ($user->hasRole('bau')) {
            return true;
        }
        if ($approval->approver_id === $user->id) {
            return true;
        }
        return $this->canDecide($approval, $user);
    }

    public function canDecide(BookingApproval $approval, User $user): bool
    {
        $booking = $approval->booking;
        return $approval->status === 'pending' && $approval->assigned_at !== null
            && in_array($booking->status, ['submitted', 'under_review'], true)
            && $this->actingPosition($approval, $user) !== null
            && ! $booking->approvals()->where('document_version', $booking->document_version)
                ->where('step_order', '<', $approval->step_order)->where('status', '!=', 'approved')->exists();
    }

    public function hasEligibleOfficer(BookingApproval $approval): bool
    {
        $role = match ($approval->role_name) {
            self::CHAIR, self::BEM => 'student',
            self::ADVISOR => 'advisor',
            self::WADIR_III, self::WADIR_II => 'leadership',
            self::BAU => 'bau',
            default => null,
        };
        if (! $role) {
            return false;
        }
        return SystemRoles::activeUsersWithRole($role)
            ->contains(fn (User $user) => $this->actingPosition($approval, $user) !== null);
    }

    public function canViewBooking(Booking $booking, User $user): bool
    {
        if ($booking->user_id === $user->id || $user->hasRole('bau')) {
            return true;
        }
        return $booking->approvals()->where(function ($query) use ($user) {
            $query->where('approver_id', $user->id)->orWhere(function ($pending) {
                $pending->where('status', 'pending')->whereNotNull('assigned_at');
            });
        })->get()->contains(fn ($approval) => $this->canReview($approval, $user));
    }

    public function process(BookingApproval $item, User $user, string $status, ?string $note): void
    {
        if (in_array($status, ['revision', 'rejected'], true) && blank($note)) {
            throw ValidationException::withMessages(['notes' => 'Alasan wajib untuk penolakan atau revisi.']);
        }
        DB::transaction(function () use ($item, $user, $status, $note): void {
            $booking = Booking::whereKey($item->booking_id)->lockForUpdate()->firstOrFail();
            if (! \App\Support\ProductionDemo::matches($booking)) {
                abort(409, 'Lingkungan pengajuan berbeda dari mode aplikasi aktif.');
            }
            $approval = BookingApproval::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $approval->setRelation('booking', $booking);
            // A decision must observe account, membership, appointment and term
            // changes after the same parent locks used by their mutation paths.
            $user = app(OrganizationAuthorityLock::class)->forDecision($booking, $user);
            if (! $this->isCanonical($booking) || ! in_array($booking->status, ['submitted', 'under_review'], true)
                || $approval->status !== 'pending' || ! $approval->assigned_at
                || $booking->approvals()->where('document_version', $booking->document_version)
                    ->where('step_order', '<', $approval->step_order)->where('status', '!=', 'approved')->exists()) {
                abort(409, 'Tahap tidak aktif, sudah diproses, atau workflow organisasi lama belum direkonsiliasi BAU.');
            }
            app(BookingDocumentService::class)->assertVersionContentUnchanged($booking);
            abort_if($this->hasUnresolvedReviewer($booking), 409,
                'Memerlukan verifikasi kewenangan: informasi historis pemohon belum cukup untuk menentukan peninjau.');
            $position = $this->actingPosition($approval, $user);
            abort_unless($position, 403, 'Penugasan pejabat aktif yang sesuai belum tersedia untuk akun ini.');

            $now = now();
            $approval->update([
                'status' => $status, 'note' => $note, 'approver_id' => $user->id,
                'decided_at' => $now, 'position_snapshot' => $position,
                'organization_snapshot' => $booking->organization?->name,
                'document_version' => $booking->document_version,
            ]);
            $snapshot = $booking->organization_snapshot ?? [];
            $identities = $snapshot['approval_identities'] ?? [];
            $identities[(string) $booking->document_version][$approval->id] = [
                'name' => $user->name,
                'account_id' => $user->login_id,
                'position' => $position,
                'organization_name' => $booking->organization?->name,
                'decided_at' => $now->toIso8601String(),
            ];
            $snapshot['approval_identities'] = $identities;
            $booking->update(['organization_snapshot' => $snapshot]);
            $newStatus = $booking->status;
            if ($status === 'rejected') {
                $newStatus = 'rejected';
            } elseif ($status === 'revision') {
                $newStatus = 'revision_required';
            } else {
                $next = $booking->approvals()->where('document_version', $booking->document_version)
                    ->where('step_order', '>', $approval->step_order)->orderBy('step_order')->first();
                if ($next) {
                    $next->update(['status' => 'pending', 'assigned_at' => $now,
                        'deadline_at' => $next->deadline_hours ? $now->copy()->addHours($next->deadline_hours) : null]);
                    app(ApprovalNotificationService::class)->afterCommit($next);
                    $newStatus = 'under_review';
                } elseif ($this->isComplete($booking)) {
                    abort_unless($booking->isInternalStudent(), 409, 'Pengajuan organisasi harus berasal dari akun mahasiswa.');
                    $newStatus = 'approved';
                    $booking->approved_at = $now;
                    $booking->price_amount = 0;
                    $booking->payment_due_at = null;
                    DB::afterCommit(function () use ($booking): void {
                        try {
                            app(PermitService::class)->issueIfReady($booking);
                        } catch (\Throwable $exception) {
                            report($exception);
                        }
                    });
                }
            }
            if ($newStatus !== $booking->status) {
                BookingStatusHistory::create(['booking_id' => $booking->id, 'old_status' => $booking->status,
                    'new_status' => $newStatus, 'changed_by' => $user->id,
                    'note' => $note ?: 'Keputusan '.$this->label($approval->role_name).'.', 'created_at' => $now]);
                $booking->update(['status' => $newStatus, 'approved_at' => $booking->approved_at,
                    'price_amount' => $booking->price_amount, 'payment_due_at' => $booking->payment_due_at]);
                app(BookingWorkflowService::class)->syncMaintenanceSchedule($booking->fresh(), $newStatus, $user, $note);
            }
            ActivityLog::create(['user_id' => $user->id, 'action' => 'organization.approval.'.$status,
                'subject_type' => Booking::class, 'subject_id' => $booking->id,
                'description' => $this->label($approval->role_name).' diputuskan oleh '.$user->name.' ('.$position.', versi '.$booking->document_version.'). '.($note ?? ''),
                'ip_address' => request()->ip(), 'created_at' => $now]);

        });
        try {
            app(BookingDocumentService::class)->refreshApplicationDocuments(
                Booking::findOrFail($item->booking_id), BookingApproval::findOrFail($item->id));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /** Revisions preserve prior decisions and start a full new approval version. */
    public function restartAfterRevision(Booking $booking, User $user, array $attributes, ?UploadedFile $document = null): void
    {
        $storedPath = null;
        try {
        DB::transaction(function () use ($booking, $user, $attributes, $document, &$storedPath): void {
            $booking = Booking::whereKey($booking->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            abort_unless($booking->applicant_type === 'organization' && $booking->status === 'revision_required', 409);
            $mandate = app(OrganizationAuthorityService::class)->validMandate($user, $booking->organization_id, $booking, now());
            if (! $mandate) {
                throw ValidationException::withMessages(['revision_event_name' => 'Mandat organisasi tidak lagi berlaku. Hubungi BAU.']);
            }
            if (! $document && $booking->event_name === $attributes['event_name']
                && ($booking->purpose ?? '') === $attributes['purpose']
                && ($booking->event_description ?? '') === $attributes['event_description']) {
                throw ValidationException::withMessages(['revision_event_name' => 'Perbarui isi pengajuan atau lampirkan dokumen revisi.']);
            }
            $oldVersion = $booking->document_version ?: 1;
            $booking->update($attributes + ['document_version' => $oldVersion + 1, 'status' => 'submitted', 'approved_at' => null]);
            if ($document) {
                $saved = app(BookingDocumentService::class)->storeDocument($booking, $document, 'proposal_revision', $user);
                $storedPath = $saved->file_path;
            }
            $this->initialize($booking->fresh());
            app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking->fresh(), $user);
            BookingStatusHistory::create(['booking_id' => $booking->id, 'old_status' => 'revision_required',
                'new_status' => 'submitted', 'changed_by' => $user->id,
                'note' => 'Revisi versi '.$booking->document_version.' dikirim; seluruh tahap persetujuan dimulai ulang.', 'created_at' => now()]);
            ActivityLog::create(['user_id' => $user->id, 'action' => 'organization.booking.revised',
                'subject_type' => Booking::class, 'subject_id' => $booking->id,
                'description' => 'Konten pengajuan diperbarui menjadi versi '.$booking->document_version.'; keputusan lama tetap tersimpan.',
                'ip_address' => request()->ip(), 'created_at' => now()]);
        });
        } catch (\Throwable $exception) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $exception;
        }
    }

    /** BAU can restart an unfinished legacy request; old decisions remain historical. */
    public function reconcileLegacy(Booking $booking, User $bau): void
    {
        abort_unless($bau->hasRole('bau') && $bau->account_status === 'active', 403);
        DB::transaction(function () use ($booking, $bau): void {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($booking->applicant_type === 'organization'
                && in_array($booking->status, ['submitted', 'under_review'], true)
                && ! $this->isCanonical($booking)
                && ! $booking->approved_at && ! $booking->payments()->exists(), 409,
                'Pengajuan final atau berbayar memerlukan pemeriksaan manual sebelum rekonsiliasi.');
            $applicant = $booking->user;
            $mandate = $applicant && $booking->organization_id
                ? app(OrganizationAuthorityService::class)->validMandate($applicant, $booking->organization_id, $booking, now()) : null;
            if (! $mandate) {
                throw ValidationException::withMessages(['mandate' => 'Mandat pemohon harus diverifikasi BAU sebelum pengajuan lama diproses ulang.']);
            }
            $oldStatus = $booking->status;
            $booking->update(['document_version' => ($booking->document_version ?: 1) + 1, 'status' => 'submitted']);
            $this->initialize($booking->fresh());
            BookingStatusHistory::create(['booking_id' => $booking->id, 'old_status' => $oldStatus,
                'new_status' => 'submitted', 'changed_by' => $bau->id,
                'note' => 'BAU memulai ulang alur organisasi lengkap versi '.$booking->document_version.'; keputusan lama tetap historis.',
                'created_at' => now()]);
            ActivityLog::create(['user_id' => $bau->id, 'action' => 'organization.approval.legacy_reconciled',
                'subject_type' => Booking::class, 'subject_id' => $booking->id,
                'description' => 'BAU memulai ulang approval organisasi '.$booking->booking_code.' versi '.$booking->document_version.' tanpa keputusan otomatis.',
                'ip_address' => request()->ip(), 'created_at' => now()]);
        });
    }
}
