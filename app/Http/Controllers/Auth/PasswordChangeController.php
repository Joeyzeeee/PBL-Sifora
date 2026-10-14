<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function showChangeForm(Request $request): View
    {
        return view('auth.password-change', [
            'user' => $request->user(),
            'isForced' => (bool) $request->user()?->must_change_password,
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi baru minimal harus 8 karakter dan mengandung huruf dan angka.',
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Kata sandi baru tidak boleh sama dengan kata sandi saat ini atau kata sandi sementara.',
            ]);
        }

        if ($user->login_id && strcasecmp($validated['password'], $user->login_id) === 0) {
            return back()->withErrors([
                'password' => 'Kata sandi tidak boleh menggunakan NIM atau ID Pegawai Anda demi keamanan akun.',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        return redirect()->route('dashboard')->with('status', 'Kata sandi berhasil diperbarui. Selamat datang di SIFORA.');
    }
}
