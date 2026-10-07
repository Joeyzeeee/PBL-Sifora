@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<aside class="fixed left-0 top-0 h-screen w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-md flex items-center gap-space-sm bg-surface-container-low/40"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight leading-tight">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Mahasiswa</span></div></div><div class="px-space-md py-space-sm sf-hide"><span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider px-space-xs">Menu Utama</span></div><nav class="flex flex-col gap-space-xs px-space-sm" data-active-classes="bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]"><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="dashboard" href="{{ route('mahasiswa.dashboard') }}"><span class="material-symbols-outlined text-[20px]">grid_view</span><span>Dashboard</span></a><a aria-current="page" class="flex items-center gap-space-sm px-space-md py-2.5 transition-all bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]" data-path="fasilitas" href="{{ route('fasilitas.index') }}"><span class="material-symbols-outlined text-[20px]">apartment</span><span>Fasilitas</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="jadwal" href="{{ route('fasilitas.show') }}"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span>Jadwal</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="pengajuan" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">edit_calendar</span><span>Pengajuan Saya</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="riwayat" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">history_edu</span><span>Riwayat</span></a></nav></div><div class="p-space-sm flex flex-col gap-space-sm"><a class="flex items-center gap-space-sm px-space-md py-2 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" data-path="bantuan-sop" data-route-label="bantuan &amp; sop sarpras" href="{{ route('home') }}"><span class="material-symbols-outlined text-[18px]">help_center</span><span>Bantuan</span></a><div class="sf-org" title="Status Ormawa: Terverifikasi - Teknologi Informasi"><span class="material-symbols-outlined text-[18px] text-secondary">verified</span><span class="font-label-md text-label-md text-on-surface truncate">HMTI Polinema</span></div></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:bg-surface-container-lowest shadow-[inset_0_0_0_1px_rgba(118,119,125,0.2)] transition-all" placeholder="Cari fasilitas atau pengajuan" type="text"/></div></div><div class="flex items-center gap-space-md ml-space-lg"><a class="inline-flex items-center gap-space-xs h-9 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-[0_1px_4px_rgba(0,81,213,0.25)]" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Ajukan Pinjam</span></a><div class="relative flex items-center"><button class="w-9 h-9 flex items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" type="button"><span class="material-symbols-outlined text-[22px]">notifications</span></button><span class="absolute top-1 right-1 w-4 h-4 bg-error text-on-error rounded-full flex items-center justify-center text-[10px] font-bold leading-none pointer-events-none">3</span></div><div class="h-6 w-px bg-surface-container-highest"></div><div class="flex items-center gap-space-sm pl-space-xs cursor-pointer group"><img alt="Profile" class="w-8 h-8 rounded-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCu2DXO7t5dFar_-jd8DgPvJaIlmtwOEdkMz-iYCxk9yfUDCus8ou64odJpXhAaj4XH2sGNSnhkUzVgt1hQy1irbvdOpkMgLt3aM4jlDaOfOiIHgtuRdXLJk5zWD4g7ABvvvDI6G0yDjTHhxf1C34T4DTTFqbjSOTa2hh5Zn2cCiGeOvdfxU6bNTrWbFhFIN1lv-H5e1VB85GKk6d-WZ-SIL5rsJpZ6Zu2MXw_3foK7PHLpuJXBLYha"/><div class="flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface leading-tight group-hover:text-secondary transition-colors">Rizky Pratama</span></div><span class="material-symbols-outlined text-on-surface-variant text-[18px] group-hover:text-on-surface transition-colors">expand_more</span></div></div></header><main class="w-full pt-16 bg-surface flex-1"><div class="flex flex-col w-full">
<!-- Main Catalog Wrapper -->
<div class="p-space-lg md:p-space-xl flex flex-col gap-space-lg max-w-[1440px] mx-auto w-full">
<!-- Header Section with Breadcrumbs & Statistical Micro-Pills -->
<header class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
<div class="flex flex-col gap-space-xs max-w-2xl">
<nav aria-label="Breadcrumb" class="flex items-center gap-space-xs text-on-surface-variant font-label-sm text-label-sm">
<a class="hover:text-secondary transition-colors flex items-center gap-1" href="{{ route('home') }}">
<span class="material-symbols-outlined text-[15px]">home</span>
<span>Beranda</span>
</a>
<span>/</span>
<span class="text-on-surface font-semibold">Fasilitas Kampus</span>
</nav>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight mt-1">
          Katalog Fasilitas &amp; Sarana Prasarana Kampus
        </h1>
