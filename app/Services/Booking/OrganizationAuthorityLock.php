<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Organization;
use App\Models\User;

/** Serialize decisions with mutations of the same users and organizations. */
final class OrganizationAuthorityLock
{
    /** Call inside a database transaction, before reading effective authority. */
    public function acquire(array $userIds, array $organizationIds = []): void
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        $organizationIds = array_values(array_unique(array_filter($organizationIds)));
        sort($userIds, SORT_STRING);
        sort($organizationIds, SORT_STRING);

        foreach ($userIds as $id) {
            User::whereKey($id)->lockForUpdate()->firstOrFail();
        }
        foreach ($organizationIds as $id) {
            Organization::whereKey($id)->lockForUpdate()->firstOrFail();
        }
    }

    public function forDecision(Booking $booking, User $reviewer): User
    {
        $this->acquire(
            [$booking->user_id, $reviewer->id],
            [$booking->organization_id, $booking->partner_organization_id],
        );

        return User::findOrFail($reviewer->id);
    }
}
