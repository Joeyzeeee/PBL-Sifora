<?php

namespace Tests\Feature\Dashboard;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FacilityDailyRate;
use App\Models\Organization;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\OrganizationApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardRoleSeparationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Facility $graha;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('student', 'web');
        Role::findOrCreate('advisor', 'web');
        Role::findOrCreate('leadership', 'web');
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('external', 'web');

        $this->admin = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Admin BAU',
            'login_id' => 'PGW-BAU-TEST',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $this->admin->assignRole('bau');

        $category = FacilityCategory::create([
            'id' => (string) Str::uuid(),
            'name' => 'Gedung Serbaguna',
            'slug' => 'gedung-serbaguna',
        ]);

        $this->graha = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $category->id,
            'code' => config('sifora.graha_facility_code', 'GRAHA-POLINEMA'),
            'name' => 'Graha Polinema',
            'capacity' => 4000,
            'status' => 'available',
            'location' => 'Kampus Utama',
        ]);
    }

    public function test_wadir_ii_dashboard_renders_facility_queue_rates_and_stats(): void
    {
        $wadirII = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dr. Wadir II',
            'login_id' => 'PGW-WADIR-02',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $wadirII->assignRole('leadership');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $wadirII->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        FacilityDailyRate::create([
            'facility_id' => $this->graha->id,
            'daily_amount' => 15000000,
            'effective_date' => now()->addDays(5),
            'status' => 'pending',
            'proposed_by' => $this->admin->id,
            'note' => 'Usulan tarif wisuda',
        ]);

        $response = $this->actingAs($wadirII)->get('/pimpinan/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Ringkasan persetujuan fasilitas kampus.');
        $response->assertSee('Menunggu Persetujuan');
        $response->assertSee('Tarif Menunggu');
        $response->assertSee('Disetujui Bulan Ini');
        $response->assertSee('Ditolak Bulan Ini');
        $response->assertSee('Pengesahan Tarif Graha');
        $response->assertSee('15.000.000');
        $response->assertSee('Persetujuan Fasilitas');
        $response->assertDontSee('Antrean Persetujuan Organisasi');
    }

    public function test_wadir_iii_dashboard_renders_organization_queue_and_no_rates(): void
    {
        $wadirIII = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dr. Wadir III',
            'login_id' => 'PGW-WADIR-03',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $wadirIII->assignRole('leadership');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $wadirIII->id,
            'position' => 'wadir_iii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        FacilityDailyRate::create([
            'facility_id' => $this->graha->id,
            'daily_amount' => 15000000,
            'effective_date' => now()->addDays(5),
            'status' => 'pending',
            'proposed_by' => $this->admin->id,
            'note' => 'Usulan tarif rahasia',
        ]);

        $response = $this->actingAs($wadirIII)->get('/pimpinan/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Dashboard');
        $response->assertSee('Ringkasan persetujuan kegiatan kemahasiswaan.');
        $response->assertSee('Menunggu Persetujuan');
        $response->assertSee('Memerlukan Revisi');
        $response->assertSee('Antrean Persetujuan Organisasi');
        $response->assertSee('Informasi Kegiatan Kemahasiswaan');
        // Wadir III must NOT see Graha rates approval section!
        $response->assertDontSee('Pengesahan Tarif Graha');
        $response->assertDontSee('Usulan tarif rahasia');
    }

    public function test_student_with_bem_president_renders_bem_approval_panel_and_nav(): void
    {
        $president = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Presiden BEM Mahasiswa',
            'login_id' => '2341720099',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $president->assignRole('student');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $president->id,
            'position' => 'bem_president',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($president)->get('/mahasiswa/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Persetujuan BEM');
        $response->assertSee('Presiden BEM');
        $response->assertSee('menunggu keputusan');
    }

    public function test_unassigned_leadership_renders_warning_panel(): void
    {
        $unassigned = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Pimpinan Tanpa Jabatan',
            'login_id' => 'PGW-LEADER-UNASSIGNED',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $unassigned->assignRole('leadership');

        $response = $this->actingAs($unassigned)->get('/pimpinan/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Penugasan Jabatan Pimpinan Belum Ditetapkan');
        $response->assertDontSee('Pengesahan Tarif Graha');
    }

    public function test_wadir_ii_can_decide_graha_daily_rate(): void
    {
        $wadirII = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dr. Wadir II Resmi',
            'login_id' => 'PGW-WADIR-II-AUTH',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $wadirII->assignRole('leadership');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $wadirII->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $rate = FacilityDailyRate::create([
            'facility_id' => $this->graha->id,
            'daily_amount' => 12500000,
            'effective_date' => now()->addDays(3),
            'status' => 'pending',
            'proposed_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($wadirII)->post("/pimpinan/tarif-harian/{$rate->id}/keputusan", [
            'decision' => 'approved',
            'note' => 'Disahkan resmi oleh Wadir II',
        ]);

        $response->assertRedirect();
        $this->assertSame('approved', $rate->fresh()->status);
    }

    public function test_wadir_iii_cannot_decide_graha_daily_rate_forbidden(): void
    {
        $wadirIII = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dr. Wadir III Non-Tarif',
            'login_id' => 'PGW-WADIR-III-AUTH',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $wadirIII->assignRole('leadership');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $wadirIII->id,
            'position' => 'wadir_iii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $rate = FacilityDailyRate::create([
            'facility_id' => $this->graha->id,
            'daily_amount' => 12500000,
            'effective_date' => now()->addDays(3),
            'status' => 'pending',
            'proposed_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($wadirIII)->post("/pimpinan/tarif-harian/{$rate->id}/keputusan", [
            'decision' => 'approved',
        ]);

        $response->assertStatus(403);
        $this->assertSame('pending', $rate->fresh()->status);
    }

    public function test_presiden_bem_cannot_access_bau_or_leadership_routes(): void
    {
        $president = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Presiden BEM 2',
            'login_id' => '2341720098',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $president->assignRole('student');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $president->id,
            'position' => 'bem_president',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $this->actingAs($president)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($president)->get('/pimpinan/dashboard')->assertStatus(403);
    }

    public function test_advisor_only_sees_and_approves_advised_organizations(): void
    {
        $advisor = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dosen Pembina HMTI',
            'login_id' => 'PGW-DOSEN-HMTI',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $advisor->assignRole('advisor');

        $orgA = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'Himpunan Mahasiswa TI',
            'abbreviation' => 'HMTI',
            'advisor_user_id' => $advisor->id,
            'is_active' => true,
        ]);

        $orgB = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'Himpunan Mahasiswa Mesin',
            'abbreviation' => 'HMM',
            'is_active' => true,
        ]);

        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Pengaju Mesin',
            'login_id' => '2341720555',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        // Booking from non-advised organization
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-HMM-01',
            'user_id' => $student->id,
            'organization_id' => $orgB->id,
            'facility_id' => $this->graha->id,
            'applicant_type' => 'organization',
            'event_name' => 'Dies Natalis Mesin',
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(4),
            'status' => 'under_review',
        ]);

        $response = $this->actingAs($advisor)->get('/pembina/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Himpunan Mahasiswa TI');
        $response->assertDontSee('Dies Natalis Mesin');
        $response->assertDontSee('BK-HMM-01');
    }

    public function test_dual_role_leadership_separates_wadir_ii_and_wadir_iii_queues(): void
    {
        $dualLeader = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Pimpinan Dual Role',
            'login_id' => 'PGW-DUAL-LEADER',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $dualLeader->assignRole('leadership');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $dualLeader->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $dualLeader->id,
            'position' => 'wadir_iii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $rate = FacilityDailyRate::create([
            'facility_id' => $this->graha->id,
            'daily_amount' => 17500000,
            'effective_date' => now()->addDays(5),
            'status' => 'pending',
            'proposed_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($dualLeader)->get('/pimpinan/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Kewenangan Wakil Direktur II');
        $response->assertSee('Kewenangan Wakil Direktur III');
        $response->assertSee('Antrean Wadir II');
        $response->assertSee('Antrean Wadir III');
        $response->assertSee('Pengesahan Tarif Graha');
        $response->assertSee('17.500.000');
        $this->post(route('leadership.graha.rates.decide', $rate), ['decision' => 'approved'])
            ->assertRedirect();
        $this->assertSame('approved', $rate->fresh()->status);
    }

    public function test_presiden_bem_can_approve_at_bem_stage(): void
    {
        $president = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Presiden BEM Aktif',
            'login_id' => '2341720097',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $president->assignRole('student');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $president->id,
            'position' => 'bem_president',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $org = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'UKM Olahraga',
            'abbreviation' => 'UKMO',
            'is_active' => true,
        ]);

        $applicant = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Pengaju UKM',
            'login_id' => '2341720096',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $applicant->assignRole('student');

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-BEM-TEST-01',
            'user_id' => $applicant->id,
            'organization_id' => $org->id,
            'facility_id' => $this->graha->id,
            'applicant_type' => 'organization',
            'event_name' => 'Turnamen Olahraga Mahasiswa',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addHours(4),
            'status' => 'under_review',
            'document_version' => 1,
            'organization_snapshot' => ['applicant_chair_at_submission' => false,
                'applicant_bem_president_at_submission' => false],
        ]);

        $workflow = app(OrganizationApprovalService::class);
        $workflow->initialize($booking);

        $bemApproval = $booking->approvals()->where('role_name', OrganizationApprovalService::BEM)->first();
        // Set previous steps as approved
        $booking->approvals()->where('step_order', '<', $bemApproval->step_order)->update(['status' => 'approved', 'decided_at' => now()]);
        $bemApproval->update(['status' => 'pending', 'assigned_at' => now()]);

        $response = $this->actingAs($president)->postJson(route('approval.process', $bemApproval), [
            'status' => 'approved',
            'notes' => 'Disetujui oleh Presiden BEM',
        ]);

        $response->assertOk();
        $this->assertSame('approved', $bemApproval->fresh()->status);
    }

    public function test_wadir_iii_cannot_approve_external_facility_booking(): void
    {
        $wadirIII = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dr. Wadir III Only',
            'login_id' => 'PGW-WADIR-III-ONLY',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $wadirIII->assignRole('leadership');

        OrganizationPosition::create([
            'organization_id' => null,
            'user_id' => $wadirIII->id,
            'position' => 'wadir_iii',
            'starts_on' => now()->subDays(10),
            'ends_on' => now()->addYear(),
            'recorded_by' => $this->admin->id,
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-EXT-TEST-01',
            'facility_id' => $this->graha->id,
            'applicant_type' => 'external',
            'event_name' => 'Pameran Perusahaan',
            'start_at' => now()->addWeeks(3),
            'end_at' => now()->addWeeks(3)->addHours(6),
            'status' => 'under_review',
        ]);

        $externalLeadershipApproval = BookingApproval::create([
            'booking_id' => $booking->id,
            'step_order' => 2,
            'role_name' => 'leadership',
            'step_name' => 'Persetujuan Pimpinan (Wadir II)',
            'status' => 'pending',
            'assigned_at' => now(),
        ]);

        $response = $this->actingAs($wadirIII)->postJson(route('approval.process', $externalLeadershipApproval), [
            'status' => 'approved',
            'notes' => 'Mencoba approve dari wadir 3',
        ]);

        $response->assertStatus(403);
    }
}