<p class="font-body-md text-body-md text-on-surface-variant">
          Eksplorasi gedung representatif, laboratorium bersama, auditorium, dan sarana olahraga indoor kampus utama Politeknik Negeri Malang.
        </p>
</div>
<!-- Quick Metrics Counter (Bespoke Compact Strip) -->
<div class="flex items-center gap-space-sm bg-surface-container-low px-space-md py-space-sm rounded-xl shadow-sm self-start md:self-auto">
<div class="flex items-center gap-2">
<span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
<div class="flex flex-col">
<span class="font-label-sm text-[10px] uppercase text-on-surface-variant leading-none">Total Fasilitas</span>
<span class="font-headline-sm text-headline-sm text-on-surface leading-tight">12 Unit</span>
</div>
</div>
<div class="h-6 w-px bg-surface-container-highest"></div>
<div class="flex items-center gap-2">
<span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
<div class="flex flex-col">
<span class="font-label-sm text-[10px] uppercase text-on-surface-variant leading-none">Tersedia Aktif</span>
<span class="font-headline-sm text-headline-sm text-on-surface leading-tight">9 Siap Pinjam</span>
</div>
</div>
</div>
</header>
<!-- Advanced Filter & Control Bar -->
<section class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col gap-space-md">
<!-- Search Row + Grid Switcher -->
<div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-space-md">
<div class="relative flex-1">
<span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
<input class="w-full h-11 pl-11 pr-space-md bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:bg-surface-container-lowest shadow-sm transition-all" id="facility-search-input" placeholder="Cari nama fasilitas, gedung, atau fasilitas penunjang..." type="text"/>
</div>
<div class="flex items-center gap-space-sm self-end lg:self-auto shrink-0">
<div class="flex items-center bg-surface-container-low p-1 rounded-lg">
<button aria-label="Tampilan Grid" class="px-2.5 py-1.5 rounded-md bg-surface-container-lowest text-secondary shadow-sm transition-all flex items-center" id="grid-view-btn" type="button">
<span class="material-symbols-outlined text-[20px]">grid_view</span>
</button>
<button aria-label="Tampilan List" class="px-2.5 py-1.5 rounded-md text-on-surface-variant hover:text-on-surface transition-all flex items-center" id="list-view-btn" type="button">
<span class="material-symbols-outlined text-[20px]">format_list_bulleted</span>
</button>
</div>
<button class="h-10 px-space-md rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors flex items-center gap-1.5" id="reset-filter-btn" type="button">
<span class="material-symbols-outlined text-[18px]">restart_alt</span>
<span>Reset Filter</span>
</button>
</div>
</div>
<!-- Dropdown Selectors Row -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-space-sm pt-space-xs">
<!-- Kategori Filter -->
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md text-on-surface-variant" for="filter-category">Kategori Fasilitas</label>
<div class="relative">
<select class="w-full h-10 px-3 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:bg-surface-container-lowest shadow-sm appearance-none cursor-pointer" id="filter-category">
<option value="all">Semua Kategori</option>
<option value="gedung">Auditorium &amp; Gedung Serbaguna</option>
<option value="olahraga">Olahraga &amp; Seni</option>
<option value="seminar">Ruang Seminar / Teater</option>
<option value="terbuka">Lapangan Terbuka</option>
</select>
<span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[18px]">expand_more</span>
</div>
</div>
<!-- Rentang Kapasitas Filter -->
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md text-on-surface-variant" for="filter-capacity">Rentang Kapasitas</label>
<div class="relative">
<select class="w-full h-10 px-3 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:bg-surface-container-lowest shadow-sm appearance-none cursor-pointer" id="filter-capacity">
<option value="all">Semua Rentang Kapasitas</option>
<option value="under100">&lt; 100 orang</option>
<option value="100-500">100 - 500 orang</option>
<option value="500-1500">500 - 1.500 orang</option>
<option value="over1500">&gt; 1.500 orang</option>
</select>
<span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[18px]">expand_more</span>
</div>
</div>
<!-- Status Ketersediaan Filter -->
<div class="flex flex-col gap-1 sm:col-span-2 lg:col-span-1">
<label class="font-label-md text-label-md text-on-surface-variant" for="filter-status">Status Ketersediaan</label>
<div class="relative">
<select class="w-full h-10 px-3 pr-8 bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface focus:outline-none focus:bg-surface-container-lowest shadow-sm appearance-none cursor-pointer" id="filter-status">
<option value="all">Semua Status</option>
<option value="available">Tersedia Bulan Ini</option>
<option value="busy">Terjadwal Penuh</option>
<option value="maintenance">Dalam Pemeliharaan</option>
</select>
<span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant pointer-events-none text-[18px]">expand_more</span>
</div>
</div>
</div>
</section>
<!-- Facility Cards Grid Area -->
<section class="grid grid-cols-1 md:grid-cols-2 gap-space-lg" id="facility-catalog-grid">
<!-- Card 1: Graha Polinema -->
<article class="facility-card group flex flex-col bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200">
<!-- Visual Presentation Banner -->
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Graha Polinema kampus Politeknik Negeri Malang dengan arsitektur kaca modern megah, halaman rumput hijau yang luas, dan pejalan kaki mahasiswa di siang hari yang cerah." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" src="https://lh3.googleusercontent.com/aida/AEtjO1Xccodl9v9qFmMPfW5e5PWq3-omwRWor01oE9rdF_3IuW8bnHGUgUjPwZ6kaIaOTR7dWynFgIZ90DbIuI-EtMKLf4dp7AApvpnIPzfKqZoUYaeTTg9VhNC4_CG0TC2M6DqV-W-j_ICzRQMSI7F21VPTWM2n-umfMQu4EsuqZhdjtyO_yLxObc84D1nBSU1o9NW85BMS8TqxRRy3xtiP80LuE_KUyD8VO2qZ0yq7zKvK5EZJ9Bdrg-2iMP4"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/20 to-transparent"></div>
<!-- Top Chips -->
<div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-500/90 backdrop-blur-md text-white font-label-sm text-[11px] font-semibold tracking-wide shadow-sm">
<span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
              Tersedia
            </span>
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-surface-container-lowest/90 backdrop-blur-md text-on-surface font-label-sm text-[11px]">
              Gedung Pertemuan Utama
            </span>
