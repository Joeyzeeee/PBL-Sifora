<?php

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\OrganizationMember;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\ApprovalReminder;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\BookingPaymentExpiryService;
use App\Services\Booking\MidtransReconciliationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('sarana:maintenance', function () {
    $expired = app(BookingPaymentExpiryService::class)->expireDue();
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
            foreach ($users as $user) {
                if (! $user->email || ($user->account_status ?? 'active') !== 'active') {
                    continue;
                }
                if (! \App\Support\EmailDeliveryGuard::isRecipientAllowed($user->email)) {
                    \App\Support\EmailDeliveryGuard::logBlocked('ApprovalReminder', $user->email, 'Penerima tidak masuk daftar allowlist.');
                    continue;
                }
                try {
                    $user->notify(new ApprovalReminder(
                        $booking->booking_code,
                        $a->step_name,
                        \App\Support\ProductionDemo::marked($booking),
                    ));
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        });
    });
    $this->info("Tenggat pembayaran dan pengingat diperiksa. {$expired} pengajuan dibatalkan karena melewati tenggat.");
})->purpose('Lepas slot pembayaran kedaluwarsa dan ingatkan approver tanpa auto-approve');
Artisan::command('sarana:expire-payments', function () {
    $expired = app(BookingPaymentExpiryService::class)->expireDue();
    $this->info("{$expired} pengajuan dibatalkan karena pembayaran melewati tenggat.");
})->purpose('Batalkan pengajuan dengan pembayaran melewati tenggat dan lepas slot');
Schedule::command('sarana:expire-payments')->everyMinute();
Schedule::command('sarana:maintenance')->hourly();

Artisan::command('midtrans:reconcile {order_id?} {--limit=50}', function () {
    $orderId = $this->argument('order_id');
    $limit = max(1, min(200, (int) $this->option('limit')));
    $query = Payment::query()->where('gateway', 'midtrans');

    if ($orderId) {
        $query->where('order_id', $orderId);
    } else {
        $query->whereIn('status', ['pending', 'expired'])
            ->whereNotNull('redirect_url')
            ->where('created_at', '>=', now()->subDays(7))
            ->whereHas('booking', fn ($booking) => $booking
                ->where('applicant_type', 'external')->whereNull('user_id'));
    }

    $payments = $query->orderBy('created_at')->limit($limit)->get();
    if ($payments->isEmpty()) {
        $this->warn('Tidak ada payment Midtrans yang cocok untuk direkonsiliasi.');
        return 0;
    }

    $failed = 0;
    foreach ($payments as $payment) {
        try {
            $result = app(MidtransReconciliationService::class)->reconcile($payment);
            $line = $payment->order_id.': '.($result['transaction_status'] ?? 'unknown').' — '.$result['message'];
            $result['status'] === 200 ? $this->info($line) : $this->warn($line);
            if ($result['status'] >= 400) $failed++;
        } catch (\Illuminate\Http\Client\RequestException $exception) {
            $failed++;
            $this->warn($payment->order_id.': Get Status HTTP '.$exception->response->status());
        } catch (\Throwable $exception) {
            $failed++;
            report($exception);
            $this->error($payment->order_id.': rekonsiliasi gagal.');
        }
    }

    return $failed === 0 ? 0 : 1;
})->purpose('Rekonsiliasi payment existing lewat Midtrans Get Status tanpa mempercayai status browser');

Schedule::command('midtrans:reconcile --limit=50')->everyFiveMinutes()->withoutOverlapping();

Artisan::command('sifora:retry-payment-emails {--limit=50}', function () {
    $result = app(\App\Services\Booking\GuestPaymentNoticeService::class)
        ->retryPending((int) $this->option('limit'));
    $this->info("Email pembayaran: {$result['sent']} terkirim, {$result['waiting']} menunggu syarat, {$result['failed']} gagal.");
    return $result['failed'] === 0 ? 0 : 1;
})->purpose('Coba ulang email pelunasan eksternal yang sudah diverifikasi dan ditandai tertunda');

Schedule::command('sifora:retry-payment-emails --limit=50')->everyTenMinutes()->withoutOverlapping();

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
    $connection = DB::connection();
    if (!app()->environment('local') || $connection->getDriverName() !== 'pgsql'
        || $connection->getConfig('host') !== '127.0.0.1' || $connection->getDatabaseName() !== 'sifora_dev') {
        $this->error('Perintah ini hanya tersedia pada PostgreSQL development lokal.');
        return;
    }
    $user = User::where('login_id', $this->argument('login_id'))->firstOrFail();
    if ($user->hasRole('external')) {
        $this->error('Gunakan reset email untuk akun eksternal.');
        return;
    }
    $temporary = (string) $this->secret('Kata sandi awal baru (minimal 12 karakter)');
    $confirmation = (string) $this->secret('Ulangi kata sandi awal');
    if (mb_strlen($temporary) < 12 || $temporary !== $confirmation) {
        $this->error('Kata sandi minimal 12 karakter dan konfirmasi harus sama.');
        return;
    }
    $user->update(['password' => $temporary, 'must_change_password' => true, 'account_status' => 'active']);
    $this->info('Akun diaktifkan; pengguna wajib mengganti kata sandi saat login.');
})->purpose('Aktivasi/reset aman akun internal tanpa email');
