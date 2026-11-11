<?php

namespace Database\Seeders;

use App\Models\ExternalProfile;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo seeder hanya untuk local/testing.');

            return;
        }

        // Gunakan query builder murni untuk tabel roles agar tidak error di linter
        $roles = ['student', 'advisor', 'bau', 'leadership', 'external'];
        foreach ($roles as $name) {
            DB::table('roles')->updateOrInsert(
                ['name' => $name, 'guard_name' => 'web'],
                ['updated_at' => now(), 'created_at' => now()]
            );
        }

        $category = FacilityCategory::firstOrCreate(
            ['name' => 'Ruang Serbaguna'],
            ['description' => 'Ruang untuk kegiatan akademik dan kemahasiswaan.']
        );

        $facility = Facility::firstOrCreate(
            ['code' => 'DEMO-AULA-01'],
            [
                'facility_category_id' => $category->id,
                'name' => 'Aula Demo Kampus',
                'description' => 'Fasilitas contoh untuk pengembangan dan pengujian.',
                'location' => 'Kampus Utama',
                'capacity' => 250,
                'rental_price' => 1000000,
                'allow_external' => true,
                'requires_payment' => true,
                'status' => 'available',
                'opening_time' => '08:00',
                'closing_time' => '20:00',
                'terms' => 'Jaga kebersihan dan patuhi tata tertib.',
            ]
        );

        $demoPassword = env('DEMO_ACCOUNT_PASSWORD');

        if (! is_string($demoPassword) || $demoPassword === '') {
            throw new \RuntimeException('DEMO_ACCOUNT_PASSWORD wajib diisi untuk membuat akun demo.');
        }

        $accounts = [
            ['name' => 'Alya Mahasiswa Demo', 'login_id' => '2341720001', 'role' => 'student'],
            ['name' => 'Bima Mahasiswa Demo', 'login_id' => '2341720002', 'role' => 'student'],
            ['name' => 'Citra Mahasiswa Demo', 'login_id' => '2341720003', 'role' => 'student'],
            ['name' => 'Dosen Pembina Demo', 'login_id' => 'PGW-DOSEN-001', 'role' => 'advisor'],
            ['name' => 'Petugas BAU Demo', 'login_id' => 'PGW-BAU-001', 'role' => 'bau'],
            ['name' => 'Wakil Direktur Demo', 'login_id' => 'PGW-WADIR-001', 'role' => 'leadership'],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['login_id' => $account['login_id']],
                [
                    'name' => $account['name'],
                    'password' => $demoPassword,
                    'account_status' => 'active',
                    'must_change_password' => false,
                ]
            );

            $roleId = DB::table('roles')->where('name', $account['role'])->where('guard_name', 'web')->value('id');
            if ($roleId) {
                DB::table('model_has_roles')
                    ->where('model_type', User::class)
                    ->where('model_id', $user->id)
                    ->delete();
                DB::table('model_has_roles')->updateOrInsert(
                    ['role_id' => $roleId, 'model_type' => User::class, 'model_id' => $user->id]
                );
            }
        }

        $external = User::firstOrCreate(
            ['email' => 'external-demo@example.test'],
            [
                'name' => 'Mitra Eksternal Demo',
                'password' => Str::password(32),
                'account_status' => 'inactive',
                'must_change_password' => false,
            ]
        );

        $externalRoleId = DB::table('roles')->where('name', 'external')->where('guard_name', 'web')->value('id');
        if ($externalRoleId) {
            DB::table('model_has_roles')->updateOrInsert(
                ['role_id' => $externalRoleId, 'model_type' => User::class, 'model_id' => $external->id]
            );
        }

        ExternalProfile::firstOrCreate(
            ['user_id' => $external->id],
            ['identity_type' => 'other', 'identity_number' => 'DEMO-ONLY', 'institution_name' => 'Instansi Demo']
        );

        $org = Organization::updateOrCreate(
            ['name' => 'Organisasi Demo'],
            [
                'type' => 'student_organization',
                'advisor_user_id' => User::where('login_id', 'PGW-DOSEN-001')->value('id'),
                'is_active' => true,
            ]
        );

        foreach ([
            '2341720001' => 'ketua',
            '2341720002' => 'sekretaris',
            '2341720003' => 'anggota',
        ] as $loginId => $position) {
            OrganizationMember::updateOrCreate(
                ['organization_id' => $org->id, 'user_id' => User::where('login_id', $loginId)->value('id')],
                ['position' => $position, 'is_active' => true]
            );
        }

        $workflows = [
            'student' => ['bau', 'leadership'],
            'organization' => ['advisor', 'bau', 'leadership'],
            'external' => ['bau', 'leadership'],
        ];

        foreach ($workflows as $type => $steps) {
            $workflow = DB::table('approval_workflows')->where('name', 'Demo '.$type)->first();
            if (! $workflow) {
                $id = (string) Str::uuid();
                DB::table('approval_workflows')->insert([
                    'id' => $id,
                    'name' => 'Demo '.$type,
                    'applicant_type' => $type,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($steps as $i => $roleName) {
                    DB::table('approval_workflow_steps')->insert([
                        'id' => (string) Str::uuid(),
                        'approval_workflow_id' => $id,
                        'step_order' => $i + 1,
                        'role_name' => $roleName,
                        'step_name' => ucfirst($roleName),
                        'deadline_hours' => 48,
                        'is_required' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (Schema::hasTable('maintenance_staff')) {
            $this->call(MaintenanceSeeder::class);
        }
    }
}
