<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Pembaruan Kata Sandi - SIFORA Polinema</title>
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}"/>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/sifora/favicon-32x32.png') }}"/>
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/sifora/apple-touch-icon.png') }}"/>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/sifora/theme-config.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/sifora/theme.css') }}"/>

    <style>
        body {
            background: #8b9eb2 url('{{ asset('assets/sifora/landing/background.webp') }}') center center / cover fixed no-repeat !important;
            background-attachment: fixed !important;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 text-on-surface">

    <div class="w-full max-w-lg bg-white/75 backdrop-blur-2xl border border-white/80 rounded-3xl p-6 sm:p-10 shadow-[0_20px_50px_-20px_rgba(15,23,42,0.15)] flex flex-col gap-6">
        
        <!-- Header -->
        <div class="flex flex-col items-center text-center gap-2">
            <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-1">
                <span class="material-symbols-outlined text-[28px]">lock_reset</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-on-surface">
                {{ $isForced ? 'Wajib Mengganti Kata Sandi' : 'Perbarui Kata Sandi' }}
            </h1>
            <p class="text-sm text-on-surface-variant max-w-sm">
                @if($isForced)
                    Akun Anda saat ini menggunakan kata sandi sementara. Demi keamanan, Anda harus membuat kata sandi baru pribadi sebelum melanjutkan.
                @else
                    Ubah kata sandi akun SIFORA Anda secara berkala untuk menjaga keamanan perizinan sarana.
                @endif
            </p>
        </div>

        @if($isForced)
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
                <span class="material-symbols-outlined text-[18px] text-amber-600 flex-shrink-0 mt-0.5">security</span>
                <div class="flex flex-col gap-1">
                    <span class="font-bold">Ketentuan Keamanan Sandi Baru:</span>
                    <ul class="list-disc pl-4 space-y-0.5">
                        <li>Minimal 8 karakter mengandung huruf dan angka.</li>
                        <li>Tidak boleh menggunakan NIM atau ID Pegawai Anda.</li>
                        <li>Tidak boleh sama dengan kata sandi sementara saat ini.</li>
                    </ul>
                </div>
            </div>
        @endif

        @if(session('warning'))
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                {{ session('warning') }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST" class="flex flex-col gap-4">
            @csrf

            <!-- Current Password -->
            <div class="flex flex-col gap-1.5">
                <label for="current_password" class="text-xs font-semibold uppercase tracking-wider text-on-surface">
                    Kata Sandi Saat Ini / Sementara *
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">key</span>
                    <input type="password" name="current_password" id="current_password" required autofocus
                        placeholder="Masukkan kata sandi saat ini"
                        class="w-full h-11 pl-11 pr-4 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('current_password') border-error @enderror"/>
                </div>
                @error('current_password') <span class="text-xs text-error">{{ $message }}</span> @enderror
            </div>

            <!-- New Password -->
            <div class="flex flex-col gap-1.5">
                <label for="password" class="text-xs font-semibold uppercase tracking-wider text-on-surface">
                    Kata Sandi Baru *
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">lock</span>
                    <input type="password" name="password" id="password" required
                        placeholder="Minimal 8 karakter huruf & angka"
                        class="w-full h-11 pl-11 pr-4 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('password') border-error @enderror"/>
                </div>
                @error('password') <span class="text-xs text-error">{{ $message }}</span> @enderror
            </div>

            <!-- Confirmation -->
            <div class="flex flex-col gap-1.5">
                <label for="password_confirmation" class="text-xs font-semibold uppercase tracking-wider text-on-surface">
                    Ulangi Kata Sandi Baru *
                </label>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">lock_clock</span>
                    <input type="password" name="password_confirmation" id="password_confirmation" required
                        placeholder="Ketik ulang kata sandi baru"
                        class="w-full h-11 pl-11 pr-4 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                </div>
            </div>

            <button type="submit" class="w-full h-11 bg-secondary text-on-secondary rounded-xl font-label-lg font-semibold shadow-md hover:bg-secondary-container transition-all flex items-center justify-center gap-2 mt-2">
                <span>Simpan Kata Sandi Baru</span>
                <span class="material-symbols-outlined text-[18px]">check</span>
            </button>
        </form>

        <!-- Logout Action if forced -->
        <div class="pt-4 border-t border-surface-container-high/60 flex items-center justify-center text-xs">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="text-on-surface-variant hover:text-error transition-colors flex items-center gap-1.5 font-medium">
                    <span class="material-symbols-outlined text-[16px]">logout</span>
                    <span>Keluar dan lanjutkan nanti</span>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
