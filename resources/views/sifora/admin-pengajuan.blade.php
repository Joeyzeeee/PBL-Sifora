@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Admin Sarpras</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">PORTAL ADMIN SARPRAS &amp; BAU</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="dashboard" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container font-bold">2</span></a><a aria-current="page" class="flex items-center justify-between px-space-md py-space-sm transition-all group bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold">7</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="disposisi" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-container-high text-on-surface font-bold">3</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pengajuan, gedung, disposisi" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tambah pengajuan langsung" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Tambah Pengajuan</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Ir. Bambang Sugiarto, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full space-y-space-lg">
<!-- Top Navigation & Context Bar -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md">
<div class="space-y-1">
<nav aria-label="Breadcrumb" class="flex items-center gap-space-xs text-outline font-label-sm text-label-sm">
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<a class="hover:text-secondary transition-colors" href="{{ route('admin.pengajuan') }}">Pengajuan Peminjaman</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-on-surface font-semibold">Daftar Permohonan Masuk</span>
</nav>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Manajemen Pengajuan Peminjaman Sarpras</h1>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl">
        Otorisasi berkas proposal, validasi benturan jadwal kampus, dan penerbitan Surat Izin Peminjaman (SIP) resmi secara digital.
      </p>
</div>
<!-- Quick Action Hub -->
<div class="flex items-center gap-space-sm flex-shrink-0">
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-surface-container-low text-on-surface font-label-lg text-label-lg shadow-sm hover:bg-surface-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px] text-secondary">file_download</span>
<span>Ekspor Data (Excel)</span>
</button>
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">add_circle</span>
<span>+ Input Pengajuan Internal</span>
</button>
</div>
</div>
<!-- Operational Highlight Cards (Graha Polinema Overview + Workload Alert) -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-space-md">
<!-- Featured Campus Venue Telemetry (Graha Polinema) -->
<div class="xl:col-span-8 bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col md:flex-row">
<div class="md:w-5/12 relative h-48 md:h-auto min-h-[180px]">
<img class="w-full h-full object-cover" data-alt="Modern architectural exterior of Graha Polinema campus building in Politeknik Negeri Malang under bright daylight, clear blue sky, geometric glass facade, surrounded by manicured green park lawns and walking students in navy jackets." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBuPUXOQXoYfErX6_uOwUNh1YX1A5MrdYG1mRSQtbT7vGoldrqKCyz2kNA1omm-0etel5qC447Sc2I-YZN9ljIAMPy0fxhSP6EUF1WEOradER4W7cBKqvxIg0UvHFFciqAwdUhrlgQAvSgp4d--O3CY8GoDNB2c0dunt4mZsYoz67LzuLiDGQXzjOrFdUnj5SoTOaqpU-r167GF6RuCNsvLBCDhqeAYRy58l5uWeQJwY0--bWVC9num"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-transparent to-transparent md:hidden"></div>
<div class="absolute bottom-3 left-3 md:hidden">
<span class="px-2 py-0.5 rounded text-white font-label-sm text-label-sm bg-secondary/90">Fasilitas Prioritas Utama</span>
</div>
</div>
<div class="md:w-7/12 p-space-lg flex flex-col justify-between space-y-space-md bg-surface-container-lowest">
<div>
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm text-secondary font-bold tracking-wider uppercase">Fasilitas Utama Terpadu</span>
<span class="hidden md:inline-flex px-2 py-0.5 rounded font-label-sm text-label-sm bg-surface-container text-on-surface-variant">Kapasitas 3.500 Orang</span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface mt-1">Graha Polinema (Grand Hall &amp; Convention)</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1 line-clamp-2">
            Pusat kegiatan seremonial, seminar akbar, wisuda, dan pameran teknologi regional Polinema. Memerlukan verifikasi persetujuan berlapis BAU level 4.
          </p>
