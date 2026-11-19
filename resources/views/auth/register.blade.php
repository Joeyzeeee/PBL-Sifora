<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Pendaftaran Mitra Eksternal - SIFORA Polinema</title>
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

    <div class="w-full max-w-2xl bg-white/75 backdrop-blur-2xl border border-white/80 rounded-3xl p-6 sm:p-10 shadow-[0_20px_60px_-15px_rgba(15,23,42,0.15)] flex flex-col gap-6 my-8">
        
        <!-- Header -->
        <div class="flex flex-col items-center text-center gap-2">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5 mb-1 group">
                <img alt="Logo Polinema SIFORA" class="h-10 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/>
                <div class="flex flex-col text-left">
                    <span class="font-headline-sm text-2xl font-extrabold tracking-tight text-primary">SIFORA</span>
                    <span class="text-[11px] font-semibold text-secondary uppercase tracking-wider leading-none">Politeknik Negeri Malang</span>
                </div>
            </a>
            <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-on-surface">Registrasi Mitra & Pengguna Eksternal</h1>
            <p class="text-sm text-on-surface-variant max-w-md">Daftarkan akun perorangan atau instansi Anda untuk mengajukan sewa fasilitas kampus Polinema secara resmi.</p>
        </div>

        <!-- Informational Banner for Internal Users -->
        <div class="p-3.5 rounded-xl bg-surface-container border border-outline-variant/50 text-xs text-on-surface-variant flex items-start gap-2.5">
            <span class="material-symbols-outlined text-[18px] text-secondary flex-shrink-0 mt-0.5">info</span>
            <span><strong>Civitas Akademika Polinema?</strong> Mahasiswa dan Dosen/Staf tidak perlu mendaftar di sini. Silakan langsung <a href="{{ route('login') }}" class="text-secondary font-bold hover:underline">masuk dengan NIM/NIP</a>.</span>
        </div>

        <!-- Registration Form -->
        <form action="{{ route('register') }}" method="POST" class="flex flex-col gap-4">
            @csrf

            <!-- Section 1: Akun -->
            <div class="border-b border-surface-container-high/60 pb-4 flex flex-col gap-3">
                <span class="text-xs font-bold uppercase tracking-wider text-secondary">1. Informasi Akun Masuk</span>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="flex flex-col gap-1.5">
                        <label for="name" class="text-xs font-semibold text-on-surface">Nama Lengkap Pemohon / PIC *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                            placeholder="Contoh: Budi Santoso"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('name') border-error @enderror"/>
                        @error('name') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-xs font-semibold text-on-surface">Alamat Email Aktif *</label>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required
                            placeholder="nama@instansi.com"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('email') border-error @enderror"/>
                        @error('email') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="flex flex-col gap-1.5">
                        <label for="password" class="text-xs font-semibold text-on-surface">Kata Sandi (min. 8 karakter) *</label>
                        <input type="password" name="password" id="password" required
                            placeholder="••••••••"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('password') border-error @enderror"/>
                        @error('password') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="password_confirmation" class="text-xs font-semibold text-on-surface">Konfirmasi Kata Sandi *</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" required
                            placeholder="••••••••"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                    </div>
                </div>
            </div>

            <!-- Section 2: Identitas & Profil Eksternal -->
            <div class="flex flex-col gap-3">
                <span class="text-xs font-bold uppercase tracking-wider text-secondary">2. Identitas Legal & Instansi</span>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="flex flex-col gap-1.5">
                        <label for="identity_type" class="text-xs font-semibold text-on-surface">Jenis Identitas Resmi *</label>
                        <select name="identity_type" id="identity_type" required
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30">
                            <option value="ktp" {{ old('identity_type') === 'ktp' ? 'selected' : '' }}>KTP (Kartu Tanda Penduduk)</option>
                            <option value="sim" {{ old('identity_type') === 'sim' ? 'selected' : '' }}>SIM</option>
                            <option value="paspor" {{ old('identity_type') === 'paspor' ? 'selected' : '' }}>Paspor</option>
                            <option value="other" {{ old('identity_type') === 'other' ? 'selected' : '' }}>Lainnya / Akta Legal</option>
                        </select>
                        @error('identity_type') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="identity_number" class="text-xs font-semibold text-on-surface">Nomor Identitas (NIK/Nomor Dokumen) *</label>
                        <input type="text" name="identity_number" id="identity_number" value="{{ old('identity_number') }}" required
                            placeholder="Contoh: 3579012345670001"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('identity_number') border-error @enderror"/>
                        @error('identity_number') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="flex flex-col gap-1.5">
                        <label for="institution_name" class="text-xs font-semibold text-on-surface">Nama Perusahaan / Organisasi (Opsional)</label>
                        <input type="text" name="institution_name" id="institution_name" value="{{ old('institution_name') }}"
                            placeholder="Contoh: PT Sumber Daya Abadi"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('institution_name') border-error @enderror"/>
                        @error('institution_name') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="phone" class="text-xs font-semibold text-on-surface">Nomor Telepon / WhatsApp (Opsional)</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone') }}"
                            placeholder="Contoh: 081234567890"
                            class="h-10 px-3.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('phone') border-error @enderror"/>
                        @error('phone') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="address" class="text-xs font-semibold text-on-surface">Alamat Domisili / Kantor (Opsional)</label>
                    <textarea name="address" id="address" rows="2"
                        placeholder="Alamat surat-menyurat resmi..."
                        class="px-3.5 py-2.5 bg-surface-container-low rounded-xl text-sm border border-outline-variant/50 focus:outline-none focus:ring-2 focus:ring-secondary/30 @error('address') border-error @enderror">{{ old('address') }}</textarea>
                    @error('address') <span class="text-[11px] text-error">{{ $message }}</span> @enderror
                </div>
            </div>

            <button type="submit" class="w-full h-11 bg-secondary text-on-secondary rounded-xl font-label-lg font-semibold shadow-md hover:bg-secondary-container transition-all flex items-center justify-center gap-2 mt-4">
                <span>Daftar Akun Mitra</span>
                <span class="material-symbols-outlined text-[18px]">how_to_reg</span>
            </button>
        </form>

        <!-- Footer -->
        <div class="pt-4 border-t border-surface-container-high/60 flex flex-col items-center gap-2 text-center text-xs text-on-surface-variant">
            <div>
                <span>Sudah memiliki akun?</span>
                <a href="{{ route('login') }}" class="font-bold text-secondary hover:underline ml-1">Masuk ke SIFORA</a>
            </div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs text-on-surface-variant hover:text-on-surface transition-colors mt-1">
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>
</body>
</html>
