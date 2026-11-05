@extends('layouts.dashboard')

@section('title', 'Kelola Fasilitas - SIFORA Polinema')
@section('breadcrumb', 'Kelola Fasilitas')

@section('content')
<div class="flex flex-col w-full">
<!-- Breadcrumb Navigation -->
<div class="flex items-center gap-space-xs text-outline font-label-md text-label-md mb-space-sm select-none">
<a class="hover:text-on-surface transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span class="material-symbols-outlined text-[16px] text-outline-variant">chevron_right</span>
<span class="text-on-surface-variant">Fasilitas &amp; Sarpras</span>
<span class="material-symbols-outlined text-[16px] text-outline-variant">chevron_right</span>
<span class="text-on-surface font-semibold">Manajemen Gedung</span>
</div>
<!-- Header Section with Distinct Action Hierarchy -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-space-md mb-space-lg">
<div class="flex flex-col">
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Manajemen Fasilitas &amp; Ruang Kampus</h1>
<p class="font-body-md text-body-md text-on-surface-variant mt-1">
        Kelola inventaris gedung, kapasitas ruangan, status peminjaman, serta konfigurasi perizinan terintegrasi BMN BAU.
      </p>
</div>
<div class="flex items-center flex-wrap gap-space-sm">
<button class="h-10 px-space-md rounded-lg bg-surface-container-lowest text-on-surface font-label-lg text-label-lg shadow-sm hover:bg-surface-container transition-all flex items-center gap-space-xs" type="button">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant">file_download</span>
<span>Eksport Inventaris (CSV)</span>
</button>
<button class="h-10 px-space-md rounded-lg bg-surface-container-lowest text-on-surface font-label-lg text-label-lg shadow-sm hover:bg-surface-container transition-all flex items-center gap-space-xs" type="button">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant">tune</span>
<span>Atur Kuota Peminjaman</span>
</button>
<button class="h-10 px-space-md rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-all flex items-center gap-space-xs" type="button">
<span class="material-symbols-outlined text-[18px]">add</span>
<span>Tambah Fasilitas Baru</span>
</button>
</div>
</div>
<!-- Quick Metric Strip -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-space-md mb-space-lg">
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Total Fasilitas</span>
<span class="font-display text-display text-on-surface mt-1 leading-none">12</span>
<span class="font-body-sm text-body-sm text-on-surface-variant mt-1">Terdata pada sistem BMN</span>
</div>
<div class="w-12 h-12 rounded-lg bg-surface-container-low flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[24px]">domain</span>
</div>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Siap Digunakan</span>
<div class="flex items-baseline gap-1 mt-1">
<span class="font-display text-display text-on-surface leading-none">9</span>
<span class="font-label-sm text-label-sm text-emerald-700 font-bold">75%</span>
</div>
<span class="font-body-sm text-body-sm text-emerald-700 mt-1">Status verifikasi aktif</span>
</div>
<div class="w-12 h-12 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-600">
<span class="material-symbols-outlined text-[24px]">verified</span>
</div>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Dalam Pemeliharaan</span>
<span class="font-display text-display text-amber-700 mt-1 leading-none">2</span>
<span class="font-body-sm text-body-sm text-amber-800 mt-1">Perbaikan terjadwal</span>
</div>
<div class="w-12 h-12 rounded-lg bg-amber-50 flex items-center justify-center text-amber-600">
<span class="material-symbols-outlined text-[24px]">engineering</span>
</div>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex items-center justify-between">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">Non-Aktif / Terkunci</span>
<span class="font-display text-display text-on-surface mt-1 leading-none">1</span>
<span class="font-body-sm text-body-sm text-outline mt-1">Audit berkala sarpras</span>
</div>
<div class="w-12 h-12 rounded-lg bg-surface-container-high flex items-center justify-center text-outline">
<span class="material-symbols-outlined text-[24px]">lock_clock</span>
</div>
</div>
</div>
<!-- Search, Filter & View Controls -->
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm mb-space-md flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-space-md">
<div class="flex flex-1 items-center gap-space-sm">
<div class="relative flex-1">
<span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[20px] pointer-events-none">search</span>
<input class="w-full h-10 pl-10 pr-space-md rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari berdasarkan nama gedung, kode aset BMN, atau lokasi kampus..." type="text"/>
</div>
<div class="relative">
<select class="h-10 px-space-md pr-8 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface appearance-none focus:outline-none focus:ring-2 focus:ring-secondary/30 cursor-pointer">
<option value="">Semua Kategori</option>
<option value="pertemuan">Gedung Pertemuan</option>
<option value="olahraga">Sarana Olahraga</option>
<option value="auditorium">Auditorium Teater</option>
<option value="seminar">Ruang Seminar Khusus</option>
</select>
<span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px] pointer-events-none">expand_more</span>
</div>
<div class="relative hidden sm:block">
<select class="h-10 px-space-md pr-8 rounded-lg bg-surface-container-low font-body-sm text-body-sm text-on-surface appearance-none focus:outline-none focus:ring-2 focus:ring-secondary/30 cursor-pointer">
<option value="">Status Operasional</option>
<option value="aktif">Aktif - Siap Digunakan</option>
<option value="maintenance">Dalam Perbaikan</option>
<option value="nonaktif">Non-Aktif</option>
</select>
<span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 text-outline text-[18px] pointer-events-none">expand_more</span>
</div>
</div>
<!-- Right Controls: Filter Tag & View Switcher -->
<div class="flex items-center justify-between xl:justify-end gap-space-sm">
<button class="h-10 px-space-sm rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface-variant font-label-md text-label-md flex items-center gap-1 transition-all" type="button">
<span class="material-symbols-outlined text-[18px]">filter_list</span>
<span>Filter Lanjutan</span>
</button>
<div class="p-1 rounded-lg bg-surface-container-low flex items-center">
<button class="px-space-sm py-1.5 rounded-md bg-surface-container-lowest text-on-surface font-label-sm text-label-sm shadow-sm flex items-center gap-1" title="Tampilan Tabel" type="button">
<span class="material-symbols-outlined text-[16px]">view_list</span>
<span class="hidden md:inline">Tabel</span>
</button>
<button class="px-space-sm py-1.5 rounded-md text-on-surface-variant hover:text-on-surface font-label-sm text-label-sm flex items-center gap-1 transition-colors" title="Tampilan Kartu" type="button">
<span class="material-symbols-outlined text-[16px]">grid_view</span>
<span class="hidden md:inline">Grid Kartu</span>
</button>
</div>
</div>
</div>
<!-- Comprehensive Data Table Container -->
<div class="rounded-xl bg-surface-container-lowest shadow-sm overflow-hidden mb-space-lg">
<div class="overflow-x-auto">
<table class="w-full text-left font-body-sm text-body-sm border-collapse">
<thead>
<tr class="bg-surface-container-low text-on-surface-variant font-label-sm text-label-sm uppercase tracking-wider select-none">
<th class="py-space-md px-space-md">Fasilitas &amp; Prasarana</th>
<th class="py-space-md px-space-md">Kategori &amp; Tipe</th>
<th class="py-space-md px-space-md">Kapasitas &amp; Luas</th>
<th class="py-space-md px-space-md">Lokasi Kampus</th>
<th class="py-space-md px-space-md">Status Ketersediaan</th>
<th class="py-space-md px-space-md">Jadwal Perawatan</th>
<th class="py-space-md px-space-md text-right">Aksi</th>
</tr>
</thead>
<tbody class="divide-y-0 text-on-surface">
<!-- Row 1: Graha Polinema -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md min-w-[280px]">
<div class="flex items-center gap-space-md">
<div class="relative w-16 h-12 rounded-lg overflow-hidden bg-surface-container flex-shrink-0 shadow-sm">
<img class="w-full h-full object-cover" data-alt="Graha Polinema auditorium exterior in daytime showing contemporary glass curtain wall, angular roof, student plaza, manicured green landscape, sunny clear blue sky, Polinema campus." src="https://lh3.googleusercontent.com/aida-public/AB6AXuDrgwZBcysi5zol0IR3_27VYBuweMpcb2xRTiDAZML8tlNo-suUgo11gqFcveZKeal-2ykEC3xmsiwa46-p5BM8p4zIC3t8rzYjFaY35eh3WCkOE-mDuiD-A7yGNSlTpeYdZKRAS03mmffFbl8_DGn64twK-YBjdnLgz1Dl_Rgs0TOyK3vFaVFLur_cwPNzWdEsC_Dyy_ou6vXkyzl4GeNIut0gK4mvZoN0SSawagJW2gs17NOgybwv"/>
</div>
<div class="flex flex-col min-w-0">
<a class="font-headline-sm text-headline-sm text-on-surface group-hover:text-secondary transition-colors font-bold leading-tight truncate" href="#">
                    Graha Polinema
                  </a>
