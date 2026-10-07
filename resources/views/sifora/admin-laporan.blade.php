@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Admin Sarpras</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">PORTAL ADMIN SARPRAS &amp; BAU</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="dashboard" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container font-bold">2</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold">7</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="disposisi" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-container-high text-on-surface font-bold">3</span></a><a aria-current="page" class="flex items-center justify-between px-space-md py-space-sm transition-all group bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pengajuan, gedung, disposisi" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tambah pengajuan langsung" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Tambah Pengajuan</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Ir. Bambang Sugiarto, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full space-y-space-lg">
<!-- Top Executive Navigation & Export Controls -->
<div class="flex flex-col xl:flex-row xl:items-end justify-between gap-space-md">
<div class="flex flex-col space-y-1">
<div class="flex items-center gap-2 text-on-surface-variant font-label-sm text-label-sm">
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span>/</span>
<span class="text-on-surface-variant">Laporan Eksekutif</span>
<span>/</span>
<span class="text-secondary font-semibold">Statistik Pemanfaatan Sarpras</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface font-extrabold tracking-tight">
        Laporan &amp; Analisis Utilisasi Fasilitas Kampus
      </h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
        Rekapitulasi peminjaman sarana prasarana, efisiensi penanganan berkas BAU, dan tingkat utilisasi operasional Politeknik Negeri Malang.
      </p>
</div>
<!-- Official Export Action Group -->
<div class="flex flex-wrap items-center gap-space-xs sm:gap-space-sm">
<button class="inline-flex items-center gap-2 px-space-md h-10 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-label-lg text-label-lg shadow-sm" type="button">
<span class="material-symbols-outlined text-[18px] text-secondary">table_view</span>
<span>Export Spreadsheet (.xlsx)</span>
</button>
<button class="inline-flex items-center gap-2 px-space-md h-10 rounded-lg bg-secondary text-on-secondary hover:bg-secondary-container transition-colors font-label-lg text-label-lg shadow-sm" type="button">
<span class="material-symbols-outlined text-[18px]">picture_as_pdf</span>
<span>Export Laporan PDF (Resmi Rektorat)</span>
</button>
</div>
</div>
<!-- Filter & Period Configuration Panel -->
<div class="bg-surface-container-lowest rounded-xl p-space-md sm:p-space-lg shadow-sm space-y-space-md">
<div class="flex flex-col sm:flex-row sm:items-center justify-between pb-space-sm gap-2">
<div class="flex items-center gap-2 text-on-surface">
<span class="material-symbols-outlined text-secondary text-[20px]">tune</span>
<span class="font-headline-sm text-headline-sm font-bold">Parameter Filter &amp; Waktu Audit</span>
</div>
<span class="font-label-sm text-label-sm px-2.5 py-1 rounded bg-secondary-fixed text-on-secondary-fixed font-semibold self-start sm:self-auto">
        Tahun Ajaran 2025/2026 - Semester Ganjil
      </span>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md">
