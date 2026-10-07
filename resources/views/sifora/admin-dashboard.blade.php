@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Admin Sarpras</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">PORTAL ADMIN SARPRAS &amp; BAU</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a aria-current="page" class="flex items-center justify-between px-space-md py-space-sm transition-all group bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg" data-path="dashboard" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container font-bold">2</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold">7</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="disposisi" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-container-high text-on-surface font-bold">3</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pengajuan, gedung, disposisi" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tambah pengajuan langsung" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Tambah Pengajuan</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Ir. Bambang Sugiarto, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full space-y-space-xl">
<!-- Breadcrumb Navigation & Top Metadata Pill -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm">
<nav aria-label="Breadcrumb" class="flex items-center gap-2 font-label-md text-label-md text-outline">
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Portal Administrator</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-on-surface font-semibold">Dashboard Operasional Sarpras</span>
</nav>
<div class="flex items-center gap-2 self-start sm:self-auto px-3 py-1 bg-surface-container rounded-full shadow-sm">
<span class="relative flex h-2 w-2">
<span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-secondary opacity-75"></span>
<span class="relative inline-flex rounded-full h-2 w-2 bg-secondary"></span>
</span>
<span class="font-label-sm text-label-sm text-on-surface">Data Realtime: Terakhir sinkronisasi 10:42 WIB</span>
</div>
</div>
<!-- Page Header & Action Toolbar -->
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-lg pb-space-xs">
<div class="space-y-1.5 max-w-3xl">
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight font-bold">
        Dashboard Manajemen Sarana &amp; Prasarana
      </h1>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
        Monitoring real-time reservasi gedung, utilisasi aset, dan otorisasi perizinan terpadu Politeknik Negeri Malang.
      </p>
</div>
<!-- Quick Action Bar -->
<div class="flex flex-wrap items-center gap-space-sm flex-shrink-0">
<button class="inline-flex items-center gap-2 px-space-md h-10 rounded-lg bg-surface-container-low text-on-surface font-label-lg text-label-lg shadow-sm hover:bg-surface-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">download</span>
<span>Unduh Rekap Harian (PDF)</span>
</button>
<a class="inline-flex items-center gap-2 px-space-md h-10 rounded-lg bg-surface-container-low text-on-surface font-label-lg text-label-lg shadow-sm hover:bg-surface-container transition-all" href="{{ route('admin.dashboard') }}">
<span class="material-symbols-outlined text-[18px]">calendar_today</span>
<span>Kalender Master</span>
</a>
<button class="inline-flex items-center gap-2 px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">domain_add</span>
<span>+ Buat Reservasi Institusi</span>
</button>
</div>
</div>
<!-- 5 Summary Metric KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-space-md">
<!-- Card 1: Total Pengajuan -->
<div class="flex flex-col justify-between p-space-lg bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-outline uppercase tracking-wider">Total Pengajuan</span>
<div class="w-8 h-8 rounded-lg bg-surface-container-low flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[20px]">assignment</span>
</div>
</div>
<div class="my-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-bold">148</span>
<span class="font-label-md text-label-md text-outline">berkas</span>
</div>
<p class="font-body-sm text-body-sm text-outline mt-1">Bulan ini (Oktober 2025)</p>
</div>
<div class="flex items-center justify-between pt-space-xs">
<span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-on-tertiary-container font-semibold">
<span class="material-symbols-outlined text-[14px]">arrow_upward</span>
          14% vs Sept
        </span>
<span class="px-2 py-0.5 rounded-full bg-surface-container-low font-label-sm text-label-sm text-secondary font-bold">
          84% Selesai
        </span>
</div>
</div>
<!-- Card 2: Menunggu Persetujuan -->
<div class="flex flex-col justify-between p-space-lg bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-outline uppercase tracking-wider">Menunggu TTD</span>
<div class="w-8 h-8 rounded-lg bg-error-container/40 flex items-center justify-center text-error">
<span class="material-symbols-outlined text-[20px]">pending_actions</span>
</div>
</div>
<div class="my-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-error font-bold">7</span>
<span class="font-label-md text-label-md text-error">berkas</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Butuh verifikasi segera</p>
</div>
<div class="flex items-center justify-between pt-space-xs">
<span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold">
          3 Prioritas H-3
        </span>
<span class="font-label-sm text-label-sm text-outline">2 Tahap BAU</span>
</div>
</div>
<!-- Card 3: Fasilitas Aktif -->
<div class="flex flex-col justify-between p-space-lg bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-outline uppercase tracking-wider">Fasilitas Aktif</span>
<div class="w-8 h-8 rounded-lg bg-surface-container-low flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[20px]">meeting_room</span>
</div>
</div>
<div class="my-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-bold">12</span>
<span class="font-label-md text-label-md text-outline">dari 14 Unit</span>
</div>
<p class="font-body-sm text-body-sm text-outline mt-1">98% Kapasitas terdata</p>
</div>
<div class="flex items-center justify-between pt-space-xs">
<span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-on-surface-variant">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
          Siap Digunakan
        </span>
