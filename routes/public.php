<?php

use App\Http\Controllers\DocumentVerificationController;
use App\Http\Controllers\GuestBookingController;
use App\Http\Controllers\GuestInvoiceController;
use App\Http\Controllers\PublicCalendarController;
use App\Http\Controllers\PublicMaintenanceController;
use App\Http\Controllers\SiforaController;
use App\Http\Controllers\StagingDemoAccessController;
use App\Http\Middleware\GuestPaymentReturnSignature;
use App\Http\Middleware\GuestSignedLink;
use Illuminate\Http\Request;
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
Route::get('/kalender', PublicCalendarController::class)->name('kalender');
Route::get('/panduan', [SiforaController::class, 'panduan'])->name('panduan');
Route::get('/panduan/pdf', [SiforaController::class, 'panduanPdf'])->name('panduan.pdf');
Route::get('/peminjaman/eksternal/demo-access', StagingDemoAccessController::class)
    ->middleware(['signed', 'throttle:10,1'])->name('staging.demo.access');
Route::get('/peminjaman/eksternal', [GuestBookingController::class, 'create'])->middleware('staging.demo')->name('guest.booking.create');
Route::post('/peminjaman/eksternal', [GuestBookingController::class, 'store'])->middleware(['staging.demo', 'throttle:guest-booking'])->name('guest.booking.store');
Route::get('/peminjaman/eksternal/email/{token}', [GuestBookingController::class, 'verifyEmail'])->middleware('throttle:10,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.email.verify');
Route::get('/peminjaman/eksternal/ketersediaan', [GuestBookingController::class, 'availability'])->middleware(['staging.demo', 'throttle:30,1'])->name('guest.booking.availability');
Route::get('/lacak', [GuestBookingController::class, 'trackIndex'])->middleware('throttle:20,1')->name('guest.track.index');
Route::post('/lacak/tautan-baru', [GuestBookingController::class, 'renewTracking'])->middleware('throttle:guest-track-renew')->name('guest.track.renew');
Route::get('/lacak/pembayaran/{invoice}/kembali', [GuestInvoiceController::class, 'paymentReturn'])
    ->middleware([GuestPaymentReturnSignature::class, 'throttle:30,1'])->name('guest.payment.return');
Route::get('/lacak/{token}', [GuestBookingController::class, 'track'])->middleware('throttle:60,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.track');
Route::get('/lacak/pribadi/{booking}', [GuestBookingController::class, 'trackByEmail'])->middleware([GuestSignedLink::class, 'throttle:30,1'])->name('guest.track.email');
Route::get('/lacak/{token}/revisi', [GuestBookingController::class, 'revisionForm'])->middleware('throttle:20,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.revision.edit');
Route::post('/lacak/{token}/revisi', [GuestBookingController::class, 'updateRevision'])->middleware('throttle:5,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.revision.update');
Route::get('/lacak/tagihan/{invoice}', [GuestInvoiceController::class, 'show'])->middleware(['signed', 'throttle:30,1'])->name('guest.invoice.show');
Route::get('/lacak/tagihan/{invoice}/pdf', [GuestInvoiceController::class, 'download'])->middleware(['signed', 'throttle:20,1'])->name('guest.invoice.download');
Route::post('/lacak/tagihan/{invoice}/bayar', [GuestInvoiceController::class, 'pay'])->middleware(['signed', 'throttle:15,1'])->name('guest.invoice.pay');
Route::post('/lacak/{token}/pembayaran', [GuestBookingController::class, 'preparePayment'])->middleware('throttle:15,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.payment.prepare');
Route::get('/lacak/{token}/dokumen/{document}', [GuestBookingController::class, 'download'])->middleware('throttle:30,1')->where('token', '[A-Za-z0-9]{48}')->name('guest.document.download');
Route::get('/lacak/dokumen/{booking}/{document}/unduh', [GuestBookingController::class, 'downloadPublicPermit'])->middleware([GuestSignedLink::class, 'throttle:30,1'])->name('guest.public.permit.download');
Route::get('/dokumen/verifikasi/{token}', [DocumentVerificationController::class, 'verify'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->name('document.verify');
Route::get('/fasilitas', [SiforaController::class, 'fasilitasIndex'])->name('fasilitas.index');
Route::get('/fasilitas/{facility?}', [SiforaController::class, 'fasilitasShow'])
    ->where('facility', '[A-Za-z0-9._-]+')
    ->name('fasilitas.show');

// routes/public.php
Route::get('/verifikasi', function (Request $request) {
    $token = $request->query('token');
    if ($token !== null) {
        abort_unless(is_string($token) && preg_match('/^[A-Za-z0-9]{32,64}$/D', $token), 422);

        return redirect()->route('document.verify', ['token' => $token, 'view' => 'html']);
    }

    return view('public.document-verification');
})->name('verifikasi');

Route::prefix('/laporan-maintenance')->name('maintenance.public.')->group(function () {
    Route::get('/', [PublicMaintenanceController::class, 'index'])->name('index');
    Route::post('/verifikasi', [PublicMaintenanceController::class, 'lookup'])
        ->middleware('throttle:15,1')
        ->name('lookup');
    Route::get('/tugas/{token}', [PublicMaintenanceController::class, 'show'])
        ->where('token', '[A-Za-z0-9_-]{24,120}')
        ->middleware('throttle:30,1')
        ->name('show');
    Route::post('/tugas/{token}/verifikasi', [PublicMaintenanceController::class, 'verifyToken'])
        ->where('token', '[A-Za-z0-9_-]{24,120}')
        ->middleware('throttle:15,1')
        ->name('verify');
    Route::post('/tugas/{token}/kirim', [PublicMaintenanceController::class, 'submit'])
        ->where('token', '[A-Za-z0-9_-]{24,120}')
        ->middleware('throttle:15,1')
        ->name('submit');
    Route::get('/foto/{photo}', [PublicMaintenanceController::class, 'photo'])
        ->name('photo');
});
