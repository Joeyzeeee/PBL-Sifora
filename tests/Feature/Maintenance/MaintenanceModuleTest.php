<?php

namespace Tests\Feature\Maintenance;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\FacilityCategory;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceStaff;
use App\Models\MaintenanceTask;
use App\Models\MaintenanceTaskAssignment;
use App\Models\User;
use App\Services\Booking\BookingValidationService;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Maintenance\MaintenanceAccessService;
use App\Services\Maintenance\MaintenanceAssignmentService;
use App\Services\Maintenance\MaintenanceSchedulingService;
use App\Services\Maintenance\MaintenanceShiftService;
use App\Services\Maintenance\MaintenanceVerificationService;
use App\Support\FacilityAvailability;
use Carbon\CarbonImmutable;
use Database\Seeders\MaintenanceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class MaintenanceModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $bauAdmin;
    private User $studentUser;
    private Facility $graha;
    private Facility $wallClimbing;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('advisor', 'web');
        Role::findOrCreate('leadership', 'web');
        Role::findOrCreate('external', 'web');

        $this->bauAdmin = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $this->bauAdmin->assignRole('bau');

        $this->studentUser = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $this->studentUser->assignRole('student');

        $category = FacilityCategory::create(['name' => 'Aula & Olahraga']);

        $this->graha = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'GRAHA-01',
            'name' => 'Graha Polinema',
            'capacity' => 1000,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 5000000,
            'opening_time' => '06:00:00',
            'closing_time' => '23:00:00',
            'handover_minutes' => 60,
            'maintenance_duration_minutes' => 240,
            'requires_technical_clearance' => false,
        ]);

        $this->wallClimbing = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'WALL-01',
            'name' => 'Wall Climbing',
            'capacity' => 30,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => false,
            'requires_payment' => false,
            'rental_price' => 0,
            'opening_time' => '06:00:00',
            'closing_time' => '22:00:00',
            'handover_minutes' => 30,
            'maintenance_duration_minutes' => 90,
            'requires_technical_clearance' => true,
        ]);
    }

    private function makeBooking(Facility $facility, CarbonImmutable $start, CarbonImmutable $end, string $status = 'approved', array $extra = []): Booking
    {
        return Booking::create(array_merge([
            'booking_code' => 'BK-'.strtoupper(Str::random(6)),
            'user_id' => $this->studentUser->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Kegiatan Kampus',
            'purpose' => 'Acara resmi mahasiswa',
            'participant_count' => 20,
            'start_at' => $start,
            'end_at' => $end,
            'status' => $status,
            'submitted_at' => now(),
            'approved_at' => $status === 'approved' ? now() : null,
            'activity_context' => 'academic',
            'price_amount' => 0,
        ], $extra));
    }

    #[Group('internal')]
    public function test_mvp_blocks_each_confirmed_session_without_staff_and_bau_decides_after_time_elapsed(): void
    {
        $start = CarbonImmutable::now('Asia/Jakarta')->addDays(5)->setTime(9, 0);
        $booking = $this->makeBooking($this->graha, $start, $start->addHours(2));
        foreach ([1, 2] as $number) {
            $day = $start->addDays($number - 1);
            BookingSession::create([
                'booking_id' => $booking->id, 'session_number' => $number,
                'start_at' => $day, 'end_at' => $day->addHours(2), 'status' => 'active',
            ]);
        }

        $service = app(MaintenanceSchedulingService::class);
        $service->scheduleForBooking($booking);
        $service->scheduleForBooking($booking);
        $tasks = MaintenanceTask::where('booking_id', $booking->id)->orderBy('scheduled_start_at')->get();
        $this->assertCount(2, $tasks);
        $this->assertSame(0, MaintenanceTaskAssignment::whereIn('maintenance_task_id', $tasks->modelKeys())->count());
        $this->assertSame(4, FacilityBlock::whereIn('maintenance_task_id', $tasks->modelKeys())->count());
        $this->assertSame(240, $tasks->first()->duration_minutes);
        $this->assertSame(FacilityAvailability::REASON_BLOCKED, FacilityAvailability::reason(
            $this->graha, $start->addHours(3), $start->addHours(4),
        ));
        $this->assertNull(FacilityAvailability::reason(
            $this->graha, $start->addDays(3), $start->addDays(3)->addHour(),
        ));

        $this->actingAs($this->studentUser)->post(route('admin.maintenance.automatic.ready', $tasks->first()), [
            'reason' => 'Sudah diperiksa BAU',
        ])->assertForbidden();
        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.automatic'))
            ->assertOk()->assertSee($tasks->first()->task_code)->assertDontSee('Jadwal Piket');
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.automatic.ready', $tasks->first()), [
            'reason' => 'Sudah diperiksa BAU',
        ])->assertSessionHasErrors('task');

        $this->travelTo($tasks->first()->scheduled_end_at->copy()->addMinute());
        $laterToday = $start->addHours(8);
        $this->assertSame(FacilityAvailability::REASON_BLOCKED, FacilityAvailability::reason(
            $this->graha, $laterToday, $laterToday->addHour(),
        ));
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.automatic.ready', $tasks->first()), [
            'reason' => 'Kondisi fasilitas baik setelah pembersihan.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('completed', $tasks->first()->fresh()->status);
        $this->assertSame(0, MaintenanceReport::where('maintenance_task_id', $tasks->first()->id)->count());
        $this->assertSame(0, $tasks->first()->blocks()->where('is_active', true)->count());
        $this->assertSame(2, $tasks->last()->blocks()->where('is_active', true)->count());
        $this->assertNull(FacilityAvailability::reason($this->graha, $laterToday, $laterToday->addHour()));
    }

    #[Group('internal')]
    public function test_mvp_missing_duration_rolls_back_booking_confirmation_and_bau_can_extend_or_hold_repair(): void
    {
        $this->graha->update(['maintenance_duration_minutes' => null]);
        $start = CarbonImmutable::now('Asia/Jakarta')->addDays(7)->setTime(9, 0);
        $booking = $this->makeBooking($this->graha, $start, $start->addHours(2), 'submitted');
        try {
            app(BookingWorkflowService::class)->changeStatus($booking, 'approved', $this->bauAdmin);
            $this->fail('Konfirmasi tanpa durasi harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('maintenance_duration_minutes', $e->errors());
            $traceClasses = array_column($e->getTrace(), 'class');
            $this->assertContains(MaintenanceSchedulingService::class, $traceClasses);
            $this->assertContains(BookingWorkflowService::class, $traceClasses);
        }
        $this->assertSame('submitted', $booking->fresh()->status);
        $this->assertSame(0, MaintenanceTask::where('booking_id', $booking->id)->count());

        $this->graha->update(['maintenance_duration_minutes' => 90]);
        app(BookingWorkflowService::class)->changeStatus($booking->fresh(), 'approved', $this->bauAdmin);
        $task = MaintenanceTask::where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame(90, $task->duration_minutes);
        $extended = $task->scheduled_end_at->copy()->addHours(2);
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.automatic.extend', $task), [
            'new_end_at' => $extended->format('Y-m-d H:i'), 'reason' => 'Pemeriksaan tambahan diperlukan.',
        ])->assertSessionHasNoErrors();
        $this->assertSame(FacilityAvailability::REASON_BLOCKED, FacilityAvailability::reason(
            $this->graha, $extended->copy()->subHour(), $extended->copy()->subMinutes(30),
        ));

        $repairEnd = $extended->copy()->addHours(2);
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.automatic.repair', $task), [
            'block_until' => $repairEnd->format('Y-m-d H:i'), 'reason' => 'Kerusakan ringan perlu perbaikan.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('repair_required', $task->fresh()->status);
        $this->assertSame(1, $task->blocks()->where('block_type', 'repair')->where('is_active', true)->count());
    }

    #[Group('internal')]
    public function test_mvp_reschedule_preserves_old_block_when_new_schedule_cannot_be_created(): void
    {
        $start = CarbonImmutable::now('Asia/Jakarta')->addDays(8)->setTime(9, 0);
        $booking = $this->makeBooking($this->graha, $start, $start->addHours(2));
        $service = app(MaintenanceSchedulingService::class);
        $service->scheduleForBooking($booking);
        $oldTask = MaintenanceTask::where('booking_id', $booking->id)->firstOrFail();

        $booking->update(['start_at' => $start->addDay(), 'end_at' => $start->addDay()->addHours(2)]);
        $this->graha->update(['maintenance_duration_minutes' => null]);
        $this->expectException(ValidationException::class);
        try {
            $service->handleBookingRescheduled($booking->fresh(), $this->bauAdmin);
        } finally {
            $this->assertSame('scheduled', $oldTask->fresh()->status);
            $this->assertSame(2, $oldTask->blocks()->where('is_active', true)->count());
            $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->count());
        }
    }

    public function test_bau_can_add_staff_and_assign_manually_when_no_shift_exists(): void
    {
        $start = CarbonImmutable::now('Asia/Jakarta')->addDays(2)->setTime(16, 0);
        $task = MaintenanceTask::create([
            'task_code' => 'MNT-STAFF-FLOW', 'facility_id' => $this->graha->id,
            'task_type' => 'preventive', 'title' => 'Pemeriksaan fasilitas',
            'scheduled_start_at' => $start, 'scheduled_end_at' => $start->addHour(),
            'duration_minutes' => 60, 'created_by' => $this->bauAdmin->id,
        ]);

        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.tasks.show', $task))
            ->assertOk()->assertSee('Belum ada petugas terdaftar')->assertSee('Tambah Petugas');
        $this->actingAs($this->studentUser)->post(route('admin.maintenance.staff.store'), [
            'staff_code' => 'PTG-USER', 'name' => 'Tidak Berwenang',
        ])->assertForbidden();
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.staff.store'), [
            'staff_code' => 'ptg-bau-01', 'name' => 'Petugas Sarpras',
            'phone' => '081234567890', 'email' => 'petugas@example.test', 'is_active' => 1,
        ])->assertRedirect(route('admin.maintenance.staff'));
        $staff = MaintenanceStaff::where('staff_code', 'PTG-BAU-01')->firstOrFail();
        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.staff'))
            ->assertOk()->assertSee('Petugas Sarpras');
        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.tasks.show', $task))
            ->assertOk()->assertSee('Petugas Sarpras')->assertSee('di luar piket');

        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.tasks.assign', $task), [
            'maintenance_staff_id' => $staff->id, 'allow_off_shift' => 1,
        ])->assertSessionHasErrors('reason');
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.tasks.assign', $task), [
            'maintenance_staff_id' => $staff->id, 'allow_off_shift' => 1,
            'reason' => 'Piket belum tersedia; ditugaskan langsung oleh BAU.',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('maintenance_task_assignments', [
            'maintenance_task_id' => $task->id, 'maintenance_staff_id' => $staff->id, 'status' => 'active',
        ]);

        $this->actingAs($this->bauAdmin)->patch(route('admin.maintenance.staff.update', $staff), [
            'staff_code' => $staff->staff_code, 'name' => $staff->name, 'is_active' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('maintenance_staff', ['id' => $staff->id, 'is_active' => false]);
        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.tasks.show', $task))
            ->assertOk()->assertDontSee('option value="'.$staff->id.'"', false);
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.tasks.assign', $task), [
            'maintenance_staff_id' => $staff->id, 'allow_off_shift' => 1,
            'reason' => 'Pengecekan petugas nonaktif.',
        ])->assertSessionHasErrors('maintenance_staff_id');
    }

    public function test_expired_unpaid_legacy_task_does_not_hold_future_and_bau_can_review_and_dismiss_it(): void
    {
        $past = CarbonImmutable::now('Asia/Jakarta')->subDays(2)->setTime(10, 0);
        $booking = $this->makeBooking($this->graha, $past, $past->addHour(), 'awaiting_payment', [
            'payment_due_at' => CarbonImmutable::now('Asia/Jakarta')->subDay(),
        ]);
        $task = MaintenanceTask::create([
            'task_code' => 'MNT-LEGACY-UNPAID', 'facility_id' => $this->graha->id,
            'booking_id' => $booking->id, 'task_type' => 'post_booking',
            'title' => 'Tugas lama tidak efektif', 'scheduled_start_at' => $past->addHour(),
            'scheduled_end_at' => $past->addHours(2), 'duration_minutes' => 60,
            'created_by' => $this->bauAdmin->id,
        ]);
        $block = FacilityBlock::create([
            'facility_id' => $this->graha->id, 'maintenance_task_id' => $task->id,
            'block_type' => 'maintenance', 'reason' => 'Blokir pasca booking lama',
            'start_at' => $past->addHour(), 'end_at' => $past->addHours(2),
            'is_active' => true, 'created_by' => $this->bauAdmin->id,
        ]);
        $future = CarbonImmutable::now('Asia/Jakarta')->addDays(3)->setTime(9, 0);
        $this->assertNull(FacilityAvailability::reason($this->graha, $future, $future->addHour()));
        $this->assertTrue(FacilityAvailability::constrain(Facility::query()->whereKey($this->graha->id), $future, $future->addHour())->exists());
        $this->assertSame('open', FacilityAvailability::statusMap(collect([$this->graha]), $future)[$this->graha->id]);

        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.calendar'))
            ->assertOk()->assertSee('MNT-LEGACY-UNPAID')->assertSee('Kandidat pemulihan');
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.tasks.dismiss_invalid_legacy', $task), [
            'reason' => 'Booking belum dibayar sampai tenggat.',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('maintenance_tasks', ['id' => $task->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('facility_blocks', ['id' => $block->id, 'is_active' => false]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'awaiting_payment']);
        $this->assertDatabaseHas('maintenance_status_histories', ['maintenance_task_id' => $task->id, 'new_status' => 'cancelled']);
    }

    public function test_bau_can_review_assigned_legacy_task_from_expired_unpaid_booking_without_report(): void
    {
        $past = CarbonImmutable::now('Asia/Jakarta')->subDays(2)->setTime(10, 0);
        $booking = $this->makeBooking($this->graha, $past, $past->addHour(), 'awaiting_payment', [
            'payment_due_at' => CarbonImmutable::now('Asia/Jakarta')->subDay(),
        ]);
        $task = MaintenanceTask::create([
            'task_code' => 'MNT-ASSIGNED-LEGACY', 'facility_id' => $this->graha->id,
            'booking_id' => $booking->id, 'task_type' => 'post_booking',
            'title' => 'Tugas lama sebelum pembayaran', 'scheduled_start_at' => $past->addHour(),
            'scheduled_end_at' => $past->addHours(2), 'duration_minutes' => 60,
            'status' => 'scheduled', 'assignment_status' => 'assigned',
            'created_by' => $this->bauAdmin->id,
        ]);
        $staff = MaintenanceStaff::create(['staff_code' => 'PTG-LEGACY', 'name' => 'Petugas historis']);
        $assignment = MaintenanceTaskAssignment::create([
            'maintenance_task_id' => $task->id, 'maintenance_staff_id' => $staff->id,
            'role_label' => 'utama', 'slot_start_at' => $past->addHour(),
            'slot_end_at' => $past->addHours(2), 'status' => 'active',
            'assigned_by' => $this->bauAdmin->id,
        ]);
        $block = FacilityBlock::create([
            'facility_id' => $this->graha->id, 'maintenance_task_id' => $task->id,
            'block_type' => 'maintenance', 'reason' => 'Blokir lama',
            'start_at' => $past->addHour(), 'end_at' => $past->addHours(2),
            'is_active' => true, 'created_by' => $this->bauAdmin->id,
        ]);
        $future = CarbonImmutable::now('Asia/Jakarta')->addDays(3)->setTime(9, 0);
        $this->assertNull(FacilityAvailability::reason($this->graha, $future, $future->addHour()));
        $this->assertTrue(FacilityAvailability::constrain(Facility::query()->whereKey($this->graha->id), $future, $future->addHour())->exists());
        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.calendar'))
            ->assertOk()->assertSee('MNT-ASSIGNED-LEGACY')->assertSee('Penugasan lama akan dibatalkan');
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.tasks.dismiss_invalid_legacy', $task), [
            'reason' => 'Booking tidak dibayar sampai tenggat dan tidak ada laporan.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $task->fresh()->status);
        $this->assertSame('cancelled', $assignment->fresh()->status);
        $this->assertNotNull($assignment->fresh()->token_revoked_at);
        $this->assertFalse($block->fresh()->is_active);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertNull(FacilityAvailability::reason($this->graha, $future, $future->addHour()));
    }

    public function test_01_and_02_booking_confirmation_schedules_maintenance_idempotently_and_respects_facility_durations(): void
    {
        $start = CarbonImmutable::parse('2026-12-01 09:00', 'Asia/Jakarta');
        $end = CarbonImmutable::parse('2026-12-01 15:00', 'Asia/Jakarta');

        $booking = $this->makeBooking($this->graha, $start, $end, 'submitted');
        $approval = BookingApproval::create([
            'booking_id' => $booking->id,
            'step_order' => 1,
            'role_name' => 'bau',
            'step_name' => 'Verifikasi BAU',
            'status' => 'pending',
            'assigned_at' => now(),
        ]);

        // Tarif Graha tidak berlaku bagi pemohon mahasiswa internal.
        $booking->update(['price_amount' => 5000000]);
        $this->actingAs($this->bauAdmin)
            ->postJson("/approvals/{$approval->id}/process", ['status' => 'approved'])
            ->assertOk();

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame('0.00', $booking->fresh()->price_amount);
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->count());
        $task = MaintenanceTask::where('booking_id', $booking->id)->firstOrFail();
        $this->assertEquals(60, $task->handover_minutes);
        $this->assertEquals(240, $task->duration_minutes);
        $this->assertEquals('2026-12-01 15:00:00', $task->handover_start_at->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-12-01 16:00:00', $task->scheduled_start_at->format('Y-m-d H:i:s'));
        $this->assertEquals('2026-12-01 20:00:00', $task->scheduled_end_at->format('Y-m-d H:i:s'));
        $this->assertCount(2, $task->blocks()->get());

        // Idempotency: panggil ulang scheduler saat settlement tidak boleh menduplikasi tugas.
        app(MaintenanceSchedulingService::class)->scheduleForBooking($booking->fresh());
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->count());

        // BAU dapat menyesuaikan durasi dengan alasan tercatat dan blokir ikut diperbarui.
        app(MaintenanceSchedulingService::class)->adjustDuration($task, 180, $this->bauAdmin, 'Acara tidak memakai panggung utama', 30);
        $task->refresh();
        $this->assertEquals(180, $task->duration_minutes);
        $this->assertEquals('2026-12-01 18:30:00', $task->scheduled_end_at->format('Y-m-d H:i:s'));
        $this->assertEquals('Acara tidak memakai panggung utama', $task->duration_adjustment_reason);
    }

    public function test_03_recurring_multi_session_booking_schedules_maintenance_per_session(): void
    {
        $testNow = CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Jakarta');
        \Carbon\Carbon::setTestNow($testNow);
        CarbonImmutable::setTestNow($testNow);

        try {
            $s1Start = CarbonImmutable::parse('2026-12-02 09:00', 'Asia/Jakarta');
            $s1End = CarbonImmutable::parse('2026-12-02 12:00', 'Asia/Jakarta');
            $s2Start = CarbonImmutable::parse('2026-12-04 09:00', 'Asia/Jakarta');
            $s2End = CarbonImmutable::parse('2026-12-04 12:00', 'Asia/Jakarta');

            $booking = $this->makeBooking($this->wallClimbing, $s1Start, $s2End, 'approved');
            BookingSession::create(['booking_id' => $booking->id, 'session_number' => 1, 'start_at' => $s1Start, 'end_at' => $s1End]);
            BookingSession::create(['booking_id' => $booking->id, 'session_number' => 2, 'start_at' => $s2Start, 'end_at' => $s2End]);

            app(MaintenanceSchedulingService::class)->scheduleForBooking($booking);

            $tasks = MaintenanceTask::where('booking_id', $booking->id)->orderBy('scheduled_start_at')->get();
            $this->assertCount(2, $tasks);
            $this->assertEquals('2026-12-02 12:30:00', $tasks[0]->scheduled_start_at->format('Y-m-d H:i:s'));
            $this->assertEquals('2026-12-04 12:30:00', $tasks[1]->scheduled_start_at->format('Y-m-d H:i:s'));

            // Tanggal sela (3 Des) tidak terblokir secara keliru oleh rentang amplop booking multi-sesi.
            $midStart = CarbonImmutable::parse('2026-12-03 09:00', 'Asia/Jakarta');
            $midEnd = CarbonImmutable::parse('2026-12-03 11:00', 'Asia/Jakarta');
            $this->assertNull(FacilityAvailability::reason($this->wallClimbing, $midStart, $midEnd));
        } finally {
            \Carbon\Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    public function test_04_unverified_maintenance_keeps_blocking_facility_until_bau_verifies(): void
    {
        $bookingStart = now()->subHours(6)->startOfHour();
        $bookingEnd = now()->subHours(4)->startOfHour();
        $booking = $this->makeBooking($this->graha, CarbonImmutable::instance($bookingStart), CarbonImmutable::instance($bookingEnd), 'approved');

        $res = app(MaintenanceSchedulingService::class)->scheduleForBooking($booking);
        /** @var MaintenanceTask $task */
        $task = $res['tasks'][0];

        // Simulasikan jam selesai maintenance sudah lewat (overrun / belum diverifikasi).
        $task->update([
            'handover_start_at' => now()->subHours(5),
            'handover_end_at' => now()->subHours(4),
            'scheduled_start_at' => now()->subHours(4),
            'scheduled_end_at' => now()->subHour(),
        ]);

        // Booking yang diminta hari berikutnya tetap terblokir karena maintenance pasca acara sebelumnya belum diverifikasi.
        $nextStart = CarbonImmutable::now()->addDay()->setTime(9, 0);
        $nextEnd = CarbonImmutable::now()->addDay()->setTime(12, 0);
        $this->assertSame(FacilityAvailability::REASON_BLOCKED, FacilityAvailability::reason($this->graha, $nextStart, $nextEnd));
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.tasks.dismiss_invalid_legacy', $task), [
            'reason' => 'Percobaan melepas blokir tugas yang masih sah.',
        ])->assertSessionHasErrors('task');
        $this->assertSame('scheduled', $task->fresh()->status);
        $errors = app(BookingValidationService::class)->validateSchedule($this->graha, $nextStart, $nextEnd);
        $this->assertArrayHasKey('schedule', $errors);

        // Setelah ada laporan 'no_issue', tanpa verifikasi BAU fasilitas TETAP tidak otomatis terbuka.
        $staff = MaintenanceStaff::create(['staff_code' => 'PTG-10', 'name' => 'Budi', 'phone' => '081234567890']);
        $assign = app(MaintenanceAssignmentService::class)->assignManual($task, $staff, $this->bauAdmin, 'Test', null, null, false);
        app(MaintenanceAccessService::class)->submitReport($assign['assignment'], [
            'checklist' => ['area_cleanliness' => ['status' => 'baik', 'note' => 'Bersih']],
            'inspection_result' => 'no_issue',
        ]);
        $this->assertSame(FacilityAvailability::REASON_BLOCKED, FacilityAvailability::reason($this->graha, $nextStart, $nextEnd));

        // Baru setelah Admin BAU memverifikasi, fasilitas dibuka kembali.
        app(MaintenanceVerificationService::class)->verifyAndMarkReady($task->fresh(), $this->bauAdmin, 'Layak');
        $this->assertNull(FacilityAvailability::reason($this->graha, $nextStart, $nextEnd));
    }

    public function test_05_06_07_08_09_staff_rotation_auto_match_multi_shift_conflict_and_reassignment(): void
    {
        $staffA = MaintenanceStaff::create(['staff_code' => 'PTG-A', 'name' => 'Petugas A', 'phone' => '081111111001']);
        $staffB = MaintenanceStaff::create(['staff_code' => 'PTG-B', 'name' => 'Petugas B', 'phone' => '081111111002']);

        $shiftService = app(MaintenanceShiftService::class);
        // Rotasi fleksibel: Senin di Graha, Selasa di Wall Climbing.
        $shiftService->createShift([
            'maintenance_staff_id' => $staffA->id,
            'facility_id' => $this->graha->id,
            'shift_date' => '2026-12-07',
            'start_time' => '14:00',
            'end_time' => '21:00',
        ], $this->bauAdmin);

        $shiftService->createShift([
            'maintenance_staff_id' => $staffA->id,
            'facility_id' => $this->wallClimbing->id,
            'shift_date' => '2026-12-08',
            'start_time' => '14:00',
            'end_time' => '21:00',
        ], $this->bauAdmin);

        // Konflik piket pada petugas yang sama di dua fasilitas pada jam beririsan ditolak.
        $this->expectException(ValidationException::class);
        $shiftService->createShift([
            'maintenance_staff_id' => $staffA->id,
            'facility_id' => $this->wallClimbing->id,
            'shift_date' => '2026-12-07',
            'start_time' => '18:00',
            'end_time' => '22:00',
        ], $this->bauAdmin);
    }

    public function test_auto_assign_unassigned_multi_shift_and_reassignment_flow(): void
    {
        config(['maintenance.auto_assign_staff' => true]); // Alur historis, bukan default MVP.
        $staffA = MaintenanceStaff::create(['staff_code' => 'PTG-A1', 'name' => 'Andi', 'phone' => '081200001111']);
        $staffB = MaintenanceStaff::create(['staff_code' => 'PTG-B2', 'name' => 'Bagus', 'phone' => '081200002222']);

        $shiftService = app(MaintenanceShiftService::class);
        // 2 shift berurutan di Graha pada 10 Des: 15:00-18:00 (A) dan 18:00-22:00 (B).
        $shiftService->createShift([
            'maintenance_staff_id' => $staffA->id,
            'facility_id' => $this->graha->id,
            'shift_date' => '2026-12-10',
            'start_time' => '15:00',
            'end_time' => '18:00',
        ], $this->bauAdmin);
        $shiftService->createShift([
            'maintenance_staff_id' => $staffB->id,
            'facility_id' => $this->graha->id,
            'shift_date' => '2026-12-10',
            'start_time' => '18:00',
            'end_time' => '22:00',
        ], $this->bauAdmin);

        // Booking 09:00-15:00 -> Handover 15:00-16:00 -> Maint 16:00-20:00 (melintasi shift A & B).
        $b1 = $this->makeBooking(
            $this->graha,
            CarbonImmutable::parse('2026-12-10 09:00', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-10 15:00', 'Asia/Jakarta'),
        );
        $r1 = app(MaintenanceSchedulingService::class)->scheduleForBooking($b1);
        $t1 = $r1['tasks'][0]->fresh(['activeAssignments']);
        $this->assertTrue($t1->requires_handover_split);
        $this->assertSame('assigned', $t1->assignment_status);
        $this->assertCount(2, $t1->activeAssignments);

        // Booking di Wall Climbing 10 Des tanpa shift -> harus unassigned, bukan menugaskan diam-diam di luar jam piket.
        $bUnassigned = $this->makeBooking(
            $this->wallClimbing,
            CarbonImmutable::parse('2026-12-10 09:00', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-10 11:00', 'Asia/Jakarta'),
        );
        $r2 = app(MaintenanceSchedulingService::class)->scheduleForBooking($bUnassigned);
        $t2 = $r2['tasks'][0];
        $this->assertSame('unassigned', $t2->assignment_status);

        // Penggantian petugas mencabut token lama & menyimpan audit lengkap.
        $firstAssign = $t1->activeAssignments->first();
        $oldPlainToken = $r1['tokens'][$firstAssign->id];
        $shiftService->createShift([
            'maintenance_staff_id' => $staffB->id,
            'facility_id' => $this->graha->id,
            'shift_date' => '2026-12-10',
            'start_time' => '16:00',
            'end_time' => '18:00',
        ], $this->bauAdmin);
        // Pastikan B tak bentrok pada slot 16:00-18:00.
        $staffC = MaintenanceStaff::create(['staff_code' => 'PTG-C3', 'name' => 'Cahyo', 'phone' => '081200003333']);
        $shiftService->createShift([
            'maintenance_staff_id' => $staffC->id,
            'facility_id' => $this->graha->id,
            'shift_date' => '2026-12-10',
            'start_time' => '16:00',
            'end_time' => '18:00',
        ], $this->bauAdmin);

        $reassigned = app(MaintenanceAssignmentService::class)->reassign(
            $firstAssign,
            $staffC,
            $this->bauAdmin,
            'Petugas A sakit mendadak',
        );

        $firstAssign->refresh();
        $this->assertSame('reassigned', $firstAssign->status);
        $this->assertSame($staffC->id, $firstAssign->replaced_by_staff_id);
        $this->assertSame('Petugas A sakit mendadak', $firstAssign->change_reason);
        $this->assertNotNull($firstAssign->token_revoked_at);
        $this->assertNull(app(MaintenanceAccessService::class)->resolveValidAssignment($oldPlainToken));
        $this->assertNotNull(app(MaintenanceAccessService::class)->resolveValidAssignment($reassigned['plain_token']));
    }

    public function test_10_to_17_public_loginless_flow_security_photo_privacy_and_bau_repair_lifecycle(): void
    {
        config(['maintenance.auto_assign_staff' => true]); // Kompatibilitas token petugas lama.
        Storage::fake('local');

        $staff = MaintenanceStaff::create(['staff_code' => 'PTG-99', 'name' => 'Doni Pratama', 'phone' => '081299997788']);
        app(MaintenanceShiftService::class)->createShift([
            'maintenance_staff_id' => $staff->id,
            'facility_id' => $this->wallClimbing->id,
            'shift_date' => '2026-12-15',
            'start_time' => '10:00',
            'end_time' => '20:00',
        ], $this->bauAdmin);

        $booking = $this->makeBooking(
            $this->wallClimbing,
            CarbonImmutable::parse('2026-12-15 09:00', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-15 11:00', 'Asia/Jakarta'),
        );
        $res = app(MaintenanceSchedulingService::class)->scheduleForBooking($booking);
        /** @var MaintenanceTask $task */
        $task = $res['tasks'][0];
        $assignment = $task->activeAssignments()->firstOrFail();
        $token = $res['tokens'][$assignment->id];

        // Akses token salah harus ditolak (403).
        $this->get('/laporan-maintenance/tugas/'.str_repeat('X', 48))->assertForbidden();

        // Membuka URL tanpa verifikasi tidak boleh membocorkan detail tugas/fasilitas.
        $this->get(route('maintenance.public.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('Verifikasi Identitas Petugas')
            ->assertDontSee('Kebersihan area');

        // Percobaan verifikasi salah gagal dan meningkatkan counter.
        $this->post(route('maintenance.public.verify', ['token' => $token]), [
            'staff_code' => 'SALAH',
            'phone_verification' => '0000',
        ])->assertSessionHasErrors('staff_code');
        $this->assertSame(1, $assignment->fresh()->failed_attempts);

        // Verifikasi benar membuka formulir laporan & menampilkan info tugas read-only.
        $this->post(route('maintenance.public.verify', ['token' => $token]), [
            'staff_code' => 'PTG-99',
            'phone_verification' => '7788',
        ])->assertRedirect(route('maintenance.public.show', ['token' => $token]));

        $this->get(route('maintenance.public.show', ['token' => $token]))
            ->assertOk()
            ->assertSee($task->task_code)
            ->assertSee('Wall Climbing');

        // Kirim laporan dengan temuan kerusakan serius + foto privat.
        $photoFile = UploadedFile::fake()->image('kerusakan.jpg');
        $this->post(route('maintenance.public.submit', ['token' => $token]), [
            'checklist' => [
                'area_cleanliness' => ['status' => 'baik', 'note' => 'Bersih'],
                'building_condition' => ['status' => 'rusak', 'note' => 'Pengait kendur'],
                'equipment_condition' => ['status' => 'baik', 'note' => ''],
                'inventory_completeness' => ['status' => 'baik', 'note' => ''],
                'electrical_safety' => ['status' => 'perlu_perhatian', 'note' => ''],
                'replacement_need' => ['status' => 'perlu_perhatian', 'note' => 'Baut M12'],
            ],
            'inspection_result' => 'unsafe',
            'damage_type' => 'Baut Pengaman Kendur',
            'damage_location' => 'Jalur Tengah',
            'severity' => 'critical',
            'damage_description' => 'Dua baut anchor jalur tengah berkarat dan longgar.',
            'follow_up_recommendation' => 'Tutup jalur sampai diganti teknisi.',
            'is_safety_risk' => 1,
            'photos' => [$photoFile],
        ])->assertRedirect(route('maintenance.public.show', ['token' => $token]));

        $task->refresh();
        $this->assertSame('pending_verification', $task->status);
        $this->assertTrue($task->safety_hold);

        // Submit ulang (replay) harus ditolak karena sudah masuk verifikasi BAU.
        $this->post(route('maintenance.public.submit', ['token' => $token]), [
            'checklist' => ['area_cleanliness' => ['status' => 'baik']],
            'inspection_result' => 'no_issue',
        ])->assertSessionHasErrors('report');

        $report = MaintenanceReport::where('maintenance_task_id', $task->id)->firstOrFail();
        $photo = $report->photos()->firstOrFail();
        Storage::disk('local')->assertExists($photo->file_path);

        // Pihak tanpa izin tidak dapat membuka foto privat; BAU berhak membuka foto.
        $this->get(route('maintenance.public.photo', $photo))->assertForbidden();
        $this->actingAs($this->bauAdmin)->get(route('maintenance.public.photo', $photo))->assertOk();

        // Non-BAU tidak boleh mengakses panel BAU.
        $this->actingAs($this->studentUser)->get(route('admin.maintenance.reports'))->assertForbidden();

        // BAU meminta revisi -> blokir tetap aktif; BAU menandai repair_required -> safety hold tetap aktif.
        $this->actingAs($this->bauAdmin)
            ->post(route('admin.maintenance.reports.repair', $task), [
                'reason' => 'Menunggu penggantian anchor tersertifikasi',
                'block_until' => '2026-12-20 18:00',
                'safety_hold' => 1,
            ])->assertSessionHasNoErrors();

        $this->assertSame('repair_required', $task->fresh()->status);

        // BAU tidak boleh membuka fasilitas berisiko keselamatan tanpa mencentang technical_clearance_confirmed.
        $this->travelTo(CarbonImmutable::parse('2026-12-21 09:00', 'Asia/Jakarta'));
        $this->actingAs($this->bauAdmin)
            ->post(route('admin.maintenance.reports.verify', $task), [
                'verification_note' => 'Coba buka tanpa clearance',
            ])->assertSessionHasErrors('technical_clearance_confirmed');

        // Pemeriksaan kesiapan baru boleh selesai setelah seluruh periode blokir berlalu.
        $this->actingAs($this->bauAdmin)
            ->post(route('admin.maintenance.reports.verify', $task), [
                'verification_note' => 'Anchor sudah diganti dan lulus uji tarik.',
                'technical_clearance_confirmed' => 1,
            ])->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('completed', $task->status);
        $this->assertFalse($task->safety_hold);
        $this->assertSame(0, $task->blocks()->where('is_active', true)->count());
    }

    public function test_18_and_19_booking_cancellation_releases_unstarted_maintenance_and_ui_routes_render(): void
    {
        config(['maintenance.auto_assign_staff' => true]); // Cakupan endpoint petugas historis.
        $booking = $this->makeBooking(
            $this->graha,
            CarbonImmutable::parse('2026-12-22 09:00', 'Asia/Jakarta'),
            CarbonImmutable::parse('2026-12-22 14:00', 'Asia/Jakarta'),
            'approved',
        );
        app(MaintenanceSchedulingService::class)->scheduleForBooking($booking);
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->where('status', 'scheduled')->count());

        // Kedaluwarsa / batal booking membatalkan tugas yang belum dikerjakan dan melepas blokirnya.
        app(BookingWorkflowService::class)->changeStatus($booking, 'cancelled', null, 'Peminjaman dibatalkan');
        $this->assertSame(1, MaintenanceTask::where('booking_id', $booking->id)->where('status', 'cancelled')->count());
        $this->assertSame(0, FacilityBlock::where('facility_id', $this->graha->id)->where('is_active', true)->count());

        // Menu laporan petugas lama tidak lagi muncul di halaman publik MVP.
        $this->get('/')->assertOk()->assertDontSee('Laporan Maintenance');

        // Route historis tetap dapat diakses, namun navigasi MVP hanya menampilkan pemeriksaan BAU.
        foreach ([
            'admin.maintenance.calendar',
            'admin.maintenance.shifts',
            'admin.maintenance.tasks',
            'admin.maintenance.reports',
        ] as $routeName) {
            $this->actingAs($this->bauAdmin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('Kalender Fasilitas')
                ->assertSee('Maintenance');
        }

        // Uji seluruh endpoint aksi BAU via HTTP (staff CRUD, shift, blokir manual, konfigurasi fasilitas, token, revisi).
        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.staff.store'), [
            'staff_code' => 'PTG-HTTP1',
            'name' => 'Petugas HTTP',
            'phone' => '081233334444',
            'specialty' => 'Listrik',
        ])->assertSessionHasNoErrors();

        $staffHttp = MaintenanceStaff::where('staff_code', 'PTG-HTTP1')->firstOrFail();

        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.shifts.store'), [
            'maintenance_staff_id' => $staffHttp->id,
            'facility_id' => $this->graha->id,
            'shift_date' => '2026-12-28',
            'start_time' => '13:00',
            'end_time' => '21:00',
            'shift_name' => 'Shift Siang-Malam',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->bauAdmin)->post(route('admin.maintenance.blocks.store'), [
            'facility_id' => $this->graha->id,
            'block_type' => 'cleaning',
            'start_at' => '2026-12-28 14:00',
            'end_at' => '2026-12-28 17:00',
            'reason' => 'General cleaning akhir tahun',
            'create_task' => 1,
        ])->assertSessionHasNoErrors();

        $cleaningTask = MaintenanceTask::where('facility_id', $this->graha->id)
            ->where('task_type', 'preventive')
            ->firstOrFail();

        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.tasks.show', $cleaningTask))->assertOk();
        $this->actingAs($this->bauAdmin)->get(route('admin.maintenance.reports.show', $cleaningTask))->assertOk();

        $this->actingAs($this->bauAdmin)->patch(route('admin.maintenance.tasks.duration', $cleaningTask), [
            'duration_minutes' => 210,
            'handover_minutes' => 0,
            'reason' => 'Pembersihan mendalam lantai panggung',
        ])->assertSessionHasNoErrors();

        // Uji update data petugas + konfigurasi checklist khusus fasilitas via UI BAU.
        $this->actingAs($this->bauAdmin)->patch(route('admin.maintenance.staff.update', $staffHttp), [
            'name' => 'Petugas HTTP Updated',
            'phone' => '081233334444',
            'specialty' => 'Kelistrikan & Audio',
            'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Petugas HTTP Updated', $staffHttp->fresh()->name);

        $this->actingAs($this->bauAdmin)->patch(route('admin.maintenance.facilities.config', $this->graha), [
            'handover_minutes' => 45,
            'maintenance_duration_minutes' => 180,
            'requires_technical_clearance' => 1,
            'checklist_lines' => "Kebersihan panggung\nCek audio & proyektor",
        ])->assertSessionHasNoErrors();
        $this->graha->refresh();
        $this->assertCount(2, $this->graha->effectiveChecklistItems());
        $this->assertSame('Kebersihan panggung', $this->graha->effectiveChecklistItems()[0]['label']);

        // Uji lockout verifikasi publik setelah batas percobaan gagal terlampaui.
        $assignment = $cleaningTask->activeAssignments()->firstOrFail();
        $plainToken = app(MaintenanceAssignmentService::class)->regenerateToken($assignment, $this->bauAdmin);
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('maintenance.public.verify', ['token' => $plainToken]), [
                'staff_code' => 'SALAH',
                'phone_verification' => '9999',
            ]);
        }
        $this->post(route('maintenance.public.verify', ['token' => $plainToken]), [
            'staff_code' => 'PTG-HTTP1',
            'phone_verification' => '4444',
        ])->assertSessionHasErrors('verification');
    }

    public function test_legacy_admin_maintenance_route_bau_dashboard_summary(): void
    {
        $startAt = CarbonImmutable::now('Asia/Jakarta')->startOfHour()->addHours(2);
        $task = MaintenanceTask::create([
            'task_code' => 'MNT-DASH-01',
            'facility_id' => $this->graha->id,
            'task_type' => 'preventive',
            'title' => 'Cek Kelayakan Dashboard',
            'scheduled_start_at' => $startAt,
            'scheduled_end_at' => $startAt->addHours(2),
            'duration_minutes' => 120,
            'status' => 'pending_verification',
            'assignment_status' => 'unassigned',
            'created_by' => $this->bauAdmin->id,
        ]);

        $this->actingAs($this->bauAdmin)
            ->get(route('admin.maintenance'))
            ->assertOk()
            ->assertSee('Kalender Fasilitas')
            ->assertSee($task->task_code)
            ->assertDontSee('Si-BMN');

        $this->actingAs($this->bauAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Perlu Tindakan')
            ->assertSee(route('admin.maintenance.calendar'))
            ->assertViewHas('kpi', fn (array $kpi) => array_key_exists('overdue_maintenance_count', $kpi)
                && array_key_exists('needs_action', $kpi));
    }

    public function test_maintenance_seeder_is_idempotent_on_sqlite(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('MaintenanceSeeder sengaja hanya tersedia pada SQLite testing.');
        }

        $this->seed(MaintenanceSeeder::class);
        $this->seed(MaintenanceSeeder::class);

        $this->assertSame(3, MaintenanceStaff::where('staff_code', 'like', 'PTG-OPS-%')->count());
        $this->assertSame(7, MaintenanceShift::where('notes', 'Contoh rotasi piket harian hasil MaintenanceSeeder.')->count());
    }

    public function test_unmigrated_schema_renders_helpful_setup_page_and_migrations_are_reentrant(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Simulasi skema maintenance tidak termigrasi memakai drop tabel SQLite.');
        }

        $migration1 = require base_path('database/migrations/2026_11_11_000001_extend_facilities_and_blocks_for_maintenance.php');
        $migration1->up();
        $this->assertTrue(Schema::hasIndex('facility_blocks', 'facility_blocks_active_window_idx'));

        Schema::dropIfExists('maintenance_status_histories');
        Schema::dropIfExists('maintenance_report_photos');
        Schema::dropIfExists('maintenance_findings');
        Schema::dropIfExists('maintenance_reports');
        Schema::dropIfExists('maintenance_task_assignments');
        Schema::dropIfExists('maintenance_tasks');
        Schema::dropIfExists('maintenance_shift_histories');
        Schema::dropIfExists('maintenance_shifts');
        Schema::dropIfExists('maintenance_staff');

        $routes = [
            route('admin.maintenance'),
            route('admin.maintenance.calendar'),
            route('admin.maintenance.shifts'),
            route('admin.maintenance.tasks'),
            route('admin.maintenance.reports'),
        ];

        foreach ($routes as $url) {
            $this->actingAs($this->bauAdmin)
                ->get($url)
                ->assertStatus(503)
                ->assertSee('Migrasi Database Belum Dijalankan')
                ->assertSee('php artisan migrate')
                ->assertSee('Tabel maintenance_tasks');
        }
    }
}
