@extends('layouts.sifora')

@section('title', "SIFORA - Politeknik Negeri Malang")
@section('bodyClass', "bg-surface font-body-md text-on-surface antialiased")

@section('content')
<header class="fixed top-0 left-0 right-0 z-50 bg-surface-container-lowest/95 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-[72px] max-w-[1440px] mx-auto px-margin-mobile lg:px-margin flex items-center justify-between gap-space-md"><a href="{{ route('home') }}"
   class="flex items-center gap-space-md flex-shrink-0">

    <img alt="Logo SIFORA Polinema"
         class="h-8 w-auto object-contain"
         src="{{ asset('assets/sifora/logo.png') }}"/>

    <div class="flex flex-col">
        <span class="font-headline-sm text-headline-sm text-on-surface leading-tight tracking-tight font-bold">
            SIFORA
        </span>

        <span class="font-label-sm text-label-sm text-on-surface-variant leading-none">
            Polinema
        </span>
    </div>

</a><nav class="hidden lg:flex items-center gap-space-xs" data-active-classes="text-secondary font-bold bg-surface-container-low rounded-lg"><a aria-current="page" class="px-3 py-2 transition-colors text-secondary font-bold bg-surface-container-low rounded-lg" data-path="beranda" href="{{ route('home') }}">Beranda</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="daftar-fasilitas" data-route-label="daftar fasilitas" href="{{ route('fasilitas.index') }}">Fasilitas</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="cek-jadwal-ketersediaan" data-route-label="cek jadwal &amp; ketersediaan" href="{{ route('fasilitas.show') }}">Jadwal</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="alur-peminjaman" data-route-label="alur peminjaman" href="#">Alur Pinjam</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="lacak-pengajuan" href="{{ route('peminjaman.track') }}">Lacak Pengajuan</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="verifikasi-surat-qr" data-route-label="verifikasi surat (qr)" href="{{ route('verifikasi') }}">Verifikasi Surat</a></nav><div class="flex items-center gap-space-sm flex-shrink-0"><details class="sf-drop sf-desktop-only"><summary><span>Bantuan</span><span class="material-symbols-outlined text-[18px]">expand_more</span></summary><div class="sf-drop-panel"><a class="hover:text-surface-bright transition-colors" data-path="panduan-sop" href="#">Panduan &amp; SOP</a><a class="hover:text-surface-bright transition-colors" data-path="layanan-bantuan" 
href="#">Layanan Bantuan</a></div></details><a class="inline-flex items-center justify-center h-10 px-4 rounded-lg bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-secondary transition-colors shadow-sm" data-path="login-sso" data-route-label="masuk / sso polinema" href="{{ route('login') }}">Masuk</a></div></div></header><main class="w-full pt-[72px] bg-surface"><div class="flex flex-col w-full">
<!-- HERO SECTION -->
<section class="relative w-full overflow-hidden bg-gradient-to-b from-surface-container-low via-surface to-surface pb-space-xl">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pt-space-lg lg:pt-space-xl">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg lg:gap-space-xl items-center">
<!-- Left Column: Primary Copy & CTAs -->
<div class="lg:col-span-7 flex flex-col gap-space-md">
<!-- Announcement Chip -->
<div class="inline-flex items-center gap-space-xs px-3 py-1.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-label-md font-label-md w-fit shadow-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">verified</span>
<span>Sistem Informasi Resmi Sarana &amp; Prasarana Kampus Polinema</span>
</div>
<!-- Main Value Proposition -->
<h1 class="font-display text-display text-on-surface tracking-tight leading-[1.15]">
            Peminjaman fasilitas kampus, <span class="text-secondary underline decoration-secondary/30 underline-offset-8">lebih mudah</span>, transparan, dan terintegrasi.
          </h1>
<p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl leading-relaxed">
            Layanan terpadu reservasi fasilitas Graha Polinema, aula serbaguna, auditorium, dan sarana olahraga indoor untuk kegiatan akademik, ormawa, serta acara institusional dengan validasi digital QR code.
          </p>
