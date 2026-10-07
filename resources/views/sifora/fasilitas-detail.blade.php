@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<aside class="fixed left-0 top-0 h-screen w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-md flex items-center gap-space-sm bg-surface-container-low/40"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight leading-tight">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Mahasiswa</span></div></div><div class="px-space-md py-space-sm sf-hide"><span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider px-space-xs">Menu Utama</span></div><nav class="flex flex-col gap-space-xs px-space-sm" data-active-classes="bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]"><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="dashboard" href="{{ route('mahasiswa.dashboard') }}"><span class="material-symbols-outlined text-[20px]">grid_view</span><span>Dashboard</span></a><a aria-current="page" class="flex items-center gap-space-sm px-space-md py-2.5 transition-all bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]" data-path="fasilitas" href="{{ route('fasilitas.index') }}"><span class="material-symbols-outlined text-[20px]">apartment</span><span>Fasilitas</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="jadwal" href="{{ route('fasilitas.show') }}"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span>Jadwal</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="pengajuan" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">edit_calendar</span><span>Pengajuan Saya</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="riwayat" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">history_edu</span><span>Riwayat</span></a></nav></div><div class="p-space-sm flex flex-col gap-space-sm"><a class="flex items-center gap-space-sm px-space-md py-2 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" data-path="bantuan-sop" data-route-label="bantuan &amp; sop sarpras" href="{{ route('home') }}"><span class="material-symbols-outlined text-[18px]">help_center</span><span>Bantuan</span></a><div class="sf-org" title="Status Ormawa: Terverifikasi - Teknologi Informasi"><span class="material-symbols-outlined text-[18px] text-secondary">verified</span><span class="font-label-md text-label-md text-on-surface truncate">HMTI Polinema</span></div></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:bg-surface-container-lowest shadow-[inset_0_0_0_1px_rgba(118,119,125,0.2)] transition-all" placeholder="Cari fasilitas atau pengajuan" type="text"/></div></div><div class="flex items-center gap-space-md ml-space-lg"><a class="inline-flex items-center gap-space-xs h-9 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-[0_1px_4px_rgba(0,81,213,0.25)]" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Ajukan Pinjam</span></a><div class="relative flex items-center"><button class="w-9 h-9 flex items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" type="button"><span class="material-symbols-outlined text-[22px]">notifications</span></button><span class="absolute top-1 right-1 w-4 h-4 bg-error text-on-error rounded-full flex items-center justify-center text-[10px] font-bold leading-none pointer-events-none">3</span></div><div class="h-6 w-px bg-surface-container-highest"></div><div class="flex items-center gap-space-sm pl-space-xs cursor-pointer group"><img alt="Profile" class="w-8 h-8 rounded-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCu2DXO7t5dFar_-jd8DgPvJaIlmtwOEdkMz-iYCxk9yfUDCus8ou64odJpXhAaj4XH2sGNSnhkUzVgt1hQy1irbvdOpkMgLt3aM4jlDaOfOiIHgtuRdXLJk5zWD4g7ABvvvDI6G0yDjTHhxf1C34T4DTTFqbjSOTa2hh5Zn2cCiGeOvdfxU6bNTrWbFhFIN1lv-H5e1VB85GKk6d-WZ-SIL5rsJpZ6Zu2MXw_3foK7PHLpuJXBLYha"/><div class="flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface leading-tight group-hover:text-secondary transition-colors">Rizky Pratama</span></div><span class="material-symbols-outlined text-on-surface-variant text-[18px] group-hover:text-on-surface transition-colors">expand_more</span></div></div></header><main class="w-full pt-16 bg-surface flex-1"><div class="flex flex-col w-full">
<!-- Sub-Header / Breadcrumb & Status Notification -->
<div class="w-full bg-surface-container-low px-space-xl py-space-md">
<div class="max-w-[1440px] mx-auto flex flex-col md:flex-row md:items-center justify-between gap-space-sm">
<nav class="flex items-center gap-space-xs text-on-surface-variant font-label-md text-label-md">
<a class="hover:text-secondary transition-colors" href="{{ route('home') }}">Beranda</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<a class="hover:text-secondary transition-colors" href="{{ route('fasilitas.index') }}">Fasilitas Kampus</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-on-surface font-semibold">Graha Polinema</span>
</nav>
<div class="flex items-center gap-space-sm">
<span class="inline-flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container-highest text-on-surface-variant font-label-sm text-label-sm">
<span class="w-2 h-2 rounded-full bg-secondary"></span> ID Aset: GHP-001-KMP1
        </span>
<span class="inline-flex items-center gap-1 px-space-sm py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px] text-secondary">verified</span> Terverifikasi Standar Nasional
        </span>
</div>
</div>
</div>
<!-- Primary Detail Hero Header -->
<div class="w-full bg-surface-container-lowest px-space-xl py-space-lg shadow-sm">
<div class="max-w-[1440px] mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex flex-wrap items-center gap-space-sm">
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Graha Polinema</h1>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-800 font-label-sm text-label-sm font-semibold">
<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            Tersedia untuk Pengajuan
          </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container text-secondary font-label-sm text-label-sm font-semibold">
<span class="material-symbols-outlined text-[14px]">stars</span>
            Fasilitas Prestisius Polinema
          </span>
