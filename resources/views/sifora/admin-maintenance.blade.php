@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Admin Sarpras</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">PORTAL ADMIN SARPRAS &amp; BAU</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="dashboard" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a aria-current="page" class="flex items-center justify-between px-space-md py-space-sm transition-all group bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container font-bold">2</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold">7</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="disposisi" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div><span class="px-1.5 py-0.5 rounded-full font-label-sm text-label-sm bg-surface-container-high text-on-surface font-bold">3</span></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pengajuan, gedung, disposisi" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tambah pengajuan langsung" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Tambah Pengajuan</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Ir. Bambang Sugiarto, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full">
<!-- Breadcrumb & Top Bar -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-sm mb-space-md">
<div class="flex items-center gap-space-xs font-label-md text-label-md text-outline">
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
<a class="hover:text-secondary transition-colors" href="{{ route('admin.maintenance') }}">Pemeliharaan Fasilitas</a>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
<span class="text-on-surface font-semibold">Jadwal Maintenance Aktif</span>
</div>
<div class="flex items-center gap-space-xs text-outline-variant font-label-sm text-label-sm">
<span class="inline-block w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
<span class="text-on-surface-variant font-medium">Sinkronisasi Si-BMN &amp; BAU Terakhir: Hari ini, 07.45 WIB</span>
</div>
</div>
<!-- Page Header With Actions -->
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-space-md pb-space-lg">
<div class="space-y-1 max-w-3xl">
<div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-surface-container font-label-sm text-label-sm text-secondary font-bold uppercase tracking-wider">
<span class="material-symbols-outlined text-[16px]">build_circle</span>
<span>Modul Penyelenggaraan Sarana BAU</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface font-bold tracking-tight">
        Jadwal Pemeliharaan &amp; Perawatan Sarpras
      </h1>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
        Kelola pemeliharaan rutin, perbaikan teknis, serta isolasi slot peminjaman fasilitas kampus Politeknik Negeri Malang secara real-time.
      </p>
</div>
<!-- Header Actions -->
<div class="flex flex-wrap items-center gap-space-sm flex-shrink-0">
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-surface-container text-on-surface font-label-lg text-label-lg shadow-sm hover:bg-surface-container-high transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">receipt_long</span>
<span>Riwayat Kalibrasi &amp; SPJ Sarpras</span>
</button>
<button class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">add_circle</span>
<span>+ Tambah Agenda Maintenance</span>
</button>
</div>
</div>
<!-- Critical Lockout Notice Banner -->
<div class="relative overflow-hidden rounded-xl bg-primary text-on-primary p-space-lg shadow-sm mb-space-lg">
<div class="absolute -right-6 -bottom-8 w-44 h-44 rounded-full bg-secondary/20 blur-2xl pointer-events-none"></div>
<div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-space-md">
<div class="flex items-start gap-space-md">
<div class="w-10 h-10 rounded-lg bg-error text-on-error flex items-center justify-center flex-shrink-0 shadow-sm mt-0.5">
<span class="material-symbols-outlined text-[24px]">lock</span>
</div>
<div class="space-y-1">
<div class="flex items-center gap-2">
<span class="font-headline-sm text-headline-sm font-bold tracking-tight">Sistem Kunci Otomatis (Lockout Protocol)</span>
<span class="px-2 py-0.5 rounded-full font-label-sm text-label-sm bg-error-container text-on-error-container uppercase font-bold tracking-wider">Aktif</span>
</div>
<p class="font-body-md text-body-md text-inverse-on-surface opacity-90 max-w-3xl leading-relaxed">
            Setiap fasilitas berstatus Maintenance secara instan <span class="font-bold underline decoration-error text-on-primary">DITUTUP</span> dari sistem reservasi mahasiswa/ormawa untuk mencegah bentrok jadwal dan menjamin keselamatan kerja teknisi kampus.
          </p>
