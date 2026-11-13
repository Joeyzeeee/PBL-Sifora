<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrahaRateController;
use App\Http\Controllers\Admin\BookingQueueController;
use App\Http\Controllers\Admin\FacilityCatalogController;
use App\Http\Controllers\Admin\MaintenanceController as AdminMaintenanceController;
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
        Route::get('/fasilitas', [FacilityCatalogController::class, 'index'])->name('admin.fasilitas');
        Route::get('/fasilitas/ekspor', [FacilityCatalogController::class, 'export'])->name('admin.fasilitas.export');
        Route::post('/fasilitas/kategori', [FacilityCatalogController::class, 'storeCategory'])->name('admin.fasilitas.categories.store');
        Route::post('/fasilitas', [FacilityCatalogController::class, 'store'])->name('admin.fasilitas.store');
        Route::patch('/fasilitas/{facility}', [FacilityCatalogController::class, 'update'])->name('admin.fasilitas.update');
        Route::post('/fasilitas/{facility}/tarif-harian', [GrahaRateController::class, 'store'])->name('admin.graha.rates.store');
        Route::post('/tagihan/{invoice}/kirim-ulang', [\App\Http\Controllers\GuestInvoiceController::class, 'resend'])->name('admin.invoices.resend');
        Route::post('/tagihan/{invoice}/void', [\App\Http\Controllers\GuestInvoiceController::class, 'void'])->name('admin.invoices.void');
        Route::post('/fasilitas/{facility}/gambar', [FacilityCatalogController::class, 'uploadImage'])->name('admin.fasilitas.images.store');
        Route::post('/fasilitas/{facility}/blokir', [FacilityCatalogController::class, 'storeBlock'])->name('admin.fasilitas.blocks.store');
        Route::post('/fasilitas/{facility}/blokir/{block}/lepas', [FacilityCatalogController::class, 'releaseBlock'])->name('admin.fasilitas.blocks.release');
        Route::get('/maintenance', [SiforaController::class, 'adminMaintenance'])->name('admin.maintenance');
        Route::get('/pengajuan', [BookingQueueController::class, 'index'])->name('admin.pengajuan');
        Route::get('/pengajuan/perlu-verifikasi', [BookingQueueController::class, 'verification'])->name('admin.pengajuan.verification');
        Route::get('/pengajuan/{booking}', [BookingQueueController::class, 'show'])->name('admin.pengajuan.show');
        Route::get('/disposisi', [BookingQueueController::class, 'dispositions'])->name('admin.disposisi');
        Route::get('/laporan', [SiforaController::class, 'adminLaporan'])->name('admin.laporan');
        Route::get('/approval', [BookingQueueController::class, 'approvals'])->name('admin.approval');

        // Modul Operasional & Maintenance
        Route::prefix('operasional-maintenance')->name('admin.maintenance.')->group(function () {
            Route::get('/kalender', [AdminMaintenanceController::class, 'calendar'])->name('calendar');
            Route::post('/blokir', [AdminMaintenanceController::class, 'storeBlock'])->name('blocks.store');
            Route::post('/blokir/{block}/lepas', [AdminMaintenanceController::class, 'releaseBlock'])->name('blocks.release');
            Route::patch('/fasilitas/{facility}/konfigurasi', [AdminMaintenanceController::class, 'updateFacilityConfig'])->name('facilities.config');

            Route::get('/jadwal-piket', [AdminMaintenanceController::class, 'shifts'])->name('shifts');
            Route::post('/petugas', [AdminMaintenanceController::class, 'storeStaff'])->name('staff.store');
            Route::patch('/petugas/{staff}', [AdminMaintenanceController::class, 'updateStaff'])->name('staff.update');
            Route::post('/jadwal-piket', [AdminMaintenanceController::class, 'storeShift'])->name('shifts.store');
            Route::patch('/jadwal-piket/{shift}', [AdminMaintenanceController::class, 'updateShift'])->name('shifts.update');
            Route::post('/jadwal-piket/{shift}/batal', [AdminMaintenanceController::class, 'cancelShift'])->name('shifts.cancel');

            Route::get('/penugasan', [AdminMaintenanceController::class, 'tasks'])->name('tasks');
            Route::get('/penugasan/{task}', [AdminMaintenanceController::class, 'showTask'])->name('tasks.show');
            Route::post('/penugasan/{task}/tetapkan', [AdminMaintenanceController::class, 'assignTask'])->name('tasks.assign');
            Route::post('/penugasan/{task}/ganti-petugas', [AdminMaintenanceController::class, 'reassignTask'])->name('tasks.reassign');
            Route::patch('/penugasan/{task}/durasi', [AdminMaintenanceController::class, 'adjustDuration'])->name('tasks.duration');
            Route::post('/penugasan-slot/{assignment}/token-ulang', [AdminMaintenanceController::class, 'regenerateToken'])->name('assignments.token_regenerate');
            Route::post('/penugasan-slot/{assignment}/cabut-token', [AdminMaintenanceController::class, 'revokeToken'])->name('assignments.token_revoke');

            Route::get('/laporan-verifikasi', [AdminMaintenanceController::class, 'reports'])->name('reports');
            Route::get('/laporan-verifikasi/{task}', [AdminMaintenanceController::class, 'showReport'])->name('reports.show');
            Route::post('/laporan-verifikasi/{task}/verifikasi', [AdminMaintenanceController::class, 'verifyTask'])->name('reports.verify');
            Route::post('/laporan-verifikasi/{task}/revisi', [AdminMaintenanceController::class, 'requestRevision'])->name('reports.revision');
            Route::post('/laporan-verifikasi/{task}/perbaikan', [AdminMaintenanceController::class, 'markRepairRequired'])->name('reports.repair');
            Route::post('/laporan-verifikasi/{task}/perpanjang-blokir', [AdminMaintenanceController::class, 'extendBlock'])->name('reports.extend_block');
        });
    });

    // Pimpinan (Direktur / Wadir)
    Route::get('/pimpinan/dashboard', [DashboardController::class, 'leadership'])
        ->middleware('role:leadership')
        ->name('leadership.dashboard');
    Route::post('/pimpinan/tarif-harian/{rate}/keputusan', [GrahaRateController::class, 'decide'])
        ->middleware('role:leadership')->name('leadership.graha.rates.decide');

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