<span class="font-label-sm text-label-sm text-outline">2 Perawatan</span>
</div>
</div>
<!-- Card 4: Jadwal Maintenance -->
<div class="flex flex-col justify-between p-space-lg bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-outline uppercase tracking-wider">Jadwal Perawatan</span>
<div class="w-8 h-8 rounded-lg bg-surface-container-low flex items-center justify-center text-on-surface-variant">
<span class="material-symbols-outlined text-[20px]">construction</span>
</div>
</div>
<div class="my-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-bold">2</span>
<span class="font-label-md text-label-md text-outline">Gedung</span>
</div>
<p class="font-body-sm text-body-sm text-outline mt-1 truncate" title="Graha Polinema &amp; Lab Terpadu">Graha &amp; Lab Terpadu</p>
</div>
<div class="flex items-center justify-between pt-space-xs">
<span class="px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface font-label-sm text-label-sm font-semibold">
          Pemeriksaan Rutin
        </span>
<span class="font-label-sm text-label-sm text-outline">Oktober</span>
</div>
</div>
<!-- Card 5: Tingkat Okupansi -->
<div class="flex flex-col justify-between p-space-lg bg-surface-container-lowest rounded-xl shadow-sm hover:shadow-md transition-all">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-outline uppercase tracking-wider">Rata-rata Okupansi</span>
<div class="w-8 h-8 rounded-lg bg-surface-container-low flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[20px]">donut_large</span>
</div>
</div>
<div class="my-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-secondary font-bold">78.4%</span>
</div>
<p class="font-body-sm text-body-sm text-outline mt-1">Target Triwulan: 80%</p>
</div>
<div class="flex items-center justify-between pt-space-xs">
<span class="inline-flex items-center gap-1 font-label-sm text-label-sm text-on-tertiary-container font-semibold">
<span class="material-symbols-outlined text-[14px]">trending_up</span>
          Puncak Akhir Pekan
        </span>
</div>
</div>
</div>
<!-- Campus Facility Visual Feature (Graha Polinema Showcase Banner) -->
<div class="relative overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
<div class="grid grid-cols-1 lg:grid-cols-12">
<!-- Image side -->
<div class="lg:col-span-7 relative h-64 lg:h-auto min-h-[220px]">
<img class="w-full h-full object-cover" data-alt="Modern architectural glass facade of Graha Polinema auditorium building at State Polytechnic of Malang with landscaped campus plaza, sunny day, clear blue sky, students walking with navy blue blazers in sharp corporate academic photography." src="https://lh3.googleusercontent.com/aida-public/AB6AXuCVqnsABk-n5PJzMpznIIWtFO4UAGJI5h10bI7wfUZ9m_yKBkASymrsos6APrbDe17w8Hg-dOjZYjNzu_-WQ9LIepKKzN_CCSUMl2-c0HoVm3VBCxrlvnpcqtWXMVnsHKYWfg2h5yz09C6dtfhkSGc7kOcbalYptNzcWG4Mhj66WuH6kGgaqgKWnWP2IaMesUro-SbvZRLtM1uaAQ5730OOnabSPM-UMWmeajL8sRK5Ae8_OGKzUzCf"/>
<div class="absolute inset-0 bg-gradient-to-t from-surface-container-lowest via-transparent to-transparent lg:bg-gradient-to-r lg:from-transparent lg:to-surface-container-lowest"></div>
<div class="absolute top-4 left-4 flex gap-2">
<span class="px-2.5 py-1 rounded-md bg-surface-container-lowest/90 backdrop-blur-md font-label-sm text-label-sm text-on-surface font-semibold shadow-sm">
            Ikon Sarpras Utama Polinema
          </span>
<span class="px-2.5 py-1 rounded-md bg-secondary text-on-secondary font-label-sm text-label-sm font-semibold shadow-sm">
            Kapasitas 4.000 Audiens
          </span>
</div>
</div>
<!-- Information side -->
<div class="lg:col-span-5 p-space-lg flex flex-col justify-between space-y-4">
<div>
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-bold">Status Fasilitas Unggulan</span>
<span class="px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface font-label-sm text-label-sm font-semibold">Aktif • Terjadwal</span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface font-bold mt-1">Graha Polinema &amp; Kompleks Serbaguna</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-2 leading-relaxed">
            Pusat kegiatan seremonial wisuda, expo kewirausahaan, serta seminar akbar nasional. Dilengkapi sistem akustik terstandardisasi, tata panggung hidraulik, dan pendingin ruangan terintegrasi BAU.
          </p>