</div>
<div class="grid grid-cols-3 gap-space-sm pt-space-xs">
<div class="p-space-sm rounded-lg bg-surface-container-low">
<div class="text-outline font-label-sm text-[11px] leading-tight">Pengajuan Aktif</div>
<div class="font-headline-sm text-headline-sm text-secondary font-bold mt-0.5">12</div>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low">
<div class="text-outline font-label-sm text-[11px] leading-tight">Okupansi Okt</div>
<div class="font-headline-sm text-headline-sm text-on-surface font-bold mt-0.5">84%</div>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low">
<div class="text-outline font-label-sm text-[11px] leading-tight">Konflik Jadwal</div>
<div class="font-headline-sm text-headline-sm text-on-tertiary-container font-bold mt-0.5">0 Nihil</div>
</div>
</div>
</div>
</div>
<!-- Approver Workload & BAU SLA Metric Card -->
<div class="xl:col-span-4 bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col justify-between">
<div class="flex items-start justify-between">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Tugas Masuk BAU</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface mt-0.5">Antrean Membutuhkan Tanda Tangan</h3>
</div>
<span class="w-8 h-8 rounded-full bg-error-container text-on-error-container flex items-center justify-center font-bold font-label-sm text-label-sm">
          7
        </span>
</div>
<div class="my-space-sm p-space-md rounded-lg bg-surface-container-high/50 space-y-space-xs">
<div class="flex items-center justify-between text-body-sm font-body-sm">
<span class="text-on-surface-variant font-medium">SLA Penyelesaian BAU:</span>
<span class="font-semibold text-secondary">1.8 dari 2.0 Hari Kerja</span>
</div>
<div class="w-full bg-surface-container-high h-2 rounded-full overflow-hidden">
<div class="bg-secondary h-full rounded-full w-[88%] transition-all"></div>
</div>
<div class="flex justify-between font-label-sm text-[11px] text-outline pt-1">
<span>Efisiensi: 92%</span>
<span>Target SPM Kampus: &lt; 48 Jam</span>
</div>
</div>
<div class="flex items-center justify-between pt-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span class="inline-flex items-center gap-1.5">
<span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
          Petugas Jaga: Tim Sarpras BAU Shift 1
        </span>
<a class="text-secondary font-label-sm text-label-sm font-bold hover:underline inline-flex items-center gap-0.5" href="#table-section">
          Otorisasi Segera <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