</div>
<div class="flex items-center gap-space-xs text-on-surface-variant font-body-md text-body-md">
<span class="material-symbols-outlined text-[18px] text-secondary">location_on</span>
<span>Jl. Soekarno Hatta No. 9, Gedung Graha Kampus Utama Politeknik Negeri Malang</span>
</div>
</div>
<div class="flex flex-wrap items-center gap-space-sm">
<button class="inline-flex items-center gap-space-xs h-10 px-space-md bg-surface-container-low text-on-surface rounded-lg font-label-lg text-label-lg hover:bg-surface-container-high transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">download</span>
<span>Unduh Denah &amp; Aturan Teknis (PDF)</span>
</button>
<a class="inline-flex items-center gap-space-xs h-10 px-space-lg bg-secondary text-on-secondary rounded-lg font-label-lg text-label-lg hover:bg-secondary-container transition-all shadow-[0_2px_8px_rgba(0,81,213,0.35)]" href="#booking-panel">
<span class="material-symbols-outlined text-[18px]">edit_calendar</span>
<span>Ajukan Peminjaman Sekarang</span>
</a>
</div>
</div>
</div>
<!-- Content 2-Column Section -->
<div class="w-full px-space-xl py-space-xl">
<div class="max-w-[1440px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-space-xl">
<!-- LEFT COLUMN: Imagery, Interactive Tabs, Specifications (8 Cols) -->
<div class="lg:col-span-8 flex flex-col gap-space-lg">
<!-- Main Media Showcase -->
<div class="flex flex-col gap-space-sm bg-surface-container-lowest p-space-md rounded-xl shadow-sm">
<div class="relative w-full h-[400px] md:h-[480px] rounded-lg overflow-hidden group">
<img class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105" data-alt="Wide exterior perspective of Graha Polinema auditorium building with faceted glass curtain wall modern architecture surrounded by lush green campus lawns and clear sunny mountain backdrop with students walking in politeknik negeri malang" id="main-gallery-view" src="https://lh3.googleusercontent.com/aida-public/AB6AXuAMn47ED4MjCnAD7GbulRqfiN7mI3jvmNjs4BBNZDS1s2a6BW00_xe6M5QGSBwiU64AuvhCXxqXIqPTVB0R3Qely5bmN1n3ujSjt2EtrNI8jfmUxzie6680IGowkBNCYMifCDMkpThQZCm8fQkXbJR5FY7rA4XGqlTRYIExUKXoIQB3AvpsXnb2dQMDr9YNCFGdQz-u3NpypyegJgRJtKmd7dW6jy_NYWuFQ2hAz8bW3WmtJSIczY5p"/>
<div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent pointer-events-none"></div>
<div class="absolute top-4 left-4 flex gap-2">
<span class="px-2.5 py-1 rounded bg-black/60 backdrop-blur-md text-white font-label-sm text-label-sm">Kapasitas 4.000 Pax</span>
<span class="px-2.5 py-1 rounded bg-secondary/80 backdrop-blur-md text-white font-label-sm text-label-sm">Auditorium &amp; Exhibition Hall</span>
</div>
<div class="absolute bottom-4 left-4 right-4 flex items-center justify-between text-white">
<div>
<p class="font-headline-sm text-headline-sm font-semibold">Tampak Depan Arsitektural Graha</p>
<p class="font-body-sm text-body-sm opacity-90">Kawasan Timur Boulevard Kampus Utama Polinema</p>
</div>
<button class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white/20 hover:bg-white/30 backdrop-blur-md font-label-sm text-label-sm transition-colors" type="button">
<span class="material-symbols-outlined text-[16px]">fullscreen</span>
<span>Perbesar Galeri</span>
</button>
</div>
</div>
<!-- Thumbnail Row -->
<div class="grid grid-cols-3 gap-space-sm">
<button class="relative h-24 rounded-lg overflow-hidden group focus:outline-none ring-2 ring-secondary" onclick="swapGallery(this, 'Auditorium Hall &amp; Panggung Kayu Parquet', 'Kapasitas 2.800 kursi lantai dasar berundak')" type="button">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform" data-alt="Grand interior view of Graha Polinema auditorium with tiered seating blue fabric cinema-grade auditorium chairs, natural timber acoustic wood paneling, stage spotlights, and modern conference setting" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDXcNHpf8BrNxb5A4k8EvIxET-lsatmAjoyVjYmNBCyTuBS1nkOA6m5AaLecpxpNIrCkt77sgBSTwg0pl6HvX3pTMdkStiAFHUrmrN2WKIhTRf08vheABasx-vnDl7ICGDdJ-I-0s7N5kdzZ5TN6bhyF8NnUMoKpzgQQr-cmLenfPTDy6Z3GjyucQ5rhU9oCfBdvx5btTeVwKEsDtBHiyIXgcJRb80FiM3nEPqjZ6Wfmp8R9JnnO_4o"/>
<div class="absolute inset-0 bg-black/20 group-hover:bg-transparent transition-colors"></div>
<span class="absolute bottom-1 left-2 font-label-sm text-[10px] text-white bg-black/60 px-1 rounded">Interior Utama</span>
</button>
<button class="relative h-24 rounded-lg overflow-hidden group focus:outline-none" onclick="swapGallery(this, 'Panggung Utama Parquet Jati &amp; FOH Audio', 'Area panggung megah 24m x 12m dengan rig pencahayaan')" type="button">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform" data-alt="Stage perspective of campus convention hall with warm acoustic wall timber finishes, podium stage, professional lighting truss, presentation screen, and seating visible in foreground" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBgkkicLaXOS2EH7XW53lqxnZy9uuLUW6DCKdAd91SnQCN5ba2whj9e_VYP_-COBZvSjn5reHu6HtmMxzHZSYEngzTJ5xu6JhFTW9GKYajoiGVBkHI2WR40930L_SsoBEJW0TVsmKiz5jzEW5bhCYx9XgUlW-2UuZLPBrxHItbGcwpwCXjkyMNElZzrTHlsw3AOSGEwKF1duQspnRYfZSe07-dE3FFqLrxSBSdRSKlSZemlq5P81B8k"/>
<div class="absolute inset-0 bg-black/20 group-hover:bg-transparent transition-colors"></div>
<span class="absolute bottom-1 left-2 font-label-sm text-[10px] text-white bg-black/60 px-1 rounded">Panggung &amp; Audio</span>
</button>
<button class="relative h-24 rounded-lg overflow-hidden group focus:outline-none" onclick="swapGallery(this, 'Lounge VIP Transit Pejabat &amp; Narasumber', 'Lounge privat terisolasi dengan akses langsung belakang panggung')" type="button">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform" data-alt="Modern VIP meeting lounge room with luxurious leather sofa couches, low oak coffee table, polished floor tiles, air conditioning, and Polinema university emblem plaques on clean minimal wall" src="https://lh3.googleusercontent.com/aida-public/AB6AXuABa5EOISDQww3PMH0vCQ7X-V34sWkJMncFnp7FvEw8MJFC_17e85x7v9BQh-_lMMVfvFW3PVrKXY0MJiY0Hr2UaT1Tj9n8gxAl_4xEBRyVSTtnKq4SL0HJP-0uWbbcFzQYXrwRLNZ5ZQ_lsQUwAHGu4rO7IbOUb2IkBTk_Hsv8-s4nbhFBCU4VswEmphh--0IgQOwIt-gfIVWK0H-O7dtjLaimw00iCeQFYqh1OQroFijQivorpnGN"/>
<div class="absolute inset-0 bg-black/20 group-hover:bg-transparent transition-colors"></div>
<span class="absolute bottom-1 left-2 font-label-sm text-[10px] text-white bg-black/60 px-1 rounded">Ruang VIP Transit</span>
</button>
</div>
</div>
<!-- Metric Fast Highlights Bento -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-space-md">
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between text-on-surface-variant">
<span class="font-label-md text-label-md">Total Kapasitas</span>
<span class="material-symbols-outlined text-secondary text-[20px]">groups</span>
</div>
<div class="mt-space-sm">
<span class="font-headline-lg text-headline-lg font-bold text-on-surface">4.000</span>
<span class="font-label-sm text-label-sm text-on-surface-variant block">Orang (Tingkat 1 &amp; Mezanin)</span>
</div>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between text-on-surface-variant">
<span class="font-label-md text-label-md">Dimensi Panggung</span>
<span class="material-symbols-outlined text-secondary text-[20px]">theater_comedy</span>
</div>
<div class="mt-space-sm">
<span class="font-headline-lg text-headline-lg font-bold text-on-surface">24 × 12 m</span>
<span class="font-label-sm text-label-sm text-on-surface-variant block">Parquet Kayu Jati Premium</span>
</div>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between text-on-surface-variant">
<span class="font-label-md text-label-md">Suplai Listrik</span>
<span class="material-symbols-outlined text-secondary text-[20px]">bolt</span>
</div>
<div class="mt-space-sm">
<span class="font-headline-lg text-headline-lg font-bold text-on-surface">80 kVA</span>
<span class="font-label-sm text-label-sm text-on-surface-variant block">+ Genset Otomatis 150 kVA</span>
</div>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between text-on-surface-variant">
<span class="font-label-md text-label-md">Area Parkir</span>
<span class="material-symbols-outlined text-secondary text-[20px]">directions_car</span>
</div>
<div class="mt-space-sm">
<span class="font-headline-lg text-headline-lg font-bold text-on-surface">300+</span>
<span class="font-label-sm text-label-sm text-on-surface-variant block">Mobil &amp; 1.000 Motor</span>
</div>
</div>
</div>
<!-- Information Tabs Component -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col gap-space-md">
<!-- Tab Navigation -->
<div class="flex items-center gap-space-sm bg-surface-container-low p-1 rounded-lg">
<button class="flex-1 py-2 rounded-md font-label-md text-label-md text-center font-semibold bg-surface-container-lowest text-on-surface shadow-sm transition-all" id="tab-btn-specs" onclick="switchDetailTab('specs')" type="button">
              Spesifikasi &amp; Fasilitas Penunjang
            </button>