</div>
<div class="grid grid-cols-3 gap-2 py-2">
<div class="p-2.5 rounded-lg bg-surface-container-low text-center">
<p class="font-label-sm text-label-sm text-outline">Minggu Ini</p>
<p class="font-headline-sm text-headline-sm font-bold text-on-surface mt-0.5">5 Event</p>
</div>
<div class="p-2.5 rounded-lg bg-surface-container-low text-center">
<p class="font-label-sm text-label-sm text-outline">Okupansi</p>
<p class="font-headline-sm text-headline-sm font-bold text-secondary mt-0.5">92.0%</p>
</div>
<div class="p-2.5 rounded-lg bg-surface-container-low text-center">
<p class="font-label-sm text-label-sm text-outline">Inspeksi</p>
<p class="font-label-md text-label-md font-bold text-on-tertiary-container mt-1">24 Okt</p>
</div>
</div>
<div class="flex items-center justify-between pt-1">
<span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-secondary">verified_user</span>
            SOP Sarpras Berizin Kemendikbudristek
          </span>
<a class="inline-flex items-center gap-1 font-label-md text-label-md text-secondary hover:text-secondary-container font-semibold transition-colors" href="{{ route('fasilitas.show') }}">
<span>Detail Jadwal Graha</span>
<span class="material-symbols-outlined text-[16px]">arrow_forward</span>
</a>
</div>
</div>
</div>
</div>
<!-- Analytics & Data Visualization Row (3 Bespoke SVG Visualizations) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md">
<!-- Chart 1: Tren Peminjaman Mingguan (Area Multi-Line) -->
<div class="lg:col-span-5 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between pb-space-sm">
<div>
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Tren Peminjaman Mingguan</h2>
<p class="font-body-sm text-body-sm text-outline">Perbandingan Pengajuan Masuk vs Disetujui (6 Pekan Terakhir)</p>
</div>
<div class="flex items-center gap-2">
<span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
<span class="font-label-sm text-label-sm text-outline mr-2">Masuk</span>
<span class="w-2.5 h-2.5 rounded-full bg-surface-tint"></span>
<span class="font-label-sm text-label-sm text-outline">Disetujui</span>
</div>
</div>
<!-- SVG Area/Line Chart -->
<div class="w-full my-auto pt-2">
<svg class="w-full h-44 overflow-visible" viewbox="0 0 460 170">
<defs>
<lineargradient id="gradSecondary" x1="0%" x2="0%" y1="0%" y2="100%">
<stop offset="0%" stop-color="#0051d5" stop-opacity="0.28"></stop>
<stop offset="100%" stop-color="#0051d5" stop-opacity="0.0"></stop>
</lineargradient>
<lineargradient id="gradApproved" x1="0%" x2="0%" y1="0%" y2="100%">
<stop offset="0%" stop-color="#565e74" stop-opacity="0.15"></stop>
<stop offset="100%" stop-color="#565e74" stop-opacity="0.0"></stop>
</lineargradient>
</defs>
<!-- Horizontal reference grid lines -->
<line stroke="#eff4ff" stroke-dasharray="3 3" stroke-width="1.5" x1="30" x2="440" y1="20" y2="20"></line>
<line stroke="#eff4ff" stroke-dasharray="3 3" stroke-width="1.5" x1="30" x2="440" y1="60" y2="60"></line>
<line stroke="#eff4ff" stroke-dasharray="3 3" stroke-width="1.5" x1="30" x2="440" y1="100" y2="100"></line>
<line stroke="#eff4ff" stroke-width="1.5" x1="30" x2="440" y1="140" y2="140"></line>
<!-- Axis Y Labels -->
<text class="font-label-sm text-[10px] fill-outline" x="8" y="24">40</text>
<text class="font-label-sm text-[10px] fill-outline" x="8" y="64">30</text>
<text class="font-label-sm text-[10px] fill-outline" x="8" y="104">20</text>
<text class="font-label-sm text-[10px] fill-outline" x="8" y="144">0</text>
<!-- Shaded Area 1 (Pengajuan Masuk) -->
<path d="M 40,118 Q 110,65 180,82 T 320,38 T 440,28 L 440,140 L 40,140 Z" fill="url(#gradSecondary)"></path>
<!-- Path 1: Pengajuan Masuk -->
<path d="M 40,118 Q 110,65 180,82 T 320,38 T 440,28" fill="none" stroke="#0051d5" stroke-linecap="round" stroke-width="2.5"></path>
<!-- Path 2: Disetujui -->
<path d="M 40,130 Q 110,95 180,105 T 320,58 T 440,46" fill="none" stroke="#565e74" stroke-dasharray="4 3" stroke-linecap="round" stroke-width="2"></path>
<!-- Interactive Dots for Week 6 -->
<circle cx="440" cy="28" fill="#0051d5" r="4.5" stroke="#ffffff" stroke-width="2"></circle>
<circle cx="440" cy="46" fill="#565e74" r="4" stroke="#ffffff" stroke-width="1.5"></circle>
<!-- Axis X Labels -->
<text class="font-label-sm text-[10px] fill-outline" x="35" y="160">Pkn 1</text>
<text class="font-label-sm text-[10px] fill-outline" x="110" y="160">Pkn 2</text>
<text class="font-label-sm text-[10px] fill-outline" x="185" y="160">Pkn 3</text>
<text class="font-label-sm text-[10px] fill-outline" x="260" y="160">Pkn 4</text>
<text class="font-label-sm text-[10px] fill-outline" x="335" y="160">Pkn 5</text>
<text class="font-label-sm text-[10px] fill-on-surface font-bold" x="415" y="160">Pkn 6 (Kini)</text>
</svg>
</div>
<div class="flex items-center justify-between pt-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span>Total Pekan 6: <strong class="text-on-surface">38 Pengajuan Masuk</strong></span>
<span class="text-on-tertiary-container font-semibold">Tingkat konversi 86% disetujui</span>
</div>
</div>
<!-- Chart 2: Tingkat Utilisasi Fasilitas (Clean Metric Bar) -->
<div class="lg:col-span-4 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between pb-space-sm">
<div>
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Utilisasi Fasilitas</h2>
<p class="font-body-sm text-body-sm text-outline">Tingkat pemakaian gedung bulan berjalan</p>
</div>
<span class="material-symbols-outlined text-outline text-[20px]">bar_chart</span>
</div>
<div class="space-y-3 py-1">
<!-- Item 1: Graha Polinema -->
<div>
<div class="flex items-center justify-between font-label-md text-label-md mb-1">
<span class="text-on-surface font-semibold">Graha Polinema</span>
<span class="text-secondary font-bold">92%</span>
</div>
<div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
<div class="h-full bg-secondary rounded-full" style="width: 92%;"></div>
</div>
</div>
<!-- Item 2: GOR Pertemuan Olahraga -->
<div>
<div class="flex items-center justify-between font-label-md text-label-md mb-1">
<span class="text-on-surface font-semibold">GOR Pertemuan Pertiwi</span>
<span class="text-secondary font-bold">84%</span>
</div>
<div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
<div class="h-full bg-secondary rounded-full" style="width: 84%;"></div>
</div>
</div>
<!-- Item 3: Hall Bulutangkis -->
<div>
<div class="flex items-center justify-between font-label-md text-label-md mb-1">
<span class="text-on-surface font-semibold">Hall Bulutangkis &amp; Tenis</span>
<span class="text-on-surface-variant font-bold">76%</span>
</div>
<div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
<div class="h-full bg-surface-tint rounded-full" style="width: 76%;"></div>
</div>
</div>
<!-- Item 4: Auditorium Gedung AH -->
<div>
<div class="flex items-center justify-between font-label-md text-label-md mb-1">
<span class="text-on-surface font-semibold">Auditorium Gedung AH Lt. 3</span>
<span class="text-on-surface-variant font-bold">68%</span>
</div>
<div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
<div class="h-full bg-surface-tint rounded-full" style="width: 68%;"></div>
</div>
</div>
<!-- Item 5: Lapangan Futsal Outdoor -->
<div>
<div class="flex items-center justify-between font-label-md text-label-md mb-1">
<span class="text-on-surface font-semibold">Lapangan Futsal Terbuka</span>
<span class="text-outline font-bold">54%</span>
</div>
<div class="w-full h-2 rounded-full bg-surface-container-low overflow-hidden">
<div class="h-full bg-outline-variant rounded-full" style="width: 54%;"></div>
</div>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs font-label-sm text-label-sm text-outline">
<span>Ambang Optimal: 75% - 85%</span>
<a class="text-secondary hover:underline font-semibold" href="{{ route('admin.approval') }}">Audit Detail</a>
</div>
</div>
<!-- Chart 3: Status Distribusi Pengajuan (Donut Chart) -->
<div class="lg:col-span-3 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between pb-space-sm">
<div>
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Distribusi Berkas</h2>
<p class="font-body-sm text-body-sm text-outline">Status 148 pengajuan masuk</p>
</div>
<span class="material-symbols-outlined text-outline text-[20px]">pie_chart</span>
</div>
<!-- Donut Chart with Center Text -->
<div class="relative flex items-center justify-center my-2">
<svg class="w-36 h-36 -rotate-90" viewbox="0 0 160 160">
<!-- Background circle track -->
<circle cx="80" cy="80" fill="transparent" r="62" stroke="#eff4ff" stroke-width="16"></circle>
<!-- Segment 1: Disetujui 68% (circumference ~ 389.5, dash: 264.8, offset: 0) -->
<circle cx="80" cy="80" fill="transparent" r="62" stroke="#0051d5" stroke-dasharray="264.8 389.5" stroke-dashoffset="0" stroke-width="16"></circle>
<!-- Segment 2: Review Pembina 15% (dash: 58.4, offset: -264.8) -->
<circle cx="80" cy="80" fill="transparent" r="62" stroke="#565e74" stroke-dasharray="58.4 389.5" stroke-dashoffset="-264.8" stroke-width="16"></circle>
<!-- Segment 3: Disposisi Sarpras 12% (dash: 46.7, offset: -323.2) -->
<circle cx="80" cy="80" fill="transparent" r="62" stroke="#316bf3" stroke-dasharray="46.7 389.5" stroke-dashoffset="-323.2" stroke-width="16"></circle>
<!-- Segment 4: Ditolak/Revisi 5% (dash: 19.5, offset: -369.9) -->
<circle cx="80" cy="80" fill="transparent" r="62" stroke="#ba1a1a" stroke-dasharray="19.5 389.5" stroke-dashoffset="-369.9" stroke-width="16"></circle>
</svg>
<div class="absolute inset-0 flex flex-col items-center justify-center text-center pointer-events-none">
<span class="font-headline-md text-headline-md font-bold text-on-surface leading-none">68%</span>
<span class="font-label-sm text-[10px] text-outline uppercase tracking-wider mt-0.5">Approved</span>
</div>
</div>
<!-- Legend List -->
<div class="space-y-1.5 pt-space-xs font-label-sm text-label-sm">
<div class="flex items-center justify-between text-on-surface">
<span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-secondary"></span> Disetujui SK</span>
<span class="font-bold">101</span>
</div>
<div class="flex items-center justify-between text-on-surface-variant">
<span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-surface-tint"></span> Review Pembina / BEM</span>
<span class="font-semibold">22</span>
</div>
<div class="flex items-center justify-between text-on-surface-variant">
<span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-secondary-container"></span> Disposisi Sarpras</span>
<span class="font-semibold">18</span>
</div>
<div class="flex items-center justify-between text-error">
<span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-error"></span> Perlu Revisi / Tolak</span>
<span class="font-bold">7</span>
</div>
</div>
</div>
</div>
<!-- Operational Data Split Grid (Left: Table Applications | Right: Maintenance & Upcoming Bookings) -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-space-lg">
<!-- Left Column: Recent Applications Table (8 Cols) -->
<div class="xl:col-span-8 space-y-space-md">
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<!-- Table Header Panel -->
<div class="p-space-lg flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm bg-surface-container-lowest">
<div>
<div class="flex items-center gap-2">
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Pengajuan Masuk Terbaru</h2>
<span class="px-2 py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold">4 Menunggu Tindakan</span>
</div>
<p class="font-body-sm text-body-sm text-outline mt-0.5">Daftar permohonan reservasi ruang &amp; fasilitas kampus yang perlu diproses.</p>
</div>
<div class="flex items-center gap-2">
<button class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-low text-on-surface font-label-md text-label-md hover:bg-surface-container transition-colors" type="button">
<span class="material-symbols-outlined text-[16px]">filter_list</span>
<span>Filter Ruang</span>
</button>
<button class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container-low text-secondary font-label-md text-label-md hover:bg-surface-container transition-colors font-semibold" type="button">
<span>Semua Berkas</span>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</button>
</div>
</div>
<!-- Table Responsive Container -->
<div class="overflow-x-auto w-full">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low text-outline font-label-sm text-label-sm uppercase tracking-wider">
<th class="py-3 px-space-md font-semibold">No. Tiket</th>
<th class="py-3 px-space-md font-semibold">Pemohon &amp; Ormawa</th>
<th class="py-3 px-space-md font-semibold">Fasilitas Kampus</th>
<th class="py-3 px-space-md font-semibold">Jadwal Pakai</th>
<th class="py-3 px-space-md font-semibold">Tahap Approval</th>
<th class="py-3 px-space-md font-semibold">Status</th>
<th class="py-3 px-space-md font-semibold text-right">Aksi Cepat</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container-low font-body-sm text-body-sm text-on-surface">
<!-- Row 1 -->
<tr class="hover:bg-surface-container-low/60 transition-colors">
<td class="py-3.5 px-space-md font-mono text-label-md text-secondary font-semibold">
                  #REQ-PLNM-1082
                </td>