</a>
</div>
</div>
</div>
<!-- Segmented Status Tabs -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-xs flex flex-wrap items-center gap-1 overflow-x-auto">
<button class="px-space-md py-2 rounded-lg font-label-md text-label-md transition-all bg-secondary text-on-secondary shadow-sm flex items-center gap-2" type="button">
<span>Semua Pengajuan</span>
<span class="px-1.5 py-0.2 rounded-full bg-surface-container-lowest/20 text-white text-[11px] font-bold">148</span>
</button>
<button class="px-space-md py-2 rounded-lg font-label-md text-label-md transition-all text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center gap-2 relative" type="button">
<span>Perlu Tindakan BAU</span>
<span class="px-1.5 py-0.2 rounded-full bg-error-container text-on-error-container text-[11px] font-bold">7</span>
</button>
<button class="px-space-md py-2 rounded-lg font-label-md text-label-md transition-all text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center gap-2" type="button">
<span>Disposisi Pembina / BEM</span>
<span class="px-1.5 py-0.2 rounded-full bg-surface-container-high text-on-surface text-[11px] font-bold">14</span>
</button>
<button class="px-space-md py-2 rounded-lg font-label-md text-label-md transition-all text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center gap-2" type="button">
<span>Disetujui / SK Terbit</span>
<span class="px-1.5 py-0.2 rounded-full bg-surface-container-low text-on-surface-variant text-[11px] font-bold">118</span>
</button>
<button class="px-space-md py-2 rounded-lg font-label-md text-label-md transition-all text-on-surface-variant hover:bg-surface-container hover:text-on-surface flex items-center gap-2" type="button">
<span>Ditolak / Revisi Berkas</span>
<span class="px-1.5 py-0.2 rounded-full bg-surface-container-low text-on-surface-variant text-[11px] font-bold">9</span>
</button>
</div>
<!-- High-Density Filter Toolbar -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-md space-y-space-md">
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-space-sm items-center">
<!-- Search Input -->
<div class="lg:col-span-5 relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[18px]">search</span>
<input class="w-full h-10 pl-9 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari No. Tiket (#REQ-...), Nama Agenda, atau Ormawa..." type="text"/>
</div>
<!-- Fasilitas Dropdown Filter -->
<div class="lg:col-span-3">
<div class="relative">
<select class="w-full h-10 px-space-md appearance-none bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-secondary/30 cursor-pointer">
<option value="">Semua Fasilitas Kampus</option>
<option value="graha">Graha Polinema</option>
<option value="gor">GOR Futsal &amp; Basket</option>
<option value="auditorium-ah">Auditorium Gedung AH Lt. 3</option>
<option value="aula-pertiwi">Aula Pertiwi Gedung Utama</option>
<option value="lapangan">Lapangan Utama Upacara</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-2.5 text-outline text-[18px] pointer-events-none">expand_more</span>
</div>
</div>
<!-- Urgensi Filter -->
<div class="lg:col-span-2">
<div class="relative">
<select class="w-full h-10 px-space-md appearance-none bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface focus:outline-none focus:ring-2 focus:ring-secondary/30 cursor-pointer">
<option value="">Tingkat Urgensi</option>
<option value="mendesak">Mendesak (&lt; H-3)</option>
<option value="normal">Normal (&gt; H-7)</option>
<option value="rutin">Jadwal Kuliah / Rutin</option>
</select>
<span class="material-symbols-outlined absolute right-3 top-2.5 text-outline text-[18px] pointer-events-none">expand_more</span>
</div>
</div>
<!-- Date Range Picker Quick Action -->
<div class="lg:col-span-2 flex items-center gap-space-xs">
<button class="w-full h-10 px-space-sm bg-surface-container-low hover:bg-surface-container rounded-lg font-label-md text-label-md text-on-surface-variant flex items-center justify-center gap-1.5 transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">date_range</span>
<span>Rentang Tanggal</span>
</button>
<button class="w-10 h-10 flex items-center justify-center bg-surface-container-low hover:bg-surface-container rounded-lg text-outline hover:text-on-surface transition-all flex-shrink-0" title="Reset Filter" type="button">
<span class="material-symbols-outlined text-[18px]">restart_alt</span>
</button>
</div>
</div>
<!-- Active Filter Tags Row -->
<div class="flex items-center flex-wrap gap-space-xs pt-1">
<span class="font-label-sm text-label-sm text-outline">Filter Aktif:</span>
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-surface-container text-on-surface-variant font-label-sm text-label-sm">
        Semester Ganjil 2025/2026
        <button class="hover:text-error" type="button"><span class="material-symbols-outlined text-[14px]">close</span></button>
</span>
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-semibold">
        Status: Aktif &amp; Berjalan (148)
        <button class="hover:text-error" type="button"><span class="material-symbols-outlined text-[14px]">close</span></button>
