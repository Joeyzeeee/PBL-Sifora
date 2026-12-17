<?php

namespace App\Jobs;

use App\Models\BookingApproval;
use App\Services\Booking\ApprovalRecipientResolver;
use App\Notifications\ApprovalReminder;
use App\Support\EmailDeliveryGuard;
use App\Support\ProductionDemo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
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

    public function handle(ApprovalRecipientResolver $resolver): void
    {
        $approval = BookingApproval::with(['booking.organization', 'booking.partnerOrganization'])->find($this->approvalId);
        if (! $approval || ! $approval->deadline_at || ! $approval->deadline_at->isPast()
            || ! $approval->booking) {
            return;
        }

        $booking = $approval->booking;
        $users = $resolver->recipients($approval);
        $isDemo = ProductionDemo::enabled() || ProductionDemo::marked($booking);
        $lastException = null;

        foreach ($users as $user) {
            $dedupKey = "sifora:approval_reminder_sent:{$approval->id}:{$approval->reminder_count}:{$user->id}";
            $lockKey = "sifora:approval_reminder_lock:{$approval->id}:{$approval->reminder_count}:{$user->id}";
            $transportStarted = false;
            try {
                Cache::lock($lockKey, 60)->block(5, function () use (
                    $approval, $booking, $user, $isDemo, $dedupKey, $resolver, &$transportStarted
                ): void {
                    if (Cache::has($dedupKey)) {
                        return;
                    }

                    $currentApproval = BookingApproval::with(['booking.organization', 'booking.partnerOrganization'])->find($approval->id);
                    if (! $currentApproval || ! $resolver->recipients($currentApproval)->contains('id', $user->id)) {
                        return;
                    }

                    $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
                        EmailDeliveryGuard::PURPOSE_APPROVAL_REMINDER,
                        $user->email,
                        enforceCooldown: false,
                        enforceRecipientRate: false,
                    );
                    if (! $quota['allowed']) {
                        Log::info('Approval reminder suppressed by email policy.', [
                            'approval_id' => $approval->id,
                            'recipient_id' => $user->id,
                            'outcome' => 'blocked',
                            'reason' => $quota['code'],
                        ]);

                        return;
                    }

                    // Reserve this attempt before transport; a failed cache write must not send.
                    if (Cache::put($dedupKey, 'sending', now()->addMinutes(5)) !== true) {
                        Log::warning('Approval reminder blocked because deduplication is unavailable.', [
                            'approval_id' => $approval->id,
                            'recipient_id' => $user->id,
                            'outcome' => 'blocked',
                        ]);

                        return;
                    }

                    $transportStarted = true;
                    $delivery = EmailDeliveryGuard::withAuthorizedContext(
                        EmailDeliveryGuard::PURPOSE_APPROVAL_REMINDER,
                        [$user->email],
                        fn () => EmailDeliveryGuard::trackMailDelivery(
                            fn () => $user->notifyNow(new ApprovalReminder(
                                $booking->booking_code,
                                $approval->step_name,
                                $isDemo,
                            )),
                            'notification'
                        )
                    );
                    if ($delivery['outcome'] === 'sent') {
                        if (Cache::put($dedupKey, true, now()->addHours(48)) !== true) {
                            Log::warning('Approval reminder accepted but deduplication was not recorded.', [
                                'approval_id' => $approval->id,
                                'recipient_id' => $user->id,
                                'outcome' => 'uncertain',
                            ]);

                            return;
                        }
                    } else {
                        Cache::forget($dedupKey);
                    }
                    Log::info('Approval reminder delivery outcome.', [
                        'approval_id' => $approval->id,
                        'recipient_id' => $user->id,
                        'outcome' => $delivery['outcome'],
                    ]);
                });
            } catch (\Throwable $exception) {
                // Transport may have accepted the message before raising an exception.
                if ($transportStarted) {
                    Cache::forget($dedupKey);
                }
                Log::warning('Approval reminder delivery attempt raised an exception.', [
                    'approval_id' => $approval->id,
                    'recipient_id' => $user->id,
                    'outcome' => $transportStarted ? 'uncertain' : 'blocked',
                    'error' => EmailDeliveryGuard::sanitizeErrorMessage($exception->getMessage(), 300),
                ]);
                $lastException = $exception;
            }
        }
        if ($lastException !== null) {
            throw $lastException;
        }
    }
}
