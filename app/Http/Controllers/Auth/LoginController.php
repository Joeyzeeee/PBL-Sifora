<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login_type' => ['nullable', 'string', 'in:internal,external'],
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'identifier.required' => 'Identitas masuk (NIM / NIP / Email) wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $rawIdentifier = trim($validated['identifier']);
        $throttleKey = 'login:'.Str::lower($rawIdentifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('identifier', 'login_type', 'remember'))
                ->withErrors([
                    'identifier' => "Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$seconds} detik.",
                ]);
        }

        $loginType = $validated['login_type'] ?? null;
        if (! $loginType) {
            $loginType = str_contains($rawIdentifier, '@') ? 'external' : 'internal';
        }

        $user = null;

        if ($loginType === 'external') {
            $user = User::where('email', Str::lower($rawIdentifier))->first();

            if ($user && ! $user->hasRole('external')) {
                RateLimiter::hit($throttleKey, 60);
                return back()
                    ->withInput($request->only('identifier', 'login_type', 'remember'))
                    ->withErrors([
                        'identifier' => 'Akun civitas kampus harus masuk melalui tab Civitas Polinema menggunakan NIM/NIP.',
                    ]);
            }

            if ($user && ! $user->externalProfile()->exists()) {
                RateLimiter::hit($throttleKey, 60);
                return back()
                    ->withInput($request->only('identifier', 'login_type', 'remember'))
                    ->withErrors([
                        'identifier' => 'Profil akun mitra eksternal tidak lengkap. Silakan hubungi administrator.',
                    ]);
            }
        } else {
            $user = User::where('login_id', $rawIdentifier)->first();

            if (! $user && ! str_contains($rawIdentifier, '@')) {
                // If not found by login_id, check if someone typed their ID case-insensitively
                $user = User::whereRaw('LOWER(login_id) = ?', [Str::lower($rawIdentifier)])->first();
            }

            if ($user && $user->hasRole('external')) {
                RateLimiter::hit($throttleKey, 60);
                return back()
                    ->withInput($request->only('identifier', 'login_type', 'remember'))
                    ->withErrors([
                        'identifier' => 'Akun mitra eksternal harus masuk melalui tab Mitra Eksternal menggunakan email.',
                    ]);
            }
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput($request->only('identifier', 'login_type', 'remember'))
                ->withErrors([
                    'identifier' => 'Identitas login atau kata sandi tidak sesuai.',
                ]);
        }

        if ($user->account_status !== 'active') {
            RateLimiter::hit($throttleKey, 60);
            return back()
                ->withInput($request->only('identifier', 'login_type', 'remember'))
                ->withErrors([
                    'identifier' => 'Akun Anda dinonaktifkan atau diblokir. Silakan hubungi administrator kampus/BAU.',
                ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->hasRole('external') && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($user->must_change_password) {
            return redirect()->route('password.change')->with('warning', 'Kata sandi Anda bersifat sementara dan harus diganti sebelum melanjutkan.');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah berhasil keluar.');
    }
}