<button class="flex-1 py-2 rounded-md font-label-md text-label-md text-center font-semibold text-on-surface-variant hover:text-on-surface transition-all" id="tab-btn-rules" onclick="switchDetailTab('rules')" type="button">
              Tata Tertib &amp; Ketentuan Ormawa
            </button>
<button class="flex-1 py-2 rounded-md font-label-md text-label-md text-center font-semibold text-on-surface-variant hover:text-on-surface transition-all" id="tab-btn-safety" onclick="switchDetailTab('safety')" type="button">
              Prosedur Keamanan &amp; Kelistrikan
            </button>
</div>
<!-- Tab Content 1: Specifications -->
<div class="flex flex-col gap-space-md" id="tab-content-specs">
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
<div class="bg-surface-container-low/60 p-space-md rounded-lg flex flex-col gap-space-xs">
<span class="font-headline-sm text-headline-sm text-on-surface font-semibold flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[20px]">chair</span>
                  Konfigurasi Kursi &amp; Akustik
                </span>
<p class="font-body-md text-body-md text-on-surface-variant">
                  Graha Polinema didesain menggunakan panel peredam akustik kayu mikro-perforasi berstandar simfoni dan konferensi internasional. Kursi teater auditorium berlapis kain anti api dilengkapi meja lipat terintegrasi.
                </p>
