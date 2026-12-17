<?php

namespace App\Services\Booking;

use App\Models\BookingApproval;
use App\Models\User;
use App\Support\SystemRoles;
use Illuminate\Support\Collection;

/** Resolve actionable approval recipients without treating stage names as Spatie roles. */
final class ApprovalRecipientResolver
{
    public function recipients(BookingApproval $approval): Collection
    {
        $booking = $approval->booking;
        if (! $booking || $approval->status !== 'pending' || ! $approval->assigned_at
            || ! in_array($booking->status, ['submitted', 'under_review'], true)) {
            return collect();
        }

        $organization = $booking->applicant_type === 'organization';
        $authority = app(OrganizationApprovalService::class);
        if ($organization && ((int) ($approval->document_version ?: 1) !== (int) ($booking->document_version ?: 1)
            || ! $authority->isCanonical($booking))) {
            return collect();
        }

        $prior = $booking->approvals()->where('step_order', '<', $approval->step_order)
            ->where('status', '!=', 'approved');
        if ($organization) {
            $prior->where('document_version', $booking->document_version ?: 1);
        }
        if ($prior->exists()) {
            return collect();
        }

        if ($organization) {
            $role = match ($approval->role_name) {
                OrganizationApprovalService::CHAIR, OrganizationApprovalService::BEM => 'student',
                OrganizationApprovalService::ADVISOR => 'advisor',
                OrganizationApprovalService::WADIR_III, OrganizationApprovalService::WADIR_II => 'leadership',
                OrganizationApprovalService::BAU => 'bau',
                default => null,
            };

            return $role ? SystemRoles::activeUsersWithRole($role)->filter(fn (User $user) =>
                $user->email && $authority->actingPosition($approval, $user) !== null)->values() : collect();
        }

        return match ($approval->role_name) {
            'bau' => SystemRoles::activeUsersWithRole('bau')->filter(fn (User $user) => $user->email)->values(),
            'leadership' => SystemRoles::activeUsersWithRole('leadership')->filter(fn (User $user) =>
                $user->email && ($booking->applicant_type !== 'student'
                    || $authority->hasActiveAppointment($user, ['wadir_ii'])))->values(),
            'advisor' => SystemRoles::activeUsersWithRole('advisor')->filter(fn (User $user) =>
                $user->email && $user->id === ($booking->partnerOrganization?->advisor_user_id
                    ?? $booking->organization?->advisor_user_id))->values(),
            default => collect(),
        };
    }
}