<!-- Date Range -->
<div class="flex flex-col space-y-1">
<label class="font-label-md text-label-md text-on-surface-variant">Rentang Waktu Laporan</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[18px]">calendar_today</span>
<input class="w-full h-10 pl-10 pr-3 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface focus:outline-none" readonly="" type="text" value="01 Sep 2025 - 31 Okt 2025"/>
</div>
</div>
<!-- Facility Select -->
<div class="flex flex-col space-y-1">
<label class="font-label-md text-label-md text-on-surface-variant">Cakupan Fasilitas</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[18px]">domain</span>
<select class="w-full h-10 pl-10 pr-8 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface focus:outline-none appearance-none cursor-pointer">
<option>Semua Fasilitas Utama (12 Unit)</option>
<option>Graha Polinema</option>
<option>GOR Pertiwi Polinema</option>
<option>Auditorium Gedung AH</option>
<option>Hall Lapangan Bulutangkis</option>
</select>
<span class="material-symbols-outlined absolute right-2 text-outline pointer-events-none text-[18px]">arrow_drop_down</span>
</div>
</div>
<!-- User Category -->
<div class="flex flex-col space-y-1">
<label class="font-label-md text-label-md text-on-surface-variant">Klasifikasi Pemohon</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[18px]">groups</span>
<select class="w-full h-10 pl-10 pr-8 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface focus:outline-none appearance-none cursor-pointer">
<option>Semua Entitas Pemohon</option>
<option>Ormawa &amp; UKM Kampus</option>
<option>Jurusan &amp; Akademik Polinema</option>
<option>Eksternal / Kerjasama Sewa</option>
</select>
<span class="material-symbols-outlined absolute right-2 text-outline pointer-events-none text-[18px]">arrow_drop_down</span>
</div>
</div>
<!-- Approval Status -->
<div class="flex flex-col space-y-1">
<label class="font-label-md text-label-md text-on-surface-variant">Status Registrasi</label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[18px]">verified</span>
<select class="w-full h-10 pl-10 pr-8 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface focus:outline-none appearance-none cursor-pointer">
<option>Semua Status Peminjaman</option>
<option>Disetujui &amp; Terlaksana</option>
<option>Selesai &amp; LPJ Terverifikasi</option>
<option>Ditolak / Dibatalkan</option>
</select>
<span class="material-symbols-outlined absolute right-2 text-outline pointer-events-none text-[18px]">arrow_drop_down</span>
</div>
</div>
</div>
<div class="flex items-center justify-between pt-2">
<div class="flex items-center gap-2 text-outline font-label-sm text-label-sm">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
<span>Data sinkronisasi otomatis per: Hari ini, 09:30 WIB</span>
</div>
<div class="flex items-center gap-space-sm">
<button class="px-space-md h-9 rounded-lg bg-surface-container-low text-on-surface hover:bg-surface-container font-label-md text-label-md transition-colors" type="button">
          Reset Filter
        </button>
<button class="px-space-lg h-9 rounded-lg bg-primary-container text-on-primary hover:bg-black font-label-md text-label-md transition-colors shadow-sm" type="button">
          Terapkan Filter
        </button>