<div class="mt-2 flex flex-col gap-1 font-body-sm text-body-sm text-on-surface">
<div class="flex justify-between py-1 bg-surface-container-low px-2 rounded">
<span>Lantai Dasar (Auditorium):</span>
<span class="font-semibold">2.800 Kursi Paten</span>
</div>
<div class="flex justify-between py-1 bg-surface-container-low px-2 rounded">
<span>Lantai Balkon (Mezanin):</span>
<span class="font-semibold">1.200 Kursi Paten</span>
</div>
</div>
</div>
<div class="bg-surface-container-low/60 p-space-md rounded-lg flex flex-col gap-space-xs">
<span class="font-headline-sm text-headline-sm text-on-surface font-semibold flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[20px]">meeting_room</span>
                  Ruang Pendukung Eksklusif
                </span>
<ul class="flex flex-col gap-1.5 font-body-sm text-body-sm text-on-surface-variant mt-1">
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check_circle</span>
<span><strong>4 Ruang Ganti &amp; Rias Ber-AC</strong> dengan cermin Hollywood &amp; wastafel privat</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check_circle</span>
<span><strong>2 Ruang Transit VIP</strong> berfurnitur sofa eksekutif &amp; pantry khusus</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check_circle</span>
<span><strong>FOH &amp; Control Room</strong> digital audio mixing Behringer X32 &amp; DMX Light</span>
</li>
<li class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">check_circle</span>
<span><strong>2 Unit Videotron Indoor</strong> P2.5 High Definition (8m x 4.5m)</span>
</li>
</ul>
</div>
</div>
<!-- Maintenance Status Box -->
<div class="flex items-start gap-space-md p-space-md bg-surface-container-high/60 rounded-xl">
<span class="material-symbols-outlined text-secondary text-[26px]">engineering</span>
<div class="flex flex-col flex-1">
<span class="font-label-lg text-label-lg text-on-surface font-semibold">Jadwal Perawatan Terkini Sarpras</span>
<p class="font-body-md text-body-md text-on-surface-variant">
                  Pemeriksaan Rutin Audio Visual, Lighting, &amp; Genset: <strong class="text-on-surface">Jumat, 24 Oktober 2025 (Pukul 08.00 - 12.00 WIB)</strong>. Pada sesi tersebut gedung dinonaktifkan untuk gladi resik.
                </p>
</div>
<span class="px-2 py-1 bg-surface-container-highest rounded text-on-surface-variant font-label-sm text-label-sm">Rutin Bulanan</span>
</div>
</div>
<!-- Tab Content 2: Rules (Hidden by default) -->
<div class="hidden flex-col gap-space-md" id="tab-content-rules">
<div class="bg-surface-container-low/40 p-space-md rounded-lg flex flex-col gap-space-sm">
<h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Aturan Pengajuan Ormawa &amp; UKM Polinema</h4>
<p class="font-body-md text-body-md text-on-surface-variant">
                Berdasarkan SK Direktur Polinema No. 182/Sarpras/2024 perihal Tata Kelola Fasilitas Utama Kampus:
              </p>
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-sm mt-2">
<div class="p-3 bg-surface-container-lowest rounded-lg">
<span class="font-label-md text-label-md text-secondary font-semibold block mb-1">1. Batas Waktu Pengajuan</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Proposal pengajuan beserta lembar pengesahan Dosen Pembina wajib diserahkan minimal <strong>14 hari kerja</strong> sebelum tanggal pelaksanaan.</p>
</div>
<div class="p-3 bg-surface-container-lowest rounded-lg">
<span class="font-label-md text-label-md text-secondary font-semibold block mb-1">2. Gladi Resik &amp; Loading Barang</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Loading barang panggung diizinkan H-1 mulai pukul 18.00 WIB dengan konfirmasi petugas jaga Satpam Graha.</p>
</div>
<div class="p-3 bg-surface-container-lowest rounded-lg">
<span class="font-label-md text-label-md text-secondary font-semibold block mb-1">3. Larangan Makanan &amp; Minuman</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Dilarang membawa makanan berkuah, permen karet, dan minuman manis ke dalam area karpet kursi auditorium utama.</p>
</div>
<div class="p-3 bg-surface-container-lowest rounded-lg">
<span class="font-label-md text-label-md text-secondary font-semibold block mb-1">4. Penyerahan Kebersihan</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Kondisi gedung wajib kembali bersih maksimal 3 jam setelah acara rampung, didampingi berita acara bersama teknisi.</p>
</div>
</div>
</div>
</div>
<!-- Tab Content 3: Safety (Hidden by default) -->
<div class="hidden flex-col gap-space-md" id="tab-content-safety">
<div class="bg-surface-container-low/40 p-space-md rounded-lg flex flex-col gap-space-sm">
<h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Prosedur K3L dan Jalur Kelistrikan Ekstra</h4>
<p class="font-body-md text-body-md text-on-surface-variant">
                Demi keselamatan seluruh civitas academica dan peralatan inventaris gedung, panitia diwajibkan mematuhi pedoman teknis berikut:
              </p>