</span>
<button class="font-label-sm text-label-sm text-secondary hover:underline ml-2" type="button">Bersihkan Semua</button>
</div>
</div>
<!-- Primary Application Management Data Table -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden" id="table-section">
<div class="overflow-x-auto">
<table class="w-full text-left border-collapse">
<thead>
<tr class="bg-surface-container-low text-on-surface-variant font-label-md text-label-md select-none">
<th class="py-space-md px-space-md w-12 text-center">
<input class="rounded w-4 h-4 text-secondary focus:ring-0 cursor-pointer" type="checkbox"/>
</th>
<th class="py-space-md px-space-md">No. Berkas &amp; Masuk</th>
<th class="py-space-md px-space-md">Pemohon &amp; PIC</th>
<th class="py-space-md px-space-md">Fasilitas &amp; Jadwal Pemakaian</th>
<th class="py-space-md px-space-md">Agenda / Kegiatan</th>
<th class="py-space-md px-space-md min-w-[210px]">Tahapan Approval</th>
<th class="py-space-md px-space-md">Lampiran Berkas</th>
<th class="py-space-md px-space-md">Status Akhir</th>
<th class="py-space-md px-space-md text-right pr-space-lg">Tindakan Otorisasi</th>
</tr>
</thead>
<tbody class="divide-y divide-surface-container text-body-sm font-body-sm text-on-surface">
<!-- ROW 1: #REQ-PLNM-1082 (Menunggu Dosen Pembina) -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md text-center">
<input class="rounded w-4 h-4 text-secondary focus:ring-0 cursor-pointer" type="checkbox"/>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-secondary">#REQ-PLNM-1082</span>
<span class="text-outline font-label-sm text-label-sm">18 Okt 2025 • 09:14 WIB</span>
<span class="mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-surface-container text-on-surface-variant w-max">Internal Jurusan</span>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex items-center gap-space-sm min-w-[190px]">
<img class="w-8 h-8 rounded-full object-cover flex-shrink-0 shadow-sm" data-alt="Portrait photo of a young Southeast Asian male university student in formal Polinema dark navy blue blazer with official emblem badge, neat hairstyle, polite friendly smile in clean university hall." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBVXDWf2QmDRRCJkNSkfl7PvYsGC2CKjkuUluqsKLe8hfzrTi7DTmQclRlmqRJF5MDJCnmCiTAU-d8hZbdV3dz-fd4rehjcyLH-n0EXF0NHnHHDYpDc4Ek0Zuokw0TRytCRbOf9ASXctxAMmDQCFY9ofP4rNbRm7TrSeIp6_WFCHCfaSL4zgw_Xn_Kxec7EvC9BNOZehycIuM8xVbXsZjjx_OI6cFLbPsGcwY231KguHeVQ3_00EE9t"/>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md font-bold text-on-surface truncate">Himpunan Mahasiswa TI</span>
<span class="text-on-surface-variant font-body-sm text-[12px] truncate">Rizky Pratama (Ketua Pelaksana)</span>
<a class="text-secondary font-label-sm text-[11px] hover:underline flex items-center gap-1" href="tel:081234567890">
<span class="material-symbols-outlined text-[12px]">call</span> 0812-3456-7890
                  </a>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">domain</span>
                  Graha Polinema
                </span>
<span class="text-on-surface-variant font-label-sm text-label-sm mt-0.5 font-medium">28 Okt 2025</span>
<span class="text-outline font-label-sm text-[11px]">07.00 - 17.00 WIB (Sesi Penuh)</span>
</div>
</td>
<td class="py-space-md px-space-md max-w-xs">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-semibold text-on-surface line-clamp-1">Seminar Nasional &amp; Expo TI 2025</span>
<div class="flex items-center gap-2 mt-1">
<span class="text-on-surface-variant text-[12px]">Est. 1.500 Peserta</span>
<span class="w-1 h-1 rounded-full bg-outline"></span>
<span class="text-secondary text-[11px] font-semibold">Sound System 10kW</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex flex-col space-y-1">
<div class="flex items-center justify-between font-label-sm text-[11px]">
<span class="font-semibold text-on-surface">Tahap 3/5: Dosen Pembina</span>
<span class="text-secondary font-bold">60%</span>
</div>
<!-- Visual Stepper Pill -->
<div class="grid grid-cols-5 gap-1 w-36">
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary animate-pulse"></div>
<div class="h-1.5 rounded-full bg-surface-container-high"></div>
<div class="h-1.5 rounded-full bg-surface-container-high"></div>
</div>
<span class="text-outline font-label-sm text-[10px]">Menunggu Review: Dr. Eng. Rosa</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1">
<span class="inline-flex items-center gap-1 font-label-sm text-[11px] text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">
<span class="material-symbols-outlined text-[14px] text-secondary">verified</span>
                  3 Berkas Lengkap
                </span>