</div>
</div>
</div>
<!-- Executive Metric Bento Highlights -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-space-md">
<!-- KPI 1 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Total Peminjaman</span>
<div class="w-9 h-9 rounded-lg bg-surface-container-low flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[20px]">calendar_month</span>
</div>
</div>
<div class="mt-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-extrabold leading-none">342</span>
<span class="font-label-md text-label-md text-on-surface-variant">Agenda</span>
</div>
<div class="mt-2 flex items-center gap-1.5 font-label-sm text-label-sm text-on-tertiary-container font-semibold">
<span class="material-symbols-outlined text-[16px]">trending_up</span>
<span>94.2% sukses terselenggara</span>
</div>
</div>
<div class="w-full bg-surface-container h-1.5 rounded-full mt-3 overflow-hidden">
<div class="bg-secondary h-full rounded-full" style="width: 94%"></div>
</div>
</div>
<!-- KPI 2 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Rata-rata Utilisasi</span>
<div class="w-9 h-9 rounded-lg bg-surface-container-low flex items-center justify-center text-secondary-container">
<span class="material-symbols-outlined text-[20px]">analytics</span>
</div>
</div>
<div class="mt-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-extrabold leading-none">76.8%</span>
<span class="font-label-md text-label-md text-on-surface-variant">Kapasitas Jam</span>
</div>
<div class="mt-2 flex items-center gap-1.5 font-label-sm text-label-sm text-secondary font-semibold">
<span class="material-symbols-outlined text-[16px]">north_east</span>
<span>+8.4% dibandingkan semester lalu</span>
</div>
</div>
<div class="w-full bg-surface-container h-1.5 rounded-full mt-3 overflow-hidden">
<div class="bg-secondary-container h-full rounded-full" style="width: 76.8%"></div>
</div>
</div>
<!-- KPI 3 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Kecepatan Disposisi</span>
<div class="w-9 h-9 rounded-lg bg-surface-container-low flex items-center justify-center text-on-tertiary-container">
<span class="material-symbols-outlined text-[20px]">speed</span>
</div>
</div>
<div class="mt-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-extrabold leading-none">1.6</span>
<span class="font-label-md text-label-md text-on-surface-variant">Hari Kerja</span>
</div>
<div class="mt-2 flex items-center gap-1.5 font-label-sm text-label-sm text-on-tertiary-container font-semibold">
<span class="material-symbols-outlined text-[16px]">bolt</span>
<span>48% lebih cepat pasca paperless</span>
</div>
</div>
<div class="w-full bg-surface-container h-1.5 rounded-full mt-3 overflow-hidden">
<div class="bg-on-tertiary-container h-full rounded-full" style="width: 82%"></div>
</div>
</div>
<!-- KPI 4 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider">Efisiensi Lembar SK</span>
<div class="w-9 h-9 rounded-lg bg-surface-container-low flex items-center justify-center text-primary">
<span class="material-symbols-outlined text-[20px]">eco</span>
</div>
</div>
<div class="mt-space-md">
<div class="flex items-baseline gap-2">
<span class="font-display text-display text-on-surface font-extrabold leading-none">4.100</span>
<span class="font-label-md text-label-md text-on-surface-variant">Lembar</span>
</div>
<div class="mt-2 flex items-center gap-1.5 font-label-sm text-label-sm text-outline font-semibold">
<span class="material-symbols-outlined text-[16px]">qr_code_2</span>
<span>100% Validasi QR Rektorat</span>
</div>
</div>
<div class="w-full bg-surface-container h-1.5 rounded-full mt-3 overflow-hidden">
<div class="bg-primary-container h-full rounded-full" style="width: 100%"></div>
</div>
</div>
</div>
<!-- Deep Visual Analytics Section (Bento Grid) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md">
<!-- Chart 1: Monthly Booking Volume (Area Chart) -->
<div class="lg:col-span-8 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-space-md">
<div>
<h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Tren Peminjaman Bulanan (Semester Ganjil)</h2>
<p class="font-label-sm text-label-sm text-on-surface-variant">Komparasi pemakaian Ormawa vs Agenda Resmi Jurusan &amp; Politeknik</p>
</div>
<div class="flex items-center gap-4 font-label-sm text-label-sm">
<div class="flex items-center gap-1.5">
<span class="w-3 h-3 rounded-full bg-secondary"></span>
<span class="text-on-surface font-medium">Ormawa &amp; UKM</span>
</div>
<div class="flex items-center gap-1.5">
<span class="w-3 h-3 rounded-full bg-on-tertiary-container"></span>
<span class="text-on-surface font-medium">Institusi &amp; Jurusan</span>
</div>
</div>
</div>
<!-- Area Chart SVG -->
<div class="w-full h-64 pt-2">
<svg class="w-full h-full" fill="none" preserveaspectratio="none" viewbox="0 0 700 240">
<defs>
<lineargradient id="gradSecondary" x1="0" x2="0" y1="0" y2="1">
<stop offset="0%" stop-color="#0051d5" stop-opacity="0.3"></stop>
<stop offset="100%" stop-color="#0051d5" stop-opacity="0.0"></stop>
</lineargradient>
<lineargradient id="gradTeal" x1="0" x2="0" y1="0" y2="1">
<stop offset="0%" stop-color="#0c9488" stop-opacity="0.25"></stop>
<stop offset="100%" stop-color="#0c9488" stop-opacity="0.0"></stop>
</lineargradient>
</defs>
<!-- Grid Lines -->
<line stroke="#e5eeff" stroke-dasharray="4 4" stroke-width="1" x1="40" x2="680" y1="30" y2="30"></line>
<line stroke="#e5eeff" stroke-dasharray="4 4" stroke-width="1" x1="40" x2="680" y1="90" y2="90"></line>
<line stroke="#e5eeff" stroke-dasharray="4 4" stroke-width="1" x1="40" x2="680" y1="150" y2="150"></line>
<line stroke="#dce9ff" stroke-width="1" x1="40" x2="680" y1="210" y2="210"></line>
<!-- Y Axis Labels -->
<text class="fill-outline font-label-sm text-[10px]" x="15" y="35">120</text>
<text class="fill-outline font-label-sm text-[10px]" x="15" y="95">80</text>
<text class="fill-outline font-label-sm text-[10px]" x="15" y="155">40</text>
<text class="fill-outline font-label-sm text-[10px]" x="15" y="215">0</text>
<!-- Ormawa Area Fill & Stroke -->
<path d="M 60 170 Q 180 130 260 95 T 460 70 T 660 42 L 660 210 L 60 210 Z" fill="url(#gradSecondary)"></path>
<path d="M 60 170 Q 180 130 260 95 T 460 70 T 660 42" stroke="#0051d5" stroke-linecap="round" stroke-width="3"></path>
<!-- Institusi Area Fill & Stroke -->
<path d="M 60 190 Q 180 160 260 140 T 460 115 T 660 88 L 660 210 L 60 210 Z" fill="url(#gradTeal)"></path>
<path d="M 60 190 Q 180 160 260 140 T 460 115 T 660 88" stroke="#0c9488" stroke-dasharray="2 0" stroke-linecap="round" stroke-width="2.5"></path>
<!-- Data Points -->
<circle cx="60" cy="170" fill="#0051d5" r="4"></circle>
<circle cx="260" cy="95" fill="#0051d5" r="4"></circle>
<circle cx="460" cy="70" fill="#0051d5" r="4"></circle>
<circle cx="660" cy="42" fill="#ffffff" r="5" stroke="#0051d5" stroke-width="3"></circle>
<circle cx="60" cy="190" fill="#0c9488" r="3.5"></circle>
<circle cx="260" cy="140" fill="#0c9488" r="3.5"></circle>
<circle cx="460" cy="115" fill="#0c9488" r="3.5"></circle>
<circle cx="660" cy="88" fill="#ffffff" r="4" stroke="#0c9488" stroke-width="2.5"></circle>
<!-- X Axis Markers -->
<text class="fill-on-surface-variant font-label-md text-[11px]" text-anchor="middle" x="60" y="230">Juli 2025</text>
<text class="fill-on-surface-variant font-label-md text-[11px]" text-anchor="middle" x="260" y="230">Agustus 2025</text>
<text class="fill-on-surface-variant font-label-md text-[11px]" text-anchor="middle" x="460" y="230">September 2025</text>
<text class="fill-on-surface-variant font-label-md text-[11px]" text-anchor="middle" x="660" y="230">Oktober 2025</text>
</svg>
</div>
<div class="mt-space-sm p-3 rounded-lg bg-surface-container-low flex items-center justify-between text-on-surface-variant font-label-sm text-label-sm">
<span class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-secondary text-[18px]">info</span>
          Puncak lonjakan reservasi terjadi pada Dies Natalis &amp; Orientasi Ormawa (Oktober).
        </span>