</div>
<!-- Capacity Badge Overlay Bottom -->
<div class="absolute bottom-3 left-3 flex items-center gap-1.5 text-white font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px]">group</span>
<span class="font-bold">4.000 Kursi</span>
<span class="text-white/80 font-normal text-xs">(Full Hall Lt. 1 &amp; Mezanin)</span>
</div>
</div>
<!-- Detail Content -->
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">location_on</span>
<span>Kampus Utama, Jl. Soekarno Hatta No. 9</span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface group-hover:text-secondary transition-colors">
              Graha Polinema
            </h2>
<p class="font-body-md text-body-md text-on-surface-variant line-clamp-2">
              Auditorium termegah Polinema dengan standar konvensi nasional, dirancang untuk wisuda akbar, pameran inovasi, dan orasi ilmiah mahasiswa.
            </p>
<!-- Key Feature Badges -->
<div class="flex flex-wrap gap-1.5 mt-2">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">ac_unit</span> AC Sentral
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">theater_comedy</span> Panggung 24x12m
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">volume_up</span> Sound Line Array VIP
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">meeting_room</span> Ruang Transit VIP
              </span>
</div>
</div>
<!-- Actions -->
<div class="flex items-center gap-space-sm pt-space-xs">
<button class="flex-1 h-10 px-3 rounded-lg font-label-md text-label-md text-on-surface hover:bg-surface-container-high transition-colors text-center" onclick="showDetailModal('Graha Polinema', '4.000 Kursi', 'Gedung Pertemuan Utama')" type="button">
              Lihat Detail &amp; Kalender
            </button>
