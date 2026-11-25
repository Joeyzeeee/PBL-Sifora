<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ProductionBauBootstrapGuard;
use App\Support\SystemRoles;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

/** Bootstraps the first official BAU administrator account on a clean production database. */
class BootstrapBauProductionAccount extends Command
{
    protected $signature = 'sifora:bootstrap-bau-production';

    protected $description = 'Inisialisasi satu akun administrator BAU pertama khusus PostgreSQL production SIFORA';

    public function handle(ProductionBauBootstrapGuard $guard): int
    {
        if ($reason = $guard->failureReason()) {
            $this->error("Bootstrap BAU production ditolak: {$reason}");

            return self::FAILURE;
        }

        if ($this->bauAccountExists()) {
            $this->error('Akun administrator BAU pertama sudah ada. Kelola akun berikutnya melalui dashboard BAU.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Perintah ini wajib dijalankan secara interaktif di terminal agar kredensial tidak melewati argumen atau shell history.');

            return self::FAILURE;
        }

        $this->warn('PERHATIAN: perintah ini hanya untuk inisialisasi SATU administrator BAU pertama pada sifora_production.');
        $this->warn('Gunakan identitas pejabat/petugas BAU resmi, bukan akun demo, mahasiswa palsu, atau data pengujian.');

        $name = trim((string) $this->ask('Nama resmi administrator BAU'));
        $loginId = trim((string) $this->ask('ID login resmi (NIP / ID Pegawai, tanpa spasi atau @)'));
        $email = Str::lower(trim((string) $this->ask('Email resmi institusi/petugas')));
        $authority = trim((string) $this->ask('Unit / dasar penugasan resmi administrator BAU'));
        $password = (string) $this->secret('Kata sandi awal (min. 12 karakter, huruf besar/kecil, angka, dan simbol)');
        $confirmation = (string) $this->secret('Ulangi kata sandi awal');

        $validator = Validator::make(compact('name', 'loginId', 'email', 'authority', 'password', 'confirmation'), [
            'name' => ['required', 'string', 'max:255'],
            'loginId' => [
                'required',
                'string',
                'max:80',
                'regex:/^[A-Za-z0-9._-]+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::whereRaw('LOWER(login_id) = ?', [Str::lower((string) $value)])->exists()) {
                        $fail('ID login sudah terdaftar.');
                    }
                },
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::whereRaw('LOWER(email) = ?', [Str::lower((string) $value)])->exists()) {
                        $fail('Email sudah terdaftar.');
                    }
                },
            ],
            'authority' => ['required', 'string', 'min:3', 'max:120'],
            'password' => [
                'required',
                'string',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
                'same:confirmation',
                function (string $attribute, mixed $value, \Closure $fail) use ($loginId): void {
                    if (strcasecmp((string) $value, $loginId) === 0) {
                        $fail('Kata sandi awal tidak boleh sama dengan ID login.');
                    }
                },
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

        if (! $this->confirm(
            "Konfirmasi pembuatan administrator BAU pertama '{$name}' ({$loginId} / {$email}, dasar: '{$authority}') pada sifora_production?",
            false,
        )) {
            $this->info('Bootstrap dibatalkan. Tidak ada data yang dibuat.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $loginId, $email, $authority, $password): void {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    DB::selectOne("select pg_advisory_xact_lock(hashtext('sifora:bootstrap-bau-production'))");
                }

                if ($this->bauAccountExists()) {
                    throw new RuntimeException('Akun administrator BAU sudah diinisialisasi oleh proses lain.');
                }

                SystemRoles::ensureCoreRoles();
                $role = Role::findByName('bau', 'web');
                if ($role->guard_name !== 'web') {
                    throw new RuntimeException('Role BAU tidak menggunakan guard web.');
                }

                $user = User::create([
                    'name' => $name,
                    'login_id' => $loginId,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'account_status' => 'active',
                    'must_change_password' => true,
                    'email_verified_at' => now(),
                ]);
                $user->syncRoles([$role]);

                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'production.bau_bootstrapped',
                    'subject_type' => User::class,
                    'subject_id' => $user->id,
                    'description' => "Inisialisasi administrator BAU pertama (dasar penugasan: {$authority}).",
                    'ip_address' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if (! $exception instanceof RuntimeException) {
                report($exception);
            }
            $this->error($exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'Akun administrator BAU production gagal dibuat. Transaksi telah dibatalkan.');

            return self::FAILURE;
        }

        $this->info('Akun administrator BAU pertama berhasil dibuat pada sifora_production.');
        $this->info('Pengguna wajib mengganti kata sandi awal pada login pertama.');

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