<span class="font-bold text-on-surface">Total: 342 Event Valid</span>
</div>
</div>
<!-- Chart 2: Most-Used Facilities Bar Distribution -->
<div class="lg:col-span-4 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col justify-between">
<div>
<div class="flex items-center justify-between pb-space-sm">
<h2 class="font-headline-sm text-headline-sm text-on-surface font-bold">Fasilitas Terfavorit</h2>
<span class="font-label-sm text-label-sm text-outline">Kumulatif Jam</span>
</div>
<p class="font-label-sm text-label-sm text-on-surface-variant mb-space-md">5 Gedung dengan intensitas pemakaian tertinggi.</p>
<div class="space-y-4">
<!-- Graha Polinema -->
<div class="space-y-1">
<div class="flex items-center justify-between font-label-sm text-label-sm">
<span class="font-semibold text-on-surface truncate">Graha Polinema</span>
<span class="text-secondary font-bold">142 Jam (88%)</span>
</div>
<div class="w-full bg-surface-container h-2 rounded-full overflow-hidden">
<div class="bg-secondary h-full rounded-full" style="width: 88%"></div>
</div>
</div>
<!-- GOR Pertiwi Polinema -->
<div class="space-y-1">
<div class="flex items-center justify-between font-label-sm text-label-sm">
<span class="font-semibold text-on-surface truncate">GOR Olahraga Pertiwi</span>
<span class="text-secondary font-bold">118 Jam (74%)</span>
</div>
<div class="w-full bg-surface-container h-2 rounded-full overflow-hidden">
<div class="bg-secondary-container h-full rounded-full" style="width: 74%"></div>
</div>
</div>
<!-- Auditorium Gedung AH -->
<div class="space-y-1">
<div class="flex items-center justify-between font-label-sm text-label-sm">
<span class="font-semibold text-on-surface truncate">Auditorium Gedung AH</span>
<span class="text-secondary font-bold">94 Jam (59%)</span>
</div>
<div class="w-full bg-surface-container h-2 rounded-full overflow-hidden">
<div class="bg-on-tertiary-container h-full rounded-full" style="width: 59%"></div>
</div>
</div>
<!-- Hall Lapangan Bulutangkis -->
<div class="space-y-1">
<div class="flex items-center justify-between font-label-sm text-label-sm">
<span class="font-semibold text-on-surface truncate">Hall Badminton Lt. 4</span>
<span class="text-secondary font-bold">86 Jam (53%)</span>
</div>
<div class="w-full bg-surface-container h-2 rounded-full overflow-hidden">
<div class="bg-surface-tint h-full rounded-full" style="width: 53%"></div>
</div>
</div>
<!-- Lapangan Terbuka -->
<div class="space-y-1">
<div class="flex items-center justify-between font-label-sm text-label-sm">
<span class="font-semibold text-on-surface truncate">Plaza Terbuka Graha</span>
<span class="text-secondary font-bold">42 Jam (26%)</span>
</div>
<div class="w-full bg-surface-container h-2 rounded-full overflow-hidden">
<div class="bg-outline h-full rounded-full" style="width: 26%"></div>
</div>
</div>
</div>
</div>
<div class="mt-space-md pt-space-sm bg-surface-container-low rounded-lg p-2.5 flex items-center justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">Rata-rata durasi/acara:</span>
<span class="font-label-md text-label-md font-bold text-on-surface">5.4 Jam / Event</span>
</div>
</div>
</div>
<!-- Operational Health & Approval Speed Row -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-md">
<!-- Step-by-Step Approval Speed Metric -->
<div class="lg:col-span-6 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
<div class="flex items-center justify-between pb-space-sm">
<div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">SLA Kecepatan Disposisi Berjenjang</h3>
<p class="font-label-sm text-label-sm text-on-surface-variant">Rata-rata waktu approval setiap pemangku wewenang</p>
</div>
<span class="material-symbols-outlined text-secondary text-[24px]">verified_user</span>
</div>
<div class="grid grid-cols-1 sm:grid-cols-4 gap-2 mt-space-md">
<!-- Stage 1 -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col justify-between space-y-2">
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm text-outline">Tahap 1</span>
<span class="w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div>
<div class="font-headline-md text-headline-md font-bold text-on-surface">0.8 <span class="font-label-sm text-label-sm font-normal text-outline">Hari</span></div>
<div class="font-label-sm text-label-sm text-on-surface font-medium truncate">Dosen Pembina</div>
</div>
</div>
<!-- Stage 2 -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col justify-between space-y-2">
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm text-outline">Tahap 2</span>
<span class="w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div>
<div class="font-headline-md text-headline-md font-bold text-on-surface">0.5 <span class="font-label-sm text-label-sm font-normal text-outline">Hari</span></div>
<div class="font-label-sm text-label-sm text-on-surface font-medium truncate">BEM &amp; DPM</div>
</div>
</div>
<!-- Stage 3 -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col justify-between space-y-2">
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm text-outline">Tahap 3</span>
<span class="w-2 h-2 rounded-full bg-on-tertiary-container"></span>
</div>
<div>
<div class="font-headline-md text-headline-md font-bold text-on-surface">0.3 <span class="font-label-sm text-label-sm font-normal text-outline">Hari</span></div>
<div class="font-label-sm text-label-sm text-on-surface font-medium truncate">Sarpras BAU</div>
</div>
</div>
<!-- Stage 4 -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col justify-between space-y-2">
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm text-outline">Tahap 4</span>
<span class="w-2 h-2 rounded-full bg-primary"></span>
</div>
<div>
<div class="font-headline-md text-headline-md font-bold text-on-surface">Instan</div>
<div class="font-label-sm text-label-sm text-on-surface font-medium truncate">QR E-Permit</div>
</div>
</div>
</div>
<div class="mt-space-md pt-2 flex items-center justify-between font-label-sm text-label-sm text-on-surface-variant">
<span>Target SLA Rektorat: <strong>Maks. 3.0 Hari</strong></span>
<span class="text-on-tertiary-container font-semibold">Tercapai: 1.6 Hari (Unggul)</span>
</div>
</div>
<!-- Facility Maintenance & Uptime Ratio -->
<div class="lg:col-span-6 bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
<div class="flex items-center justify-between pb-space-sm">
<div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Kesiapan &amp; Pemeliharaan Sarana</h3>
<p class="font-label-sm text-label-sm text-on-surface-variant">Rasio ketersediaan operasional vs jadwal perawatan preventif</p>
</div>
<span class="material-symbols-outlined text-on-tertiary-container text-[24px]">build_circle</span>
</div>
<div class="flex items-center gap-space-lg mt-space-sm">
<!-- Circular Donut SVG Chart -->
<div class="relative w-28 h-28 flex-shrink-0 flex items-center justify-center">
<svg class="w-full h-full -rotate-90" viewbox="0 0 36 36">
<path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#eff4ff" stroke-width="3.8"></path>
<path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" fill="none" stroke="#0c9488" stroke-dasharray="96.2, 100" stroke-linecap="round" stroke-width="3.8"></path>
</svg>
<div class="absolute inset-0 flex flex-col items-center justify-center">
<span class="font-headline-sm text-headline-sm font-extrabold text-on-surface">96.2%</span>
<span class="font-label-sm text-[10px] text-outline">Uptime</span>
</div>
</div>
<div class="flex flex-col space-y-2.5 flex-1">
<div class="flex items-center justify-between font-label-sm text-label-sm">
<div class="flex items-center gap-2">
<span class="w-2.5 h-2.5 rounded-full bg-on-tertiary-container"></span>
<span class="text-on-surface font-medium">Siap Digunakan (Operational)</span>
</div>
<span class="font-bold text-on-surface">96.2% (11 Unit)</span>
</div>
<div class="flex items-center justify-between font-label-sm text-label-sm">
<div class="flex items-center gap-2">
<span class="w-2.5 h-2.5 rounded-full bg-error"></span>
<span class="text-on-surface font-medium">Perbaikan Teknis (Downtime)</span>
</div>
<span class="font-bold text-error">3.8% (1 Unit)</span>
</div>
<div class="p-2 rounded bg-surface-container font-label-sm text-label-sm text-on-surface-variant">
            Unit dalam perawatan berkala: <strong>Gedung Olahraga Pertiwi</strong> (Peremajaan tata lampu LED &amp; parket lapangan).
          </div>
