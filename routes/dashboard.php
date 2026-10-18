<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SiforaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard & Protected Application Routes
|--------------------------------------------------------------------------
| Semua route di sini dilindungi middleware `auth` dan `account.ready`.
| Pengalihan role dilakukan melalui `/dashboard` (DashboardController@index),
| dan tiap halaman role dilindungi oleh Spatie RoleMiddleware (`role:NAME`).
*/

Route::middleware(['auth', 'account.ready'])->group(function () {
    // Role Dispatcher
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Mahasiswa
    Route::get('/mahasiswa/dashboard', [DashboardController::class, 'mahasiswa'])
        ->middleware('role:student')
        ->name('mahasiswa.dashboard');

    // Dosen Pembina
    Route::get('/pembina/dashboard', [DashboardController::class, 'advisor'])
        ->middleware('role:advisor')
        ->name('advisor.dashboard');

    // BAU / Admin Sarpras
    Route::prefix('admin')->middleware('role:bau')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'bau'])->name('admin.dashboard');
        Route::get('/fasilitas', [SiforaController::class, 'adminFasilitas'])->name('admin.fasilitas');
        Route::get('/maintenance', [SiforaController::class, 'adminMaintenance'])->name('admin.maintenance');
        Route::get('/pengajuan', [SiforaController::class, 'adminPengajuan'])->name('admin.pengajuan');
        Route::get('/disposisi', [SiforaController::class, 'adminDisposisi'])->name('admin.disposisi');
        Route::get('/laporan', [SiforaController::class, 'adminLaporan'])->name('admin.laporan');
        Route::get('/approval', [SiforaController::class, 'adminApproval'])->name('admin.approval');
    });

    // Pimpinan (Direktur / Wadir)
    Route::get('/pimpinan/dashboard', [DashboardController::class, 'leadership'])
        ->middleware('role:leadership')
        ->name('leadership.dashboard');

    // Mitra Eksternal
    Route::prefix('mitra')->middleware('role:external')->group(function () {
        Route::get('/', [DashboardController::class, 'external'])->name('mitra.home');
        Route::get('/lacak', [SiforaController::class, 'mitraTrack'])->name('mitra.track');
    });

    // Fitur Peminjaman Terautentikasi
    Route::get('/peminjaman/buat', [SiforaController::class, 'peminjamanCreate'])->name('peminjaman.create');
    Route::get('/peminjaman/lacak', [SiforaController::class, 'peminjamanTrack'])->name('peminjaman.track');
    Route::get('/booking-documents/{document}', [\App\Http\Controllers\BookingDocumentController::class, 'download'])
        ->name('booking.documents.download');
    Route::get('/surat-izin', [SiforaController::class, 'suratIzin'])->name('surat.izin');
    Route::get('/verifikasi', [SiforaController::class, 'verifikasi'])->name('verifikasi');
});