<a class="inline-flex items-center justify-center gap-1 h-10 px-4 bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-all shadow-sm active:scale-95" href="{{ route('peminjaman.create') }}">
<span class="material-symbols-outlined text-[18px]">add</span>
<span>Ajukan Pinjam</span>
</a>
</div>
</div>
</article>
<!-- Card 2: Auditorium Gedung AH -->
<article class="facility-card group flex flex-col bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200">
<!-- Visual Presentation Banner -->
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Interior megah Auditorium Gedung AH Polinema berpanel akustik kayu premium dengan kursi teater bertingkat warna biru navy, tata panggung modern, dan pencahayaan panggung hangat." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" src="https://lh3.googleusercontent.com/aida/AEtjO1V9bc0CqSpk3x-s8COOehcs4kCJ2nl8TxXYJOrVHU24VUfe-K72QbBZFDy7y4uErJPVcEIlWz6TZL6NU-rc8NBi1Ha46anQW8vkABr-WFwySNnIW6045swyoaIDNW1huRa2A85-FxvJwPdR8R3iOUNzXPNwguC-DTNPlS4kXxD-N08JeVACShX03CnmJgFa1GLi0FKtqcOXzNTp7MJJ0wdIQ5nZlprGa7S7W-_j8OxrIQURFkQJqqVwWnM"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/20 to-transparent"></div>
<!-- Top Chips -->
<div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-500/90 backdrop-blur-md text-white font-label-sm text-[11px] font-semibold tracking-wide shadow-sm">
<span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
              Tersedia
            </span>
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-surface-container-lowest/90 backdrop-blur-md text-on-surface font-label-sm text-[11px]">
              Ruang Teater &amp; Seminar
            </span>
</div>
<!-- Capacity Badge Bottom -->
<div class="absolute bottom-3 left-3 flex items-center gap-1.5 text-white font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px]">group</span>
<span class="font-bold">500 Kursi Teater</span>
<span class="text-white/80 font-normal text-xs">(Desain Bertingkat Akustik)</span>
</div>
</div>
<!-- Detail Content -->
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">location_on</span>
<span>Gedung Kuliah Terpadu AH Lt. 3</span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface group-hover:text-secondary transition-colors">
              Auditorium Gedung AH Lt. 3
            </h2>
<p class="font-body-md text-body-md text-on-surface-variant line-clamp-2">
              Ruang seminar bertingkat berarsitektur modern dengan panel isolasi kayu kedap suara, cocok untuk simposium, kuliah tamu internasional, dan teater ormawa.
            </p>
<!-- Key Feature Badges -->
<div class="flex flex-wrap gap-1.5 mt-2">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">videocam</span> Dual Laser Projector
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">graphic_eq</span> Akustik Kayu
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">tune</span> Kontrol Digital
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">co_present</span> Podium Interaktif
              </span>
</div>
</div>
<!-- Actions -->
<div class="flex items-center gap-space-sm pt-space-xs">
<button class="flex-1 h-10 px-3 rounded-lg font-label-md text-label-md text-on-surface hover:bg-surface-container-high transition-colors text-center" onclick="showDetailModal('Auditorium Gedung AH Lt. 3', '500 Kursi', 'Ruang Teater &amp; Seminar')" type="button">
              Lihat Detail &amp; Kalender
            </button>