<!-- CTAs -->
<div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
<a class="inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-secondary transition-all shadow-md hover:shadow-lg group" data-path="login-sso" href="{{ route('peminjaman.create') }}">
<span>Ajukan Peminjaman</span>
<span class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
</a>
<a class="inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-surface-container-lowest text-on-surface font-label-lg text-label-lg hover:bg-surface-container transition-colors shadow-sm" href="#jadwal-ketersediaan">
<span class="material-symbols-outlined text-[18px] text-secondary">calendar_today</span>
<span>Lihat Fasilitas &amp; Jadwal</span>
</a>
</div>
<!-- Quick Metrics Bar -->
<div class="grid grid-cols-3 gap-space-sm pt-space-md mt-space-xs">
<div class="flex flex-col p-3 rounded-lg bg-surface-container-lowest shadow-sm">
<span class="font-headline-md text-headline-md text-secondary font-bold">12+</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Fasilitas Representatif</span>
</div>
<div class="flex flex-col p-3 rounded-lg bg-surface-container-lowest shadow-sm">
<span class="font-headline-md text-headline-md text-secondary font-bold">99.4%</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Disetujui Tepat Waktu</span>
</div>
<div class="flex flex-col p-3 rounded-lg bg-surface-container-lowest shadow-sm">
<span class="font-headline-md text-headline-md text-secondary font-bold">100%</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Tervalidasi Digital QR</span>
</div>
</div>
</div>
<!-- Right Column: Interactive Admin Telemetry Widget -->
<div class="lg:col-span-5 relative">
<div class="relative bg-surface-container-lowest rounded-xl shadow-xl p-space-lg flex flex-col gap-space-md">
<!-- Widget Header -->
<div class="flex items-center justify-between">
<div class="flex items-center gap-space-xs">
<span class="w-3 h-3 rounded-full bg-secondary animate-pulse"></span>
<span class="font-headline-sm text-headline-sm text-on-surface">Pratinjau Ketersediaan</span>
</div>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-secondary-fixed text-on-secondary-fixed text-label-sm font-label-sm">
<span class="material-symbols-outlined text-[14px]">format_image_left</span>
                Sistem Aktif
              </span>
</div>
<!-- Mini Weekly Timeline Matrix -->
<div class="flex flex-col gap-space-xs bg-surface-container-low p-3 rounded-lg">
<div class="flex items-center justify-between text-label-sm font-label-sm text-on-surface-variant pb-1">
<span>Oktober 2025 (Pekan Ini)</span>
<span class="text-secondary font-semibold">Kampus Utama Polinema</span>
</div>
<div class="grid grid-cols-7 gap-1 text-center">
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Sen</span>
<span class="text-label-md font-bold text-on-surface">20</span>
<span class="mt-1 w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Sel</span>
<span class="text-label-md font-bold text-on-surface">21</span>
<span class="mt-1 w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Rab</span>
<span class="text-label-md font-bold text-on-surface">22</span>
<span class="mt-1 w-2 h-2 rounded-full bg-error"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-secondary-container text-on-secondary-container rounded shadow-sm">
<span class="text-label-sm opacity-90">Kam</span>
<span class="text-label-md font-bold">23</span>
<span class="mt-1 w-2 h-2 rounded-full bg-surface-bright"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Jum</span>
<span class="text-label-md font-bold text-on-surface">24</span>
<span class="mt-1 w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Sab</span>
<span class="text-label-md font-bold text-on-surface">25</span>
<span class="mt-1 w-2 h-2 rounded-full bg-error"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Min</span>
<span class="text-label-md font-bold text-on-surface">26</span>
<span class="mt-1 w-2 h-2 rounded-full bg-error"></span>
</div>
</div>
<div class="flex items-center justify-between text-label-sm text-on-surface-variant pt-1 px-1">
<span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-secondary"></span> 10 Slot Kosong</span>
<span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-error"></span> 4 Booked</span>
</div>
</div>
<!-- Live Tracking Progress Card -->
<div class="p-3.5 bg-surface-container-lowest rounded-lg shadow-sm flex flex-col gap-space-xs">
<div class="flex items-center justify-between">
<span class="text-label-sm font-semibold uppercase tracking-wider text-secondary">Pengajuan Terakhir</span>
<span class="text-label-sm text-on-surface-variant">ID: POL-2025-089</span>
</div>
<h4 class="font-headline-sm text-headline-sm text-on-surface line-clamp-1">Graha Polinema — Seminar Nasional TI 2025</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Pemohon: Himpunan Mahasiswa Teknologi Informasi (HMTI)</p>
<!-- Progress Steps -->
<div class="grid grid-cols-3 gap-2 mt-2 pt-2 border-t border-surface-container">
<div class="flex flex-col">
<span class="text-[10px] font-bold text-secondary uppercase">Tahap 1</span>
<span class="font-label-sm text-label-sm text-on-surface font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-secondary">check_circle</span>
                    Proposal
                  </span>
</div>
<div class="flex flex-col">
<span class="text-[10px] font-bold text-secondary uppercase">Tahap 2</span>
<span class="font-label-sm text-label-sm text-on-surface font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-secondary">check_circle</span>
                    Review BEM
                  </span>