<div class="flex items-center gap-1.5 mt-0.5">
<span class="font-label-sm text-label-sm text-secondary bg-secondary-fixed/50 px-1 rounded font-semibold">BMN-GHP-001-KMP1</span>
<span class="text-outline-variant">•</span>
<span class="font-label-sm text-label-sm text-outline">Gedung Utama</span>
</div>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface">Auditorium &amp; Hall Utama</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Konvensi, Wisuda, Expo</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<div class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">groups</span>
<span class="font-label-md text-label-md text-on-surface font-semibold">4.000 Kursi</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">Panggung 24m × 12m + Mezanin</span>
</div>
</td>
<td class="py-space-md px-space-md min-w-[200px]">
<div class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[16px] text-outline mt-0.5">location_on</span>
<div class="flex flex-col">
<span class="font-body-sm text-body-sm text-on-surface">Boulevard Timur</span>
<span class="font-label-sm text-label-sm text-outline">Jl. Soekarno Hatta No. 9</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1 items-start">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-emerald-100 text-emerald-800 font-bold inline-flex items-center gap-1">
<span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                  Aktif - Siap Pinjam
                </span>
<span class="font-label-sm text-label-sm text-secondary font-medium">9 Peminjaman Terjadwal</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface">24 Okt 2025</span>
<span class="font-label-sm text-label-sm text-outline">AC Central &amp; Audio Line</span>
</div>
</td>
<td class="py-space-md px-space-md text-right whitespace-nowrap">
<div class="inline-flex items-center gap-1">
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-secondary transition-colors" title="Lihat Kalender &amp; Detail" type="button">
<span class="material-symbols-outlined text-[18px]">calendar_today</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors" title="Edit Spesifikasi" type="button">
<span class="material-symbols-outlined text-[18px]">edit</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high hover:text-error transition-colors" title="Kunci Slot" type="button">
<span class="material-symbols-outlined text-[18px]">lock</span>
</button>
</div>
</td>
</tr>
<!-- Row 2: Auditorium Gedung AH Lt. 3 -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md min-w-[280px]">
<div class="flex items-center gap-space-md">
<div class="relative w-16 h-12 rounded-lg overflow-hidden bg-surface-container flex-shrink-0 shadow-sm">
<img class="w-full h-full object-cover" data-alt="Campus theater auditorium interior with tiered navy blue theater seats, warm acoustic wooden panelling, illuminated presentation stage, warm overhead stage lights, audience attending lecture." src="https://lh3.googleusercontent.com/aida-public/AB6AXuDu3J0F4Vx9nHjLv58Jvyn8r7seOl9ZZQ_AzKzoORrSBueqfZxRZkyGPg9pdaeXWXAL4sjXYnHtINVwbcddb2AuX85lkNzyy-u6LAWxKIP34VJBmPuZL3pFP7PhEYHhy3jNrSHMe0UgyVV_t_U4gO69NhvQoFzdzY6l3szSFJJF94j6st3-uMsr4UHJB76QenJUlEttU7gnnJvBKoj-4WznC07VshuAGNICce6OX05rnDvzn_HmJj6A"/>
</div>
<div class="flex flex-col min-w-0">
<a class="font-headline-sm text-headline-sm text-on-surface group-hover:text-secondary transition-colors font-bold leading-tight truncate" href="#">
                    Auditorium Gedung AH Lt. 3
                  </a>
