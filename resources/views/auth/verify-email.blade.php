<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Verifikasi Email - SIFORA Polinema</title>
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

    <div class="w-full max-w-lg bg-white/75 backdrop-blur-2xl border border-white/80 rounded-3xl p-6 sm:p-10 shadow-[0_20px_50px_-20px_rgba(15,23,42,0.15)] flex flex-col gap-6 text-center items-center">
        
        <div class="w-14 h-14 rounded-2xl bg-secondary/10 text-secondary flex items-center justify-center">
            <span class="material-symbols-outlined text-[32px]">mark_email_unread</span>
        </div>

        <div class="flex flex-col gap-2">
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-on-surface">Verifikasi Alamat Email Anda</h1>
            <p class="text-sm text-on-surface-variant max-w-sm">
                Terima kasih telah mendaftar sebagai mitra SIFORA! Tautan verifikasi telah kami kirimkan ke alamat email Anda:
            </p>
            <div class="py-2 px-4 bg-surface-container rounded-xl font-mono text-sm text-secondary font-bold inline-block self-center">
                {{ auth()->user()?->email }}
            </div>
            <p class="text-xs text-on-surface-variant max-w-sm mt-1">
                Silakan periksa kotak masuk atau folder spam email Anda dan klik tautan untuk mengaktifkan akses peminjaman fasilitas.
            </p>
        </div>

        @if (session('status'))
            <div class="w-full p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-[18px] text-emerald-600">check_circle</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <div class="flex flex-col sm:flex-row items-center gap-3 w-full pt-2">
            <form method="POST" action="{{ route('verification.send') }}" class="w-full sm:flex-1">
                @csrf
                <button type="submit" class="w-full h-11 bg-secondary text-on-secondary rounded-xl text-xs font-semibold shadow hover:bg-secondary-container transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>Kirim Ulang Email</span>
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="w-full sm:flex-1">
                @csrf
                <button type="submit" class="w-full h-11 bg-surface-container-low text-on-surface rounded-xl text-xs font-semibold border border-outline-variant/60 hover:bg-surface-container transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">logout</span>
                    <span>Keluar Akun</span>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