</div>
<div class="flex flex-col">
<span class="text-[10px] font-bold text-secondary uppercase">Tahap 3</span>
<span class="font-label-sm text-label-sm text-secondary font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-secondary">verified</span>
                    SK Terbit
                  </span>
</div>
</div>
</div>
<!-- QR Verification Teaser -->
<div class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low text-on-surface">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[24px]">qr_code_scanner</span>
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold">Verifikasi Surat Izin QR</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Otentikasi seketika oleh tim keamanan</span>
</div>
</div>
<a class="text-label-md font-label-md text-secondary hover:underline" data-path="verifikasi-surat-qr" href="{{ route('fasilitas.show') }}">Periksa</a>
</div>
</div>
</div>
</div>
</div>
</section>
<!-- QUICK SEARCH / FILTER BAR -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin -mt-6 z-20">
<div class="bg-surface-container-lowest rounded-xl shadow-xl p-space-md lg:p-space-lg">
<form class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-md items-end" onsubmit="event.preventDefault();">
<!-- Fasilitas Filter -->
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">domain</span>
            Jenis Fasilitas
          </label>
<div class="relative">
<select class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all appearance-none cursor-pointer">
<option value="">Semua Fasilitas Kampus</option>
<option value="gedung">Gedung Utama &amp; Aula Serbaguna</option>
<option value="auditorium">Auditorium Teater &amp; GKT</option>
<option value="olahraga">Sarana Olahraga Indoor / GOR</option>
<option value="rapat">Ruang Sidang &amp; Rapat Representatif</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-3 text-[20px] pointer-events-none text-on-surface-variant">expand_more</span>
</div>
</div>
<!-- Date Picker -->
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">event</span>
            Pilih Tanggal Kegiatan
          </label>
<input class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all cursor-pointer" type="date" value="2025-10-24"/>
</div>
<!-- Kapasitas Filter -->
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">groups</span>
            Estimasi Kapasitas
          </label>
<div class="relative">
<select class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all appearance-none cursor-pointer">
<option value="">Semua Kapasitas Peserta</option>
<option value="small">&lt; 100 Orang (Kelas/Sidang)</option>
<option value="medium">100 - 500 Orang (Auditorium)</option>
<option value="large">500 - 1.500 Orang (GOR/Aula)</option>
<option value="huge">&gt; 1.500 - 4.000 Orang (Graha Polinema)</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-3 text-[20px] pointer-events-none text-on-surface-variant">expand_more</span>
</div>
</div>
<!-- Submit Button -->
<div>
<button class="w-full h-11 px-4 bg-secondary text-on-secondary hover:bg-on-secondary-fixed-variant rounded-lg font-label-lg text-label-lg flex items-center justify-center gap-space-xs transition-colors shadow-sm" type="submit">
<span class="material-symbols-outlined text-[20px]">search</span>
<span>Cek Ketersediaan Langsung</span>
</button>
</div>
</form>
</div>
</section>
<!-- FEATURED FACILITIES (FASILITAS UNGGULAN KAMPUS) -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pt-space-xl pb-space-lg">
<div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
<div class="flex flex-col gap-space-xs">
<span class="font-label-md text-label-md font-bold text-secondary uppercase tracking-wider">Katalog Unggulan Kampus</span>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Fasilitas Utama Kampus Polinema</h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
          Pilihan ruang representatif berstandar tinggi untuk kegiatan ormawa, seminar nasional, wisuda, dan kompetisi olahraga berskala regional maupun nasional.
        </p>
</div>
<a class="inline-flex items-center gap-space-xs text-secondary hover:text-on-secondary-fixed font-label-lg text-label-lg transition-colors flex-shrink-0" data-path="daftar-fasilitas" href="#">
<span>Lihat Semua Fasilitas (12)</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</a>
</div>
<!-- Cards Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
<!-- Facility Card 1: Graha Polinema -->
<div class="group bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden">
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Gedung Graha Polinema" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="https://lh3.googleusercontent.com/aida-public/AB6AXuAluMMP-Z_6VvGW8lHIG00r9ZAJq82rUcieg7bQfIgcUjZjkdh9CgIOMMUcIA_gQ6aDFOpqmzz6nyt-4TYnFs7ZtvkTfb7tikSHVbB6JnTp4B3hHus4AcTA74pqed_uJuc8Ld5Nz0jgAgRcgFktOfW0n2VTrLyEYZX7TH_gENP43H7QHMe8GU42Q1a7hnx_N4KFg46tNMTF6fKWs_5WEqtQcyvtZ2g_lEB7PL7CqgXUn20TwK1K4g41"/>
<div class="absolute top-3 left-3 flex items-center gap-1.5">
<span class="px-2.5 py-1 rounded-md bg-primary-container text-on-primary text-label-sm font-label-sm shadow-sm">
              Gedung Utama &amp; Konvensi
            </span>
