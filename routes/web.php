<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB; // 1. Import facade DB di sini
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\PaymentWebhookController;
use App\Models\GeneratedDocument;
use App\Models\User;

// Rute publik (landing & katalog fasilitas) dipisah ke routes/public.php.
require __DIR__.'/public.php';
require __DIR__.'/auth.php';
require __DIR__.'/dashboard.php';

// Rute untuk memproses persetujuan approval
Route::post('/approvals/{approval}/process', [ApprovalController::class, 'process'])->middleware(['auth', 'account.ready'])->name('approval.process');

// Rute untuk webhook pembayaran Midtrans
Route::post('/midtrans/webhook', [PaymentWebhookController::class, 'handle']);

Route::get('surat-izin/{id?}', fn () => redirect()->route('guest.track.index'))->name('surat-izin.show');

// Fallback penyajian berkas publik storage
Route::get('/storage/{path}', function (string $path) {
    if (! \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        abort(404);
    }
    return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
})->where('path', '.*')->name('storage.local');