<div class="flex flex-col gap-2 font-body-sm text-body-sm text-on-surface">
<div class="flex items-start gap-2 bg-surface-container-lowest p-3 rounded-lg">
<span class="material-symbols-outlined text-secondary text-[20px]">warning</span>
<span><strong>Penambahan Daya Sound System Vendor:</strong> Wajib menggunakan panel distribusi eksternal dan lapor teknisi Graha sebelum instalasi. Dilarang jumper langsung pada MCB utama gedung.</span>
</div>
<div class="flex items-start gap-2 bg-surface-container-lowest p-3 rounded-lg">
<span class="material-symbols-outlined text-secondary text-[20px]">emergency</span>
<span><strong>Jalur Evakuasi Darurat:</strong> Graha memiliki 8 pintu keluar darurat di lantai 1 dan 4 tangga darurat di balkon. Panitia dilarang menumpuk dekorasi di depan pintu darurat.</span>
</div>
</div>
</div>
</div>
</div>
</div>
<!-- RIGHT COLUMN: Fast Booking Panel & Operations Contact (4 Cols) -->
<div class="lg:col-span-4 flex flex-col gap-space-lg" id="booking-panel">
<!-- Reservation Summary Card -->
<div class="bg-surface-container-lowest rounded-xl shadow-md p-space-lg flex flex-col gap-space-md">
<div class="flex items-center justify-between pb-space-sm border-b border-surface-container-high">
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider block">Status Biaya Ormawa</span>
<span class="font-headline-md text-headline-md font-bold text-secondary">Rp 0 (Bebas Biaya)</span>
</div>
<span class="px-2.5 py-1 rounded bg-surface-container text-on-surface font-label-sm text-label-sm font-semibold">Subsidi Kampus</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Sesuai regulasi kemahasiswaan Polinema, seluruh Himpunan Mahasiswa Jurusan (HMJ) dan UKM terdaftar berhak menggunakan Graha secara gratis untuk agenda berskala nasional/regional.
          </p>
<!-- Interactive Quick Booking Form -->
<div class="flex flex-col gap-space-sm bg-surface-container-low p-space-md rounded-lg">
<span class="font-label-lg text-label-lg font-semibold text-on-surface">Cek Ketersediaan Cepat</span>
<div class="flex flex-col gap-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Perkiraan Tanggal Pelaksanaan</label>
<div class="relative">
<input class="w-full h-10 px-3 bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-secondary/30" id="input-quick-date" type="date" value="2025-10-28"/>
</div>
</div>
<div class="flex flex-col gap-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Jenis Kegiatan</label>
<select class="w-full h-10 px-3 bg-surface-container-lowest rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:ring-2 focus:ring-secondary/30">
<option value="seminar">Seminar Nasional / Konferensi</option>
<option value="expo">Pameran Teknologi &amp; Kewirausahaan</option>
<option value="dies">Dies Natalis / Pentas Seni UKM</option>
<option value="wisuda">Seremoni / Pelantikan Himpunan</option>
<option value="lomba">Kompetisi Mahasiswa Regional</option>
</select>
</div>
<div class="flex flex-col gap-1">
<label class="font-label-sm text-label-sm text-on-surface-variant">Pilihan Sesi Penggunaan</label>
<div class="grid grid-cols-3 gap-1">
<label class="flex flex-col items-center justify-center p-2 rounded-lg bg-surface-container-lowest text-center cursor-pointer hover:bg-surface-container-high transition-colors text-xs font-semibold has-[:checked]:bg-secondary has-[:checked]:text-white">
<input checked="" class="hidden" name="sesi" type="checkbox"/>
<span>Pagi</span>
<span class="text-[10px] font-normal opacity-80">07:00-12:00</span>
</label>
<label class="flex flex-col items-center justify-center p-2 rounded-lg bg-surface-container-lowest text-center cursor-pointer hover:bg-surface-container-high transition-colors text-xs font-semibold has-[:checked]:bg-secondary has-[:checked]:text-white">
<input checked="" class="hidden" name="sesi" type="checkbox"/>
<span>Siang</span>
<span class="text-[10px] font-normal opacity-80">13:00-17:00</span>
</label>
<label class="flex flex-col items-center justify-center p-2 rounded-lg bg-surface-container-lowest text-center cursor-pointer hover:bg-surface-container-high transition-colors text-xs font-semibold has-[:checked]:bg-secondary has-[:checked]:text-white">
<input class="hidden" name="sesi" type="checkbox"/>
<span>Malam</span>
<span class="text-[10px] font-normal opacity-80">18:00-22:00</span>
</label>
</div>
</div>
<div class="p-2.5 bg-emerald-50 rounded-lg flex items-center gap-2 text-emerald-800 font-label-sm text-label-sm mt-1">
<span class="material-symbols-outlined text-[18px]">event_available</span>
<span><strong>Slot 28 Okt 2025 Tersedia</strong> untuk sesi Pagi &amp; Siang!</span>
</div>
<button class="w-full h-11 mt-1 bg-secondary hover:bg-secondary-container text-on-secondary rounded-lg font-label-lg text-label-lg font-semibold flex items-center justify-center gap-2 shadow-sm transition-all" onclick="scrollToCalendar()" type="button">
<span>Buka Jadwal &amp; Formulir</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</button>
</div>
<!-- Document Checklist Micro-Widget -->
<div class="flex flex-col gap-2">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider font-semibold">Syarat Lampiran Digital</span>
<div class="flex items-center justify-between text-body-sm text-on-surface py-1">
<span class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">description</span> Surat Permohonan BEM/HMJ
              </span>