</div>
<div class="absolute top-3 right-3">
<span class="px-2.5 py-1 rounded-md bg-secondary text-on-secondary text-label-sm font-label-sm shadow-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">check_circle</span>
              Tersedia Bulan Ini
            </span>
</div>
</div>
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant text-label-sm font-label-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">pin_drop</span>
<span>Jl. Soekarno Hatta (Zona Depan Kampus Polinema)</span>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface font-bold">Graha Polinema</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">
              Gedung serbaguna ikonik dua lantai dengan fasad arsitektur modern berkapasitas besar untuk wisuda, pameran internasional, dan konser kebudayaan.
            </p>
<!-- Specification Badges -->
<div class="grid grid-cols-2 gap-2 pt-space-xs mt-space-xs">
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">groups</span>
<span>Kapasitas 4.000 Kursi</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">mode_fan</span>
<span>AC Central Sentral</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">theater_comedy</span>
<span>Panggung 24x12 Meter</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">speaker</span>
<span>Line Array Audio VIP</span>
</div>
</div>
</div>
<div class="pt-space-sm border-t border-surface-container flex items-center justify-between gap-2">
<a class="font-label-md text-label-md text-secondary hover:text-on-secondary-fixed transition-colors font-semibold flex items-center gap-1" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">
<span>Detail Spesifikasi</span>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</a>
<a class="px-3 py-2 rounded-lg bg-surface-container text-on-surface hover:bg-secondary-fixed text-label-sm font-label-sm font-semibold transition-colors" href="#jadwal-ketersediaan">
              Cek Kalender
            </a>
</div>
</div>
</div>
<!-- Facility Card 2: Auditorium AH & Pertamina -->
<div class="group bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden">
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Auditorium Gedung AH Polinema" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="https://lh3.googleusercontent.com/aida-public/AB6AXuB9eH8N_Gd7NWO1Fm8nbzTJx-Vhlcn9F-xlXk9PsfidCoYw0luQkLm4i88Whp6GJrNRfgticYucic2kHKRpZc_HlmecS4Sba53lHuMTQROGUilFzuvQkxwFNJyAuavjZufRb3gZct-cmGNN6YVw1J1du7oZ8Mk2QHqftMSza1VUHueEtdKsHhI_S5DgP-Fee-MLAyg9zfg5sWZJjOOkg5sOFtQ2Bh4QaI9-QTHAVIniLbhjiLpf5FC2"/>
<div class="absolute top-3 left-3 flex items-center gap-1.5">
<span class="px-2.5 py-1 rounded-md bg-primary-container text-on-primary text-label-sm font-label-sm shadow-sm">
              Auditorium &amp; Teater
            </span>
</div>
<div class="absolute top-3 right-3">
<span class="px-2.5 py-1 rounded-md bg-secondary text-on-secondary text-label-sm font-label-sm shadow-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">check_circle</span>
              Tersedia
            </span>
</div>
</div>
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant text-label-sm font-label-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">pin_drop</span>
<span>Gedung Kuliah Terpadu (GKT) Lt. 3</span>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface font-bold">Auditorium Gedung AH &amp; Pertamina</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">
              Ruang seminar berundak akustik kayu mewah dengan proyektor laser ganda dan fasilitas broadcast untuk simposium akademik berbobot.
            </p>
<!-- Specification Badges -->
<div class="grid grid-cols-2 gap-2 pt-space-xs mt-space-xs">
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">groups</span>
<span>Kapasitas 500 Teater</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">graphic_eq</span>
<span>Akustik Kayu Akustik</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">videocam</span>
<span>Dual Laser Projector</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">mic</span>
<span>Ruang Operator Digital</span>
</div>
</div>
</div>
<div class="pt-space-sm border-t border-surface-container flex items-center justify-between gap-2">
<a class="font-label-md text-label-md text-secondary hover:text-on-secondary-fixed transition-colors font-semibold flex items-center gap-1" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">
<span>Detail Spesifikasi</span>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</a>
<a class="px-3 py-2 rounded-lg bg-surface-container text-on-surface hover:bg-secondary-fixed text-label-sm font-label-sm font-semibold transition-colors" href="#jadwal-ketersediaan">
              Cek Kalender
            </a>
