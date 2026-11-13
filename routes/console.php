<?php

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Notifications\ApprovalReminder;
use App\Services\Booking\BookingWorkflowService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('sarana:maintenance', function () {
    Booking::where('status', 'awaiting_payment')->where('payment_due_at', '<=', now())->chunkById(100, function ($bookings) {
        foreach ($bookings as $booking) DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if (!$locked || $locked->status !== 'awaiting_payment' || $locked->payment_due_at?->isFuture()) return;
            $guest = $locked->applicant_type === 'external' && $locked->user_id === null;
            app(\App\Services\Booking\BookingWorkflowService::class)->changeStatus($locked, $guest ? 'payment_expired' : 'expired', null, 'Tenggat pembayaran berakhir; slot dilepas');
            $locked->payments()->where('status', 'pending')->update(['status' => 'expired']);
            $locked->invoices()->where('status', 'issued')->update(['status' => 'expired']);
        });
    });
    BookingApproval::with('booking.organization')->where('status', 'pending')->where('deadline_at', '<', now())->where('reminder_count', '<', 3)->where(fn($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<', now()->subHours(24)))->chunkById(100, function ($approvals) {
        foreach ($approvals as $approval) DB::transaction(function () use ($approval) {
            $a = BookingApproval::whereKey($approval->id)->lockForUpdate()->first();
            if (!$a || $a->status !== 'pending') return;
            $a->increment('reminder_count');
            $a->update(['last_reminded_at' => now()]);
            if ($a->deadline_at->lt(now()->subHours(24)) && !$a->escalated_at) $a->update(['escalated_at' => now()]);
            app(\App\Services\Booking\BookingWorkflowService::class)->log(null, 'approval.reminded', $a->booking_id, $a->step_name);
            $booking = $a->booking;
            $users = match ($a->role_name) {
                'advisor' => User::whereKey($booking->organization?->advisor_user_id)->get(),
                'organization_lead' => User::whereIn('id', OrganizationMember::where('organization_id', $booking->organization_id)->where('is_active', true)->whereIn('position', ['ketua', 'Ketua', 'penanggung jawab', 'Penanggung Jawab', 'PJ'])->pluck('user_id'))->get(),
                default => User::role($a->role_name)->get()
            };
            foreach ($users as $user) if ($user->email) $user->notify(new ApprovalReminder($booking->booking_code, $a->step_name));
        });
    });
    $this->info('Tenggat pembayaran dan pengingat diperiksa.');
})->purpose('Lepas slot pembayaran kedaluwarsa dan ingatkan approver tanpa auto-approve');
Schedule::command('sarana:maintenance')->hourly();

Artisan::command('sarana:import-legacy-roles {--dry-run}', function () {
    $map = ['mahasiswa' => 'student', 'student' => 'student', 'dosen' => 'advisor', 'advisor' => 'advisor', 'admin' => 'bau', 'bau' => 'bau', 'wadir' => 'leadership', 'pimpinan' => 'leadership', 'leadership' => 'leadership', 'eksternal' => 'external', 'external' => 'external'];
    $counts = [];
    User::whereNotNull('role')->chunkById(100, function ($users) use ($map, &$counts) {
        foreach ($users as $user) {
            $legacy = strtolower(trim($user->role));
            if (!isset($map[$legacy])) {
                $counts['unmapped'] = (($counts['unmapped'] ?? 0) + 1);
                continue;
            }
            $role = $map[$legacy];
            $counts[$role] = (($counts[$role] ?? 0) + 1);
            if (!$this->option('dry-run')) {
                $user->assignRole($role);
            }
        }
    });
    foreach ($counts as $role => $count) $this->line($role . ': ' . $count);
    $this->warn($this->option('dry-run') ? 'Pratinjau saja.' : 'Role lama sudah diimpor ke Spatie. Kolom users.role tidak dipakai lagi.');
})->purpose('Impor users.role sekali ke Spatie tanpa menghapus data lama');

Artisan::command('sarana:activate-internal {login_id}', function () {
    $user = User::where('login_id', $this->argument('login_id'))->firstOrFail();
    if ($user->hasRole('external')) {
        $this->error('Gunakan reset email untuk akun eksternal.');
        return;
    }
    $temporary = \Illuminate\Support\Str::password(24);
    $user->update(['password' => $temporary, 'must_change_password' => true, 'account_status' => 'active']);
    $this->warn('Password sementara sekali pakai untuk ' . $user->login_id . ': ' . $temporary);
    $this->warn('Sampaikan melalui kanal kampus yang aman. Jangan simpan di repository.');
})->purpose('Aktivasi/reset aman akun internal tanpa email');

Artisan::command('sarana:bootstrap-bau {login_id} {name} {--email=}', function () {
    if (User::where('login_id', $this->argument('login_id'))->exists()) {
        $this->error('login_id sudah ada.');
        return;
    }
    $email = $this->option('email') ?: null;
    if ($email && User::where('email', $email)->exists()) {
        $this->error('Email sudah dipakai.');
        return;
    }
    \Spatie\Permission\Models\Role::findOrCreate('bau', 'web');
    $temporary = \Illuminate\Support\Str::password(24);
    $user = User::create(['login_id' => $this->argument('login_id'), 'name' => $this->argument('name'), 'email' => $email, 'password' => $temporary, 'account_status' => 'active', 'must_change_password' => true]);
    $user->assignRole('bau');
    $this->warn('Akun BAU dibuat. Password sementara sekali pakai: ' . $temporary);
    $this->warn('Sampaikan melalui kanal aman dan hapus riwayat output terminal sesuai prosedur kampus.');
})->purpose('Buat akun BAU pertama setelah migration, tanpa password baku');