<span class="text-emerald-700 font-label-sm text-[11px] font-semibold">Wajib</span>
</div>
<div class="flex items-center justify-between text-body-sm text-on-surface py-1">
<span class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">approval_delegation</span> Lembar TTD Pembina
              </span>
<span class="text-emerald-700 font-label-sm text-[11px] font-semibold">Wajib</span>
</div>
<div class="flex items-center justify-between text-body-sm text-on-surface py-1">
<span class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[16px]">badge</span> Rundown &amp; Estimasi Peserta
              </span>
<span class="text-emerald-700 font-label-sm text-[11px] font-semibold">Wajib</span>
</div>
</div>
</div>
<!-- Technical Coordinator Contact Box -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-md flex flex-col gap-space-sm">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed">
<span class="material-symbols-outlined text-[22px]">engineering</span>
</div>
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface font-semibold">Koordinator Lapangan Graha</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Unit Pelaksana Teknis Sarana Prasarana</span>
</div>
</div>
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col gap-1 font-body-sm text-body-sm">
<span class="font-semibold text-on-surface">Pak Hendro Purnomo, S.T.</span>
<span class="text-on-surface-variant">Kantor Pengelola: Ruang Teknis Graha Pintu Barat Lantai 1</span>
<span class="text-secondary font-medium flex items-center gap-1 mt-1">
<span class="material-symbols-outlined text-[16px]">call</span> (0341) 404424 Ext. 108
            </span>
</div>
<div class="flex items-center gap-2 text-on-surface-variant text-label-sm">
<span class="material-symbols-outlined text-[16px] text-emerald-600">alarm</span>
<span>Jam Operasional Layanan: Senin - Jumat (08.00 - 16.00 WIB)</span>
</div>
</div>
</div>
</div>
</div>
<!-- Interactive Availability Calendar Section -->
<section class="w-full bg-surface-container-low/50 px-space-xl py-space-xl" id="calendar-section">
<div class="max-w-[1440px] mx-auto flex flex-col gap-space-lg">
<!-- Calendar Section Header & Status Legend -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
<div>
<div class="flex items-center gap-2 text-secondary font-label-md text-label-md font-semibold">
<span class="material-symbols-outlined text-[18px]">calendar_month</span>
<span>JADWAL OKUPANSI FASILITAS</span>
</div>
<h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight mt-1">
            Kalender Ketersediaan Graha Polinema
          </h2>
<p class="font-body-md text-body-md text-on-surface-variant">
            Pilih tanggal kosong dan tentukan sesi pelaksanaan kegiatan untuk memvalidasi proposal otomatis.
          </p>