</div>
</div>
</div>
<!-- Facility Card 3: GOR & Lapangan Futsal/Basket -->
<div class="group bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden">
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Gelanggang Olahraga Indoor Polinema" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDhgpX75C-_V9VtE97zCOgVVftsEXKCDwUfs_2JtNVx0UviEswxM7k36JbKuBoZux_O6x2SUFbBRxvWauMetmOs9Kj1OiEprIz5-vHpXBUFzNw7tdiiqLfpCkccWXElcODHQ6aF2J2vqn2nsKhTUdtOxP6ZfOwLOMon5U1xznnHK93F7H-juNavWZ9zlsFmoSrhyimLtEBPWW7l8mF5GAYKArCx3LmU-ob6_PBvMVAg8NZ4pquLIcSh"/>
<div class="absolute top-3 left-3 flex items-center gap-1.5">
<span class="px-2.5 py-1 rounded-md bg-primary-container text-on-primary text-label-sm font-label-sm shadow-sm">
              Sarana Olahraga Indoor
            </span>
</div>
<div class="absolute top-3 right-3">
<span class="px-2.5 py-1 rounded-md bg-surface-container-high text-on-secondary-fixed text-label-sm font-label-sm shadow-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">event_busy</span>
              Jadwal Terjadwal
            </span>
</div>
</div>
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant text-label-sm font-label-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">pin_drop</span>
<span>Kompleks Olahraga Mahasiswa Polinema</span>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface font-bold">Gelanggang Olahraga &amp; Hall Basket</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant line-clamp-2">
              Fasilitas arena lantai kayu hardwood berstandar turnamen nasional lengkap dengan tribun bertingkat dan papan skor elektronik digital.
            </p>
<!-- Specification Badges -->
<div class="grid grid-cols-2 gap-2 pt-space-xs mt-space-xs">
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">sports_basketball</span>
<span>Standar FIBA &amp; Futsal</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">stadium</span>
<span>Tribun 1.200 Penonton</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">wb_sunny</span>
<span>Lampu LED Sport 1000 Lux</span>
</div>
<div class="flex items-center gap-1.5 text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[16px] text-secondary">shower</span>
<span>Locker &amp; Shower Room</span>
</div>
</div>
</div>
<div class="pt-space-sm border-t border-surface-container flex items-center justify-between gap-2">
<a class="font-label-md text-label-md text-secondary hover:text-on-secondary-fixed transition-colors font-semibold flex items-center gap-1" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">
<span>Detail Spesifikasi</span>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</a>
<a class="px-3 py-2 rounded-lg bg-surface-container text-on-surface hover:bg-secondary-fixed text-label-sm font-label-sm font-semibold transition-colors" href="#jadwal-ketersediaan">
              Cek Kalender
            </a>
</div>
</div>
</div>
</div>
</section>
<!-- HOW IT WORKS SECTION (ALUR PEMINJAMAN 4 LANGKAH) -->
<section class="w-full bg-surface-container-low py-space-xl mt-space-lg">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin">
<div class="text-center max-w-2xl mx-auto mb-space-xl flex flex-col gap-space-xs">
<span class="font-label-md text-label-md font-bold text-secondary uppercase tracking-wider">Transparansi Prosedur</span>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Alur Peminjaman Cepat &amp; Transparan</h2>
<p class="font-body-md text-body-md text-on-surface-variant">
          Peminjaman sarana institusi kini tidak lagi membutuhkan tanda tangan manual berlembar-lembar. Semua terstruktur dalam 4 tahapan digital.
        </p>
</div>
<!-- Steps 4-Columns Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-md">
<!-- Step 1 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">01</span>
<span class="material-symbols-outlined text-secondary text-[28px]">search_check</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Pilih Fasilitas &amp; Cek Tanggal</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Eksplorasi katalog gedung, periksa kesesuaian kapasitas, fasilitas penunjang, dan jadwal kosong secara terbuka melalui kalender online.
          </p>
</div>
<!-- Step 2 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">02</span>
<span class="material-symbols-outlined text-secondary text-[28px]">upload_file</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Ajukan &amp; Unggah Berkas</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Masuk dengan SSO Polinema, isi rincian agenda, susunan panitia pelaksana, dan lampirkan softcopy proposal berformat resmi.
          </p>
</div>
<!-- Step 3 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">03</span>
<span class="material-symbols-outlined text-secondary text-[28px]">approval_delegation</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Persetujuan Berjenjang</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Sistem meneruskan berkas otomatis ke Pembina UKM/Ormawa, Kajur, hingga persetujuan akhir Kepala Bagian Umum &amp; Sarpras.
          </p>
