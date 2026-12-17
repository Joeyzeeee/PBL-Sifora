<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\User;
use Carbon\CarbonInterface;

/** Scope checks for recorded organizational authority; never infers a mandate from a role label. */
final class OrganizationAuthorityService
{
    public function hasPosition(User $user, string $position, ?string $organizationId, CarbonInterface $at): bool
    {
        $currentUser = User::find($user->id);
        $role = match ($position) {
            'chair', 'vice_chair', 'bem_president', 'bem_vice_president' => 'student',
            'advisor' => 'advisor',
            'wadir_iii', 'wadir_ii' => 'leadership',
            default => null,
        };
        if (! $currentUser || $currentUser->account_status !== 'active' || ! $role
            || ! $currentUser->hasRole($role)) {
            return false;
        }
        if ((in_array($position, ['chair', 'vice_chair', 'advisor'], true) && ! $organizationId)
            || (in_array($position, ['bem_president', 'bem_vice_president', 'wadir_iii', 'wadir_ii'], true)
                && $organizationId)) {
            return false;
        }

        if (in_array($position, ['chair', 'vice_chair'], true)
            && (! $organizationId || ! OrganizationMember::where('user_id', $user->id)
                ->where('organization_id', $organizationId)->where('is_active', true)->exists())) {
            return false;
        }

        return OrganizationPosition::query()
            ->where('user_id', $user->id)
            ->where('position', $position)
            ->where('organization_id', $organizationId)
            ->when($organizationId !== null, fn ($query) => $query->whereHas('organization', fn ($organization) => $organization->where('is_active', true)))
            ->whereDate('starts_on', '<=', $at->toDateString())
            ->whereDate('ends_on', '>=', $at->toDateString())
            ->whereNull('revoked_at')
            ->where(function ($query) use ($at, $organizationId): void {
                $query->whereNull('organization_term_id')->orWhereHas('term', function ($term) use ($at, $organizationId): void {
                    $term->where('is_active', true)
                        ->where('organization_id', $organizationId)
                        ->whereDate('starts_on', '<=', $at->toDateString())
                        ->whereDate('ends_on', '>=', $at->toDateString());
                });
            })->exists();
    }

    /** Recorded appointments remain intact when their effective authority is unavailable. */
    public function positionStatus(OrganizationPosition $position, CarbonInterface $at): string
    {
        if ($position->revoked_at) return 'revoked';
        if ($position->starts_on->toDateString() > $at->toDateString()) return 'not_yet_effective';
        if ($position->ends_on->toDateString() < $at->toDateString()) return 'expired';
        $user = User::find($position->user_id);
        if (! $user || $user->account_status !== 'active') return 'account_inactive';
        $role = match ($position->position) {
            'chair', 'vice_chair', 'bem_president', 'bem_vice_president' => 'student',
            'advisor' => 'advisor',
            'wadir_iii', 'wadir_ii' => 'leadership',
            default => null,
        };
        if (! $role || ! $user->hasRole($role)) return 'authority_unavailable';
        if ((in_array($position->position, ['chair', 'vice_chair', 'advisor'], true) && ! $position->organization_id)
            || (in_array($position->position, ['bem_president', 'bem_vice_president', 'wadir_iii', 'wadir_ii'], true)
                && $position->organization_id)) return 'authority_unavailable';
        if ($position->organization_id && ! Organization::whereKey($position->organization_id)->where('is_active', true)->exists()) {
            return 'authority_unavailable';
        }
        if ($position->organization_term_id && (! $position->term || ! $position->term->is_active
            || $position->term->organization_id !== $position->organization_id
            || $position->term->starts_on->toDateString() > $at->toDateString()
            || $position->term->ends_on->toDateString() < $at->toDateString())) return 'authority_unavailable';
        if (in_array($position->position, ['chair', 'vice_chair'], true)
            && ! OrganizationMember::where('user_id', $user->id)
                ->where('organization_id', $position->organization_id)->where('is_active', true)->exists()) {
            return 'membership_inactive';
        }
        return 'active';
    }

    public function validMandate(User $student, string $organizationId, ?Booking $draft, CarbonInterface $at): ?OrganizationMandate
    {
        if (! $student->hasRole('student') || $student->account_status !== 'active') {
            return null;
        }

        return OrganizationMandate::query()
            ->where('recipient_id', $student->id)
            ->where('organization_id', $organizationId)
            ->where('status', 'verified')
            ->whereHas('organization', fn ($organization) => $organization->where('is_active', true))
            ->whereHas('recipient.memberships', fn ($membership) => $membership->where('organization_id', $organizationId)->where('is_active', true))
            ->whereNotNull('verified_by')
            ->whereNotNull('verified_at')
            ->whereNull('revoked_at')
            ->whereDate('starts_on', '<=', $at->toDateString())
            ->whereDate('ends_on', '>=', $at->toDateString())
            ->where(function ($query) use ($at): void {
                $query->whereNull('organization_term_id')->orWhereHas('term', function ($term) use ($at): void {
                    $term->where('is_active', true)
                        ->whereDate('starts_on', '<=', $at->toDateString())
                        ->whereDate('ends_on', '>=', $at->toDateString());
                });
            })
            ->where(function ($query) use ($draft, $student): void {
                $query->where(function ($period): void {
                    $period->where('kind', 'period')->whereNull('booking_id');
                });
                if ($draft && in_array($draft->status, ['draft', 'submitted', 'under_review', 'revision_required'], true) && $draft->user_id === $student->id) {
                    $query->orWhere(function ($event) use ($draft): void {
                        $event->where('kind', 'event')->where('booking_id', $draft->id);
                    });
                }
            })->orderByRaw("CASE WHEN kind = 'event' THEN 0 ELSE 1 END")->first();
    }
}
