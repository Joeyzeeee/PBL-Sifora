<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ExternalProfile;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class ExternalRegisterController extends Controller
{
    public function showRegistrationForm(): View|RedirectResponse
    {
        abort_unless(config('sifora.allow_external_registration'), 404);

        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        abort_unless(config('sifora.allow_external_registration'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'identity_type' => ['required', 'string', 'in:ktp,sim,paspor,other'],
            'identity_number' => ['required', 'string', 'max:100'],
            'institution_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal harus 8 karakter dan mengandung huruf dan angka.',
            'identity_type.required' => 'Pilih jenis identitas pemohon.',
            'identity_number.required' => 'Nomor identitas (NIK/SIM/Paspor) wajib diisi.',
        ]);

        // Ensure Spatie external role exists
        Role::findOrCreate('external', 'web');

        $user = DB::transaction(function () use ($validated) {
            $createdUser = User::create([
                'name' => $validated['name'],
                'email' => Str::lower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
                'phone' => $validated['phone'] ?? null,
                'account_status' => 'active',
                'must_change_password' => false,
                'login_id' => null,
            ]);

            ExternalProfile::create([
                'user_id' => $createdUser->id,
                'identity_type' => $validated['identity_type'],
                'identity_number' => $validated['identity_number'],
                'institution_name' => $validated['institution_name'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);

            $createdUser->assignRole('external');

            return $createdUser;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->route('mitra.home')->with('status', 'Pendaftaran akun mitra eksternal berhasil.');
    }
}