</div>
</div>
<div class="flex items-center gap-space-xs flex-shrink-0 self-end md:self-center">
<span class="font-label-sm text-label-sm text-inverse-on-surface/80 bg-surface-container-highest/20 px-3 py-1.5 rounded-lg">
          Override BAU Key: <span class="font-mono text-tertiary-fixed font-bold">LOCKED_ACTIVE</span>
</span>
</div>
</div>
</div>
<!-- Split Layout: 60% Left / 40% Right -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
<!-- LEFT COLUMN (60%): Interactive Maintenance Timeline & Active Tickets -->
<div class="lg:col-span-7 flex flex-col gap-space-md">
<!-- Section Tab / Filters Filter Bar -->
<div class="flex items-center justify-between bg-surface-container-lowest p-space-sm rounded-xl shadow-sm">
<div class="flex items-center gap-1">
<button class="px-3.5 py-1.5 rounded-lg font-label-md text-label-md bg-secondary text-on-secondary font-semibold transition-all" type="button">
            Semua (3 Aktif)
          </button>
<button class="px-3.5 py-1.5 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container transition-all" type="button">
            Sedang Berjalan (1)
          </button>
<button class="px-3.5 py-1.5 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container transition-all" type="button">
            Mendatang (2)
          </button>
</div>
<div class="flex items-center gap-space-xs text-outline font-label-sm text-label-sm pr-2">
<span class="material-symbols-outlined text-[18px]">tune</span>
<span>Urutkan: Batas Waktu Terdekat</span>
</div>
</div>
<!-- TICKET 1: IN PROGRESS (Featured Card with Heroic Facility Context) -->
<div class="relative bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden transition-all hover:shadow-md">
<!-- Colored status bar indicator -->
<div class="h-1.5 w-full bg-secondary"></div>
<div class="p-space-lg flex flex-col gap-space-md">
<!-- Top Row: Facility Meta & Primary Badges -->
<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-space-sm">
<div class="space-y-1">
<div class="flex flex-wrap items-center gap-2">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-surface-container-high text-on-surface font-semibold tracking-wide">
                  Gedung Graha Polinema
                </span>
<span class="flex items-center gap-1 px-2.5 py-0.5 rounded-md font-label-sm text-label-sm bg-secondary-fixed text-on-secondary-fixed font-bold">
<span class="w-1.5 h-1.5 rounded-full bg-secondary animate-ping"></span>
                  Sedang Dikerjakan (In Progress)
                </span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface font-bold tracking-tight">
                Graha Polinema (Main Auditorium &amp; Audio Control Room)
              </h2>
</div>
<!-- Red Lockout Tag (Strictly styled according to spec) -->
<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-error-container text-on-error-container font-label-sm text-label-sm font-bold flex-shrink-0 self-start">
<span class="material-symbols-outlined text-[16px]">lock_clock</span>
<span>TIDAK TERSEDIA UNTUK PEMINJAMAN</span>
</div>
</div>
<!-- High-Impact Visual Snippet of Facility In Progress -->
<div class="relative h-44 w-full rounded-lg overflow-hidden shadow-inner group">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" data-alt="Modern architectural glass facade of Graha Polinema campus hall with blue skies, green lawns, and technician service vehicle parked safely by the side maintenance dock with warning safety cones." src="https://lh3.googleusercontent.com/aida-public/AB6AXuCUGDW8fyx6t972-yY4HKha8uUCFyv9jSuMF4fJnj5x_6qJGjibbiO79Cthd_JdDFvNfvjUS_8wRUqUtzGvYIgrIrOL4THJHvK9jCmJ2xMcz0522SYHqioYmeT902DVlqZFYAKjlK0sX7zk3kfagAxAECvYUt-fsew4WudYjRwUIUIm5rMhMO-_OPFlnjaWSucDpo_bvLlVTMmeNnHNuw4AojUUL6hAF-b1Dy7Tq6JRIsHhv-FQu1LA"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/30 to-transparent"></div>
<div class="absolute bottom-3 left-4 right-4 flex items-center justify-between text-on-primary">
<div class="flex items-center gap-2 font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[18px] text-tertiary-fixed">sensors</span>
<span class="font-medium">Sensor Listrik Gedung: 380V Stabilized | Load 34 kW</span>
</div>
<span class="font-label-sm text-label-sm bg-primary/60 backdrop-blur-md px-2.5 py-1 rounded text-surface-variant font-mono">
                ZONASI: AUDITORIUM-A1
              </span>