<td class="py-3.5 px-space-md">
<div class="flex flex-col">
<span class="font-semibold text-on-surface">Himpunan Mahasiswa TI</span>
<span class="text-outline text-label-sm font-normal">Rizky Pratama • 081234889xx</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-secondary">theater_comedy</span>
<span class="font-medium">Graha Polinema</span>
</div>
</td>
<td class="py-3.5 px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-medium text-on-surface">28 Okt 2025</span>
<span class="text-outline text-label-sm">07.30 - 17.00 WIB</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<span class="font-label-sm text-label-sm text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">
                    Tahap 3: Dosen Pembina
                  </span>
</td>
<td class="py-3.5 px-space-md">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-bold">
<span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                    Menunggu TTD
                  </span>
</td>
<td class="py-3.5 px-space-md text-right whitespace-nowrap">
<a class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md hover:bg-secondary-container transition-all" href="{{ route('admin.approval') }}">
<span>Tinjau</span>
<span class="material-symbols-outlined text-[14px]">arrow_forward</span>
</a>
</td>
</tr>
<!-- Row 2 -->
<tr class="hover:bg-surface-container-low/60 transition-colors">
<td class="py-3.5 px-space-md font-mono text-label-md text-secondary font-semibold">
                  #REQ-PLNM-1080
                </td>
