<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\BookingQueueController;
use App\Http\Controllers\SiforaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard & Protected Application Routes
|--------------------------------------------------------------------------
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
        Route::get('/pengajuan', [BookingQueueController::class, 'index'])->name('admin.pengajuan');
        Route::get('/pengajuan/perlu-verifikasi', [BookingQueueController::class, 'verification'])->name('admin.pengajuan.verification');
        Route::get('/pengajuan/{booking}', [BookingQueueController::class, 'show'])->name('admin.pengajuan.show');
        Route::get('/disposisi', [BookingQueueController::class, 'dispositions'])->name('admin.disposisi');
        Route::get('/laporan', [SiforaController::class, 'adminLaporan'])->name('admin.laporan');
        Route::get('/approval', [BookingQueueController::class, 'approvals'])->name('admin.approval');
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
    
    // Route tunggal untuk download dokumen (mengarah ke Controller)
    Route::get('/booking-documents/{document}', [\App\Http\Controllers\BookingDocumentController::class, 'download'])
        ->name('booking.documents.download');

    Route::get('/persetujuan/{approval}', [\App\Http\Controllers\ApprovalController::class, 'show'])
        ->name('approval.review');

    Route::get('/surat-izin', [SiforaController::class, 'suratIzin'])->name('surat.izin');
    Route::get('/verifikasi', [SiforaController::class, 'verifikasi'])->name('verifikasi');
});
