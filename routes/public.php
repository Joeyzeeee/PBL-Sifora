<?php

use App\Http\Controllers\SiforaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute publik (tanpa login): landing page dan katalog fasilitas
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php. Nama route `fasilitas.show` sengaja memakai
| parameter opsional agar pemanggilan lama route('fasilitas.show') tanpa
| argumen di view lain tetap valid.
*/

Route::get('/', [SiforaController::class, 'home'])->name('home');
Route::get('/fasilitas', [SiforaController::class, 'fasilitasIndex'])->name('fasilitas.index');
Route::get('/fasilitas/{facility?}', [SiforaController::class, 'fasilitasShow'])
    ->where('facility', '[A-Za-z0-9._-]+')
    ->name('fasilitas.show');

// routes/public.php
Route::get('/verifikasi/{token}', function ($token) {
    return response('Halaman Verifikasi Dokumen Sifora');
})->name('verifikasi');