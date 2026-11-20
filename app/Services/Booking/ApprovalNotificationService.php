<?php

namespace App\Services\Booking;

use App\Models\BookingApproval;
use App\Models\User;
use App\Notifications\ApprovalActionRequired;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApprovalNotificationService
{
    /** Menjadwalkan email hanya setelah perubahan approval berhasil commit. */
    public function afterCommit(BookingApproval $approval): void
    {
        $id = $approval->id;
        DB::afterCommit(function () use ($id): void {
            try {
                $this->notifyActive($id);
            } catch (\Throwable $exception) {
                // Gagal mengirim email tidak boleh membatalkan booking yang sudah commit.
                report($exception);
            }
        });
    }

    public function notifyActive(string $approvalId): void
    {
        $approval = BookingApproval::with(['booking.organization', 'booking.partnerOrganization'])->find($approvalId);
        if (! $approval || $approval->status !== 'pending' || ! $approval->assigned_at) {
            return;
        }

        $recipients = match ($approval->role_name) {
            'bau' => User::role('bau')->where('account_status', 'active')->whereNotNull('email')->get(),
            'leadership' => User::role('leadership')->where('account_status', 'active')->whereNotNull('email')->get()
                ->filter(fn (User $user) => $approval->booking->applicant_type !== 'student'
                    || app(OrganizationApprovalService::class)->hasActiveAppointment($user, ['wadir_ii'])),
            'advisor' => $this->advisorRecipient($approval),
            OrganizationApprovalService::CHAIR, OrganizationApprovalService::BEM => $this->organizationRecipients($approval, 'student'),
            OrganizationApprovalService::ADVISOR => $this->organizationRecipients($approval, 'advisor'),
            OrganizationApprovalService::WADIR_III, OrganizationApprovalService::WADIR_II => $this->organizationRecipients($approval, 'leadership'),
            default => collect(),
        };

        if ($recipients->isEmpty()) {
            Log::warning('Tidak ada penerima email untuk tahap persetujuan SIFORA.', [
                'approval_id' => $approval->id,
                'role' => $approval->role_name,
            ]);
        }

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(new ApprovalActionRequired(
                    $approval->id, $approval->booking->booking_code, $approval->step_name
                ));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    private function advisorRecipient(BookingApproval $approval): \Illuminate\Support\Collection
    {
        $advisorId = $approval->booking->partnerOrganization?->advisor_user_id
            ?? $approval->booking->organization?->advisor_user_id;

        if (! $advisorId) {
            return collect();
        }

        return User::role('advisor')->whereKey($advisorId)
            ->where('account_status', 'active')->whereNotNull('email')->get();
    }

    private function organizationRecipients(BookingApproval $approval, string $role): \Illuminate\Support\Collection
    {
        $authority = app(OrganizationApprovalService::class);
        return User::role($role)->where('account_status', 'active')->whereNotNull('email')->get()
            ->filter(fn (User $user) => $authority->actingPosition($approval, $user) !== null)->values();
    }
}
