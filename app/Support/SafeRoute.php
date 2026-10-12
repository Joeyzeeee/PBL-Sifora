<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * URL ke route milik modul lain (login, register, peminjaman.*, dst.).
 * Memakai "#" bila route belum terdaftar, sehingga halaman publik tidak error
 * selama branch anggota lain belum di-merge.
 */
final class SafeRoute
{
    public static function to(string $name, array $parameters = []): string
    {
        return Route::has($name) ? route($name, $parameters) : '#';
    }
}