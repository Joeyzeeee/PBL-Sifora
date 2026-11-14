<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\MaintenanceShift;
use App\Models\MaintenanceShiftHistory;
use App\Models\MaintenanceStaff;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/** Seeder data awal petugas dan contoh jadwal piket rotasi (khusus local/testing). */
class MaintenanceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || \Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'sqlite'
            || \Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('MaintenanceSeeder hanya untuk automated test pada SQLite :memory:. Data petugas operasional dimasukkan melalui dashboard BAU.');
        }

        if (! Schema::hasTable('maintenance_staff') || ! Schema::hasTable('maintenance_shifts')) {
            return;
        }

        $tz = config('app.timezone', 'Asia/Jakarta');
        $bauActor = User::query()->where('login_id', 'PGW-BAU-001')->first();

        $staffDefinitions = [
            [
                'staff_code' => 'PTG-OPS-01',
                'name' => 'Ahmad Fauzi',
                'phone' => '081234500101',
                'specialty' => 'Kelistrikan & Sound System',
            ],
            [
                'staff_code' => 'PTG-OPS-02',
                'name' => 'Budi Santoso',
                'phone' => '081234500202',
                'specialty' => 'Kebersihan & Tata Ruang',
            ],
            [
                'staff_code' => 'PTG-OPS-03',
                'name' => 'Citra Rahmawati',
                'phone' => '081234500303',
                'specialty' => 'Olahraga & Safety Check',
            ],
        ];

        $staffList = [];
        foreach ($staffDefinitions as $item) {
            $staffList[] = MaintenanceStaff::firstOrCreate(
                ['staff_code' => $item['staff_code']],
                [
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'specialty' => $item['specialty'],
                    'is_active' => true,
                    'notes' => 'Data awal petugas Operasional & Maintenance.',
                ],
            );
        }

        $facilities = Facility::query()->orderBy('name')->limit(3)->get();
        if ($facilities->isEmpty()) {
            return;
        }

        // Contoh konfigurasi durasi maintenance default pada fasilitas demo bila masih kosong/standar.
        $demoAula = $facilities->firstWhere('code', 'DEMO-AULA-01') ?? $facilities->first();
        if ($demoAula && $demoAula->handover_minutes === null) {
            $demoAula->update([
                'handover_minutes' => 60,
                'maintenance_duration_minutes' => 180,
                'requires_technical_clearance' => false,
            ]);
        }

        // Rotasi jadwal piket 7 hari ke depan agar Kalender & Jadwal Piket langsung terisi di lokal.
        $today = CarbonImmutable::now($tz)->startOfDay();
        foreach (range(0, 6) as $dayOffset) {
            $shiftDate = $today->addDays($dayOffset)->toDateString();
            $facility = $facilities[$dayOffset % $facilities->count()];
            $staff = $staffList[$dayOffset % count($staffList)];

            $shift = MaintenanceShift::query()
                ->where('maintenance_staff_id', $staff->id)
                ->whereDate('shift_date', $shiftDate)
                ->whereIn('start_time', ['08:00', '08:00:00'])
                ->first();

            if (! $shift) {
                $shift = MaintenanceShift::create([
                    'maintenance_staff_id' => $staff->id,
                    'facility_id' => $facility->id,
                    'shift_date' => $shiftDate,
                    'start_time' => '08:00',
                    'end_time' => '16:00',
                    'shift_name' => 'Shift Pagi-Siang',
                    'status' => 'scheduled',
                    'notes' => 'Contoh rotasi piket harian hasil MaintenanceSeeder.',
                    'created_by' => $bauActor?->id,
                    'updated_by' => $bauActor?->id,
                ]);

                MaintenanceShiftHistory::create([
                    'maintenance_shift_id' => $shift->id,
                    'action' => 'created',
                    'old_values' => null,
                    'new_values' => [
                        'facility_id' => $shift->facility_id,
                        'maintenance_staff_id' => $shift->maintenance_staff_id,
                        'shift_date' => $shiftDate,
                        'start_time' => '08:00',
                        'end_time' => '16:00',
                        'status' => 'scheduled',
                    ],
                    'reason' => 'Seed awal jadwal piket pengembangan lokal',
                    'changed_by' => $bauActor?->id,
                ]);
            }
        }
    }
}