</div>
<!-- Step 4 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">04</span>
<span class="material-symbols-outlined text-secondary text-[28px]">qr_code_2</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Surat Terbit &amp; Kode QR</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Dapatkan Surat Izin Penggunaan Fasilitas dengan stempel digital QR Code resmi untuk verifikasi keamanan pada hari acara.
          </p>
</div>
</div>
<!-- Download SOP Link -->
<div class="mt-space-lg text-center">
<a class="inline-flex items-center gap-space-xs font-label-lg text-label-lg text-secondary hover:underline" data-path="panduan-sop" href="#">
<span class="material-symbols-outlined text-[20px]">download_for_offline</span>
<span>Unduh Buku Panduan &amp; Format SOP Peminjaman Sarpras Polinema (.PDF)</span>
</a>
</div>
</div>
</section>
<!-- INTERACTIVE AVAILABILITY PREVIEW (CEK JADWAL REAL-TIME) -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-xl" id="jadwal-ketersediaan">
<div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
<div class="flex flex-col gap-space-xs">
<span class="font-label-md text-label-md font-bold text-secondary uppercase tracking-wider">Matriks Reservasi</span>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Jadwal Ketersediaan Sarpras Real-time</h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
          Pantau slot sesi yang telah terisi atau masih terbuka untuk pengajuan baru selama sepekan ke depan.
        </p>
</div>
<!-- Facility Tabs Navigation -->
<div class="inline-flex p-1 bg-surface-container rounded-lg self-start md:self-auto overflow-x-auto max-w-full">
<a class="px-3.5 py-1.5 rounded-md bg-surface-container-lowest text-secondary font-label-md text-label-md font-bold shadow-sm whitespace-nowrap" href="{{ route('fasilitas.show') }}">
          Graha Polinema
        </a>
<button class="px-3.5 py-1.5 rounded-md text-on-surface-variant hover:text-on-surface font-label-md text-label-md whitespace-nowrap" type="button">
          Auditorium Gedung AH
        </button>
<button class="px-3.5 py-1.5 rounded-md text-on-surface-variant hover:text-on-surface font-label-md text-label-md whitespace-nowrap" type="button">
          GOR Futsal &amp; Basket
        </button>
<button class="px-3.5 py-1.5 rounded-md text-on-surface-variant hover:text-on-surface font-label-md text-label-md whitespace-nowrap" type="button">
          Hall Badminton
        </button>
</div>
</div>
<!-- Matrix Table Card -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-x-auto">
<table class="w-full text-left border-collapse min-w-[760px]">
<thead>
<tr class="bg-surface-container-low text-on-surface-variant font-label-md text-label-md">
<th class="py-3 px-4 w-44">Hari / Tanggal</th>
<th class="py-3 px-4">Sesi Pagi (07.00 - 12.00)</th>
<th class="py-3 px-4">Sesi Siang (13.00 - 17.00)</th>
<th class="py-3 px-4">Sesi Malam (18.00 - 22.00)</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container font-body-sm text-body-sm text-on-surface">
<!-- Row 1: Senin -->
<tr class="hover:bg-surface-container-low/50 transition-colors">
<td class="py-4 px-4 font-semibold">
<div class="flex flex-col">
<span class="text-on-surface font-bold">Senin, 20 Okt 2025</span>
<span class="text-label-sm text-on-surface-variant">Hari Efektif Kuliah</span>
</div>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-surface-container-high text-on-secondary-fixed font-label-sm font-semibold">
<span class="material-symbols-outlined text-[14px]">lock</span>
                Latihan Rutin UKM Teater
              </span>
</td>
</tr>
<!-- Row 2: Selasa -->
<tr class="hover:bg-surface-container-low/50 transition-colors">
<td class="py-4 px-4 font-semibold">
<div class="flex flex-col">
<span class="text-on-surface font-bold">Selasa, 21 Okt 2025</span>
<span class="text-label-sm text-on-surface-variant">Hari Efektif Kuliah</span>
</div>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-surface-container-high text-on-secondary-fixed font-label-sm font-semibold">
<span class="material-symbols-outlined text-[14px]">event_seat</span>
                Kuliah Tamu Jurusan Elektro
              </span>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