<div class="flex items-center gap-1.5 text-[11px] text-outline">
<span>Proposal</span> • <span>Pengantar Kajur</span> • <span>Rundown</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<span class="px-2.5 py-1 rounded-md font-label-sm text-label-sm bg-surface-container-high text-on-surface font-semibold inline-flex items-center gap-1">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Menunggu Review
              </span>
</td>
<td class="py-space-md px-space-md text-right pr-space-lg whitespace-nowrap">
<div class="inline-flex items-center gap-space-xs">
<a class="px-space-sm h-8 rounded-lg bg-surface-container-high hover:bg-surface-container text-on-surface font-label-sm text-label-sm transition-all inline-flex items-center gap-1" href="{{ route('admin.approval') }}">
<span class="material-symbols-outlined text-[16px]">visibility</span>
<span>Tinjau</span>
</a>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-secondary-fixed text-on-surface hover:text-on-secondary-fixed flex items-center justify-center transition-all" title="Kirim Pengingat Notifikasi ke Pembina" type="button">
<span class="material-symbols-outlined text-[16px]">forward_to_inbox</span>
</button>
</div>
</td>
</tr>
<!-- ROW 2: #REQ-PLNM-1080 (Butuh Persetujuan BAU - Critical Row) -->
<tr class="bg-surface-container-low/40 hover:bg-surface-container-low transition-colors group">
<td class="py-space-md px-space-md text-center">
<input class="rounded w-4 h-4 text-secondary focus:ring-0 cursor-pointer" type="checkbox"/>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<div class="flex items-center gap-1">
<span class="font-label-md text-label-md font-bold text-secondary">#REQ-PLNM-1080</span>
<span class="w-2 h-2 rounded-full bg-error animate-ping"></span>
</div>
<span class="text-outline font-label-sm text-label-sm">19 Okt 2025 • 14:22 WIB</span>
<span class="mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-error-container text-on-error-container w-max">Tindakan Anda!</span>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex items-center gap-space-sm min-w-[190px]">
<div class="w-8 h-8 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center font-bold font-label-sm text-label-sm flex-shrink-0">
                  UO
                </div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md font-bold text-on-surface truncate">UKM Olahraga Polinema</span>
<span class="text-on-surface-variant font-body-sm text-[12px] truncate">Dimas Aditya (Sekretaris)</span>
<a class="text-secondary font-label-sm text-[11px] hover:underline flex items-center gap-1" href="tel:081987654321">
<span class="material-symbols-outlined text-[12px]">call</span> 0819-8765-4321
                  </a>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">sports_soccer</span>
                  GOR Futsal &amp; Basket Polinema
                </span>
<span class="text-on-surface-variant font-label-sm text-label-sm mt-0.5 font-medium">05 Nov 2025</span>
<span class="text-outline font-label-sm text-[11px]">08.00 - 18.00 WIB</span>
</div>
</td>
<td class="py-space-md px-space-md max-w-xs">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-semibold text-on-surface line-clamp-1">Turnamen Futsal Dies Natalis Polinema</span>
<div class="flex items-center gap-2 mt-1">
<span class="text-on-surface-variant text-[12px]">Est. 800 Peserta</span>
<span class="w-1 h-1 rounded-full bg-outline"></span>
<span class="text-on-tertiary-container font-semibold text-[11px]">Izin Kepolisian Siap</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex flex-col space-y-1">
<div class="flex items-center justify-between font-label-sm text-[11px]">
<span class="font-bold text-secondary">Tahap 4/5: Otorisasi Sarpras BAU</span>
<span class="text-secondary font-bold">80%</span>
</div>
<!-- Visual Stepper Pill -->
<div class="grid grid-cols-5 gap-1 w-36">
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary animate-pulse"></div>
<div class="h-1.5 rounded-full bg-surface-container-high"></div>
</div>
<span class="text-error font-label-sm text-[10px] font-semibold">Menunggu Tanda Tangan BAU</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1">
<span class="inline-flex items-center gap-1 font-label-sm text-[11px] text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">
<span class="material-symbols-outlined text-[14px] text-on-tertiary-container">task_alt</span>
                  Rekomendasi BEM Valid
                </span>
