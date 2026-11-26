<?php

namespace App\Jobs;

use App\Models\BookingApproval;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Notifications\ApprovalReminder;
use App\Support\EmailDeliveryGuard;
use App\Support\ProductionDemo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendApprovalReminderJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 45;

    public int $uniqueFor = 300;

    public function __construct(public string $approvalId) {}

    public function uniqueId(): string
    {
        return $this->approvalId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        $approval = BookingApproval::with('booking.organization')->find($this->approvalId);
        if (! $approval || $approval->status !== 'pending' || ! $approval->booking) {
            return;
        }

        $booking = $approval->booking;
        if (in_array($booking->status, ['cancelled', 'rejected', 'expired', 'payment_expired', 'approved'], true)) {
            return;
        }

        $users = match ($approval->role_name) {
            'advisor' => User::whereKey($booking->organization?->advisor_user_id)->get(),
            'organization_lead' => User::whereIn('id', OrganizationMember::where('organization_id', $booking->organization_id)
                ->where('is_active', true)
                ->whereIn('position', ['ketua', 'Ketua', 'penanggung jawab', 'Penanggung Jawab', 'PJ'])
                ->pluck('user_id'))->get(),
            default => User::role($approval->role_name)->get(),
        };

        $isDemo = ProductionDemo::marked($booking);

        foreach ($users as $user) {
            if (! $user->email || ($user->account_status ?? 'active') !== 'active') {
                continue;
            }

            $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
                EmailDeliveryGuard::PURPOSE_APPROVAL_REMINDER,
                $user->email,
                enforceCooldown: false,
                enforceRecipientRate: false,
            );
            if (! $quota['allowed']) {
                continue;
            }

            EmailDeliveryGuard::withAuthorizedContext(
                EmailDeliveryGuard::PURPOSE_APPROVAL_REMINDER,
                [$user->email],
                function () use ($user, $booking, $approval, $isDemo): void {
                    EmailDeliveryGuard::trackMailDelivery(
                        fn () => $user->notifyNow(new ApprovalReminder(
                            $booking->booking_code,
                            $approval->step_name,
                            $isDemo,
                        )),
                        'notification'
                    );
                }
            );
        }
    }
}
