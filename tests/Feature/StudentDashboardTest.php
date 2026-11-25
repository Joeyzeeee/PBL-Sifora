<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Feature\Auth\AuthTestCase;

class StudentDashboardTest extends AuthTestCase
{
    public function test_regular_student_without_organization_sees_clean_dashboard_and_empty_state(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Budi Santoso',
            'login_id' => '2341720055',
            'password' => Hash::make('secret123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $response = $this->actingAs($student)->get(route('mahasiswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Ringkasan pengajuan dan aktivitas Anda.');
        $response->assertSee('Buat Pengajuan');
        $response->assertSee('Pengajuan Aktif');
        $response->assertSee('Menunggu Persetujuan');
        $response->assertSee('Izin Terbit');
        $response->assertSee('Perlu Revisi');

        // Clean empty state for organizations
        $response->assertSee('Belum terdaftar dalam kepengurusan Ormawa/UKM.');
        $response->assertDontSee('Ketua / Penanggung Jawab Ormawa');

        // Sidebar active state check
        $response->assertSee('is-active');
        $response->assertSee('sf-student-nav-link');
    }

    public function test_student_leader_sees_organization_badge_and_mandate_access(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Siti Nurhaliza',
            'login_id' => '2341720088',
            'password' => Hash::make('secret123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $org = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'Badan Eksekutif Mahasiswa',
            'abbreviation' => 'BEM',
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'id' => (string) Str::uuid(),
            'organization_id' => $org->id,
            'user_id' => $student->id,
            'position' => 'ketua',
            'is_active' => true,
        ]);

        $response = $this->actingAs($student)->get(route('mahasiswa.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Badan Eksekutif Mahasiswa');
        $response->assertSee('Ketua / Penanggung Jawab Ormawa');
        $response->assertSee('Draf Mandat Organisasi');
    }

    public function test_dashboard_metrics_and_recent_bookings_limit_to_5(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dewi Lestari',
            'login_id' => '2341720099',
            'password' => Hash::make('secret123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $facility = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => FacilityCategory::firstOrCreate(['name' => 'Kategori Uji Dashboard Mahasiswa'])->id,
            'code' => 'AUDIT-01',
            'name' => 'Auditorium Utama',
            'capacity' => 500,
            'status' => 'available',
        ]);

        // Create 6 bookings with different statuses and created_at
        $statuses = [
            'submitted',
            'under_review',
            'approved',
            'revision_required',
            'completed',
            'draft',
        ];

        foreach ($statuses as $index => $status) {
            $b = new Booking([
                'id' => (string) Str::uuid(),
                'booking_code' => 'BK-TEST-' . ($index + 1),
                'user_id' => $student->id,
                'facility_id' => $facility->id,
                'applicant_type' => 'student',
                'event_name' => 'Acara Ke-' . ($index + 1),
                'start_at' => now()->addDays($index + 1),
                'end_at' => now()->addDays($index + 1)->addHours(2),
                'status' => $status,
            ]);
            $b->timestamps = false;
            $b->created_at = now()->subDays(10 - $index);
            $b->updated_at = now()->subDays(10 - $index);
            $b->save();
        }

        $response = $this->actingAs($student)->get(route('mahasiswa.dashboard'));

        $response->assertStatus(200);

        // Check recent bookings: latest 5 (BK-TEST-2 through 6) should be present, BK-TEST-1 should not
        $response->assertSee('BK-TEST-6');
        $response->assertSee('BK-TEST-5');
        $response->assertSee('BK-TEST-4');
        $response->assertSee('BK-TEST-3');
        $response->assertSee('BK-TEST-2');
        $response->assertDontSee('BK-TEST-1');
    }
}
