<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim($request->email));
        if (! $request->filled('website_url')) {
            $user = User::where('email', $email)->first();

            if ($user && $user->hasRole('external')) {
                try {
                    \App\Support\EmailDeliveryGuard::trackMailDelivery(
                        fn () => Password::broker()->sendResetLink(['email' => $email]),
                        'notification'
                    );
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }

        // Response non-enumerating: tidak membocorkan keberadaan akun, peran internal/eksternal, atau status kuota/kebijakan email.
        $message = \App\Support\ProductionDemo::enabled()
            ? 'Permintaan diproses. Jika alamat email terdaftar untuk pemulihan mandiri dan kuota layanan email tersedia, instruksi reset akan diproses. Untuk akun civitas kampus atau kendala akses demonstrasi, hubungi petugas BAU.'
            : 'Permintaan diproses. Jika alamat email tersebut terdaftar untuk pemulihan mandiri dan layanan email tersedia, tautan reset kata sandi akan dikirimkan.';

        return back()->with('status', $message);
    }

    public function showResetForm(Request $request, ?string $token = null): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ], [
            'token.required' => 'Token reset tidak ditemukan.',
            'email.required' => 'Alamat email wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi baru minimal 8 karakter dan mengandung huruf serta angka.',
        ]);

        $user = User::where('email', Str::lower(trim($request->email)))->first();
        if ($user && ! $user->hasRole('external')) {
            return back()->withErrors([
                'email' => 'Akun internal tidak didukung untuk reset via email.',
            ]);
        }

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'must_change_password' => false,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