<div class="flex items-center gap-1.5 mt-0.5">
<span class="font-label-sm text-label-sm text-secondary bg-secondary-fixed/50 px-1 rounded font-semibold">BMN-GAH-030-INT</span>
<span class="text-outline-variant">•</span>
<span class="font-label-sm text-label-sm text-outline">Gedung AH (Akademik)</span>
</div>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface">Teater &amp; Seminar Akademik</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Simposium, Kuliah Tamu</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<div class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">groups</span>
<span class="font-label-md text-label-md text-on-surface font-semibold">500 Kursi Teater</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">Dual Laser Projector &amp; Stage</span>
</div>
</td>
<td class="py-space-md px-space-md min-w-[200px]">
<div class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[16px] text-outline mt-0.5">location_on</span>
<div class="flex flex-col">
<span class="font-body-sm text-body-sm text-on-surface">Gedung Kuliah Terpadu</span>
<span class="font-label-sm text-label-sm text-outline">Lantai 3 Sayap Selatan</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1 items-start">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-emerald-100 text-emerald-800 font-bold inline-flex items-center gap-1">
<span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                  Aktif - Siap Pinjam
                </span>
<span class="font-label-sm text-label-sm text-secondary font-medium">4 Peminjaman Terjadwal</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface">27 Okt 2025</span>
<span class="font-label-sm text-label-sm text-outline">Servis Proyektor &amp; Mic</span>
</div>
</td>
<td class="py-space-md px-space-md text-right whitespace-nowrap">
<div class="inline-flex items-center gap-1">
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-secondary transition-colors" title="Lihat Kalender &amp; Detail" type="button">
<span class="material-symbols-outlined text-[18px]">calendar_today</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors" title="Edit Spesifikasi" type="button">
<span class="material-symbols-outlined text-[18px]">edit</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high hover:text-error transition-colors" title="Kunci Slot" type="button">
<span class="material-symbols-outlined text-[18px]">lock</span>
</button>
</div>
</td>
</tr>
<!-- Row 3: GOR Olahraga Mahasiswa -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md min-w-[280px]">
<div class="flex items-center gap-space-md">
<div class="relative w-16 h-12 rounded-lg overflow-hidden bg-surface-container flex-shrink-0 shadow-sm">
<img class="w-full h-full object-cover" data-alt="Spacious modern indoor multi-purpose basketball arena with glossy hardwood floor, digital electronic scoreboard, tiered bleacher seating, architectural wood beams, large windows." src="https://lh3.googleusercontent.com/aida-public/AB6AXuBhcRR7zO1y-XZbXSNBu-moGmErLARfwGiYXD3kTPw3a7M7vG9KmyfwggjErrdLtEPNR6uxPCBSR9aPFvt2mTdv9eSIYP37mFJJ0WemeCtDIs5uRXSlQ1bv7R5kyV5a6M9tMnEWT2cXE5K4y_bMw-XH0cUkXzvy6C64RZZTB9e5sDjA1q18yjRsT3NY5UFy_jGcp7ZaNgzzhfF_NG_nDK_Uk0QUU9H6hk35KRhQeroWUMGKBlpqax9s"/>
</div>
<div class="flex flex-col min-w-0">
<a class="font-headline-sm text-headline-sm text-on-surface group-hover:text-secondary transition-colors font-bold leading-tight truncate" href="#">
                    GOR Pertamina Polinema
                  </a>