<span class="text-outline font-label-sm text-[11px]">Surat Pernyataan Keamanan OK</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<span class="px-2.5 py-1 rounded-md font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold inline-flex items-center gap-1 shadow-sm">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Butuh Persetujuan BAU
              </span>
</td>
<td class="py-space-md px-space-md text-right pr-space-lg whitespace-nowrap">
<div class="inline-flex items-center gap-space-xs">
<a class="px-space-md h-8 rounded-lg bg-secondary text-on-secondary hover:bg-secondary-container font-label-sm text-label-sm font-semibold transition-all inline-flex items-center gap-1 shadow-sm" href="{{ route('admin.approval') }}">
<span class="material-symbols-outlined text-[16px]">draw</span>
<span>Otorisasi SK</span>
</a>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface flex items-center justify-center transition-all" title="Detail Pengajuan" type="button">
<span class="material-symbols-outlined text-[16px]">more_vert</span>
</button>
</div>
</td>
</tr>
<!-- ROW 3: #REQ-PLNM-1079 (Perlu Revisi Berkas) -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md text-center">
<input class="rounded w-4 h-4 text-secondary focus:ring-0 cursor-pointer" type="checkbox"/>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-secondary">#REQ-PLNM-1079</span>
<span class="text-outline font-label-sm text-label-sm">19 Okt 2025 • 11:05 WIB</span>
<span class="mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-error-container text-on-error-container w-max">Berkas Kurang</span>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex items-center gap-space-sm min-w-[190px]">
<div class="w-8 h-8 rounded-full bg-surface-container-high text-on-surface flex items-center justify-center font-bold font-label-sm text-label-sm flex-shrink-0">
                  TB
                </div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md font-bold text-on-surface truncate">UKM Teater &amp; Seni Budaya</span>
<span class="text-on-surface-variant font-body-sm text-[12px] truncate">Dewi Sartika</span>
<span class="text-outline font-label-sm text-[11px]">dewi.seni@student.polinema.ac.id</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">meeting_room</span>
                  Auditorium Gedung AH Lt. 3
                </span>
<span class="text-on-surface-variant font-label-sm text-label-sm mt-0.5 font-medium">24 Okt 2025</span>
<span class="text-outline font-label-sm text-[11px]">18.00 - 22.00 WIB (Malam)</span>
</div>
</td>
<td class="py-space-md px-space-md max-w-xs">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-semibold text-on-surface line-clamp-1">Pementasan Seni Akhir Semester 'Citra Nusa'</span>
<div class="flex items-center gap-2 mt-1">
<span class="text-on-surface-variant text-[12px]">Est. 350 Penonton</span>
<span class="w-1 h-1 rounded-full bg-outline"></span>
<span class="text-error font-medium text-[11px]">Perlu Izin Jam Malam</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex flex-col space-y-1">
<div class="flex items-center justify-between font-label-sm text-[11px]">
<span class="font-semibold text-error">Tahap 2/5: BEM &amp; Revisi</span>
<span class="text-error font-bold">40%</span>
</div>
<!-- Visual Stepper Pill -->
<div class="grid grid-cols-5 gap-1 w-36">
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-error"></div>
<div class="h-1.5 rounded-full bg-surface-container-high"></div>
<div class="h-1.5 rounded-full bg-surface-container-high"></div>
<div class="h-1.5 rounded-full bg-surface-container-high"></div>
</div>
<span class="text-outline font-label-sm text-[10px]">Stuck 1 Hari di Verifikator BEM</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1">
<span class="inline-flex items-center gap-1 font-label-sm text-[11px] text-on-error-container bg-error-container px-2 py-0.5 rounded">
<span class="material-symbols-outlined text-[14px]">warning</span>
                  TTD Pembina Buram / Tak Valid
                </span>