</tr>
<!-- Row 3: Rabu -->
<tr class="hover:bg-surface-container-low/50 transition-colors">
<td class="py-4 px-4 font-semibold">
<div class="flex flex-col">
<span class="text-on-surface font-bold">Rabu, 22 Okt 2025</span>
<span class="text-label-sm text-on-surface-variant">Hari Efektif Kuliah</span>
</div>
</td>
<td class="py-4 px-4" colspan="2">
<div class="p-2.5 rounded-lg bg-error-container/60 text-on-error-container flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[18px]">event_busy</span>
<span class="font-label-md font-bold">Gladi Bersih Wisuda Polinema Tahap II 2025 (Pusat Kampus)</span>
</div>
<span class="text-label-sm uppercase font-bold tracking-wider">Full Day (Pagi &amp; Siang)</span>
</div>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
</tr>
<!-- Row 4: Kamis -->
<tr class="hover:bg-surface-container-low/50 transition-colors">
<td class="py-4 px-4 font-semibold">
<div class="flex flex-col">
<span class="text-on-surface font-bold">Kamis, 23 Okt 2025</span>
<span class="text-label-sm text-on-surface-variant">Hari Efektif Kuliah</span>
</div>
</td>
<td class="py-4 px-4" colspan="3">
<div class="p-2.5 rounded-lg bg-error-container/60 text-on-error-container flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[18px]">verified</span>
<span class="font-label-md font-bold">Prosesi Wisuda Sarjana Terapan &amp; Diploma Politeknik Negeri Malang</span>
</div>
<span class="text-label-sm uppercase font-bold tracking-wider">Khusus Acara Direksi (Full Day)</span>
</div>
</td>
</tr>
<!-- Row 5: Jumat -->
<tr class="hover:bg-surface-container-low/50 transition-colors">
<td class="py-4 px-4 font-semibold">
<div class="flex flex-col">
<span class="text-on-surface font-bold">Jumat, 24 Okt 2025</span>
<span class="text-label-sm text-on-surface-variant">Hari Efektif Kuliah</span>
</div>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-surface-container-high text-on-secondary-fixed font-label-sm font-semibold">
<span class="material-symbols-outlined text-[14px]">tune</span>
                Pemeriksaan Teknis &amp; Maintenance Sound System
              </span>
</td>
<td class="py-4 px-4">
<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-secondary-fixed/50 text-secondary font-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Slot Kosong — Siap Diajukan
              </span>
</td>
</tr>
</tbody>
</table>
</div>
<div class="mt-space-md flex flex-wrap items-center justify-between gap-space-sm text-body-sm text-on-surface-variant">
<div class="flex items-center gap-space-md">
<span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-secondary"></span> Slot Tersedia</span>
<span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-primary-container"></span> Digunakan Ormawa / Jurusan</span>
<span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-error"></span> Acara Resmi Institusi</span>
</div>
<a class="font-label-md text-label-md text-secondary hover:underline font-semibold" data-path="cek-jadwal-ketersediaan" href="#">
        Buka Tampilan Kalender Bulanan Penuh →
      </a>
</div>
</section>
<!-- TRUST & INSTITUTIONAL SECURITY SECTION -->
<section class="w-full bg-surface-container-low py-space-xl">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin">
<div class="text-center max-w-2xl mx-auto mb-space-xl flex flex-col gap-space-xs">
<span class="font-label-md text-label-md font-bold text-secondary uppercase tracking-wider">Tata Kelola Terpercaya</span>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Mengapa Menggunakan SIFORA Polinema?</h2>
<p class="font-body-md text-body-md text-on-surface-variant">
          Peningkatan transparansi penggunaan sarana dan prasarana kampus berbasis tata kelola teknologi informasi modern yang akuntabel.
        </p>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-lg">
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">assignment_turned_in</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Persetujuan Bebas Kertas</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Tidak ada lagi berkas proposal hilang di meja birokrasi. Disposisi pimpinan dilakukan langsung via aplikasi.
          </p>
</div>
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">route</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Pelacakan Transparan</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Pemohon dapat memantau posisi pengajuan secara real-time dari HP tanpa perlu konfirmasi manual berulang kali.
          </p>
</div>
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">security</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Arsip Cloud Terenkripsi</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Riwayat pemakaian gedung, berita acara serah terima fasilitas, dan dokumen tersimpan permanen di cloud server Polinema.
          </p>
</div>
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">qr_code_scanner</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Otentikasi Surat QR Cepat</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Petugas keamanan dan juru kunci fasilitas cukup memindai barcode surat izin untuk memastikan keabsahan kegiatan.
          </p>