</div>
</div>
</div>
</div>
<!-- Detailed Executive Table per Facility -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<div class="p-space-lg flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm bg-surface-container-low">
<div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Ringkasan Pemanfaatan per Fasilitas Kampus</h3>
<p class="font-label-sm text-label-sm text-on-surface-variant">Rincian jam sewa, entitas pengguna tersering, dan status audit kelayakan fisik.</p>
</div>
<div class="flex items-center gap-2">
<span class="font-label-sm text-label-sm text-outline">Menampilkan 4 dari 12 fasilitas utama</span>
</div>
</div>
<div class="w-full overflow-x-auto">
<table class="w-full text-left font-body-sm text-body-sm text-on-surface">
<thead class="bg-surface-container font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">
<tr>
<th class="py-3 px-space-lg">Fasilitas / Gedung</th>
<th class="py-3 px-space-md text-center">Total Pengajuan</th>
<th class="py-3 px-space-md text-center">Durasi Terpakai</th>
<th class="py-3 px-space-md">Entitas Pengguna Terbanyak</th>
<th class="py-3 px-space-md">Audit Terakhir</th>
<th class="py-3 px-space-lg text-right">Rasio Utilisasi</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container-low">
<!-- Row 1: Graha Polinema -->
<tr class="hover:bg-surface-container/50 transition-colors">
<td class="py-4 px-space-lg">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-secondary flex-shrink-0">
<span class="material-symbols-outlined text-[20px]">apartment</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Graha Polinema</span>
<span class="font-label-sm text-label-sm text-outline">Kapasitas: 4.000 Kursi • AC Sentral &amp; Videotron</span>
</div>
</div>
</td>
<td class="py-4 px-space-md text-center font-semibold">112 Agenda</td>
<td class="py-4 px-space-md text-center">
<span class="font-bold text-secondary">142 Jam</span>
</td>
<td class="py-4 px-space-md">
<div class="flex flex-col">
<span class="font-medium text-on-surface">BEM &amp; DPM Polinema</span>
<span class="font-label-sm text-label-sm text-outline">32 agenda terverifikasi</span>
</div>
</td>
<td class="py-4 px-space-md">
<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-surface-container text-on-tertiary-container">
<span class="w-1.5 h-1.5 rounded-full bg-on-tertiary-container"></span>
                24 Okt 2025 • Prima
              </span>
