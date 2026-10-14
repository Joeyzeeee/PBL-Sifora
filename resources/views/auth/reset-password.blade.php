<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Setel Ulang Kata Sandi - SIFORA Polinema</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('js/sifora/theme-config.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/sifora/theme.css') }}"/>

    <style>
        body {
            background: radial-gradient(800px 480px at 8% -6%, rgba(99, 102, 241, 0.15), transparent 62%),
                        radial-gradient(700px 420px at 100% 100%, rgba(45, 212, 191, 0.12), transparent 60%),
                        #f4f5fb;
            background-attachment: fixed;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 text-on-surface">

    <div class="w-full max-w-lg bg-surface-container-lowest/95 backdrop-blur-xl border border-outline-variant/60 rounded-3xl p-6 sm:p-10 shadow-[0_20px_50px_-20px_rgba(30,27,75,0.15)] flex flex-col gap-6">
        
        <div class="flex flex-col items-center text-center gap-2">
            <div class="w-12 h-12 rounded-2xl bg-secondary/10 text-secondary flex items-center justify-center mb-1">
                <span class="material-symbols-outlined text-[28px]">lock</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-on-surface">Setel Ulang Kata Sandi</h1>
            <p class="text-sm text-on-surface-variant max-w-sm">Buat kata sandi baru untuk akun mitra eksternal Anda.</p>
        </div>

        <form action="{{ route('password.store') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="flex flex-col gap-1.5">
                <label for="email" class="text-xs font-semibold uppercase tracking-wider text-on-surface">Email *</label>
                <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required readonly
                    class="w-full h-11 px-4 bg-surface-container rounded-xl text-sm border border-outline-variant/50 focus:outline-none"/>
                @error('email') <span class="text-xs text-error">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="password" class="text-xs font-semibold uppercase tracking-wider text-on-surface">Kata Sandi Baru *</label>
                <input type="password" name="password" id="password" required autofocus
                    placeholder="Minimal 8 karakter huruf & angka"
                    class="w-full h-11 px-4 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('password') border-error @enderror"/>
                @error('password') <span class="text-xs text-error">{{ $message }}</span> @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="password_confirmation" class="text-xs font-semibold uppercase tracking-wider text-on-surface">Konfirmasi Kata Sandi Baru *</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required
                    placeholder="Ulangi kata sandi baru"
                    class="w-full h-11 px-4 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
            </div>

            <button type="submit" class="w-full h-11 bg-secondary text-on-secondary rounded-xl font-label-lg font-semibold shadow-md hover:bg-secondary-container transition-all flex items-center justify-center gap-2 mt-2">
                <span>Simpan dan Masuk</span>
                <span class="material-symbols-outlined text-[18px]">check</span>
            </button>
        </form>

        <div class="pt-4 border-t border-surface-container-high/60 flex items-center justify-center text-xs">
            <a href="{{ route('login') }}" class="font-medium text-secondary hover:underline flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Halaman Masuk</span>
            </a>
        </div>
    </div>
</body>
</html>
