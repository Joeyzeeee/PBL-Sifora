<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GrahaRateController;
use App\Http\Controllers\Admin\BookingQueueController;
use App\Http\Controllers\Admin\FacilityCatalogController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\OrganizationAuthorityController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\MaintenanceController as AdminMaintenanceController;
use App\Http\Controllers\SiforaController;
use App\Http\Controllers\StudentOrganizationDraftController;
use App\Http\Controllers\OrganizationApprovalQueueController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dashboard & Protected Application Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'account.ready'])->group(function () {
    Route::get('/persetujuan-organisasi', [OrganizationApprovalQueueController::class, 'index'])
        ->name('organization.approvals.index');
    Route::get('/persetujuan-fasilitas', [OrganizationApprovalQueueController::class, 'index'])
        ->name('facility.approvals.index');
    Route::post('/persetujuan-organisasi/{booking}/rekonsiliasi', [OrganizationApprovalQueueController::class, 'reconcile'])
        ->middleware('role:bau')->name('organization.approvals.reconcile');
    // Role Dispatcher
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Mahasiswa
    Route::get('/mahasiswa/dashboard', [DashboardController::class, 'mahasiswa'])
        ->middleware('role:student')
        ->name('mahasiswa.dashboard');
    Route::get('/mahasiswa/draf-organisasi', [StudentOrganizationDraftController::class, 'index'])
        ->middleware('role:student')->name('student.organization-drafts.index');
    Route::post('/mahasiswa/draf-organisasi', [StudentOrganizationDraftController::class, 'store'])
        ->middleware('role:student')->name('student.organization-drafts.store');

    // Dosen Pembina
    Route::get('/pembina/dashboard', [DashboardController::class, 'advisor'])
        ->middleware('role:advisor')
        ->name('advisor.dashboard');

    // BAU / Admin Sarpras
    Route::prefix('admin')->middleware('role:bau')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'bau'])->name('admin.dashboard');
        Route::get('/akun', [AccountController::class, 'index'])->name('admin.accounts.index');
        Route::post('/akun', [AccountController::class, 'store'])->name('admin.accounts.store');
        Route::get('/akun/{user}/riwayat', [AccountController::class, 'history'])->name('admin.accounts.history');
        Route::patch('/akun/{user}', [AccountController::class, 'update'])->name('admin.accounts.update');
        Route::get('/organisasi', [OrganizationController::class, 'index'])->name('admin.organizations.index');
        Route::post('/organisasi', [OrganizationController::class, 'store'])->name('admin.organizations.store');
        Route::patch('/organisasi/{organization}', [OrganizationController::class, 'update'])->name('admin.organizations.update');
        Route::post('/organisasi/{organization}/anggota', [OrganizationController::class, 'storeMember'])->name('admin.organizations.members.store');
        Route::post('/organisasi/{organization}/anggota/{member}/nonaktifkan', [OrganizationController::class, 'deactivateMember'])->name('admin.organizations.members.deactivate');
        Route::get('/organisasi/kewenangan', [OrganizationAuthorityController::class, 'index'])->name('admin.organizations.authorities.index');
        Route::post('/organisasi/kewenangan/periode', [OrganizationAuthorityController::class, 'storeTerm'])->name('admin.organizations.authorities.terms.store');
        Route::post('/organisasi/kewenangan/periode/{term}/tutup', [OrganizationAuthorityController::class, 'closeTerm'])->name('admin.organizations.authorities.terms.close');
        Route::post('/organisasi/kewenangan/jabatan', [OrganizationAuthorityController::class, 'storePosition'])->name('admin.organizations.authorities.positions.store');
        Route::post('/organisasi/kewenangan/jabatan/{position}/cabut', [OrganizationAuthorityController::class, 'revokePosition'])->name('admin.organizations.authorities.positions.revoke');
        Route::post('/organisasi/kewenangan/mandat', [OrganizationAuthorityController::class, 'storeMandate'])->name('admin.organizations.authorities.mandates.store');
        Route::post('/organisasi/kewenangan/mandat/{mandate}/cabut', [OrganizationAuthorityController::class, 'revokeMandate'])->name('admin.organizations.authorities.mandates.revoke');
        Route::get('/fasilitas', [FacilityCatalogController::class, 'index'])->name('admin.fasilitas');
        Route::get('/fasilitas/ekspor', [FacilityCatalogController::class, 'export'])->name('admin.fasilitas.export');
        Route::post('/fasilitas/kategori', [FacilityCatalogController::class, 'storeCategory'])->name('admin.fasilitas.categories.store');
        Route::post('/fasilitas', [FacilityCatalogController::class, 'store'])->name('admin.fasilitas.store');
        Route::patch('/fasilitas/{facility}', [FacilityCatalogController::class, 'update'])->name('admin.fasilitas.update');
        Route::delete('/fasilitas/{facility}', [FacilityCatalogController::class, 'destroy'])->name('admin.fasilitas.destroy');
        Route::post('/fasilitas/{facility}/tarif-harian', [GrahaRateController::class, 'store'])->name('admin.graha.rates.store');
        Route::get('/tarif-sewa', function () {
            $graha = \App\Models\Facility::query()->where('code', config('sifora.graha_facility_code'))->first();

            return $graha
                ? redirect()->route('admin.fasilitas', ['edit' => $graha->code])
                : redirect()->route('admin.fasilitas')->with('warning', 'Fasilitas Graha belum terdaftar. Tambahkan fasilitas sebelum mengatur tarif.');
        })->name('admin.graha.rates.index');
        Route::post('/tagihan/{invoice}/kirim-ulang', [\App\Http\Controllers\GuestInvoiceController::class, 'resend'])->middleware('throttle:20,1')->name('admin.invoices.resend');
        Route::post('/pengajuan/{booking}/pulihkan-invoice', [\App\Http\Controllers\GuestInvoiceController::class, 'recover'])->name('admin.invoices.recover');
        Route::post('/tagihan/{invoice}/void', [\App\Http\Controllers\GuestInvoiceController::class, 'void'])->name('admin.invoices.void');
        Route::post('/fasilitas/{facility}/gambar', [FacilityCatalogController::class, 'uploadImage'])->name('admin.fasilitas.images.store');
        Route::delete('/fasilitas/{facility}/gambar/{image}', [FacilityCatalogController::class, 'destroyImage'])->name('admin.fasilitas.images.destroy');
        Route::post('/fasilitas/{facility}/gambar/{image}/utama', [FacilityCatalogController::class, 'setPrimaryImage'])->name('admin.fasilitas.images.primary');
        Route::post('/fasilitas/{facility}/blokir', [FacilityCatalogController::class, 'storeBlock'])->name('admin.fasilitas.blocks.store');
        Route::post('/fasilitas/{facility}/blokir/{block}/lepas', [FacilityCatalogController::class, 'releaseBlock'])->name('admin.fasilitas.blocks.release');
        Route::get('/maintenance', [SiforaController::class, 'adminMaintenance'])->name('admin.maintenance');
        Route::get('/pengajuan', [BookingQueueController::class, 'index'])->name('admin.pengajuan');
        Route::get('/pengajuan/perlu-verifikasi', [BookingQueueController::class, 'verification'])->name('admin.pengajuan.verification');
        Route::get('/pengajuan/{booking}', [BookingQueueController::class, 'show'])->name('admin.pengajuan.show');
        Route::get('/disposisi', [BookingQueueController::class, 'dispositions'])->name('admin.disposisi');
        Route::get('/laporan', [ReportController::class, 'index'])->name('admin.laporan');
        Route::get('/approval', [BookingQueueController::class, 'approvals'])->name('admin.approval');

        // Modul Operasional & Maintenance
        Route::prefix('operasional-maintenance')->name('admin.maintenance.')->group(function () {
            Route::get('/otomatis', [AdminMaintenanceController::class, 'automatic'])->name('automatic');
            Route::post('/otomatis/{task}/siap', [AdminMaintenanceController::class, 'markReadyAutomatic'])->name('automatic.ready');
            Route::post('/otomatis/{task}/perpanjang', [AdminMaintenanceController::class, 'extendAutomatic'])->name('automatic.extend');
            Route::post('/otomatis/{task}/perbaikan', [AdminMaintenanceController::class, 'markRepairAutomatic'])->name('automatic.repair');
            Route::get('/kalender', [AdminMaintenanceController::class, 'calendar'])->name('calendar');
            Route::post('/blokir', [AdminMaintenanceController::class, 'storeBlock'])->name('blocks.store');
            Route::post('/blokir/{block}/lepas', [AdminMaintenanceController::class, 'releaseBlock'])->name('blocks.release');
            Route::post('/penugasan/{task}/pulihkan-blokir-historis', [AdminMaintenanceController::class, 'dismissInvalidLegacyTask'])->name('tasks.dismiss_invalid_legacy');
            Route::patch('/fasilitas/{facility}/konfigurasi', [AdminMaintenanceController::class, 'updateFacilityConfig'])->name('facilities.config');

            Route::get('/jadwal-piket', [AdminMaintenanceController::class, 'shifts'])->name('shifts');
            Route::get('/petugas', [AdminMaintenanceController::class, 'staff'])->name('staff');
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

    Route::get('/surat-izin', fn () => redirect()->route('peminjaman.track'))->name('surat.izin');
});