</div>
<!-- Color Legend -->
<div class="flex flex-wrap items-center gap-space-md bg-surface-container-lowest p-space-sm px-space-md rounded-xl shadow-sm">
<div class="flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface">
<span class="w-3 h-3 rounded-full bg-emerald-500"></span>
<span>Tersedia</span>
</div>
<div class="flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface">
<span class="w-3 h-3 rounded-full bg-secondary"></span>
<span>Terpilih</span>
</div>
<div class="flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface">
<span class="w-3 h-3 rounded-full bg-rose-500"></span>
<span>Terisi Ormawa / Agenda Kampus</span>
</div>
<div class="flex items-center gap-1.5 font-label-sm text-label-sm text-on-surface">
<span class="w-3 h-3 rounded-full bg-amber-500"></span>
<span>Maintenance / Perawatan</span>
</div>
</div>
</div>
<!-- Month Navigation Controls -->
<div class="flex items-center justify-between bg-surface-container-lowest px-space-lg py-space-sm rounded-xl shadow-sm">
<div class="flex items-center gap-space-md">
<h3 class="font-headline-md text-headline-md text-on-surface font-bold">Oktober 2025</h3>
<span class="px-2 py-0.5 rounded bg-surface-container text-secondary font-label-sm text-label-sm">Semester Ganjil 2025/2026</span>
</div>
<div class="flex items-center gap-space-xs">
<button class="w-9 h-9 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-low transition-colors" type="button">
<span class="material-symbols-outlined text-[20px]">chevron_left</span>
</button>
<button class="px-3 h-9 rounded-lg font-label-md text-label-md bg-surface-container-high text-on-surface" type="button">Bulan Ini</button>
<button class="w-9 h-9 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-low transition-colors" type="button">
<span class="material-symbols-outlined text-[20px]">chevron_right</span>
</button>
</div>
</div>
<!-- Interactive Month Grid -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col gap-2 overflow-x-auto">
<!-- Weekday Headers -->
<div class="grid grid-cols-7 min-w-[700px] gap-2 pb-2 text-center font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">
<span class="text-rose-600 font-bold">Minggu</span>
<span>Senin</span>
<span>Selasa</span>
<span>Rabu</span>
<span>Kamis</span>
<span>Jumat</span>
<span>Sabtu</span>
</div>
<!-- Days Grid (October 2025 starts Wednesday) -->
<div class="grid grid-cols-7 min-w-[700px] gap-2">
<!-- Prev Month Spillover (Sep 28 - 30) -->
<div class="h-28 p-2 rounded-lg bg-surface-container-low/40 opacity-40 flex flex-col justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">28 Sep</span>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/40 opacity-40 flex flex-col justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">29 Sep</span>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/40 opacity-40 flex flex-col justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">30 Sep</span>
</div>
<!-- Day 1 to 5 -->
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">1</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Pagi-Malam Kosong</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">2</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">3</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<!-- Saturday 4 (Booked by UKM Seni) -->
<div class="h-28 p-2 rounded-lg bg-rose-50/70 border-l-4 border-rose-500 flex flex-col justify-between">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-rose-950">4</span>
<span class="material-symbols-outlined text-[14px] text-rose-600">block</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[9px] font-bold text-rose-800 uppercase leading-none">Full Booked</span>
<span class="text-[10px] text-rose-900 truncate">Pentas UKM Teater</span>
</div>
</div>
<!-- Week 2 (Days 5 to 11) -->
<div class="h-28 p-2 rounded-lg bg-rose-50/70 border-l-4 border-rose-500 flex flex-col justify-between">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-rose-950">5</span>
<span class="material-symbols-outlined text-[14px] text-rose-600">block</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[9px] font-bold text-rose-800 uppercase leading-none">Full Booked</span>
<span class="text-[10px] text-rose-900 truncate">Closing Seni Budaya</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">6</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">7</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">8</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">9</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">10</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<!-- Saturday 11 (Wisuda Polinema Tahap I) -->
<div class="h-28 p-2 rounded-lg bg-rose-50/70 border-l-4 border-rose-500 flex flex-col justify-between">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-rose-950">11</span>
<span class="material-symbols-outlined text-[14px] text-rose-600">school</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[9px] font-bold text-rose-800 uppercase leading-none">Agenda Institusi</span>
<span class="text-[10px] text-rose-900 truncate">Wisuda Polinema Gel. 1</span>
</div>
</div>
<!-- Week 3 (Days 12 to 18) -->
<div class="h-28 p-2 rounded-lg bg-rose-50/70 border-l-4 border-rose-500 flex flex-col justify-between">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-rose-950">12</span>
<span class="material-symbols-outlined text-[14px] text-rose-600">school</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[9px] font-bold text-rose-800 uppercase leading-none">Agenda Institusi</span>
<span class="text-[10px] text-rose-900 truncate">Wisuda Polinema Gel. 2</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">13</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">14</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">15</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">16</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">17</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<!-- Saturday 18 (Booked HMTE) -->
<div class="h-28 p-2 rounded-lg bg-rose-50/70 border-l-4 border-rose-500 flex flex-col justify-between">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-rose-950">18</span>
<span class="material-symbols-outlined text-[14px] text-rose-600">groups</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[9px] font-bold text-rose-800 uppercase leading-none">Ormawa Booked</span>
<span class="text-[10px] text-rose-900 truncate">Elektro Innovation Fest</span>
</div>
</div>
<!-- Week 4 (Days 19 to 25) -->
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">19</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">20</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">21</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">22</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">23</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<!-- Friday 24 (Maintenance Rutin) -->
<div class="h-28 p-2 rounded-lg bg-amber-50/80 border-l-4 border-amber-500 flex flex-col justify-between">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-amber-950">24</span>
<span class="material-symbols-outlined text-[14px] text-amber-700">build</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[9px] font-bold text-amber-800 uppercase leading-none">Maintenance</span>
<span class="text-[10px] text-amber-950 truncate">Uji Audio &amp; Genset</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">25</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia Penuh</span>
</div>
</div>
<!-- Week 5 (Days 26 to 31) -->
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">26</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">27</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<!-- DAY 28 (CURRENT ACTIVE / SELECTED TARGET) -->
<div class="h-28 p-2 rounded-lg bg-secondary-container text-on-secondary-container shadow-md flex flex-col justify-between relative ring-2 ring-secondary">
<div class="flex justify-between items-center">
<span class="font-headline-sm text-headline-sm font-bold">28</span>
<span class="material-symbols-outlined text-[16px]">check_circle</span>
</div>
<div class="flex flex-col gap-0.5">
<span class="text-[10px] font-bold uppercase tracking-wider bg-white/20 px-1 py-0.5 rounded inline-block">Slot Anda Terpilih</span>
<span class="text-[10px] opacity-90 truncate">Pagi &amp; Siang (Seminar)</span>
</div>
<!-- Tooltip pointer indicator -->
<div class="absolute -top-3 left-1/2 -translate-x-1/2 bg-on-surface text-surface text-[10px] px-2 py-0.5 rounded font-label-sm whitespace-nowrap shadow-sm">
              Slot Tersedia untuk Ormawa
            </div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">29</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">30</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia</span>