<a class="inline-flex items-center justify-center gap-1 h-10 px-4 bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-all shadow-sm active:scale-95" href="{{ route('peminjaman.create') }}">
<span class="material-symbols-outlined text-[18px]">add</span>
<span>Ajukan Pinjam</span>
</a>
</div>
</div>
</article>
<!-- Card 3: GOR Olahraga Mahasiswa -->
<article class="facility-card group flex flex-col bg-surface-container-lowest rounded-xl border border-transparent hover:border-transparent overflow-hidden shadow-sm hover:shadow-md transition-all duration-200">
<!-- Visual Presentation Banner -->
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Gelanggang Olahraga indoor Polinema modern berdinding kaca tinggi dengan lapangan basket kayu maple cerah, tribun penonton bertingkat, dan pertandingan mahasiswa berlangsung dinamis." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" src="https://lh3.googleusercontent.com/aida/AEtjO1VuBPme69IWljY5IXHP6diwFyTMiSJ7uSoaAemEXicmE5B5ANuh1N4J7PDB0_CmB9aUx0DenLzgqXnU2VT_dxwVNe9aRl4hXB6_e2Lusa7EUIeP0MTWg28zcrlXxTZWMhwpOubdpCof9ac9dEtTUN69GONaBmyHZ4c-fmYJZUXOgAVR4TL711aDekafkljdBTb3y-0JCdBX4DlKh9k9XBKfqfPJbCCI41bnjEAFRnNRFv5ZXlrLu03lDiM"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/20 to-transparent"></div>
<!-- Top Chips -->
<div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-500/95 backdrop-blur-md text-white font-label-sm text-[11px] font-semibold tracking-wide shadow-sm">
<span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
              Jadwal Padat
            </span>
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-surface-container-lowest/90 backdrop-blur-md text-on-surface font-label-sm text-[11px]">
              Sarana Olahraga
            </span>
</div>
<!-- Capacity Badge Bottom -->
<div class="absolute bottom-3 left-3 flex items-center gap-1.5 text-white font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px]">stadium</span>
<span class="font-bold">1.200 Penonton</span>
<span class="text-white/80 font-normal text-xs">(Tribun / 1 FIBA Court)</span>
</div>
</div>
<!-- Detail Content -->
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">location_on</span>
<span>Kompleks Olahraga Barat Kampus Utama</span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface group-hover:text-secondary transition-colors">
              GOR Olahraga Mahasiswa (Indoor Arena)
            </h2>
<p class="font-body-md text-body-md text-on-surface-variant line-clamp-2">
              Gelanggang olahraga serbaguna bertaraf nasional dengan lantai kayu maple pegas standar turnamen, papan skor elektronik digital, dan tribun keliling.
            </p>
<!-- Key Feature Badges -->
<div class="flex flex-wrap gap-1.5 mt-2">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">sports_basketball</span> Hardwood FIBA
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">lightbulb</span> LED Sport 1000 Lux
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">shower</span> Locker &amp; Shower
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">scoreboard</span> Digital Scoreboard
              </span>
</div>
</div>
<!-- Actions -->
<div class="flex items-center gap-space-sm pt-space-xs">
<button class="flex-1 h-10 px-3 rounded-lg font-label-md text-label-md text-on-surface hover:bg-surface-container-high transition-colors text-center" onclick="showDetailModal('GOR Olahraga Mahasiswa', '1.200 Penonton', 'Sarana Olahraga')" type="button">
              Lihat Detail &amp; Kalender
            </button>
<a class="inline-flex items-center justify-center gap-1 h-10 px-4 bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-all shadow-sm active:scale-95" href="{{ route('peminjaman.create') }}">
<span class="material-symbols-outlined text-[18px]">add</span>
<span>Ajukan Pinjam</span>
</a>
</div>
</div>
</article>
<!-- Card 4: Hall Bulutangkis & Multifungsi -->
<article class="facility-card group flex flex-col bg-surface-container-lowest rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-all duration-200">
<!-- Visual Presentation Banner -->
<div class="relative h-60 w-full overflow-hidden bg-surface-container">
<img alt="Hall Bulutangkis Sport Hall Politeknik Negeri Malang berlantai karpet matras hijau standar PBSI dengan lampu gantung lapangan terang, jaring net presisi, dan tribun penonton sisi samping." class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDE02ewKNikTfHzhqTZaKo08_lAWLvq_oSJdTI88eWPPg43nn4yPAgKyeblElrG0S_Ahwu3SzV83XaJ9mOuQ6BgxSbdPafRn6W8QTOtk4KqaCAeBPt4hvRIJAXWZ4OSemCM6bR_aqFnDsMNmGjDp05Twc8NgfcgwhCWML7giVHbOcFjkMPtXq0eTIeI4VuV3UckpJ2ZIYnVUOsUcf4zfoRDXt9N6iz5gGIGUxZTka2l8XiFNagpN9FS"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/20 to-transparent"></div>
<!-- Top Chips -->
<div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-emerald-500/90 backdrop-blur-md text-white font-label-sm text-[11px] font-semibold tracking-wide shadow-sm">
<span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
              Tersedia Hari Ini
            </span>
