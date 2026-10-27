<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Str;

class CheckBookingDeadlines extends Command
{
    protected $signature = 'bookings:check-deadlines';
    protected $description = 'Memeriksa deadline approval yang terlewati untuk mengirim reminder dan eskalasi tanpa auto-approve';

    public function handle()
    {
        $this->info('Memeriksa deadline booking approvals...');

        // Ambil approval yang masih pending dan memiliki deadline_hours
        $pendingApprovals = DB::table('booking_approvals')
            ->where('status', 'pending')
            ->whereNotNull('deadline_hours')
            ->get();

        $now = Carbon::now();

        foreach ($pendingApprovals as $approval) {
            // Hitung batas deadline berdasarkan waktu assigned_at ditambah deadline_hours
            $assignedAt = Carbon::parse($approval->assigned_at ?? $approval->created_at);
            $deadlineAt = $assignedAt->addHours($approval->deadline_hours);

            if ($now->greaterThan($deadlineAt)) {
                // Aturan Eskalasi terpenuhi jika melewati deadline
                $isEscalated = is_null($approval->escalated_at);

                DB::table('booking_approvals')
                    ->where('id', $approval->id)
                    ->update([
                        'reminder_count' => $approval->reminder_count + 1,
                        'last_reminded_at' => $now,
                        'escalated_at' => $isEscalated ? $now : $approval->escalated_at,
                        'updated_at' => $now,
                    ]);

                // Catat ke activity_logs sesuai instruksi
                DB::table('activity_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => null, // Dijalankan oleh sistem / scheduler
                    'action' => 'booking_deadline_escalated',
                    'description' => "Approval tahap {$approval->step_name} melewati deadline. Reminder ke-[" . ($approval->reminder_count + 1) . "] dikirim dan dieskalasi.",
                    'ip_address' => '127.0.0.1',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $this->line("Booking approval ID {$approval->id} dieskalasi.");
            }
        }

        $this->info('Pemeriksaan deadline selesai.');
    }
}