</td>
<td class="py-4 px-space-lg text-right">
<div class="flex flex-col items-end">
<span class="font-headline-sm text-headline-sm font-extrabold text-secondary">88.2%</span>
<span class="font-label-sm text-[10px] text-outline">Kapasitas Ideal</span>
</div>
</td>
</tr>
<!-- Row 2: Auditorium Gedung AH -->
<tr class="hover:bg-surface-container/50 transition-colors">
<td class="py-4 px-space-lg">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-secondary-container flex-shrink-0">
<span class="material-symbols-outlined text-[20px]">theater_comedy</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Auditorium Gedung AH Lt. 2</span>
<span class="font-label-sm text-label-sm text-outline">Kapasitas: 600 Kursi • Sound System &amp; Projector Dual</span>
</div>
</div>
</td>
<td class="py-4 px-space-md text-center font-semibold">86 Agenda</td>
<td class="py-4 px-space-md text-center">
<span class="font-bold text-secondary">94 Jam</span>
</td>
<td class="py-4 px-space-md">
<div class="flex flex-col">
<span class="font-medium text-on-surface">Jurusan Teknologi Informasi</span>
<span class="font-label-sm text-label-sm text-outline">Seminar &amp; Yudisium</span>
</div>
</td>
<td class="py-4 px-space-md">
<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-surface-container text-on-tertiary-container">
<span class="w-1.5 h-1.5 rounded-full bg-on-tertiary-container"></span>
                18 Okt 2025 • Prima
              </span>
