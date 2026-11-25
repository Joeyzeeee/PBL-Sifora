<?php

namespace Tests\Feature\Auth;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\ExternalProfile;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DashboardTest extends AuthTestCase
{
    public function test_mahasiswa_dashboard_renders_with_real_database_records(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Ahmad Mahasiswa',
            'login_id' => '2341720020',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $facility = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $this->categoryId(),
            'code' => 'AULA-PERTAMA',
            'name' => 'Aula Pertamina',
            'capacity' => 300,
            'rental_price' => 500000,
            'status' => 'available',
            'location' => 'Gedung Sipil',
        ]);

        $org = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'Himpunan Mahasiswa Teknologi Informasi',
            'abbreviation' => 'HMTI',
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'id' => (string) Str::uuid(),
            'organization_id' => $org->id,
            'user_id' => $student->id,
            'position' => 'ketua',
            'is_active' => true,
        ]);

        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-TEST-001',
            'user_id' => $student->id,
            'organization_id' => $org->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Seminar Nasional TI 2026',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(4),
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($student)->get('/mahasiswa/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Ahmad Mahasiswa');
        $response->assertSee('2341720020');
        $response->assertSee('Ketua / Penanggung Jawab Ormawa');
        $response->assertSee('Himpunan Mahasiswa Teknologi Informasi');
        $response->assertSee('BK-TEST-001');
        $response->assertSee('Seminar Nasional TI 2026');
        $response->assertSee('Aula Pertamina');
    }

    public function test_advisor_dashboard_renders_with_advised_organizations(): void
    {
        $advisor = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dr. Ir. Pembina, M.T.',
            'login_id' => 'PGW-DOSEN-002',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $advisor->assignRole('advisor');

        $org = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'UKM Robotika Polinema',
            'abbreviation' => 'ROBOTIKA',
            'advisor_user_id' => $advisor->id,
            'is_active' => true,
        ]);

        $facility = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $this->categoryId(),
            'code' => 'LAB-ROBOTIK-01',
            'name' => 'Lab Robotika Terpadu',
            'capacity' => 40,
            'status' => 'available',
        ]);

        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Ketua Robotika',
            'login_id' => '2341720030',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-ROBOT-01',
            'user_id' => $student->id,
            'organization_id' => $org->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Latihan Kontes Robot',
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(3),
            'status' => 'under_review',
        ]);
        \App\Models\BookingApproval::create([
            'booking_id' => $booking->id,
            'step_order' => 1,
            'role_name' => 'advisor',
            'step_name' => 'Otorisasi Dosen Pembina',
            'status' => 'pending',
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($advisor)->get('/pembina/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dr. Ir. Pembina, M.T.');
        $response->assertSee('UKM Robotika Polinema');
        $response->assertSee('ROBOTIKA');
        $response->assertSee('BK-ROBOT-01');
        $response->assertSee('Latihan Kontes Robot');
        $response->assertSee('Tinjau berkas');
    }

    public function test_bau_admin_dashboard_renders_campus_facilities_and_queue(): void
    {
        $bauUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Petugas BAU Pusat',
            'login_id' => 'PGW-BAU-002',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $bauUser->assignRole('bau');

        Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $this->categoryId(),
            'code' => 'GRAHA-POLINEMA',
            'name' => 'Graha Polinema',
            'capacity' => 4000,
            'status' => 'available',
            'location' => 'Kampus Utama',
        ]);

        $response = $this->actingAs($bauUser)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Petugas BAU Pusat');
        $response->assertSee('Dashboard');
        $response->assertSee('Admin Sarpras (BAU)');
    }

    public function test_leadership_dashboard_renders_approvals_queue(): void
    {
        $leader = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Wakil Direktur Bidang Sarpras',
            'login_id' => 'PGW-WADIR-002',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $leader->assignRole('leadership');

        $response = $this->actingAs($leader)->get('/pimpinan/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Wakil Direktur Bidang Sarpras');
        $response->assertSee('Persetujuan & Otorisasi Tahap Pimpinan');
    }

    public function test_external_portal_renders_profile_and_bookings(): void
    {
        $externalUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Direktur PT Mitra Sarana',
            'email' => 'direksi@mitrasarana.id',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $externalUser->assignRole('external');

        ExternalProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $externalUser->id,
            'identity_type' => 'ktp',
            'identity_number' => '3579088899990001',
            'institution_name' => 'PT Mitra Sarana Indonesia',
        ]);

        $facility = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $this->categoryId(),
            'code' => 'AULA-KOMERSIAL',
            'name' => 'Aula Komersial Graha',
            'capacity' => 500,
            'rental_price' => 2500000,
            'allow_external' => true,
            'status' => 'available',
        ]);

        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'SEWA-MITRA-01',
            'user_id' => $externalUser->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'external',
            'event_name' => 'Pameran Karir & Industri',
            'start_at' => now()->addDays(10),
            'end_at' => now()->addDays(10)->addHours(8),
            'status' => 'awaiting_payment',
        ]);

        $response = $this->actingAs($externalUser)->get('/mitra');

        $response->assertStatus(200);
        $response->assertSee('Direktur PT Mitra Sarana');
        $response->assertSee('PT Mitra Sarana Indonesia');
        $response->assertSee('SEWA-MITRA-01');
        $response->assertSee('Pameran Karir & Industri');
        $response->assertSee('Aula Komersial Graha');
    }

    private function categoryId(): string
    {
        return FacilityCategory::firstOrCreate(['name' => 'Kategori Uji Dashboard'])->id;
    }
}