<span class="inline-flex items-center px-2.5 py-1 rounded-md bg-surface-container-lowest/90 backdrop-blur-md text-on-surface font-label-sm text-[11px]">
              Sarana Olahraga
            </span>
</div>
<!-- Capacity Badge Bottom -->
<div class="absolute bottom-3 left-3 flex items-center gap-1.5 text-white font-label-md text-label-md">
<span class="material-symbols-outlined text-[18px]">sports_tennis</span>
<span class="font-bold">400 Penonton</span>
<span class="text-white/80 font-normal text-xs">(3 Karpet PBSI + Tenis Meja)</span>
</div>
</div>
<!-- Detail Content -->
<div class="p-space-lg flex flex-col flex-1 justify-between gap-space-md">
<div class="flex flex-col gap-space-xs">
<div class="flex items-center gap-1 text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">location_on</span>
<span>Gedung Olahraga Timur Polinema</span>
</div>
<h2 class="font-headline-md text-headline-md text-on-surface group-hover:text-secondary transition-colors">
              Hall Bulutangkis &amp; Tenis Meja Kampus
            </h2>
<p class="font-body-md text-body-md text-on-surface-variant line-clamp-2">
              Fasilitas latihan dan kompetisi bulutangkis dengan lantai karpet vinyl anti-selip standar PBSI, sirkulasi udara optimal bebas silau, serta sarana tenis meja terpadu.
            </p>
<!-- Key Feature Badges -->
<div class="flex flex-wrap gap-1.5 mt-2">
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">grid_4x4</span> 3 Lapangan Mat Vinyl
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">air</span> Exhaust Sirkulasi
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">sports</span> Wasit Tower
              </span>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-surface-container-low text-on-surface-variant font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">table_restaurant</span> 4 Meja Tenis
              </span>
</div>
</div>
<!-- Actions -->
<div class="flex items-center gap-space-sm pt-space-xs">
<button class="flex-1 h-10 px-3 rounded-lg font-label-md text-label-md text-on-surface hover:bg-surface-container-high transition-colors text-center" onclick="showDetailModal('Hall Bulutangkis &amp; Tenis Meja', '400 Penonton', 'Sarana Olahraga')" type="button">
              Lihat Detail &amp; Kalender
            </button>
<a class="inline-flex items-center justify-center gap-1 h-10 px-4 bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-all shadow-sm active:scale-95" href="{{ route('peminjaman.create') }}">
<span class="material-symbols-outlined text-[18px]">add</span>
<span>Ajukan Pinjam</span>
</a>
</div>
</div>
</article>
</section>
<!-- Pagination & Catalog Meta Info -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-space-md py-space-sm bg-surface-container-lowest px-space-md rounded-xl shadow-sm">
<div class="font-body-sm text-body-sm text-on-surface-variant text-center sm:text-left">
        Menampilkan <span class="font-semibold text-on-surface">1 - 4</span> dari <span class="font-semibold text-on-surface">12</span> fasilitas kampus
      </div>
<nav aria-label="Navigasi Halaman" class="flex items-center gap-1">
<button class="w-9 h-9 rounded-lg flex items-center justify-center text-on-surface-variant opacity-40 cursor-not-allowed" disabled="" type="button">
<span class="material-symbols-outlined text-[20px]">chevron_left</span>
</button>
<button class="w-9 h-9 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md flex items-center justify-center shadow-sm" type="button">
          1
        </button>