</td>
<td class="py-4 px-space-lg text-right">
<div class="flex flex-col items-end">
<span class="font-headline-sm text-headline-sm font-extrabold text-on-surface">65.0%</span>
<span class="font-label-sm text-[10px] text-outline">Optimal</span>
</div>
</td>
</tr>
<!-- Row 3: GOR Olahraga Pertiwi -->
<tr class="hover:bg-surface-container/50 transition-colors">
<td class="py-4 px-space-lg">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-primary flex-shrink-0">
<span class="material-symbols-outlined text-[20px]">sports_volleyball</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">GOR Olahraga Pertiwi</span>
<span class="font-label-sm text-label-sm text-outline">Kapasitas: 1.500 Orang • Lapangan Multi-Fungsi</span>
</div>
</div>
</td>
<td class="py-4 px-space-md text-center font-semibold">94 Agenda</td>
<td class="py-4 px-space-md text-center">
<span class="font-bold text-secondary">118 Jam</span>
</td>
<td class="py-4 px-space-md">
<div class="flex flex-col">
<span class="font-medium text-on-surface">UKM Olahraga &amp; Seni Bela Diri</span>
<span class="font-label-sm text-label-sm text-outline">Latihan &amp; Turnamen</span>
</div>
</td>
<td class="py-4 px-space-md">
<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-error-container text-on-error-container">
<span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                29 Okt 2025 • Maintenance
              </span>
