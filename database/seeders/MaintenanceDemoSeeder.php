<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\MaintenanceFinding;
use App\Models\MaintenanceReport;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceStaff;
use App\Models\MaintenanceTask;
use App\Models\MaintenanceTaskAssignment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Data contoh operasional; tidak menerbitkan token/OTP atau akun petugas. */
class MaintenanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->assertSafeDatabase();

        foreach (['facilities', 'facility_blocks', 'bookings', 'booking_sessions', 'maintenance_staff', 'maintenance_shifts',
            'maintenance_tasks', 'maintenance_task_assignments', 'maintenance_reports', 'maintenance_findings'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Tabel {$table} belum tersedia. Seeder demo tidak menjalankan migration.");
            }
        }

        $facilities = Facility::query()->active()->orderBy('code')->limit(2)->get();
        if ($facilities->count() < 2) {
            throw new RuntimeException('Seeder demo memerlukan minimal dua fasilitas aktif existing untuk rotasi; tidak membuat fasilitas baru.');
        }

        $bau = User::role('bau')->where('account_status', 'active')->orderBy('id')->first();
        if (! $bau) {
            throw new RuntimeException('Seeder demo memerlukan satu akun BAU aktif existing untuk contoh verifikasi.');
        }

        $applicant = User::role('student')->where('account_status', 'active')->orderBy('id')->first();
        if (! $applicant) {
            throw new RuntimeException('Seeder demo memerlukan satu pemohon mahasiswa existing untuk sesi booking contoh.');
        }

        $month = CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'))->startOfMonth();
        $period = $month->format('Ym');

        DB::transaction(function () use ($facilities, $bau, $applicant, $month, $period): void {
            $names = [
                ['Nadia Prameswari', 'Peralatan audio'],
                ['Raka Mahendra', 'Kelistrikan'],
                ['Salma Ardianti', 'Kebersihan'],
                ['Dimas Wiratama', 'Tata ruang'],
                ['Tania Maharani', 'Keselamatan fasilitas'],
            ];

            $staff = [];
            foreach ($names as $index => [$name, $specialty]) {
                $staff[] = MaintenanceStaff::firstOrCreate(
                    ['staff_code' => sprintf('DEMO-MNT-%02d', $index + 1)],
                    ['name' => $name, 'specialty' => $specialty, 'is_active' => true,
                        'notes' => 'Identitas fiktif untuk uji lokal; tanpa nomor HP, email, atau akun login.'],
                );
            }

            // Setiap petugas berpindah fasilitas setiap hari; satu shift per petugas per tanggal.
            for ($day = 1; $day <= $month->daysInMonth; $day++) {
                $date = $month->day($day)->toDateString();
                foreach ($staff as $index => $person) {
                    $existingShift = MaintenanceShift::where('maintenance_staff_id', $person->id)
                        ->whereDate('shift_date', $date)
                        ->whereIn('start_time', ['08:00', '08:00:00'])
                        ->first();
                    if ($existingShift) {
                        continue;
                    }

                    MaintenanceShift::create(
                        ['maintenance_staff_id' => $person->id, 'shift_date' => $date,
                            'start_time' => '08:00:00',
                            'facility_id' => $facilities[($day + $index) % 2]->id,
                            'end_time' => '18:00:00', 'shift_name' => 'Demo Pagi',
                            'status' => 'scheduled', 'notes' => "Demo rotasi {$period}",
                            'created_by' => $bau->id],
                    );
                }
            }

            $scenarios = [
                ['normal', 'no_issue', 'verified', 'completed', null],
                ['ringan', 'minor_finding', 'verified', 'completed', 'low'],
                ['perbaikan', 'needs_repair', 'repair_required', 'repair_required', 'medium'],
                ['menunggu', 'no_issue', 'pending_verification', 'pending_verification', null],
            ];

            foreach ($scenarios as $index => [$label, $result, $review, $taskStatus, $severity]) {
                $facility = $facilities[$index % 2];
                $date = $month->addDays(1 + $index * 2);
                $bookingStart = $date->setTime(9, 0);
                $bookingEnd = $date->setTime(12, 0);
                $booking = Booking::firstOrCreate(
                    ['booking_code' => sprintf('DEMO-MNT-%s-%02d', $period, $index + 1)],
                    ['user_id' => $applicant->id, 'facility_id' => $facility->id,
                        'applicant_type' => 'student', 'event_name' => 'Sesi demo maintenance '.$label,
                        'purpose' => 'Data uji operasional lokal', 'participant_count' => 20,
                        'start_at' => $bookingStart, 'end_at' => $bookingEnd,
                        'status' => 'approved', 'submitted_at' => $bookingStart->subDays(7),
                        'approved_at' => $bookingStart->subDays(6)],
                );
                $session = BookingSession::firstOrCreate(
                    ['booking_id' => $booking->id, 'session_number' => 1],
                    ['start_at' => $bookingStart, 'end_at' => $bookingEnd, 'status' => 'active'],
                );

                $taskStart = $bookingEnd->addHour();
                $task = MaintenanceTask::firstOrCreate(
                    ['task_code' => sprintf('MNTDEMO-%s-%02d', $period, $index + 1)],
                    ['facility_id' => $booking->facility_id, 'booking_id' => $booking->id,
                        'booking_session_id' => $session->id, 'title' => 'Pemeriksaan pasca sesi '.$label,
                        'task_type' => 'post_booking', 'handover_start_at' => $bookingEnd,
                        'handover_end_at' => $taskStart, 'scheduled_start_at' => $taskStart,
                        'scheduled_end_at' => $taskStart->addHours(2), 'handover_minutes' => 60,
                        'duration_minutes' => 120, 'status' => $taskStatus,
                        'assignment_status' => 'assigned', 'created_by' => $bau->id,
                        'verified_by' => $review === 'verified' ? $bau->id : null,
                        'verified_at' => $review === 'verified' ? $taskStart->addHours(2) : null],
                );

                $shift = MaintenanceShift::where('facility_id', $task->facility_id)
                    ->whereDate('shift_date', $date->toDateString())
                    ->where('status', 'scheduled')->orderBy('maintenance_staff_id')->firstOrFail();
                $assignment = MaintenanceTaskAssignment::firstOrCreate(
                    ['maintenance_task_id' => $task->id, 'role_label' => 'primary'],
                    ['maintenance_staff_id' => $shift->maintenance_staff_id,
                        'maintenance_shift_id' => $shift->id, 'slot_start_at' => $taskStart,
                        'slot_end_at' => $taskStart->addHours(2),
                        'status' => $review === 'verified' ? 'completed' : 'active',
                        'assigned_by' => $bau->id],
                );

                $report = MaintenanceReport::firstOrCreate(
                    ['maintenance_task_id' => $task->id, 'assignment_id' => $assignment->id],
                    ['maintenance_staff_id' => $assignment->maintenance_staff_id,
                        'checklist' => ['area_cleanliness' => ['status' => 'baik', 'note' => 'Pemeriksaan contoh'],
                            'equipment_condition' => ['status' => $severity ? 'perlu_perhatian' : 'baik', 'note' => 'Data demo']],
                        'inspection_result' => $result, 'summary_note' => 'Laporan demo '.$label,
                        'actions_taken' => $severity ? 'Dicatat untuk tindak lanjut BAU.' : 'Pemeriksaan selesai.',
                        'submitted_at' => $taskStart->addHours(2), 'review_status' => $review,
                        'reviewed_by' => $review === 'pending_verification' ? null : $bau->id,
                        'reviewed_at' => $review === 'pending_verification' ? null : $taskStart->addHours(3),
                        'review_note' => $review === 'pending_verification' ? null : 'Keputusan BAU pada data demo.'],
                );

                if ($severity) {
                    MaintenanceFinding::firstOrCreate(
                        ['maintenance_report_id' => $report->id, 'damage_type' => $label],
                        ['maintenance_task_id' => $task->id,
                            'description' => $severity === 'low' ? 'Penutup konektor longgar.' : 'Panel kontrol perlu diperbaiki.',
                            'location' => 'Area utama', 'severity' => $severity,
                            'follow_up_recommendation' => $severity === 'low' ? 'Kencangkan konektor.' : 'Periksa dan ganti komponen.',
                            'is_safety_risk' => false,
                            'status' => $review === 'verified' ? 'resolved' : 'open'],
                    );
                }

                if ($taskStatus === 'repair_required') {
                    FacilityBlock::firstOrCreate(
                        ['maintenance_task_id' => $task->id, 'block_type' => 'repair'],
                        ['facility_id' => $task->facility_id, 'start_at' => $taskStart,
                            'end_at' => CarbonImmutable::now(config('app.timezone', 'Asia/Jakarta'))->addDays(7),
                            'reason' => 'Demo: perbaikan panel kontrol menunggu tindak lanjut BAU.',
                            'is_active' => true, 'created_by' => $bau->id],
                    );
                }
            }
        });
    }

    private function assertSafeDatabase(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('MaintenanceDemoSeeder hanya boleh dijalankan pada environment local/testing.');
        }

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $database = $connection->getDatabaseName();
        $host = $connection->getConfig('host');

        if (app()->environment('testing') && $driver === 'sqlite' && $database === ':memory:') {
            return;
        }

        if (! app()->environment('local') || $driver !== 'pgsql'
            || $database !== 'sifora_dev' || $host !== '127.0.0.1') {
            throw new RuntimeException('MaintenanceDemoSeeder hanya boleh memakai PostgreSQL local sifora_dev pada 127.0.0.1 (atau SQLite :memory: saat testing).');
        }
    }
}