<td class="py-3.5 px-space-md">
<div class="flex flex-col">
<span class="font-semibold text-on-surface">UKM Teater &amp; Seni Budaya</span>
<span class="text-outline text-label-sm font-normal">Nabila Safitri • Divisi Produksi</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-surface-tint">podium</span>
<span class="font-medium">Auditorium Gedung AH Lt. 3</span>
</div>
</td>
<td class="py-3.5 px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-medium text-on-surface">24 Okt 2025</span>
<span class="text-outline text-label-sm">13.00 - 21.00 WIB</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<span class="font-label-sm text-label-sm text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">
                    Tahap 4: Disposisi Sarpras
                  </span>
</td>
<td class="py-3.5 px-space-md">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-high text-on-surface font-label-sm text-label-sm font-bold">
<span class="w-1.5 h-1.5 rounded-full bg-surface-tint"></span>
                    Verifikasi Teknis
                  </span>
</td>
<td class="py-3.5 px-space-md text-right whitespace-nowrap">
<a class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-all" href="{{ route('admin.approval') }}">
<span>Tinjau</span>
<span class="material-symbols-outlined text-[14px]">arrow_forward</span>
</a>
</td>
</tr>
<!-- Row 3 -->
<tr class="hover:bg-surface-container-low/60 transition-colors">
<td class="py-3.5 px-space-md font-mono text-label-md text-secondary font-semibold">
                  #REQ-PLNM-1078
                </td>