</div>
</div>
</div>
</section>
<!-- BOTTOM CALL-TO-ACTION (CTA) BANNER -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-xl">
<div class="relative rounded-xl overflow-hidden bg-primary-container text-on-primary p-space-lg md:p-space-xl shadow-xl flex flex-col lg:flex-row items-center justify-between gap-space-lg">
<div class="flex flex-col gap-space-xs text-center lg:text-left max-w-2xl">
<span class="font-label-md text-label-md text-secondary-fixed font-bold uppercase tracking-wider">Akses Langsung Sivitas Akademika</span>
<h2 class="font-headline-lg text-headline-lg text-surface-bright font-bold">Siap Mengadakan Kegiatan di Kampus Polinema?</h2>
<p class="font-body-md text-body-md text-on-primary-container leading-relaxed">
          Gunakan akun Single Sign-On (SSO) Polinema untuk masuk ke portal peminjaman. Ajukan fasilitas impian untuk kesuksesan agenda Anda.
        </p>
</div>
<div class="flex flex-col sm:flex-row items-center gap-space-sm flex-shrink-0 w-full sm:w-auto">
<a class="w-full sm:w-auto inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg hover:bg-secondary-container transition-all shadow-md" data-path="login-sso" href="{{ route('peminjaman.create') }}">
<span class="material-symbols-outlined text-[20px]">login</span>
<span>Mulai Ajukan Sekarang</span>
</a>
<a class="w-full sm:w-auto inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-surface-container-lowest/10 hover:bg-surface-container-lowest/20 text-surface-bright font-label-lg text-label-lg transition-colors" data-path="panduan-sop" href="#">
<span class="material-symbols-outlined text-[20px]">help_outline</span>
<span>Panduan Pengajuan</span>
</a>
</div>
</div>
</section>
</div></main><footer class="w-full bg-surface-container-low shadow-[0_1px_8px_rgba(0,0,0,0.04)] mt-space-xl"><div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pt-space-xl pb-space-lg"><div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter lg:gap-space-xl"><div class="flex flex-col gap-space-sm">
  <div class="flex items-center gap-space-sm"><img alt="Logo SIFORA Polinema" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><span class="font-headline-sm text-headline-sm text-on-surface font-bold">SIFORA</span></div><p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">Sistem Informasi Peminjaman Fasilitas Kampus terpadu untuk sivitas akademika Politeknik Negeri Malang.</p><div class="font-body-sm text-body-sm text-on-surface-variant flex flex-col gap-space-xs mt-space-xs"><span class="font-label-md text-label-md text-on-surface font-semibold">Bagian Umum &amp; Rumah Tangga</span><span>Kampus Utama Jl. Soekarno Hatta No. 9</span><span>Malang 65141, Jawa Timur</span></div></div><div class="flex flex-col gap-space-sm"><h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Layanan Fasilitas</h4><ul class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Graha Polinema</a></li><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Lapangan Futsal &amp; Basket</a></li><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Lapangan Bulutangkis</a></li><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Auditorium Gedung AH &amp; Pertamina</a></li></ul></div><div class="flex flex-col gap-space-sm"><h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Prosedur &amp; Unduhan</h4><ul class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><li><a class="hover:text-secondary transition-colors" data-path="panduan-sop" href="#">Format Proposal Peminjaman</a></li><li><a class="hover:text-secondary transition-colors" data-path="panduan-sop" href="#">SOP Verifikasi Ormawa/Jurusan</a></li><li><a class="hover:text-secondary transition-colors" data-path="panduan-sop" href="#">Surat Edaran Peminjaman Sarpras</a></li><li><a class="hover:text-secondary transition-colors" data-path="alur-peminjaman" href="#">Panduan Penggunaan SIFORA</a></li></ul></div><div class="flex flex-col gap-space-sm"><h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Kontak &amp; Operasional</h4><div class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><span>Senin - Jumat 07.30 - 16.00 WIB</span><span>helpdesk@polinema.ac.id</span><span>(+62) 341 404424</span></div><div class="mt-space-xs"><a class="inline-flex items-center text-label-md font-label-md text-secondary hover:text-on-secondary-fixed transition-colors gap-space-xs" data-path="layanan-bantuan" href="#"><span class="material-symbols-outlined text-[16px]">support_agent</span>Pusat Bantuan Kampus</a></div></div></div><div class="mt-space-xl pt-space-md border-t border-outline-variant/30 flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm text-on-surface-variant"><span>© 2025 SIFORA Politeknik Negeri Malang. Hak Cipta Dilindungi Undang-Undang.</span><div class="flex items-center gap-space-md"><a class="hover:text-on-surface transition-colors" data-path="panduan-sop" href="#">Privasi &amp; Kebijakan</a><a class="hover:text-on-surface transition-colors" data-path="panduan-sop" href="#">Ketentuan Layanan Sarpras</a></div></div></div></footer>
@endsection

