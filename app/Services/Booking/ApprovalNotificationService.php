<?php

namespace App\Services\Booking;

use App\Jobs\SendApprovalNotificationJob;
use App\Models\BookingApproval;
use App\Models\User;
use App\Notifications\ApprovalActionRequired;
use App\Support\EmailDeliveryGuard;
use App\Support\ProductionDemo;
use Illuminate\Support\Facades\Cache;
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
                SendApprovalNotificationJob::dispatch($id);
            } catch (\Throwable $exception) {
                // Gagal menjadwalkan email tidak boleh membatalkan booking/approval yang sudah commit.
                Log::warning('ApprovalNotificationService: gagal menjadwalkan job notifikasi.', [
                    'approval_id' => $id,
                    'error' => EmailDeliveryGuard::sanitizeErrorMessage($exception->getMessage(), 300),
                ]);
                report($exception);
            }
        });
    }

    public function notifyActive(string $approvalId, bool $throwOnFailure = false): void
    {
        $approval = BookingApproval::with(['booking.organization', 'booking.partnerOrganization'])->find($approvalId);
        if (! $approval || $approval->status !== 'pending' || ! $approval->assigned_at || ! $approval->booking) {
            return;
        }

        $booking = $approval->booking;
        if (! in_array($booking->status, ['submitted', 'under_review'], true)) {
            return;
        }

        if ($booking->applicant_type === 'organization'
            && (int) ($approval->document_version ?: 1) !== (int) ($booking->document_version ?: 1)) {
            return;
        }

        // Skip if any prior step is no longer approved.
        $priorQuery = $booking->approvals()->where('step_order', '<', $approval->step_order)->where('status', '!=', 'approved');
        if ($booking->applicant_type === 'organization') {
            $priorQuery->where('document_version', $booking->document_version ?: 1);
        }
        if ($priorQuery->exists()) {
            return;
        }

        $recipients = match ($approval->role_name) {
            'bau' => User::role('bau')->where('account_status', 'active')->whereNotNull('email')->get(),
            'leadership' => User::role('leadership')->where('account_status', 'active')->whereNotNull('email')->get()
                ->filter(fn (User $user) => $booking->applicant_type !== 'student'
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

            return;
        }

        $allowed = $recipients->filter(fn (User $user) => EmailDeliveryGuard::isRecipientAllowed($user->email));
        $blockedCount = $recipients->count() - $allowed->count();
        if ($blockedCount > 0) {
            Log::info('ApprovalNotificationService: sebagian/seluruh penerima diblokir oleh kebijakan pengiriman email.', [
                'approval_id' => $approval->id,
                'role' => $approval->role_name,
                'blocked_count' => $blockedCount,
            ]);
        }

        $isDemo = ProductionDemo::enabled() || ProductionDemo::marked($booking);
        $lastException = null;

        foreach ($allowed as $recipient) {
            $dedupKey = "sifora:approval_notified:{$approval->id}:{$recipient->id}";
            if (Cache::has($dedupKey)) {
                continue;
            }

            $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_APPROVAL_ACTION_REQUIRED,
                $recipient->email,
                enforceCooldown: false,
                enforceRecipientRate: false,
            );
            if (! $quota['allowed']) {
                continue;
            }

            try {
                $delivery = EmailDeliveryGuard::withAuthorizedContext(
                    EmailDeliveryGuard::PURPOSE_APPROVAL_ACTION_REQUIRED,
                    [$recipient->email],
                    fn () => EmailDeliveryGuard::trackMailDelivery(
                        fn () => $recipient->notify(new ApprovalActionRequired(
                            $approval->id,
                            $booking->booking_code,
                            $approval->step_name,
                            $isDemo,
                        )),
                        'notification'
                    )
                );

                // Only cache success when transport actually accepted (never on MessageSending block or simulated).
                if ($delivery['outcome'] === 'sent') {
                    Cache::put($dedupKey, true, now()->addHours(12));
                }
            } catch (\Throwable $exception) {
                Log::warning('ApprovalNotificationService: pengiriman ke satu penerima gagal.', [
                    'approval_id' => $approval->id,
                    'recipient_id' => $recipient->id,
                    'error' => EmailDeliveryGuard::sanitizeErrorMessage($exception->getMessage(), 300),
                ]);
                report($exception);
                $lastException = $exception;
            }
        }

        if ($throwOnFailure && $lastException !== null) {
            throw $lastException;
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