</div>
</div>
<!-- Period and Timeline Info -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-sm p-space-md rounded-lg bg-surface-container-low">
<div class="flex items-start gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[20px] mt-0.5">schedule</span>
<div>
<span class="font-label-sm text-label-sm text-outline block">Periode Isolasi Fasilitas</span>
<span class="font-label-lg text-label-lg text-on-surface font-semibold">24 Oktober 2025, 08.00 - 12.00 WIB</span>
<span class="font-body-sm text-body-sm text-secondary font-medium block">Estimasi Durasi: 4 Jam Teknis</span>
</div>
</div>
<div class="flex items-start gap-space-xs">
<span class="material-symbols-outlined text-outline text-[20px] mt-0.5">engineering</span>
<div>
<span class="font-label-sm text-label-sm text-outline block">Penanggung Jawab / Rekanan</span>
<span class="font-label-lg text-label-lg text-on-surface font-semibold">Tim UPT Sarpras Polinema</span>
<span class="font-body-sm text-body-sm text-on-surface-variant block">Teknisi Ahli Yamaha Commercial Audio</span>
</div>
</div>
</div>
<!-- Scope and Details -->
<div class="space-y-1">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Alasan &amp; Ruang Lingkup Pekerjaan</span>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
              Pemeriksaan rutin sound system line array 10 kW, genset sinkronisasi 150 kVA, dan kelistrikan panggung menjelang agenda akbar Wisuda Tahap II &amp; Dies Natalis Politeknik Negeri Malang.
            </p>
</div>
<!-- SPK Document Link & Interactive Actions -->
<div class="pt-space-sm flex flex-col sm:flex-row sm:items-center justify-between gap-space-md">
<a class="inline-flex items-center gap-space-xs px-3 py-2 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors" href="#">
<span class="material-symbols-outlined text-error text-[18px]">picture_as_pdf</span>
<span>Dokumen SPK: <strong class="text-secondary">SPK-MN-2025-044.pdf</strong></span>
<span class="material-symbols-outlined text-[16px] text-outline ml-1">download</span>
</a>
<div class="flex items-center gap-space-xs flex-wrap">
<button class="px-3 h-9 rounded-lg bg-surface-container-high text-on-surface font-label-md text-label-md hover:bg-surface-dim transition-colors" type="button">
                Catatan Progres (2)
              </button>
<button class="px-3 h-9 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors" type="button">
                Ubah Jadwal
              </button>
<button class="px-4 h-9 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md hover:bg-secondary-container font-semibold transition-all" type="button">
                Selesaikan Maintenance
              </button>
</div>
</div>
</div>
</div>
<!-- TICKET 2: SCHEDULED (Hall Bulutangkis Polinema) -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col gap-space-md transition-all hover:shadow-md">
<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-space-sm">
<div class="space-y-1">
<div class="flex flex-wrap items-center gap-2">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-surface-container-high text-on-surface font-semibold tracking-wide">
                Fasilitas Olahraga &amp; Seni
              </span>
<span class="px-2.5 py-0.5 rounded-md font-label-sm text-label-sm bg-surface-container text-on-surface-variant font-bold">
                Terjadwal (Scheduled)
              </span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">
              Hall Bulutangkis Polinema (Lapangan 1 &amp; 2)
            </h3>
