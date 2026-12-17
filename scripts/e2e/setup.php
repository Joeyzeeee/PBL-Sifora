<?php

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$expectedDatabase = realpath((string) getenv('DB_DATABASE'));
$connection = DB::connection();

throw_unless(
    $app->environment('testing')
    && $connection->getDriverName() === 'sqlite'
    && $expectedDatabase !== false
    && realpath((string) $connection->getDatabaseName()) === $expectedDatabase,
    RuntimeException::class,
    'Setup E2E ditolak: wajib APP_ENV=testing dan SQLite khusus pengujian.'
);

throw_unless(
    Artisan::call('migrate:fresh', ['--database' => 'sqlite', '--force' => true]) === 0,
    RuntimeException::class,
    'Migrasi database E2E gagal.'
);

foreach (['student', 'advisor', 'bau', 'leadership', 'external'] as $role) {
    Role::findOrCreate($role, 'web');
}

$bau = User::factory()->create([
    'name' => 'BAU Uji Browser',
    'login_id' => 'E2E-BAU-01',
    'email' => 'bau.e2e@example.test',
    'password' => 'BrowserTest123!',
    'account_status' => 'active',
    'must_change_password' => false,
    'email_verified_at' => now(),
]);
$bau->assignRole('bau');

$student = User::factory()->create([
    'name' => 'Mahasiswa Uji Browser',
    'login_id' => 'E2E-STUDENT-01',
    'email' => 'student.e2e@example.test',
    'password' => 'BrowserTest123!',
    'account_status' => 'active',
    'must_change_password' => false,
    'email_verified_at' => now(),
]);
$student->assignRole('student');

$category = FacilityCategory::create(['name' => 'Ruang Uji E2E']);
Facility::create([
    'facility_category_id' => $category->id,
    'code' => 'E2E-RUANG-01',
    'name' => 'Ruang Integrasi Browser',
    'description' => 'Fasilitas sintetis untuk pengujian Playwright dan Selenium.',
    'capacity' => 80,
    'status' => Facility::STATUS_ACTIVE,
    'allow_external' => true,
    'requires_payment' => false,
    'maintenance_duration_minutes' => 30,
    'handover_minutes' => 10,
]);

echo "Database E2E siap: akun BAU, mahasiswa, dan fasilitas sintetis dibuat.\n";