<div class="flex items-center gap-1.5 mt-0.5">
<span class="font-label-sm text-label-sm text-secondary bg-secondary-fixed/50 px-1 rounded font-semibold">BMN-GOR-002-KMP1</span>
<span class="text-outline-variant">•</span>
<span class="font-label-sm text-label-sm text-outline">Kompleks Olahraga</span>
</div>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface">Gelanggang Olahraga Indoor</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Futsal, Basket, Voli</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<div class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">groups</span>
<span class="font-label-md text-label-md text-on-surface font-semibold">1.200 Tribun</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">Lantai Parket Kayu Standar FIBA</span>
</div>
</td>
<td class="py-space-md px-space-md min-w-[200px]">
<div class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[16px] text-outline mt-0.5">location_on</span>
<div class="flex flex-col">
<span class="font-body-sm text-body-sm text-on-surface">Kawasan Olahraga Barat</span>
<span class="font-label-sm text-label-sm text-outline">Dekat Asrama Mahasiswa</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1 items-start">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-emerald-100 text-emerald-800 font-bold inline-flex items-center gap-1">
<span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                  Aktif - Siap Pinjam
                </span>
<span class="font-label-sm text-label-sm text-secondary font-medium">7 Peminjaman Terjadwal</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-emerald-700 font-semibold">Kondisi Prima</span>
<span class="font-label-sm text-label-sm text-outline">Selesai Inspeksi Mingguan</span>
</div>
</td>
<td class="py-space-md px-space-md text-right whitespace-nowrap">
<div class="inline-flex items-center gap-1">
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-secondary transition-colors" title="Lihat Kalender &amp; Detail" type="button">
<span class="material-symbols-outlined text-[18px]">calendar_today</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors" title="Edit Spesifikasi" type="button">
<span class="material-symbols-outlined text-[18px]">edit</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container-high hover:text-error transition-colors" title="Kunci Slot" type="button">
<span class="material-symbols-outlined text-[18px]">lock</span>
</button>
</div>
</td>
</tr>
<!-- Row 4: Hall Bulutangkis & Tenis Meja -->
<tr class="hover:bg-surface-container-low/60 transition-colors group">
<td class="py-space-md px-space-md min-w-[280px]">
<div class="flex items-center gap-space-md">
<div class="relative w-16 h-12 rounded-lg overflow-hidden bg-surface-container flex-shrink-0 shadow-sm">
<img class="w-full h-full object-cover" data-alt="Indoor badminton hall with green courts, white boundary lines, high vaulted industrial steel roof, hanging stadium LED lights, training nets." src="https://lh3.googleusercontent.com/aida-public/AB6AXuADp-pZyAUXNgGx8SYykYnQAml6-ksbyUuvSoarb19gF0gg0p_4C6WZsIqezD8HIjtnUX13lzUAdpYHl7vMgV0byBmnZQ58z-4usx0Bwt4gpZrnkO7eR7u3sHYThFAVb_8udxXcmYuZSiW4EHE_4Lf_5u0hH9c1_oPkGRVs0qYCJt1MJOmOIdcA5HBMzyMIz0g6aEefljknOtJlYhMQD6d0Q5BGrQAt5m9hqglMz6T0MduvQ6FkADuK"/>
</div>
<div class="flex flex-col min-w-0">
<a class="font-headline-sm text-headline-sm text-on-surface group-hover:text-secondary transition-colors font-bold leading-tight truncate" href="#">
                    Hall Bulutangkis &amp; Tenis Meja
                  </a>
