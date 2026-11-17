<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$testFile = base_path('storage/app/private/phase6_ui_test.sqlite');
$configuredFile = config('database.connections.sqlite.database');
if (! app()->environment('testing') || config('database.default') !== 'sqlite'
    || realpath((string) $configuredFile) !== realpath($testFile)) {
    fwrite(STDERR, "Ditolak: jalankan hanya dengan APP_ENV=testing dan SQLite phase6_ui_test.sqlite.\n");
    exit(1);
}

Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

foreach (['student', 'bau', 'advisor', 'leadership'] as $role) {
    Spatie\Permission\Models\Role::findOrCreate($role, 'web');
}
$admin = App\Models\User::firstOrCreate(['login_id' => 'PHASE6-BAU-TEST'], [
    'name' => 'Admin Pengujian Fase 6', 'password' => 'Phase6BrowserOnly!',
    'account_status' => 'active', 'must_change_password' => false, 'email_verified_at' => now(),
]);
$admin->assignRole('bau');
$student = App\Models\User::firstOrCreate(['login_id' => 'PHASE6-STUDENT-TEST'], [
    'name' => 'Mahasiswa Pengujian Fase 6', 'password' => 'Phase6BrowserOnly!',
    'account_status' => 'active', 'must_change_password' => false, 'email_verified_at' => now(),
]);
$student->assignRole('student');
$organization = App\Models\Organization::firstOrCreate(['name' => 'Organisasi Pengujian Fase 6'], ['is_active' => true]);
App\Models\OrganizationMember::firstOrCreate(
    ['organization_id' => $organization->id, 'user_id' => $student->id],
    ['position' => 'Anggota', 'is_active' => true]
);
App\Models\OrganizationMandate::firstOrCreate(
    ['organization_id' => $organization->id, 'recipient_id' => $student->id, 'kind' => 'period'],
    ['status' => 'verified', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
        'verified_by' => $admin->id, 'verified_at' => now()]
);
$category = App\Models\FacilityCategory::firstOrCreate(['name' => 'Fasilitas Pengujian Fase 6']);
App\Models\Facility::firstOrCreate(['code' => 'PHASE6-TEST-ROOM'], [
    'facility_category_id' => $category->id, 'name' => 'Ruang Pengujian Fase 6',
    'capacity' => 100, 'status' => App\Models\Facility::STATUS_ACTIVE,
    'allow_external' => false, 'requires_payment' => false, 'maintenance_duration_minutes' => 30,
]);

echo "SQLite testing siap; akun browser sintetis tersedia.\n";
