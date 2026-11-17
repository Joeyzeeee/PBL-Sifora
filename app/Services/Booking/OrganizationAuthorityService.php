<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\OrganizationMandate;
use App\Models\OrganizationPosition;
use App\Models\User;
use Carbon\CarbonInterface;

/** Scope checks for recorded organizational authority; never infers a mandate from a role label. */
final class OrganizationAuthorityService
{
    public function hasPosition(User $user, string $position, ?string $organizationId, CarbonInterface $at): bool
    {
        if ($user->account_status !== 'active') {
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
            ->where(function ($query) use ($at): void {
                $query->whereNull('organization_term_id')->orWhereHas('term', function ($term) use ($at): void {
                    $term->where('is_active', true)
                        ->whereDate('starts_on', '<=', $at->toDateString())
                        ->whereDate('ends_on', '>=', $at->toDateString());
                });
            })->exists();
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