</div>
</div>
<div class="h-28 p-2 rounded-lg bg-surface-container-low/60 flex flex-col justify-between group hover:bg-surface-container-high transition-colors cursor-pointer">
<div class="flex justify-between items-center">
<span class="font-label-md text-label-md font-semibold text-on-surface">31</span>
<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
</div>
<div class="flex flex-col gap-1">
<span class="text-[10px] px-1 py-0.5 rounded bg-emerald-100 text-emerald-800 font-medium truncate">Tersedia Penuh</span>
</div>
</div>
<!-- Empty placeholder for month end balance -->
<div class="h-28 p-2 rounded-lg bg-surface-container-low/40 opacity-40 flex flex-col justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">1 Nov</span>
</div>
</div>
</div>
</div>
</section>
<!-- Sticky Bottom Quick Action Bar for Booking Workflow -->
<div class="sticky bottom-0 left-0 right-0 bg-surface-container-lowest/95 backdrop-blur-md border-t border-surface-container-high py-space-sm px-space-xl z-30 shadow-[0_-4px_12px_rgba(0,0,0,0.06)]">
<div class="max-w-[1440px] mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
<div class="flex items-center gap-space-md">
<div class="w-10 h-10 rounded-lg bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed hidden sm:flex">
<span class="material-symbols-outlined text-[24px]">event_seat</span>
</div>
<div class="flex flex-col">
<div class="flex items-center gap-2">
<span class="font-label-lg text-label-lg font-bold text-on-surface">Graha Polinema</span>
<span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-label-sm text-[10px] font-semibold">Tersedia</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">
            Slot Terpilih: <strong class="text-secondary font-semibold">Selasa, 28 Oktober 2025</strong> (Sesi Pagi - Siang: 07.00 - 17.00 WIB)
          </span>
</div>
</div>
<div class="flex items-center gap-space-sm self-end sm:self-center">
<div class="text-right hidden md:block">
<span class="font-label-sm text-label-sm text-on-surface-variant block">Pemohon: HMTI Polinema</span>
<span class="font-label-sm text-label-sm text-emerald-600 font-semibold">Biaya Gedung: Bebas Biaya</span>
</div>
<a class="inline-flex items-center gap-2 h-11 px-space-lg bg-secondary hover:bg-secondary-container text-on-secondary rounded-lg font-label-lg text-label-lg font-semibold transition-all shadow-[0_2px_10px_rgba(0,81,213,0.3)]" href="{{ route('peminjaman.create') }}">
<span>Lanjut ke Form Peminjaman</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</a>
</div>
</div>
</div>
</div>
<script>
  function swapGallery(el, title, sub) {
    const mainImg = document.getElementById('main-gallery-view');
    const clickedImg = el.querySelector('img');
    if (mainImg && clickedImg) {
      // Swap placeholders or sources
      const tempSrc = mainImg.src;
      const tempAlt = mainImg.getAttribute('data-alt');
      
      mainImg.src = clickedImg.src;
      mainImg.setAttribute('data-alt', clickedImg.getAttribute('data-alt'));
      
      clickedImg.src = tempSrc;
      clickedImg.setAttribute('data-alt', tempAlt);

      // Re-trigger active ring indicators
      document.querySelectorAll('#tab-content-specs, button').forEach(b => b.classList.remove('ring-2', 'ring-secondary'));
      el.classList.add('ring-2', 'ring-secondary');
    }
  }

  function switchDetailTab(tabName) {
    // Buttons
    const btnSpecs = document.getElementById('tab-btn-specs');
    const btnRules = document.getElementById('tab-btn-rules');
    const btnSafety = document.getElementById('tab-btn-safety');

    // Panes
    const contentSpecs = document.getElementById('tab-content-specs');
    const contentRules = document.getElementById('tab-content-rules');
    const contentSafety = document.getElementById('tab-content-safety');

    const activeClasses = ['bg-surface-container-lowest', 'text-on-surface', 'shadow-sm'];
    const inactiveClasses = ['text-on-surface-variant'];

    // Reset all tabs
    [btnSpecs, btnRules, btnSafety].forEach(b => {
      b.classList.remove(...activeClasses);
      b.classList.add('text-on-surface-variant');
    });

    [contentSpecs, contentRules, contentSafety].forEach(c => {
      c.classList.add('hidden');
      c.classList.remove('flex');
    });

    if (tabName === 'specs') {
      btnSpecs.classList.add(...activeClasses);
      btnSpecs.classList.remove('text-on-surface-variant');
      contentSpecs.classList.remove('hidden');
      contentSpecs.classList.add('flex');
    } else if (tabName === 'rules') {
      btnRules.classList.add(...activeClasses);
      btnRules.classList.remove('text-on-surface-variant');
      contentRules.classList.remove('hidden');
      contentRules.classList.add('flex');
    } else if (tabName === 'safety') {
      btnSafety.classList.add(...activeClasses);
      btnSafety.classList.remove('text-on-surface-variant');
      contentSafety.classList.remove('hidden');
      contentSafety.classList.add('flex');
    }
  }

  function scrollToCalendar() {
    const calendar = document.getElementById('calendar-section');
    if (calendar) {
      calendar.scrollIntoView({ behavior: 'smooth' });
    }
  }
</script></main></div>
@endsection
