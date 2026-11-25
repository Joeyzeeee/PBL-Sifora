<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

final class SystemRoles
{
    /** @var array<int, string> */
    public const CORE = ['student', 'advisor', 'bau', 'leadership'];

    /** @var array<int, string> */
    public const ALL = ['student', 'advisor', 'bau', 'leadership', 'external'];

    /**
     * Ensure all base SIFORA roles exist idempotently under the web guard.
     * Intended only for migrations, bootstrap CLI commands, and test seeders.
     */
    public static function ensureCoreRoles(): void
    {
        if (! Schema::hasTable('roles')) {
            return;
        }

        foreach (self::CORE as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    /**
     * Query active users for a given role without performing role writes
     * and without throwing RoleDoesNotExist on read requests.
     */
    public static function activeUsersWithRole(string $role): Collection
    {
        return User::query()
            ->where('account_status', 'active')
            ->whereHas('roles', fn ($query) => $query
                ->where('name', $role)
                ->where('guard_name', 'web'))
            ->orderBy('name')
            ->get();
    }
}