<span class="text-outline font-label-sm text-[11px]">Scan lembar pengesahan tidak terbaca</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<span class="px-2.5 py-1 rounded-md font-label-sm text-label-sm bg-error-container text-on-error-container font-semibold inline-flex items-center gap-1">
<span class="w-2 h-2 rounded-full bg-error"></span>
                Perlu Perbaikan Berkas
              </span>
</td>
<td class="py-space-md px-space-md text-right pr-space-lg whitespace-nowrap">
<div class="inline-flex items-center gap-space-xs">
<button class="px-space-sm h-8 rounded-lg bg-surface-container-high hover:bg-surface-container text-error font-label-sm text-label-sm transition-all inline-flex items-center gap-1 font-medium" type="button">
<span class="material-symbols-outlined text-[16px]">edit_note</span>
<span>Catatan Revisi</span>
</button>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface flex items-center justify-center transition-all" title="Hubungi Pemohon Langsung" type="button">
<span class="material-symbols-outlined text-[16px]">mail</span>
</button>
</div>
</td>
</tr>
<!-- ROW 4: #REQ-PLNM-1075 (Disetujui & SK Terbit) -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md text-center">
<input class="rounded w-4 h-4 text-secondary focus:ring-0 cursor-pointer" type="checkbox"/>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-secondary">#REQ-PLNM-1075</span>
<span class="text-outline font-label-sm text-label-sm">15 Okt 2025 • 16:45 WIB</span>
<span class="mt-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-surface-container text-on-surface-variant w-max">Tervalidasi BAU</span>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex items-center gap-space-sm min-w-[190px]">
<div class="w-8 h-8 rounded-full bg-surface-container text-secondary flex items-center justify-center font-bold font-label-sm text-label-sm flex-shrink-0">
                  RB
                </div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md font-bold text-on-surface truncate">UKM Robotika Polinema</span>
<span class="text-on-surface-variant font-body-sm text-[12px] truncate">Ahmad Fauzi (Div. Logistik)</span>
<span class="text-secondary font-label-sm text-[11px] flex items-center gap-1">0857-1122-3344</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">domain</span>
                  Graha Polinema
                </span>
<span class="text-on-surface-variant font-label-sm text-label-sm mt-0.5 font-medium">10 Nov 2025</span>
<span class="text-outline font-label-sm text-[11px]">07.00 - 21.00 WIB (Seharian)</span>
</div>
</td>
<td class="py-space-md px-space-md max-w-xs">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-semibold text-on-surface line-clamp-1">Kontes Robot Polinema Regional Jawa Timur</span>
<div class="flex items-center gap-2 mt-1">
<span class="text-on-surface-variant text-[12px]">Est. 600 Peserta</span>
<span class="w-1 h-1 rounded-full bg-outline"></span>
<span class="text-secondary text-[11px] font-semibold">Daya Listrik 33kVA</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md">
<div class="flex flex-col space-y-1">
<div class="flex items-center justify-between font-label-sm text-[11px]">
<span class="font-semibold text-on-surface">Tahap 5/5: SK Terbit &amp; QR Aktif</span>
<span class="text-on-tertiary-container font-bold">100%</span>
</div>
<!-- Visual Stepper Pill Complete -->
<div class="grid grid-cols-5 gap-1 w-36">
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="h-1.5 rounded-full bg-secondary"></div>
</div>
<span class="text-outline font-label-sm text-[10px]">Telah Diarsip di BMN BAU</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1">
<span class="inline-flex items-center gap-1 font-label-sm text-[11px] text-on-tertiary-container bg-surface-container-high px-2 py-0.5 rounded font-medium">
<span class="material-symbols-outlined text-[14px]">description</span>
                  SK No. 892/PLNM/SARPRAS/2025
                </span>
<span class="text-outline font-label-sm text-[11px]">Barcode Gerbang Kampus Aktif</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<span class="px-2.5 py-1 rounded-md font-label-sm text-label-sm bg-surface-container-high text-on-surface font-semibold inline-flex items-center gap-1">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
                Disetujui
              </span>
