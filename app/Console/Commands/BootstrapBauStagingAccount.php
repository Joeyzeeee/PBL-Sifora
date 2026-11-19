<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\StagingBauBootstrapGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

class BootstrapBauStagingAccount extends Command
{
    protected $signature = 'sifora:bootstrap-bau-staging';

    protected $description = 'Membuat satu akun BAU pengujian pertama khusus PostgreSQL staging SIFORA';

    public function handle(StagingBauBootstrapGuard $guard): int
    {
        if ($reason = $guard->failureReason()) {
            $this->error("Bootstrap BAU staging ditolak: {$reason}");

            return self::FAILURE;
        }

        if ($this->bauAccountExists()) {
            $this->error('Akun BAU sudah ada. Kelola akun berikutnya melalui dashboard BAU.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Perintah ini wajib dijalankan secara interaktif pada terminal VPS staging.');

            return self::FAILURE;
        }

        $this->warn('PERHATIAN: perintah ini hanya membuat satu akun BAU pengujian pada sifora_staging.');
        $this->warn('Akun ini bukan identitas atau persetujuan resmi pejabat kampus.');

        if (! $this->confirm('Lanjutkan membuat akun BAU pengujian pertama di VPS staging?', false)) {
            $this->info('Bootstrap dibatalkan. Tidak ada data yang dibuat.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama petugas BAU pengujian'));
        $loginId = trim((string) $this->ask('ID login'));
        $email = Str::lower(trim((string) $this->ask('Email')));
        $password = (string) $this->secret('Kata sandi awal (min. 12 karakter, huruf besar/kecil, angka, dan simbol)');
        $confirmation = (string) $this->secret('Ulangi kata sandi awal');

        $validator = Validator::make(compact('name', 'loginId', 'email', 'password', 'confirmation'), [
            'name' => ['required', 'string', 'max:255'],
            'loginId' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('users', 'login_id'),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => [
                'required',
                'string',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
                'same:confirmation',
            ],
        ], [
            'loginId.regex' => 'ID login hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'password.same' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $loginId, $email, $password): void {
                // Serializes concurrent first-account attempts on PostgreSQL.
                // The driver check only permits SQLite in the isolated test harness,
                // where the environment guard is replaced with a test double.
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::selectOne("select pg_advisory_xact_lock(hashtext('sifora:bootstrap-bau-staging'))");
                }

                if ($this->bauAccountExists()) {
                    throw new RuntimeException('Akun BAU sudah diinisialisasi oleh proses lain.');
                }

                $role = Role::findOrCreate('bau', 'web');
                if ($role->guard_name !== 'web') {
                    throw new RuntimeException('Role BAU tidak menggunakan guard web.');
                }

                $user = User::create([
                    'name' => $name,
                    'login_id' => $loginId,
                    'email' => $email,
                    'password' => $password,
                    'account_status' => 'active',
                    'must_change_password' => true,
                ]);
                $user->assignRole($role);
            });
        } catch (Throwable $exception) {
            report($exception);
            $this->error($exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Akun BAU staging gagal dibuat. Transaksi telah dibatalkan. Periksa log aplikasi.');

            return self::FAILURE;
        }

        $this->info('Akun BAU pengujian staging berhasil dibuat. Pengguna wajib mengganti kata sandi saat login pertama.');

        return self::SUCCESS;
    }

    private function bauAccountExists(): bool
    {
        return User::query()
            ->where(fn ($query) => $query
                ->where('role', 'bau')
                ->orWhereHas('roles', fn ($roles) => $roles->where('name', 'bau')))
            ->exists();
    }
}
