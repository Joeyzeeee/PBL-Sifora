<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FacilityAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('student', 'web');
    }

    public function test_bau_can_view_facility_and_booking_queue(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create([
            'account_status' => 'active',
        ]);
        $admin->assignRole('bau');

        // Perbaikan: Gunakan insert() biasa dengan UUID string eksplisit
        $categoryId = (string) Str::uuid();
        DB::table('facility_categories')->insert([
            'id' => $categoryId,
            'name' => 'Olahraga',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $facility = Facility::query()->create([
            'facility_category_id' => $categoryId,
            'name' => 'Lapangan Utama',
            'code' => 'LP01',
            'capacity' => 100,
            'status' => 'active',
        ]);

        // Menambahkan start_at dan end_at untuk memenuhi not-null constraint
        $bookingId = Str::uuid()->toString();
        DB::table('bookings')->insert([
            'id' => $bookingId,
            'booking_code' => 'BK-' . strtoupper(Str::random(6)),
            'user_id' => $admin->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Turnamen Olahraga Kampus',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHours(2),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.pengajuan'));
        
        $response->assertStatus(200)
            ->assertSee('Semua Pengajuan')
            ->assertSee('Turnamen Olahraga Kampus')
            ->assertSee($facility->name);

        $this->actingAs($admin)
            ->get(route('admin.pengajuan.show', $bookingId))
            ->assertOk()
            ->assertSee('Ringkasan Pengajuan')
            ->assertSee('Berkas')
            ->assertSee('Riwayat Approval')
            ->assertSee('Turnamen Olahraga Kampus');
    }

    public function test_unauthorized_admin_without_permission_is_rejected(): void
    {
        /** @var User $regularUser */
        $regularUser = User::factory()->create([
            'account_status' => 'active',
        ]);
        $regularUser->assignRole('student');

        $response = $this->actingAs($regularUser)->get('/admin/pengajuan');

        $response->assertForbidden();
    }

    public function test_all_bau_pages_use_the_same_grouped_navigation(): void
    {
        /** @var User $admin */
        $admin = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $admin->assignRole('bau');

        foreach ([
            'admin.dashboard',
            'admin.pengajuan',
            'admin.pengajuan.verification',
            'admin.disposisi',
            'admin.approval',
            'admin.fasilitas',
            'admin.maintenance',
            'admin.maintenance.calendar',
            'admin.maintenance.staff',
            'admin.maintenance.shifts',
            'admin.maintenance.tasks',
            'admin.maintenance.reports',
            'admin.laporan',
        ] as $routeName) {
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('>Dashboard</span>', false)
                ->assertSee('Daftar Peminjaman')
                ->assertSee('Semua Pengajuan')
                ->assertSee('Persetujuan')
                ->assertSee('Kalender Fasilitas')
                ->assertSee('Daftar Fasilitas')
                ->assertSee('aria-current="page"', false);
        }
        $this->actingAs($admin)->get(route('admin.pengajuan', ['invoice' => 1]))
            ->assertOk()->assertSee('Invoice &amp; Pembayaran', false);
        $this->actingAs($admin)->get(route('admin.graha.rates.index'))
            ->assertRedirect(route('admin.fasilitas'));
    }
}
