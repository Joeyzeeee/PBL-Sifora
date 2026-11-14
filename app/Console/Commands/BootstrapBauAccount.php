<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class BootstrapBauAccount extends Command
{
    protected $signature = 'sifora:bootstrap-bau';
    protected $description = 'Inisialisasi satu akun BAU pertama secara interaktif pada PostgreSQL development lokal';

    public function handle(): int
    {
        $connection = DB::connection();
        if (! app()->environment('local') || $connection->getDriverName() !== 'pgsql'
            || $connection->getConfig('host') !== '127.0.0.1' || $connection->getDatabaseName() !== 'sifora_dev') {
            $this->error('Perintah ini hanya tersedia pada PostgreSQL local sifora_dev di 127.0.0.1.');
            return self::FAILURE;
        }
        if (User::whereHas('roles', fn ($query) => $query->where('name', 'bau'))->exists()) {
            $this->error('Akun BAU sudah ada. Kelola akun berikutnya melalui dashboard BAU.');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama resmi petugas BAU'));
        $loginId = trim((string) $this->ask('ID login resmi'));
        $email = trim((string) $this->ask('Email resmi'));
        $password = (string) $this->secret('Kata sandi awal (minimal 12 karakter)');
        $confirmation = (string) $this->secret('Ulangi kata sandi awal');
        $data = compact('name', 'loginId', 'email', 'password', 'confirmation');
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'loginId' => ['required', 'string', 'max:80', Rule::unique('users', 'login_id')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:12', 'same:confirmation'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) $this->error($error);
            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $loginId, $email, $password): void {
            if (User::whereHas('roles', fn ($query) => $query->where('name', 'bau'))->exists()) {
                throw new \RuntimeException('Akun BAU sudah diinisialisasi.');
            }
            $user = User::create([
                'name' => $name, 'login_id' => $loginId, 'email' => $email,
                'password' => $password, 'account_status' => 'active', 'must_change_password' => true,
            ]);
            $user->assignRole(Role::findOrCreate('bau', 'web'));
        });
        $this->info('Akun BAU awal berhasil dibuat. Ganti kata sandi pada login pertama.');
        return self::SUCCESS;
    }
}
