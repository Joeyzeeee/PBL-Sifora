<?php

use App\Http\Controllers\SiforaController;
use App\Http\Controllers\GuestBookingController;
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
Route::get('/panduan', [SiforaController::class, 'panduan'])->name('panduan');
Route::get('/panduan/pdf', [SiforaController::class, 'panduanPdf'])->name('panduan.pdf');
Route::get('/peminjaman/eksternal', [GuestBookingController::class, 'create'])->name('guest.booking.create');
Route::post('/peminjaman/eksternal', [GuestBookingController::class, 'store'])->middleware('throttle:5,1')->name('guest.booking.store');
Route::get('/peminjaman/eksternal/ketersediaan', [GuestBookingController::class, 'availability'])->middleware('throttle:30,1')->name('guest.booking.availability');
Route::get('/lacak', [GuestBookingController::class, 'trackIndex'])->middleware('throttle:20,1')->name('guest.track.index');
Route::get('/lacak/{token}', [GuestBookingController::class, 'track'])->middleware('throttle:60,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.track');
Route::post('/lacak/{token}/pembayaran', [GuestBookingController::class, 'preparePayment'])->middleware('throttle:3,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.payment.prepare');
Route::get('/lacak/{token}/dokumen/{document}', [GuestBookingController::class, 'download'])->middleware('throttle:30,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.document.download');
Route::get('/dokumen/verifikasi/{token}', [\App\Http\Controllers\DocumentVerificationController::class, 'verify'])
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->name('document.verify');
Route::get('/fasilitas', [SiforaController::class, 'fasilitasIndex'])->name('fasilitas.index');
Route::get('/fasilitas/{facility?}', [SiforaController::class, 'fasilitasShow'])
    ->where('facility', '[A-Za-z0-9._-]+')
    ->name('fasilitas.show');

// routes/public.php
// routes/public.php
Route::view('/verifikasi', 'sifora.verifikasi')->name('verifikasi');