<td class="py-3.5 px-space-md">
<div class="flex flex-col">
<span class="font-semibold text-on-surface">Badan Eksekutif Mahasiswa (BEM)</span>
<span class="text-outline text-label-sm font-normal">Kemenpora BEM • Pekan Olahraga</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-on-tertiary-container">sports_volleyball</span>
<span class="font-medium">GOR Olahraga Pertiwi</span>
</div>
</td>
<td class="py-3.5 px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-medium text-on-surface">05 Nov 2025</span>
<span class="text-outline text-label-sm">08.00 - 18.00 WIB</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<span class="font-label-sm text-label-sm text-on-tertiary-container bg-surface-container px-2 py-0.5 rounded font-semibold">
                    Tahap 5: SK Terbit
                  </span>
</td>
<td class="py-3.5 px-space-md">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-lowest text-on-tertiary-container font-label-sm text-label-sm font-bold shadow-sm">
<span class="material-symbols-outlined text-[14px] text-on-tertiary-container">check_circle</span>
                    Disetujui
                  </span>
</td>
<td class="py-3.5 px-space-md text-right whitespace-nowrap">
<a class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container-low text-secondary font-label-md text-label-md hover:bg-surface-container transition-all font-semibold" href="{{ route('surat-izin.show') }}">
<span class="material-symbols-outlined text-[16px]">picture_as_pdf</span>
<span>Lihat SK</span>
</a>
</td>
</tr>
<!-- Row 4 -->
<tr class="hover:bg-surface-container-low/60 transition-colors">
<td class="py-3.5 px-space-md font-mono text-label-md text-error font-semibold">
                  #REQ-PLNM-1074
                </td>
<td class="py-3.5 px-space-md">
<div class="flex flex-col">
<span class="font-semibold text-on-surface">Jurusan Teknik Elektro</span>
<span class="text-outline text-label-sm font-normal">Panitia Dies Natalis Jurusan</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-error">sports_tennis</span>
<span class="font-medium">Hall Bulutangkis Polinema</span>
</div>
</td>
<td class="py-3.5 px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-medium text-error">30 Okt 2025</span>
<span class="text-error text-label-sm">Bentrok Jadwal UKM</span>
</div>
</td>
<td class="py-3.5 px-space-md">
<span class="font-label-sm text-label-sm text-error bg-error-container/40 px-2 py-0.5 rounded font-semibold">
                    Revisi Jadwal Diperlukan
                  </span>
</td>
<td class="py-3.5 px-space-md">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-error-container text-on-error-container font-label-sm text-label-sm font-bold">
<span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                    Bentrok Jadwal
                  </span>