</div>
<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-error-container text-on-error-container font-label-sm text-label-sm font-semibold flex-shrink-0">
<span class="material-symbols-outlined text-[16px]">lock</span>
<span>Slot Reservasi Telah Dikunci</span>
</div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
<div class="flex items-center gap-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[18px] text-outline">date_range</span>
<span><strong>Periode:</strong> 25 - 26 Oktober 2025 (2 Hari Penuh)</span>
</div>
<div class="flex items-center gap-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[18px] text-outline">person_outline</span>
<span><strong>Pelaksana:</strong> Divisi Pertamanan &amp; Fasum BAU</span>
</div>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface-variant">
<span class="font-semibold text-on-surface">Pekerjaan:</span> Peremajaan lapisan vinyl lantai lapangan utama &amp; penggantian 8 unit lampu sorot LED high-bay 200W hemat energi.
        </div>
<div class="flex items-center justify-between pt-1">
<span class="font-label-sm text-label-sm text-outline">SPK: Terbit (SPK-MN-2025-045)</span>
<div class="flex items-center gap-space-xs">
<button class="px-3 h-8 rounded-lg text-error hover:bg-error-container font-label-md text-label-md transition-colors" type="button">
              Batalkan
            </button>
<button class="px-3.5 h-8 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors" type="button">
              Edit Agenda
            </button>
</div>
</div>
</div>
<!-- TICKET 3: SCHEDULED (Auditorium Gedung AH) -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col gap-space-md transition-all hover:shadow-md">
<div class="flex flex-col sm:flex-row sm:items-start justify-between gap-space-sm">
<div class="space-y-1">
<div class="flex flex-wrap items-center gap-2">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-surface-container-high text-on-surface font-semibold tracking-wide">
                Gedung Kuliah Teori AH
              </span>
<span class="px-2.5 py-0.5 rounded-md font-label-sm text-label-sm bg-surface-container-highest text-on-surface font-bold">
                Persiapan Material
              </span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">
              Auditorium Gedung AH Lt. 3
            </h3>
</div>
<div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-surface-container-high text-on-surface-variant font-label-sm text-label-sm font-semibold flex-shrink-0">
<span class="material-symbols-outlined text-[16px]">pause_circle</span>
<span>Reservasi Pending</span>
</div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-sm">
<div class="flex items-center gap-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[18px] text-outline">schedule</span>
<span><strong>Jadwal:</strong> 27 Oktober 2025, 13.00 - 16.00 WIB</span>
</div>
<div class="flex items-center gap-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[18px] text-outline">ac_unit</span>
<span><strong>Target:</strong> AC Sentral Daikin 18 PK</span>
</div>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          Pembersihan berkala filter exhaust, flushing pipa drainase refrigerant pipa sentral, dan sanitasi evaporator kompresor lantai 3.
        </p>
<div class="flex items-center justify-end gap-space-xs pt-1">
<button class="px-3.5 h-8 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors" type="button">
            Detail &amp; Alokasi Tim
          </button>
</div>
</div>
</div>
<!-- RIGHT COLUMN (40%): Calendar Visualization & Impact Matrix -->
<div class="lg:col-span-5 flex flex-col gap-space-md">
<!-- Facility Readiness Overview Metric Card -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg">
<div class="flex items-center justify-between mb-space-md">
<div class="space-y-0.5">
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Ringkasan Kesiapan Fasilitas Kampus</h3>
<p class="font-body-sm text-body-sm text-outline">Monitoring real-time utilisasi sarpras kampus pusat</p>
</div>
<span class="material-symbols-outlined text-secondary text-[24px]">verified</span>
</div>
<!-- Custom Metric Bars -->
<div class="flex flex-col gap-space-sm">
<div>
<div class="flex justify-between font-label-sm text-label-sm mb-1.5">
<span class="text-on-surface font-bold flex items-center gap-1.5">
<span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
                Siap Dipinjam (Ready to Book)
              </span>
<span class="font-mono text-secondary font-bold">10 Gedung (83.3%)</span>
</div>
<div class="h-3 w-full bg-surface-container rounded-full overflow-hidden">
<div class="h-full bg-secondary rounded-full" style="width: 83.3%"></div>
</div>
</div>
<div>
<div class="flex justify-between font-label-sm text-label-sm mb-1.5">
<span class="text-on-surface font-bold flex items-center gap-1.5">
<span class="w-2.5 h-2.5 rounded-full bg-error"></span>
                Terkunci Maintenance
              </span>
