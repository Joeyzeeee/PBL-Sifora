<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;

class InternalTestingRoleSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Katalog role pengujian hanya dapat dibuat pada SQLite dengan APP_ENV=testing.');
        }

        foreach (['student', 'advisor', 'bau', 'leadership'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