<button class="w-9 h-9 rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md flex items-center justify-center transition-colors" type="button">
          2
        </button>
<button class="w-9 h-9 rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-label-md text-label-md flex items-center justify-center transition-colors" type="button">
          3
        </button>
<button class="w-9 h-9 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" type="button">
<span class="material-symbols-outlined text-[20px]">chevron_right</span>
</button>
</nav>
</div>
<!-- Informational Support Callout / Sticky Mini-Bar (Subtle Elevation) -->
<aside class="bg-surface-container-high rounded-xl p-space-md flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md shadow-sm">
<div class="flex items-center gap-space-md">
<div class="w-10 h-10 rounded-xl bg-secondary/10 flex items-center justify-center text-secondary shrink-0">
<span class="material-symbols-outlined text-[24px]">contact_support</span>
</div>
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface">Butuh fasilitas khusus atau laboratorium teknik bersama?</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Hubungi Tim Layanan Rumah Tangga &amp; Sarpras Gedung Pusat Polinema di Jam Operasional (07.30 - 16.00 WIB).</span>
</div>
</div>
<div class="flex items-center gap-space-sm shrink-0 w-full md:w-auto">
<a class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 h-9 px-space-md bg-surface-container-lowest text-on-surface hover:text-secondary rounded-lg font-label-md text-label-md shadow-sm hover:shadow transition-all" href="#">
<span class="material-symbols-outlined text-[18px]">description</span>
<span>Unduh Panduan SOP</span>
</a>
<a class="flex-1 md:flex-none inline-flex items-center justify-center gap-1.5 h-9 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-sm" href="https://wa.me/6281234567890" rel="noopener noreferrer" target="_blank">
<span class="material-symbols-outlined text-[18px]">chat</span>
<span>Kontak Sarpras</span>
</a>
</div>
</aside>
</div>
<!-- Interactive Quick Preview Modal Dialog -->
<div class="fixed inset-0 z-50 hidden flex items-center justify-center p-space-md bg-primary/50 backdrop-blur-sm transition-opacity opacity-0 pointer-events-none" id="facility-detail-modal">
<div class="bg-surface-container-lowest w-full max-w-lg rounded-xl shadow-xl overflow-hidden transform scale-95 transition-transform flex flex-col">
<div class="px-space-lg py-space-md bg-surface-container-low flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[22px]">info</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface" id="modal-facility-title">Detail Fasilitas</h3>
</div>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high transition-colors" onclick="closeDetailModal()" type="button">
<span class="material-symbols-outlined text-[20px]">close</span>
</button>
</div>
<div class="p-space-lg flex flex-col gap-space-md">
<div class="flex items-center justify-between pb-space-xs">
<span class="font-label-md text-label-md text-on-surface-variant">Kapasitas Maksimum</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold" id="modal-facility-capacity">-</span>
</div>
<div class="bg-surface-container-low p-space-md rounded-lg flex flex-col gap-2">
<span class="font-label-md text-label-md text-on-surface">Jadwal Kalender Bulan Berjalan:</span>
<div class="flex items-center gap-2 font-body-sm text-body-sm text-emerald-700 bg-emerald-50 p-2 rounded-md">
<span class="material-symbols-outlined text-[18px]">check_circle</span>
<span>Slot tersedia untuk pengajuan kegiatan Ormawa / Dosen minggu ini.</span>
</div>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
          Prosedur peminjaman mewajibkan surat rekomendasi pembina jurusan yang diunggah minimal 5 hari kerja sebelum tanggal pelaksanaan.
        </p>
<div class="flex items-center justify-end gap-space-sm pt-space-xs">
<button class="h-10 px-space-md rounded-lg font-label-md text-label-md text-on-surface hover:bg-surface-container-low transition-colors" onclick="closeDetailModal()" type="button">
            Tutup
          </button>
