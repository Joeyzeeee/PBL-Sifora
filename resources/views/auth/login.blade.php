<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Masuk - SIFORA Polinema</title>
    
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

    <div class="w-full max-w-lg bg-surface-container-lowest/90 backdrop-blur-xl border border-outline-variant/60 rounded-3xl p-6 sm:p-10 shadow-[0_20px_50px_-20px_rgba(30,27,75,0.15)] flex flex-col gap-6">
        
        <!-- Header -->
        <div class="flex flex-col items-center text-center gap-2">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 mb-1 group">
                <img alt="Logo Polinema SIFORA" class="h-10 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/>
                <div class="flex flex-col text-left">
                    <span class="font-headline-sm text-2xl font-extrabold tracking-tight text-primary">SIFORA</span>
                    <span class="text-[11px] font-semibold text-secondary uppercase tracking-wider leading-none">Politeknik Negeri Malang</span>
                </div>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-on-surface">Masuk ke Sistem Sarana Kampus</h1>
            <p class="text-sm text-on-surface-variant max-w-sm">Pilih kategori akun Anda untuk mengakses peminjaman fasilitas terpadu.</p>
        </div>

        <!-- Status Alerts -->
        @if (session('status'))
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2.5">
                <span class="material-symbols-outlined text-[18px] text-emerald-600">check_circle</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->has('identifier'))
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-start gap-2.5">
                <span class="material-symbols-outlined text-[18px] text-rose-600 flex-shrink-0 mt-0.5">error</span>
                <span>{{ $errors->first('identifier') }}</span>
            </div>
        @endif

        <!-- Segmented Tab Switcher -->
        <div class="flex p-1 bg-surface-container rounded-2xl border border-outline-variant/40" id="loginTabs" role="tablist">
            <button type="button" id="tab-internal" onclick="setLoginType('internal')" class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 bg-surface-container-lowest text-secondary shadow-sm" role="tab" aria-selected="true">
                <span class="material-symbols-outlined text-[18px]">school</span>
                <span>Civitas Polinema</span>
            </button>
            <button type="button" id="tab-external" onclick="setLoginType('external')" class="flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 text-on-surface-variant hover:text-on-surface" role="tab" aria-selected="false">
                <span class="material-symbols-outlined text-[18px]">handshake</span>
                <span>Mitra Eksternal</span>
            </button>
        </div>

        <!-- Login Form -->
        <form action="{{ route('login') }}" method="POST" class="flex flex-col gap-4">
            @csrf
            <input type="hidden" name="login_type" id="login_type_input" value="{{ old('login_type', 'internal') }}">

            <!-- Identifier Field -->
            <div class="flex flex-col gap-1.5">
                <label for="identifier" id="identifier_label" class="text-xs font-semibold uppercase tracking-wider text-on-surface">
                    NIM Mahasiswa / ID Pegawai / NIP
                </label>
                <div class="relative">
                    <span id="identifier_icon" class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">badge</span>
                    <input type="text" name="identifier" id="identifier" value="{{ old('identifier') }}" required autofocus
                        placeholder="Contoh: 2341720001 atau PGW-BAU-001"
                        class="w-full h-11 pl-11 pr-4 bg-surface-container-low rounded-xl text-sm text-on-surface placeholder:text-outline border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 focus:border-secondary transition-all @error('identifier') border-error @enderror"/>
                </div>
            </div>

            <!-- Password Field -->
            <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between">
                    <label for="password" class="text-xs font-semibold uppercase tracking-wider text-on-surface">
                        Kata Sandi
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs font-semibold text-secondary hover:underline">
                        Bantuan Sandi?
                    </a>
                </div>
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[20px]">lock</span>
                    <input type="password" name="password" id="password" required
                        placeholder="••••••••"
                        class="w-full h-11 pl-11 pr-11 bg-surface-container-low rounded-xl text-sm text-on-surface placeholder:text-outline border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 focus:border-secondary transition-all @error('password') border-error @enderror"/>
                    <button type="button" onclick="togglePasswordVisibility()" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-outline hover:text-on-surface" aria-label="Lihat kata sandi">
                        <span id="pwd_eye_icon" class="material-symbols-outlined text-[20px]">visibility</span>
                    </button>
                </div>
                @error('password')
                    <span class="text-xs text-error mt-0.5">{{ $message }}</span>
                @enderror
            </div>

            <!-- Remember Me & Submit -->
            <div class="flex items-center justify-between pt-1">
                <label class="flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="remember" value="1" class="rounded border-outline-variant text-secondary focus:ring-secondary/30 w-4 h-4" {{ old('remember') ? 'checked' : '' }}>
                    <span class="text-xs text-on-surface-variant font-medium">Ingat saya di perangkat ini</span>
                </label>
            </div>

            <button type="submit" class="w-full h-11 bg-secondary text-on-secondary rounded-xl font-label-lg font-semibold shadow-md hover:bg-secondary-container transition-all flex items-center justify-center gap-2 mt-2">
                <span>Masuk Sekarang</span>
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </form>

        <!-- Footer / Register Link -->
        <div class="pt-4 border-t border-surface-container-high/60 flex flex-col items-center gap-3 text-center text-xs text-on-surface-variant">
            <div id="external_register_prompt" class="hidden">
                <span>Belum memiliki akun mitra eksternal?</span>
                <a href="{{ route('register') }}" class="font-bold text-secondary hover:underline ml-1">Daftar Akun Mitra</a>
            </div>
            <div id="internal_support_prompt">
                <span>Akun mahasiswa & staf aktif secara otomatis.</span>
                <a href="{{ route('password.request') }}" class="font-medium text-secondary hover:underline ml-1">Panduan Aktivasi</a>
            </div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs text-on-surface-variant hover:text-on-surface transition-colors mt-1">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Beranda Publik</span>
            </a>
        </div>
    </div>

    <script>
        function setLoginType(type) {
            const internalTab = document.getElementById('tab-internal');
            const externalTab = document.getElementById('tab-external');
            const typeInput = document.getElementById('login_type_input');
            const identifierLabel = document.getElementById('identifier_label');
            const identifierInput = document.getElementById('identifier');
            const identifierIcon = document.getElementById('identifier_icon');
            const extPrompt = document.getElementById('external_register_prompt');
            const intPrompt = document.getElementById('internal_support_prompt');

            typeInput.value = type;

            if (type === 'external') {
                externalTab.className = "flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 bg-surface-container-lowest text-secondary shadow-sm";
                internalTab.className = "flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 text-on-surface-variant hover:text-on-surface";
                identifierLabel.textContent = "Alamat Email Terdaftar";
                identifierInput.placeholder = "contoh: nama@perusahaan.com";
                identifierIcon.textContent = "mail";
                extPrompt.classList.remove('hidden');
                intPrompt.classList.add('hidden');
            } else {
                internalTab.className = "flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 bg-surface-container-lowest text-secondary shadow-sm";
                externalTab.className = "flex-1 py-2.5 px-3 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 text-on-surface-variant hover:text-on-surface";
                identifierLabel.textContent = "NIM Mahasiswa / ID Pegawai / NIP";
                identifierInput.placeholder = "Contoh: 2341720001 atau PGW-BAU-001";
                identifierIcon.textContent = "badge";
                extPrompt.classList.add('hidden');
                intPrompt.classList.remove('hidden');
            }
        }

        function togglePasswordVisibility() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('pwd_eye_icon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                pwd.type = 'password';
                icon.textContent = 'visibility';
            }
        }

        // Initialize from old input if was external
        document.addEventListener('DOMContentLoaded', () => {
            const currentType = document.getElementById('login_type_input').value;
            if (currentType === 'external') {
                setLoginType('external');
            }
        });
    </script>
</body>
</html>