<div class="flex items-center gap-1.5 mt-0.5">
<span class="font-label-sm text-label-sm text-secondary bg-secondary-fixed/50 px-1 rounded font-semibold">BMN-HLB-004-TIM</span>
<span class="text-outline-variant">•</span>
<span class="font-label-sm text-label-sm text-outline">Gedung Olahraga Timur</span>
</div>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface">Sarana Latihan &amp; Turnamen</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">3 Lapangan Karpet BWF</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<div class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-outline">groups</span>
<span class="font-label-md text-label-md text-on-surface font-semibold">400 Penonton</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">Tribun Samping &amp; Ruang Ganti</span>
</div>
</td>
<td class="py-space-md px-space-md min-w-[200px]">
<div class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[16px] text-outline mt-0.5">location_on</span>
<div class="flex flex-col">
<span class="font-body-sm text-body-sm text-on-surface">Sayap Olahraga Mahasiswa</span>
<span class="font-label-sm text-label-sm text-outline">Gedung Kemahasiswaan Lt. 1</span>
</div>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col gap-1 items-start">
<span class="px-2 py-0.5 rounded-md font-label-sm text-label-sm bg-amber-100 text-amber-900 font-bold inline-flex items-center gap-1">
<span class="w-1.5 h-1.5 rounded-full bg-amber-600 animate-pulse"></span>
                  Maintenance Rutin
                </span>