</td>
<td class="py-space-md px-space-md text-right pr-space-lg whitespace-nowrap">
<div class="inline-flex items-center gap-space-xs">
<a class="px-space-sm h-8 rounded-lg bg-surface-container-low hover:bg-surface-container text-secondary font-label-sm text-label-sm transition-all inline-flex items-center gap-1 font-bold" href="{{ route('surat-izin.show') }}">
<span class="material-symbols-outlined text-[16px]">download</span>
<span>Unduh SK</span>
</a>
<button class="w-8 h-8 rounded-lg bg-surface-container hover:bg-surface-container-high text-on-surface flex items-center justify-center transition-all" title="Tampilkan QR Masuk Satpam" type="button">
<span class="material-symbols-outlined text-[16px]">qr_code_2</span>
</button>
</div>
</td>
</tr>
</tbody>
</table>
</div>
<!-- Table Footer with Pagination & Bulk Operations -->
<div class="p-space-md bg-surface-container-low/50 flex flex-col md:flex-row items-center justify-between gap-space-md select-none">
<div class="flex items-center gap-space-md text-body-sm font-body-sm text-on-surface-variant">
<div class="flex items-center gap-2">
<span class="font-label-sm text-label-sm font-semibold text-on-surface">Pilih Semua (0 dipilih)</span>
<button class="px-2 py-1 rounded bg-surface-container text-outline font-label-sm text-label-sm cursor-not-allowed" disabled="" type="button">
            Otorisasi Massal (Bulk Approve)
          </button>
</div>
<div class="h-4 w-px bg-outline-variant hidden sm:block"></div>
<span>Menampilkan <strong class="text-on-surface">1-4</strong> dari <strong class="text-on-surface">148</strong> data pengajuan</span>
</div>
<!-- Pagination Controls -->
<div class="flex items-center gap-1">
<button class="w-8 h-8 rounded-lg bg-surface-container text-outline flex items-center justify-center cursor-not-allowed" disabled="" type="button">
<span class="material-symbols-outlined text-[18px]">chevron_left</span>
</button>
<button class="w-8 h-8 rounded-lg bg-secondary text-on-secondary font-label-sm text-label-sm font-bold flex items-center justify-center shadow-sm" type="button">
          1
        </button>
<button class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-sm text-label-sm flex items-center justify-center transition-all" type="button">
          2
        </button>
<button class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-sm text-label-sm flex items-center justify-center transition-all" type="button">
          3
        </button>
<span class="px-1 text-outline font-label-sm text-label-sm">...</span>
<button class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-sm text-label-sm flex items-center justify-center transition-all" type="button">
          15
        </button>
<button class="w-8 h-8 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface flex items-center justify-center transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">chevron_right</span>
</button>
</div>
</div>
</div>
<!-- Bottom Administrative SLA & Compliance Footer Banner -->
<div class="p-space-lg rounded-xl bg-surface-container-low flex flex-col md:flex-row items-center justify-between gap-space-md">
<div class="flex items-center gap-space-md">
<div class="w-12 h-12 rounded-xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center flex-shrink-0 shadow-sm">
<span class="material-symbols-outlined text-[24px]">verified_user</span>
</div>
<div class="space-y-0.5">
<h4 class="font-headline-sm text-headline-sm text-on-surface">Standar Pelayanan Mutu (SPM) Sarana &amp; Prasarana Kampus</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          Seluruh berkas peminjaman fasilitas diverifikasi bertahap dari BEM, Kajur, hingga Otorisasi BAU. Durasi rata-rata persetujuan minggu ini: <strong>1.8 Hari Kerja</strong> (Target: &lt; 2 Hari Kerja).
        </p>
</div>
</div>
<div class="flex items-center gap-space-sm flex-shrink-0">
<a class="px-space-md py-2 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-all" href="#">
        Buku Pedoman Sarpras
      </a>
<a class="px-space-md py-2 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md hover:bg-secondary-container transition-all shadow-sm" href="#">
        Log Audit Sistem
      </a>
</div>
</div>
</div></main></div>
@endsection
