<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Bantuan Kata Sandi - SIFORA Polinema</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet"/>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
            <div class="w-12 h-12 rounded-2xl bg-secondary/10 text-secondary flex items-center justify-center mb-1">
                <span class="material-symbols-outlined text-[28px]">lock_reset</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-on-surface">Pemulihan Kata Sandi</h1>
            <p class="text-sm text-on-surface-variant max-w-sm">Pilih panduan pemulihan sesuai dengan jenis akun Anda di Polinema.</p>
        </div>

        <!-- Distinct Guidance Accordion/Cards -->
        <div class="flex flex-col gap-3">
            <!-- Internal Civitas Card -->
            <div class="p-4 rounded-2xl bg-surface-container border border-outline-variant/60 flex flex-col gap-2">
                <div class="flex items-center gap-2 text-primary font-bold text-sm">
                    <span class="material-symbols-outlined text-[20px] text-secondary">school</span>
                    <span>Mahasiswa & Dosen / Staf Internal</span>
                </div>
                <p class="text-xs text-on-surface-variant leading-relaxed">
                    Akun civitas kampus Polinema tidak menggunakan pemulihan via email publik. Jika lupa kata sandi atau akun belum aktif, hubungi <strong>Helpdesk Sarpras / Petugas BAU Kampus</strong> untuk mendapatkan kata sandi sementara yang aman.
                </p>
                <div class="pt-1">
                    <span class="text-[11px] font-semibold text-secondary">Prosedur: Verifikasi identitas KTM / Kartu Pegawai di Gedung BAU Sarpras.</span>
                </div>
            </div>

            <!-- External Mitra Email Reset Form -->
            <div class="p-4 rounded-2xl bg-surface-container-low border border-outline-variant/60 flex flex-col gap-3">
                <div class="flex items-center gap-2 text-primary font-bold text-sm">
                    <span class="material-symbols-outlined text-[20px] text-tertiary">handshake</span>
                    <span>Mitra & Pengguna Eksternal (Via Email)</span>
                </div>
                <p class="text-xs text-on-surface-variant">
                    Masukkan email terdaftar Anda untuk menerima tautan pemulihan kata sandi.
                </p>

                @if (session('status'))
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
                        {{ session('status') }}
                    </div>
                @endif

                <form action="{{ route('password.email') }}" method="POST" class="flex flex-col gap-3">
                    @csrf
                    <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
                        <label for="reset_website_url">Situs web</label>
                        <input type="text" id="reset_website_url" name="website_url" value="" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-xs font-semibold text-on-surface">Email Mitra Eksternal *</label>
                        <div class="relative">
                            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-outline text-[18px]">mail</span>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required
                                placeholder="nama@perusahaan.com"
                                class="w-full h-10 pl-10 pr-4 bg-surface-container-lowest rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('email') border-error @enderror"/>
                        </div>
                        @error('email') <span class="text-xs text-error">{{ $message }}</span> @enderror
                    </div>

                    <button type="submit" class="w-full h-10 bg-secondary text-on-secondary rounded-xl text-xs font-semibold shadow hover:bg-secondary-container transition-all flex items-center justify-center gap-2">
                        <span>Kirim Tautan Reset Email</span>
                        <span class="material-symbols-outlined text-[16px]">send</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Back to Login -->
        <div class="pt-3 border-t border-surface-container-high/60 flex items-center justify-center text-xs">
            <a href="{{ route('login') }}" class="font-medium text-secondary hover:underline flex items-center gap-1.5">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Halaman Masuk</span>
            </a>
        </div>
    </div>
</body>
</html>