</td>
<td class="py-3.5 px-space-md text-right whitespace-nowrap">
<button class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-surface-container-low text-error font-label-md text-label-md hover:bg-error-container hover:text-on-error-container transition-all" type="button">
<span>Detail Resolusi</span>
</button>
</td>
</tr>
</tbody>
</table>
</div>
<!-- Table Footer / Pagination Notice -->
<div class="p-space-md bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-2 font-label-sm text-label-sm text-outline">
<div class="flex items-center gap-2">
<span>Menampilkan <strong>4</strong> dari <strong>148</strong> pengajuan aktif</span>
<span>•</span>
<span class="text-on-surface">Data diperbarui otomatis setiap 5 menit</span>
</div>
<div class="flex items-center gap-1">
<button class="w-7 h-7 rounded bg-surface-container-lowest flex items-center justify-center text-outline hover:text-on-surface shadow-sm" disabled="" type="button">
<span class="material-symbols-outlined text-[16px]">chevron_left</span>
</button>
<span class="px-2 font-semibold text-on-surface">Halaman 1</span>
<button class="w-7 h-7 rounded bg-surface-container-lowest flex items-center justify-center text-outline hover:text-on-surface shadow-sm" type="button">
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</button>
</div>
</div>
</div>
<!-- Secondary Visual: Indoor GOR Sports Arena Context Photo -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col md:flex-row gap-space-lg items-center">
<div class="w-full md:w-5/12 h-44 rounded-lg overflow-hidden relative flex-shrink-0">
<img class="w-full h-full object-cover" data-alt="Modern high school or collegiate indoor multi-sport basketball wooden court arena with large window walls, spectator bleachers, polished timber parquet floor, clean architectural lighting and student athletes practicing." src="https://lh3.googleusercontent.com/aida-public/AB6AXuDLrIglyYh4f_RBKowlcx_hVh-almRHyDWwHSLcLwbbKs6xTBnsiT9vgK133OdlTHqP2anT6gByWon84GGIOj6F2M5n6-h6lMvkkiAqsq-KFzYO0FdJ8dQ_BS_bhie7uWan8NDOM_Es3FE_-jumqzm-kBsUZ8WCy5drjMX_iP_V4aZpRmFN14Tw00RwC_1se6HnycVUin1AZYRjU0cXleEMlJMkTQkEWes5R7QPKT7Ffddp6UBzMETv"/>
<div class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-surface-container-lowest/90 font-label-sm text-label-sm font-semibold text-on-surface shadow-sm">
            GOR Pertiwi Kampus Utama
          </div>
</div>
<div class="w-full md:w-7/12 space-y-2">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[20px]">fitness_center</span>
<span class="font-label-md text-label-md text-secondary font-bold uppercase tracking-wider">Aktivitas Sarana Olahraga</span>
</div>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Protokol Kebersihan Parquet &amp; Perlengkapan Pertandingan</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Penggunaan lapangan utama kayu parket mewajibkan verifikasi jenis sol sepatu tanpa penanda hitam (non-marking shoes). Disposisi kunci elektronik dikontrol langsung oleh loket BAU Sarpras.
          </p>
<div class="pt-2 flex items-center gap-4">
<button class="text-secondary font-label-md text-label-md font-semibold hover:underline flex items-center gap-1" type="button">
<span>Lihat Kalender GOR Pertiwi</span>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
</button>
</div>
</div>
</div>
</div>
<!-- Right Column: Maintenance Alerts & Upcoming Bookings (4 Cols) -->
<div class="xl:col-span-4 space-y-space-lg">
<!-- Panel 1: Peringatan Pemeliharaan & Aset (Maintenance Alerts) -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col space-y-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-error text-[22px]">warning</span>
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Peringatan Pemeliharaan</h2>
</div>
<span class="px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm font-bold">2 Aktif</span>
</div>
<div class="space-y-space-sm">
<!-- Alert Item 1: Urgent -->
<div class="p-3.5 rounded-lg bg-surface-container-low space-y-2.5">
<div class="flex items-start justify-between gap-2">
<div>
<span class="px-2 py-0.5 rounded font-label-sm text-label-sm bg-error-container text-on-error-container font-bold">
                  Slot Dikunci • Urgent
                </span>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface mt-1.5 leading-snug">
                  Graha Polinema • Kalibrasi Line Array &amp; Sound Console
                </h3>
</div>
</div>
<div class="text-outline font-body-sm text-body-sm space-y-1">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[16px]">schedule</span>
<span>24 Okt 2025 (08.00 - 12.00 WIB)</span>
</div>
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[16px]">engineering</span>
<span>Teknisi: UPT Sarpras &amp; Vendor Yamaha Audio</span>
</div>
</div>
<div class="pt-1 flex items-center justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant font-medium">Reservasi tertunda: 1 Ormawa</span>
<a class="font-label-sm text-label-sm text-secondary font-bold hover:underline" href="{{ route('admin.fasilitas') }}">
                Kelola Slot
              </a>
</div>
</div>
<!-- Alert Item 2: Medium/Routine -->
<div class="p-3.5 rounded-lg bg-surface-container-low space-y-2">
<div class="flex items-start justify-between gap-2">
<div>
<span class="px-2 py-0.5 rounded font-label-sm text-label-sm bg-surface-container-high text-on-surface font-semibold">
                  Tersedia Terbatas
                </span>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface mt-1 leading-snug">
                  Gedung AH • Pembersihan Filter AC Sentral Lt. 3
                </h3>
