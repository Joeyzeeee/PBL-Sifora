<?php

namespace Tests\Feature\Maintenance;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\FacilityCategory;
use App\Models\MaintenanceFinding;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceStaff;
use App\Models\MaintenanceTask;
use App\Models\MaintenanceTaskAssignment;
use App\Models\User;
use App\Services\Maintenance\MaintenanceVerificationService;
use Database\Seeders\MaintenanceDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MaintenanceDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private User $bau;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('student', 'web');
        $this->bau = User::factory()->create(['account_status' => 'active']);
        $this->bau->assignRole('bau');
        User::factory()->create(['account_status' => 'active'])->assignRole('student');

        $category = FacilityCategory::create(['name' => 'Fasilitas uji maintenance']);
        foreach (['DEMO-FAC-01', 'DEMO-FAC-02'] as $code) {
            Facility::create([
                'facility_category_id' => $category->id, 'code' => $code,
                'name' => $code, 'capacity' => 100, 'status' => Facility::STATUS_ACTIVE,
            ]);
        }
    }

    public function test_demo_seeder_rotates_staff_links_bookings_and_reports_and_is_idempotent(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('MaintenanceDemoSeeder sengaja hanya tersedia pada SQLite testing.');
        }

        $usersBefore = User::count();
        $facilitiesBefore = Facility::count();

        $this->seed(MaintenanceDemoSeeder::class);
        $this->seed(MaintenanceDemoSeeder::class);

        $staff = MaintenanceStaff::where('staff_code', 'like', 'DEMO-MNT-%')->get();
        $this->assertCount(5, $staff);
        $this->assertSame($usersBefore, User::count());
        $this->assertSame($facilitiesBefore, Facility::count());

        $month = now(config('app.timezone', 'Asia/Jakarta'))->startOfMonth();
        $shifts = MaintenanceShift::whereIn('maintenance_staff_id', $staff->modelKeys())->get();
        $this->assertCount(5 * $month->daysInMonth, $shifts);
        foreach ($staff as $person) {
            $this->assertSame(2, $shifts->where('maintenance_staff_id', $person->id)
                ->pluck('facility_id')->unique()->count());
            $this->assertSame($month->daysInMonth, $shifts->where('maintenance_staff_id', $person->id)
                ->pluck('shift_date')->unique()->count());
        }

        $tasks = MaintenanceTask::where('task_code', 'like', 'MNTDEMO-%')->get();
        $this->assertCount(4, $tasks);
        $this->assertSame(4, Booking::where('booking_code', 'like', 'DEMO-MNT-%')->count());
        $this->assertSame(4, BookingSession::whereIn('booking_id', $tasks->pluck('booking_id'))->count());
        $this->assertSame(4, MaintenanceTaskAssignment::whereIn('maintenance_task_id', $tasks->modelKeys())->count());
        $this->assertSame(4, MaintenanceReport::whereIn('maintenance_task_id', $tasks->modelKeys())->count());
        $this->assertSame(2, MaintenanceFinding::whereIn('maintenance_task_id', $tasks->modelKeys())->count());
        $this->assertSame(1, FacilityBlock::whereIn('maintenance_task_id', $tasks->modelKeys())
            ->where('block_type', 'repair')->where('is_active', true)->count());

        foreach ($tasks as $task) {
            $this->assertSame($task->booking->facility_id, $task->facility_id);
            $this->assertSame($task->booking_id, $task->session->booking_id);
            $assignment = $task->assignments->sole();
            $this->assertSame($task->facility_id, $assignment->shift->facility_id);
            $this->assertSame($assignment->maintenance_staff_id, $assignment->shift->maintenance_staff_id);
            $this->assertNull($assignment->access_token_hash);
            $this->assertNull($assignment->token_expires_at);
        }

        $this->assertSame(1, $tasks->where('status', 'repair_required')->count());
        $this->assertSame(1, $tasks->where('status', 'pending_verification')->count());
        $this->assertSame(1, MaintenanceReport::where('inspection_result', 'no_issue')
            ->where('review_status', 'pending_verification')->count());
        $this->assertSame(1, MaintenanceReport::where('inspection_result', 'minor_finding')
            ->where('review_status', 'verified')->count());
        $this->assertSame(1, MaintenanceReport::where('inspection_result', 'needs_repair')
            ->where('review_status', 'repair_required')->count());

        $pending = $tasks->firstWhere('status', 'pending_verification');
        $this->travelTo($pending->scheduled_end_at->copy()->addMinute());
        $verified = app(MaintenanceVerificationService::class)
            ->verifyAndMarkReady($pending, $this->bau, 'Laporan demo diverifikasi.');
        $this->assertSame('completed', $verified->status);
        $this->assertSame('verified', $pending->reports()->firstOrFail()->fresh()->review_status);
        $this->assertSame($this->bau->id, $verified->verified_by);
    }

    public function test_demo_seeder_stops_when_rotation_facilities_are_insufficient(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Fixture rotasi MaintenanceDemoSeeder hanya berlaku pada SQLite testing.');
        }

        Facility::where('code', 'DEMO-FAC-02')->delete();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('minimal dua fasilitas aktif existing');
        $this->seed(MaintenanceDemoSeeder::class);
    }

    public function test_demo_seeder_rejects_non_local_environment_before_writing(): void
    {
        $original = app()->environment();
        app()->instance('env', 'production');

        try {
            (new MaintenanceDemoSeeder)->run();
            $this->fail('Seeder harus menolak environment production.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('SQLite :memory:', $exception->getMessage());
            $this->assertSame(0, MaintenanceStaff::count());
        } finally {
            app()->instance('env', $original);
        }
    }
}
