<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command?->warn('SIFORA tidak mengisi data operasional otomatis. Masukkan akun, organisasi, fasilitas, tarif, dan petugas melalui UI berotorisasi.');
    }
}