</div>
</div>
<div class="text-outline font-body-sm text-body-sm space-y-1">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[16px]">schedule</span>
<span>27 Okt 2025 (16.00 - 19.00 WIB)</span>
</div>
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-[16px]">build_circle</span>
<span>Tim Perawatan BAU Ruang Kuliah Bersama</span>
</div>
</div>
</div>
</div>
<a class="w-full py-2 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md text-label-md transition-all font-semibold flex items-center justify-center gap-1.5" href="{{ route('admin.maintenance') }}">
<span class="material-symbols-outlined text-[16px]">add_circle</span>
<span>Jadwalkan Maintenance Baru</span>
</a>
</div>
<!-- Panel 2: Agenda Kampus Terdekat (Upcoming Bookings & Key Checkout) -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col space-y-space-md">
<div class="flex items-center justify-between">
<div>
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Agenda Hari Ini &amp; Esok</h2>
<p class="font-body-sm text-body-sm text-outline">Operasional serah terima kunci gedung</p>
</div>
<span class="material-symbols-outlined text-secondary text-[22px]">vpn_key</span>
</div>
<div class="space-y-space-sm" id="key-tracking-group">
<!-- Item 1: Hari Ini -->
<div class="p-3.5 rounded-lg bg-surface-container-low space-y-2">
<div class="flex items-center justify-between">
<span class="px-2 py-0.5 rounded font-label-sm text-label-sm bg-secondary text-on-secondary font-bold">
                HARI INI • 13:00 WIB
              </span>
<span class="font-label-sm text-label-sm text-outline font-mono">RUANG-AH-301</span>
</div>
<div class="space-y-0.5">
<h3 class="font-label-lg text-label-lg font-bold text-on-surface">Kuliah Tamu Industri Smart Grid</h3>
<p class="font-body-sm text-body-sm text-outline">Jurusan Teknik Elektro • 120 Peserta</p>
</div>
<!-- Quick key checkout interaction -->
<div class="pt-2 flex items-center justify-between bg-surface-container-lowest p-2 rounded-md">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[18px]">key</span>
<span class="font-label-sm text-label-sm text-on-surface font-medium" id="status-key-1">Kunci Fisik: <strong>Siap Serah Terima</strong></span>
</div>
<button class="px-2.5 py-1 rounded bg-secondary text-on-secondary font-label-sm text-label-sm font-semibold hover:bg-secondary-container transition-all" onclick="toggleKey(this, 'status-key-1')" type="button">
                Serahkan
              </button>
</div>
</div>
<!-- Item 2: Besok Pagi -->
<div class="p-3.5 rounded-lg bg-surface-container-low space-y-2">
<div class="flex items-center justify-between">
<span class="px-2 py-0.5 rounded font-label-sm text-label-sm bg-surface-container-high text-on-surface font-bold">
                BESOK • 08:00 WIB
              </span>
<span class="font-label-sm text-label-sm text-outline font-mono">GRAHA-UTAMA</span>
</div>
<div class="space-y-0.5">
<h3 class="font-label-lg text-label-lg font-bold text-on-surface">Simulasi Yudisium Gelombang IV</h3>
<p class="font-body-sm text-body-sm text-outline">Bagian Akademik Pusat • 450 Peserta</p>
</div>
<!-- Quick key checkout interaction -->
<div class="pt-2 flex items-center justify-between bg-surface-container-lowest p-2 rounded-md">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-outline text-[18px]">lock</span>
<span class="font-label-sm text-label-sm text-outline" id="status-key-2">Kunci Fisik: <strong>Tersimpan di Vault BAU</strong></span>
</div>
<button class="px-2.5 py-1 rounded bg-surface-container-low text-on-surface font-label-sm text-label-sm font-semibold hover:bg-surface-container transition-all" onclick="toggleKey(this, 'status-key-2')" type="button">
                Siapkan
              </button>
</div>
</div>
</div>
<div class="pt-1 flex items-center justify-between font-label-sm text-label-sm text-outline">
<span>Petugas Jaga: Pak Didik (Ext. 214)</span>
<a class="text-secondary hover:underline font-semibold" href="#">Log Lengkap Kunci</a>
</div>
</div>
</div>
</div>
</div>
<script>
  function toggleKey(button, statusId) {
    const label = document.getElementById(statusId);
    if (!label) return;
    if (button.innerText.trim() === 'Serahkan') {
      button.innerText = 'Telah Diambil';
      button.classList.remove('bg-secondary', 'text-on-secondary');
      button.classList.add('bg-surface-container', 'text-on-surface-variant');
      label.innerHTML = 'Kunci Fisik: <strong class="text-on-tertiary-container">Telah Dibawa Peminjam</strong>';
    } else if (button.innerText.trim() === 'Siapkan') {
      button.innerText = 'Serahkan';
      button.classList.remove('bg-surface-container-low', 'text-on-surface');
      button.classList.add('bg-secondary', 'text-on-secondary');
      label.innerHTML = 'Kunci Fisik: <strong>Siap Serah Terima</strong>';
    } else {
      button.innerText = 'Serahkan';
      button.classList.remove('bg-surface-container', 'text-on-surface-variant');
      button.classList.add('bg-secondary', 'text-on-secondary');
      label.innerHTML = 'Kunci Fisik: <strong>Siap Serah Terima</strong>';
    }
  }
</script></main></div>
@endsection