<span class="font-mono text-error font-bold">2 Gedung (16.7%)</span>
</div>
<div class="h-3 w-full bg-surface-container rounded-full overflow-hidden">
<div class="h-full bg-error rounded-full" style="width: 16.7%"></div>
</div>
</div>
</div>
<!-- Quick Summary Micro-Tiles -->
<div class="grid grid-cols-2 gap-space-sm mt-space-md pt-space-md bg-surface-container-low p-space-sm rounded-lg">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-outline">Total Kapasitas Terisolasi</span>
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">3.850 Kursi</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-outline">Reservasi Dialihkan</span>
<span class="font-headline-sm text-headline-sm font-bold text-secondary">4 Agenda Ormawa</span>
</div>
</div>
</div>
<!-- Calendar Visualization: Kalender Isolasi Fasilitas -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="space-y-0.5">
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Kalender Isolasi Fasilitas</h3>
<span class="font-label-sm text-label-sm text-outline">Oktober - November 2025</span>
</div>
<div class="flex items-center gap-1">
<button aria-label="Bulan sebelumnya" class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">chevron_left</span>
</button>
<span class="font-label-md text-label-md font-bold px-2">Okt 2025</span>
<button aria-label="Bulan berikutnya" class="w-8 h-8 rounded-lg bg-surface-container flex items-center justify-center text-on-surface hover:bg-surface-container-high transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">chevron_right</span>
</button>
</div>
</div>
<!-- Mini Calendar Grid -->
<div class="space-y-2">
<!-- Weekday Labels -->
<div class="grid grid-cols-7 gap-1 text-center font-label-sm text-label-sm text-outline">
<span>Sen</span>
<span>Sel</span>
<span>Rab</span>
<span>Kam</span>
<span>Jum</span>
<span class="text-error font-bold">Sab</span>
<span class="text-error font-bold">Min</span>
</div>
<!-- Day Cells (Sample representative week range around Oct 20-31) -->
<div class="grid grid-cols-7 gap-1 font-body-sm text-body-sm text-center">
<!-- Prev days -->
<span class="py-2 rounded text-outline-variant">19</span>
<!-- Mon 20 to Wed 22 -->
<span class="py-2 rounded hover:bg-surface-container transition-colors">20</span>
<span class="py-2 rounded hover:bg-surface-container transition-colors">21</span>
<span class="py-2 rounded hover:bg-surface-container transition-colors">22</span>
<span class="py-2 rounded hover:bg-surface-container transition-colors">23</span>
<!-- Thu 24: Active In Progress (Graha) -->
<div class="py-2 rounded bg-error text-on-error font-bold relative shadow-sm cursor-pointer" title="Graha Polinema: Maintenance Suara &amp; Listrik">
              24
              <span class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-on-error"></span>
</div>
<!-- Fri 25: Hall Bulutangkis Day 1 -->
<div class="py-2 rounded bg-error-container text-on-error-container font-semibold relative cursor-pointer" title="Hall Bulutangkis: Vinyl Lapangan">
              25
              <span class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-error"></span>
</div>
<!-- Sat 26: Hall Bulutangkis Day 2 -->
<div class="py-2 rounded bg-error-container text-on-error-container font-semibold relative cursor-pointer" title="Hall Bulutangkis: Vinyl Lapangan">
              26
              <span class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-error"></span>
</div>
<!-- Sun 27: Gedung AH -->
<div class="py-2 rounded bg-surface-container-high text-on-surface font-semibold relative cursor-pointer" title="Gedung AH: AC Central Service">
              27
              <span class="absolute bottom-1 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-secondary"></span>
