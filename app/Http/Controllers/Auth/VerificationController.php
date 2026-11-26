<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('dashboard')->with('status', 'Alamat email Anda berhasil diverifikasi!');
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        if (! \App\Support\EmailDeliveryGuard::isRecipientAllowed($request->user()->email)) {
            \App\Support\EmailDeliveryGuard::logBlocked('VerificationController.resend', $request->user()->email, 'Penerima tidak diizinkan oleh kebijakan pengiriman email.');

            return back()->with('status', 'Pengiriman email verifikasi belum dapat dilakukan pada konfigurasi saat ini. Hubungi petugas BAU bila memerlukan bantuan.');
        }

        $delivery = \App\Support\EmailDeliveryGuard::trackMailDelivery(
            fn () => $request->user()->sendEmailVerificationNotification(),
            'notification'
        );

        if ($delivery['outcome'] === 'blocked') {
            return back()->with('status', 'Pengiriman email verifikasi belum dapat dilakukan saat ini (batas jeda/kuota atau kebijakan aktif). Silakan coba lagi nanti atau hubungi petugas BAU.');
        }

        if ($delivery['outcome'] === 'simulated') {
            return back()->with('status', 'Permintaan verifikasi diproses pada transport simulasi (tidak dikirim melalui SMTP jaringan).');
        }

        return back()->with('status', 'Tautan verifikasi baru telah dikirimkan ke alamat email Anda.');
    }
}