</td>
<td class="py-4 px-space-lg text-right">
<div class="flex flex-col items-end">
<span class="font-headline-sm text-headline-sm font-extrabold text-on-surface">74.5%</span>
<span class="font-label-sm text-[10px] text-outline">Tinggi</span>
</div>
</td>
</tr>
<!-- Row 4: Hall Lapangan Bulutangkis -->
<tr class="hover:bg-surface-container/50 transition-colors">
<td class="py-4 px-space-lg">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center text-outline flex-shrink-0">
<span class="material-symbols-outlined text-[20px]">fitness_center</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Hall Bulutangkis Lt. 4 Gedung Kuliah</span>
<span class="font-label-sm text-label-sm text-outline">3 Lapangan Karpet Vinyl Standar PBSI</span>
</div>
</div>
</td>
<td class="py-4 px-space-md text-center font-semibold">50 Agenda</td>
<td class="py-4 px-space-md text-center">
<span class="font-bold text-secondary">86 Jam</span>
</td>
<td class="py-4 px-space-md">
<div class="flex flex-col">
<span class="font-medium text-on-surface">Pegawai &amp; UKM Badminton</span>
<span class="font-label-sm text-label-sm text-outline">Kegiatan Rutin</span>
</div>
</td>
<td class="py-4 px-space-md">
<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-semibold bg-surface-container text-on-tertiary-container">
<span class="w-1.5 h-1.5 rounded-full bg-on-tertiary-container"></span>
                12 Okt 2025 • Prima
              </span>
</td>
<td class="py-4 px-space-lg text-right">
<div class="flex flex-col items-end">
<span class="font-headline-sm text-headline-sm font-extrabold text-on-surface">53.0%</span>
<span class="font-label-sm text-[10px] text-outline">Sedang</span>
</div>
</td>
</tr>
</tbody>
</table>
</div>
<div class="p-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm">
<span class="text-on-surface-variant">Laporan ini bersifat resmi dan telah terekam dalam log Pusat Data Sarpras Polinema.</span>
<div class="flex items-center gap-2">
<a class="px-3 py-1.5 rounded bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-medium" href="{{ route('admin.fasilitas') }}">
          Lihat Semua 12 Fasilitas
        </a>
</div>
</div>
</div>
<!-- Institutional Validation & QR Endorsement Footer -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col md:flex-row items-center justify-between gap-space-lg">
<div class="flex items-start gap-space-md">
<div class="w-14 h-14 rounded-lg bg-surface-container flex items-center justify-center text-primary flex-shrink-0">
<span class="material-symbols-outlined text-[32px]">verified</span>
</div>
<div class="flex flex-col space-y-1">
<span class="font-label-md text-label-md font-bold text-on-surface uppercase tracking-wide">Pengesahan Otentikasi Digital Sistem SIFORA</span>
<p class="font-body-sm text-body-sm text-on-surface-variant max-w-xl">
          Dokumen laporan audit sarpras semester ganjil ini sah secara hukum institusi berdasarkan SK Direktur No. 042/PL2/SARPRAS/2024 dan tidak memerlukan tanda tangan basah tambahan.
        </p>
<span class="font-label-sm text-label-sm text-outline">Kunci Verifikasi: SHA256-POLINEMA-SARPRAS-8893-X9</span>
</div>
</div>
<!-- Official Signature Block -->
<div class="flex items-center gap-space-md bg-surface-container-low p-space-md rounded-xl flex-shrink-0">
<div class="w-16 h-16 bg-surface-container-lowest p-1.5 rounded-lg shadow-sm flex items-center justify-center">
<!-- QR Code representation -->
<svg class="w-full h-full text-primary" fill="currentColor" viewbox="0 0 24 24">
<path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14 2h4v4h-4v-4zm-4-4h2v2h-2v-2zm2 2h2v2h-2v-2zm2-2h2v2h-2v-2zm-6 4h2v2h-2v-2zm4 2h2v2h-2v-2z"></path>
</svg>
</div>
<div class="flex flex-col text-left">
<span class="font-label-sm text-label-sm text-outline uppercase font-semibold">Disahkan Oleh:</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Ir. Bambang Sugiarto, M.T.</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Koordinator BMN &amp; Sarpras BAU Polinema</span>
<span class="font-label-sm text-[10px] text-on-tertiary-container font-semibold mt-0.5">TERVALIDASI ELEKTRONIK • 2025</span>
</div>
</div>
</div>
</div></main></div>
@endsection