</div>
<span class="py-2 rounded hover:bg-surface-container transition-colors">28</span>
<span class="py-2 rounded hover:bg-surface-container transition-colors">29</span>
<span class="py-2 rounded hover:bg-surface-container transition-colors">30</span>
<span class="py-2 rounded hover:bg-surface-container transition-colors">31</span>
<span class="py-2 rounded text-outline-variant">1</span>
</div>
</div>
<!-- Legend -->
<div class="flex flex-wrap items-center justify-between gap-2 pt-space-xs text-[11px] font-label-sm border-t border-surface-container-high/40">
<div class="flex items-center gap-1.5">
<span class="w-2.5 h-2.5 rounded bg-error"></span>
<span class="text-on-surface-variant">Blackout Aktif</span>
</div>
<div class="flex items-center gap-1.5">
<span class="w-2.5 h-2.5 rounded bg-error-container"></span>
<span class="text-on-surface-variant">Terjadwal Full</span>
</div>
<div class="flex items-center gap-1.5">
<span class="w-2.5 h-2.5 rounded bg-surface-container-high"></span>
<span class="text-on-surface-variant">Service Parsial</span>
</div>
</div>
<!-- Impact Detail Box (Hover / Selected Date Context) -->
<div class="p-space-md rounded-lg bg-surface-container-low space-y-2">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface flex items-center gap-1.5">
<span class="material-symbols-outlined text-[16px] text-error">event_busy</span>
              Dampak Pengajuan Mahasiswa (24-25 Okt)
            </span>
<span class="font-label-sm text-label-sm text-secondary font-semibold">Terselesaikan</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-normal">
            Pengajuan UKM Seni Tari (Surat No: 018/ST/PLNM) otomatis dipindahkan dari Graha ke Aula Pertamina Lt. 2 tanpa penundaan tanggal kegiatan.
          </p>
</div>
</div>
<!-- Quick Log Checklist for Security & Facility Guards -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm p-space-lg flex flex-col gap-space-sm">
<div class="flex items-center justify-between">
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold flex items-center gap-2">
<span class="material-symbols-outlined text-outline text-[20px]">security</span>
            Protokol Pos Keamanan &amp; LOTO
          </h3>
<span class="font-label-sm text-label-sm bg-surface-container text-on-surface font-semibold px-2 py-0.5 rounded">
            Safety Guard
          </span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
          Pemeriksaan kepatuhan penutupan akses oleh regu jaga keamanan BAU:
        </p>
<div class="space-y-2 mt-1">
<label class="flex items-start gap-space-xs p-space-xs rounded-lg hover:bg-surface-container-low cursor-pointer">
<input checked="" class="mt-1 accent-secondary rounded w-4 h-4" type="checkbox"/>
<div class="text-left font-body-sm text-body-sm">
<span class="font-semibold text-on-surface block">Pemasangan Rantai &amp; Papan Barikade</span>
<span class="text-outline text-[12px]">Pintu Utama Graha Polinema dikunci &amp; ditandai safety sign.</span>
</div>
</label>
<label class="flex items-start gap-space-xs p-space-xs rounded-lg hover:bg-surface-container-low cursor-pointer">
<input checked="" class="mt-1 accent-secondary rounded w-4 h-4" type="checkbox"/>
<div class="text-left font-body-sm text-body-sm">
<span class="font-semibold text-on-surface block">Tag Out Saklar Panel Listrik Utama</span>
<span class="text-outline text-[12px]">Panel ATS Genset Gedung telah disegel oleh Bpk. Suyadi (Teknisi BAU).</span>
</div>
</label>
<label class="flex items-start gap-space-xs p-space-xs rounded-lg hover:bg-surface-container-low cursor-pointer">
<input class="mt-1 accent-secondary rounded w-4 h-4" type="checkbox"/>
<div class="text-left font-body-sm text-body-sm">
<span class="font-semibold text-on-surface block">Verifikasi Akhir Serah Terima Kunci</span>
<span class="text-outline text-[12px]">Akan divalidasi setelah pekerjaan audio line array rampung 12.00 WIB.</span>
</div>
</label>
</div>
</div>
</div>
</div>
</div></main></div>
@endsection