<span class="font-label-sm text-label-sm text-error font-medium">Ditutup s/d 26 Okt 2025</span>
</div>
</td>
<td class="py-space-md px-space-md whitespace-nowrap">
<div class="flex flex-col">
<span class="font-label-md text-label-md text-amber-800 font-semibold">Sedang Dikerjakan</span>
<span class="font-label-sm text-label-sm text-outline">Pengecatan Garis &amp; Jaring</span>
</div>
</td>
<td class="py-space-md px-space-md text-right whitespace-nowrap">
<div class="inline-flex items-center gap-1">
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-secondary transition-colors" title="Lihat Kalender &amp; Detail" type="button">
<span class="material-symbols-outlined text-[18px]">calendar_today</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors" title="Log Maintenance" type="button">
<span class="material-symbols-outlined text-[18px]">build</span>
</button>
<button class="w-8 h-8 rounded-lg flex items-center justify-center text-secondary hover:bg-surface-container transition-colors" title="Buka Kunci Operasional" type="button">
<span class="material-symbols-outlined text-[18px]">lock_open</span>
</button>
</div>
</td>
</tr>
</tbody>
</table>
</div>
<!-- Table Pagination Footer -->
<div class="py-space-sm px-space-md bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-space-sm select-none">
<div class="font-body-sm text-body-sm text-on-surface-variant">
        Menampilkan <span class="font-semibold text-on-surface">1 - 4</span> dari <span class="font-semibold text-on-surface">12</span> fasilitas kampus terdaftar
      </div>
<div class="flex items-center gap-1">
<button class="w-8 h-8 rounded-md flex items-center justify-center text-outline-variant cursor-not-allowed" disabled="" type="button">
<span class="material-symbols-outlined text-[18px]">chevron_left</span>
</button>
<button class="w-8 h-8 rounded-md bg-secondary text-on-secondary font-label-md text-label-md shadow-sm" type="button">1</button>
<button class="w-8 h-8 rounded-md text-on-surface hover:bg-surface-container font-label-md text-label-md transition-colors" type="button">2</button>
<button class="w-8 h-8 rounded-md text-on-surface hover:bg-surface-container font-label-md text-label-md transition-colors" type="button">3</button>
<button class="w-8 h-8 rounded-md flex items-center justify-center text-on-surface hover:bg-surface-container transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">chevron_right</span>
</button>
</div>
</div>
</div>
<!-- Operational Regulation Note & Compliance Card -->
<div class="p-space-lg rounded-xl bg-surface-container-low shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md">
<div class="flex items-start gap-space-md">
<div class="w-10 h-10 rounded-lg bg-surface-container-lowest flex items-center justify-center text-secondary shadow-sm flex-shrink-0">
<span class="material-symbols-outlined text-[22px]">policy</span>
</div>
<div class="flex flex-col">
<span class="font-headline-sm text-headline-sm text-on-surface font-semibold">Kebijakan Perizinan Fasilitas Khusus (Graha &amp; GOR Pertamina)</span>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
          Surat izin kegiatan dari Pembina Ormawa dan Nota Disposisi Wakil Direktur III wajib terverifikasi di modul Disposisi sebelum QR Gate Pass diterbitkan kepada panitia peminjam.
        </p>
</div>
</div>
<div class="flex items-center gap-space-sm flex-shrink-0 w-full md:w-auto">
<a class="w-full md:w-auto px-space-md py-2 text-center rounded-lg bg-surface-container-lowest text-secondary font-label-md text-label-md hover:bg-surface-container transition-colors shadow-sm" href="#">
        Panduan SOP Sarpras 2025
      </a>
</div>
</div>
</div>
<script>
  // Filter and view interactive enhancement
  document.querySelectorAll('tbody tr').forEach(row => {
    row.addEventListener('click', (e) => {
      if (e.target.closest('button') || e.target.closest('a')) return;
      // Visual feedback on row selection
      document.querySelectorAll('tbody tr').forEach(r => r.classList.remove('bg-surface-container-low'));
      row.classList.add('bg-surface-container-low');
    });
  });
</script>@endsection