<a class="h-10 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-sm" href="{{ route('peminjaman.create') }}">
            Lanjut Ajukan Pinjam
          </a>
</div>
</div>
</div>
</div>
<!-- JavaScript for dynamic client-side filtering and view switching -->
<script>
    const searchInput = document.getElementById('facility-search-input');
    const categorySelect = document.getElementById('filter-category');
    const capacitySelect = document.getElementById('filter-capacity');
    const statusSelect = document.getElementById('filter-status');
    const resetBtn = document.getElementById('reset-filter-btn');
    const gridViewBtn = document.getElementById('grid-view-btn');
    const listViewBtn = document.getElementById('list-view-btn');
    const catalogContainer = document.getElementById('facility-catalog-grid');
    const cards = document.querySelectorAll('.facility-card');

    // Filter Logic
    function filterCards() {
      const query = (searchInput.value || '').toLowerCase().trim();
      
      cards.forEach(card => {
        const textContent = card.innerText.toLowerCase();
        const matchesQuery = query === '' || textContent.includes(query);
        
        if (matchesQuery) {
          card.style.display = 'flex';
        } else {
          card.style.display = 'none';
        }
      });
    }

    if (searchInput) searchInput.addEventListener('input', filterCards);
    if (categorySelect) categorySelect.addEventListener('change', filterCards);
    if (capacitySelect) capacitySelect.addEventListener('change', filterCards);
    if (statusSelect) statusSelect.addEventListener('change', filterCards);

    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        searchInput.value = '';
        categorySelect.value = 'all';
        capacitySelect.value = 'all';
        statusSelect.value = 'all';
        cards.forEach(c => c.style.display = 'flex');
      });
    }

    // Grid vs List View toggle
    if (gridViewBtn && listViewBtn && catalogContainer) {
      gridViewBtn.addEventListener('click', () => {
        catalogContainer.className = 'grid grid-cols-1 md:grid-cols-2 gap-space-lg';
        gridViewBtn.classList.add('bg-surface-container-lowest', 'text-secondary', 'shadow-sm');
        gridViewBtn.classList.remove('text-on-surface-variant');
        listViewBtn.classList.remove('bg-surface-container-lowest', 'text-secondary', 'shadow-sm');
        listViewBtn.classList.add('text-on-surface-variant');
      });

      listViewBtn.addEventListener('click', () => {
        catalogContainer.className = 'grid grid-cols-1 gap-space-md';
        listViewBtn.classList.add('bg-surface-container-lowest', 'text-secondary', 'shadow-sm');
        listViewBtn.classList.remove('text-on-surface-variant');
        gridViewBtn.classList.remove('bg-surface-container-lowest', 'text-secondary', 'shadow-sm');
        gridViewBtn.classList.add('text-on-surface-variant');
      });
    }

    // Modal Control Functions
    function showDetailModal(title, capacity, category) {
      const modal = document.getElementById('facility-detail-modal');
      const titleElem = document.getElementById('modal-facility-title');
      const capElem = document.getElementById('modal-facility-capacity');
      if (titleElem) titleElem.textContent = title;
      if (capElem) capElem.textContent = capacity + ' (' + category + ')';

      if (modal) {
        modal.classList.remove('hidden', 'pointer-events-none');
        setTimeout(() => {
          modal.classList.remove('opacity-0');
          modal.querySelector('.transform').classList.remove('scale-95');
          modal.querySelector('.transform').classList.add('scale-100');
        }, 10);
      }
    }

    function closeDetailModal() {
      const modal = document.getElementById('facility-detail-modal');
      if (modal) {
        modal.classList.add('opacity-0');
        modal.querySelector('.transform').classList.add('scale-95');
        modal.querySelector('.transform').classList.remove('scale-100');
        setTimeout(() => {
          modal.classList.add('hidden', 'pointer-events-none');
        }, 200);
      }
    }

    window.addEventListener('click', (e) => {
      const modal = document.getElementById('facility-detail-modal');
      if (e.target === modal) {
        closeDetailModal();
      }
    });
  </script>
</div></main></div>
@endsection
