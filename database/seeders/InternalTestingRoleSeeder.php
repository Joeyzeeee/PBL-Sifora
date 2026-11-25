<?php

namespace Database\Seeders;

use App\Support\SystemRoles;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InternalTestingRoleSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Katalog role pengujian hanya dapat dibuat pada SQLite dengan APP_ENV=testing.');
        }

        SystemRoles::ensureCoreRoles();
    }
}
