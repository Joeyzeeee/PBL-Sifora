@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<aside class="fixed left-0 top-0 h-screen w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-md flex items-center gap-space-sm bg-surface-container-low/40"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight leading-tight">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Mahasiswa</span></div></div><div class="px-space-md py-space-sm sf-hide"><span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider px-space-xs">Menu Utama</span></div><nav class="flex flex-col gap-space-xs px-space-sm" data-active-classes="bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]"><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="dashboard" href="{{ route('mahasiswa.dashboard') }}"><span class="material-symbols-outlined text-[20px]">grid_view</span><span>Dashboard</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="fasilitas" href="{{ route('fasilitas.index') }}"><span class="material-symbols-outlined text-[20px]">apartment</span><span>Fasilitas</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="jadwal" href="{{ route('fasilitas.show') }}"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span>Jadwal</span></a><a aria-current="page" class="flex items-center gap-space-sm px-space-md py-2.5 transition-all bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]" data-path="pengajuan" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">edit_calendar</span><span>Pengajuan Saya</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="riwayat" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">history_edu</span><span>Riwayat</span></a></nav></div><div class="p-space-sm flex flex-col gap-space-sm"><a class="flex items-center gap-space-sm px-space-md py-2 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" data-path="bantuan-sop" data-route-label="bantuan &amp; sop sarpras" href="{{ route('home') }}"><span class="material-symbols-outlined text-[18px]">help_center</span><span>Bantuan</span></a><div class="sf-org" title="Status Ormawa: Terverifikasi - Teknologi Informasi"><span class="material-symbols-outlined text-[18px] text-secondary">verified</span><span class="font-label-md text-label-md text-on-surface truncate">HMTI Polinema</span></div></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:bg-surface-container-lowest shadow-[inset_0_0_0_1px_rgba(118,119,125,0.2)] transition-all" placeholder="Cari fasilitas atau pengajuan" type="text"/></div></div><div class="flex items-center gap-space-md ml-space-lg"><a class="inline-flex items-center gap-space-xs h-9 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-[0_1px_4px_rgba(0,81,213,0.25)]" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Ajukan Pinjam</span></a><div class="relative flex items-center"><button class="w-9 h-9 flex items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" type="button"><span class="material-symbols-outlined text-[22px]">notifications</span></button><span class="absolute top-1 right-1 w-4 h-4 bg-error text-on-error rounded-full flex items-center justify-center text-[10px] font-bold leading-none pointer-events-none">3</span></div><div class="h-6 w-px bg-surface-container-highest"></div><div class="flex items-center gap-space-sm pl-space-xs cursor-pointer group"><img alt="Profile" class="w-8 h-8 rounded-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCu2DXO7t5dFar_-jd8DgPvJaIlmtwOEdkMz-iYCxk9yfUDCus8ou64odJpXhAaj4XH2sGNSnhkUzVgt1hQy1irbvdOpkMgLt3aM4jlDaOfOiIHgtuRdXLJk5zWD4g7ABvvvDI6G0yDjTHhxf1C34T4DTTFqbjSOTa2hh5Zn2cCiGeOvdfxU6bNTrWbFhFIN1lv-H5e1VB85GKk6d-WZ-SIL5rsJpZ6Zu2MXw_3foK7PHLpuJXBLYha"/><div class="flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface leading-tight group-hover:text-secondary transition-colors">Rizky Pratama</span></div><span class="material-symbols-outlined text-on-surface-variant text-[18px] group-hover:text-on-surface transition-colors">expand_more</span></div></div></header><main class="w-full pt-16 bg-surface flex-1"><div class="flex flex-col w-full">
<div class="p-space-lg max-w-[1400px] w-full mx-auto flex flex-col gap-space-lg">
<!-- Top Bar Navigation & Stepper Header -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-sm pb-space-sm border-b border-surface-container-high/60">
<div>
<div class="flex items-center gap-space-xs text-on-surface-variant font-label-sm text-label-sm uppercase tracking-wider mb-1">
<span>Sistem Fasilitas Kampus</span>
<span>/</span>
<span class="text-secondary font-label-md">Formulir Reservasi Mandiri</span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface">Pengajuan Peminjaman Sarana Prasarana</h1>
</div>
<div class="flex items-center gap-space-sm self-start md:self-auto">
<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container/10 text-secondary font-label-md text-label-md">
<span class="material-symbols-outlined text-[16px]">fingerprint</span>
            ID Draft: <span class="font-bold">REQ-PLNM-2025-1082</span>
</span>
<button class="px-3 py-1.5 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface font-label-sm text-label-sm transition-colors flex items-center gap-1" type="button">
<span class="material-symbols-outlined text-[16px]">save</span> Simpan Draft
          </button>
</div>
</div>
<!-- Modern 5-Step Indicator -->
<div class="w-full pt-space-xs">
<ol class="grid grid-cols-1 md:grid-cols-5 gap-space-xs">
<!-- Step 1 Complete -->
<li class="flex items-center gap-space-sm p-space-sm rounded-lg bg-surface-container-low transition-all">
<div class="w-7 h-7 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center font-bold text-label-sm shadow-sm">
<span class="material-symbols-outlined text-[16px]">check</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Langkah 1</span>
<span class="font-label-md text-label-md text-on-surface truncate">Fasilitas</span>
</div>
</li>
<!-- Step 2 Complete -->
<li class="flex items-center gap-space-sm p-space-sm rounded-lg bg-surface-container-low transition-all">
<div class="w-7 h-7 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center font-bold text-label-sm shadow-sm">
<span class="material-symbols-outlined text-[16px]">check</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Langkah 2</span>
<span class="font-label-md text-label-md text-on-surface truncate">Kegiatan</span>
</div>
</li>
<!-- Step 3 Complete -->
<li class="flex items-center gap-space-sm p-space-sm rounded-lg bg-surface-container-low transition-all">
<div class="w-7 h-7 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center font-bold text-label-sm shadow-sm">
<span class="material-symbols-outlined text-[16px]">check</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Langkah 3</span>
<span class="font-label-md text-label-md text-on-surface truncate">Jadwal</span>
</div>
</li>
<!-- Step 4 Complete -->
<li class="flex items-center gap-space-sm p-space-sm rounded-lg bg-surface-container-low transition-all">
<div class="w-7 h-7 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center font-bold text-label-sm shadow-sm">
<span class="material-symbols-outlined text-[16px]">check</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Langkah 4</span>
<span class="font-label-md text-label-md text-on-surface truncate">Dokumen</span>
</div>
</li>
<!-- Step 5 Active -->
<li class="flex items-center gap-space-sm p-space-sm rounded-lg bg-secondary text-on-secondary shadow-md transition-all">
<div class="w-7 h-7 rounded-full bg-on-secondary text-secondary flex items-center justify-center font-bold text-label-sm">
              5
            </div>
<div class="flex flex-col min-w-0">
<span class="font-label-sm text-label-sm text-on-secondary/80 leading-none">Langkah 5 (Aktif)</span>
<span class="font-label-md text-label-md text-on-secondary truncate font-bold">Review &amp; Konfirmasi</span>
</div>
</li>
</ol>
</div>
</div>
<!-- Alert Cek Ketersediaan & Status Konflik -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md bg-gradient-to-r from-surface-container-lowest via-surface-container-low to-surface-container-lowest">
<div class="flex items-center gap-space-md">
<div class="w-12 h-12 rounded-xl bg-tertiary-fixed text-on-tertiary-fixed flex items-center justify-center shrink-0 shadow-sm">
<span class="material-symbols-outlined text-[28px]" style="font-variation-settings: 'FILL' 1;">event_available</span>
</div>
<div class="flex flex-col">
<div class="flex items-center gap-2">
<span class="font-headline-sm text-headline-sm text-on-surface font-bold">Verifikasi Slot Jadwal Tersedia</span>
<span class="px-2 py-0.5 rounded-full bg-tertiary-fixed/40 text-on-tertiary-fixed font-label-sm text-[11px] font-bold">Terkonfirmasi</span>
</div>
<p class="font-body-md text-body-md text-on-surface-variant">Tidak ada bentrok jadwal pada <strong>Selasa, 28 Oktober 2025</strong>. Fasilitas Hall Graha Polinema siap dialokasikan.</p>
</div>
</div>
<div class="flex items-center gap-space-sm pl-space-lg md:pl-0 md:border-l md:border-surface-container-high md:pl-space-md">
<span class="material-symbols-outlined text-[20px] text-secondary">verified_user</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">SOP Layanan BMN Polinema</span>
</div>
</div>
<!-- Main Content Review Layout (2-Column Grid) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
<!-- Left Column: Main Detail Blocks (8 Cols) -->
<div class="lg:col-span-8 flex flex-col gap-space-lg">
<!-- Section: Fasilitas & Gambaran Utama -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<div class="px-space-lg py-space-md bg-surface-container-low/60 flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[22px]">apartment</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">1. Lokasi &amp; Fasilitas Terpilih</h2>
</div>
<a class="text-secondary hover:text-secondary-container font-label-md text-label-md flex items-center gap-1 transition-colors" href="{{ route('fasilitas.index') }}">
<span class="material-symbols-outlined text-[16px]">edit</span> Ubah Fasilitas
            </a>
</div>
<div class="p-space-lg flex flex-col md:flex-row gap-space-lg">
<div class="relative w-full md:w-5/12 h-52 md:h-auto rounded-lg overflow-hidden shrink-0 shadow-inner group">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" data-alt="Graha Polinema campus auditorium building exterior modern architecture with sleek glass facade in daytime with clear blue sky and manicured lawn garden" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCJBDld4YwmL2TNaTdZzH0YwU3qLe41HXjHGGNOH3Zv3RpzUoKGiYb6IWZQfxLWb_O-8Q8PqT3rsMAYqbKDjT3flhKLn9niQFACUsB068IIjD13ctW2Kn8RAeJC4QXm5dfbE6ogjGUXK3TVYnBxQXhMF4MG6-GrovqxbetFyk4Q7xhkJUSohTHh5FG6SPTcNBEt1my1LMdxA_9b9nt-BZP_IC8M_L9LkIqzly2rfwh00ccOcEmQcebC"/>
<div class="absolute top-2 left-2 px-2 py-1 rounded bg-inverse-surface/80 backdrop-blur-md text-inverse-on-surface font-label-sm text-[11px] flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-tertiary-fixed">location_on</span> Area Kampus Utama
              </div>
<div class="absolute bottom-2 left-2 right-2 px-2.5 py-1.5 rounded bg-inverse-surface/85 backdrop-blur-md text-inverse-on-surface flex items-center justify-between">
<span class="font-label-sm text-[11px]">Kapasitas Total</span>
<span class="font-bold text-label-sm text-tertiary-fixed">2.000 Kursi</span>
</div>
</div>
<div class="flex flex-col justify-between flex-1 gap-space-md">
<div>
<div class="flex items-center gap-2 mb-1">
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface font-label-sm text-[11px] uppercase tracking-wider">Auditorium Terpusat</span>
<span class="px-2 py-0.5 rounded bg-tertiary-fixed/30 text-on-tertiary-fixed font-label-sm text-[11px] font-semibold">Tingkat Institut</span>
</div>
<h3 class="font-headline-md text-headline-md text-on-surface font-bold">Graha Polinema</h3>
<p class="font-body-md text-body-md text-on-surface-variant mt-1">Lantai 1 &amp; 2 (Main Hall &amp; Mezzanine Seating) beserta fasilitas panggung kehormatan dan audio visual pro.</p>
</div>
<!-- Feature Grid Mini -->
<div class="grid grid-cols-2 sm:grid-cols-3 gap-space-xs pt-space-xs">
<div class="flex items-center gap-1.5 p-2 rounded-lg bg-surface-container-low">
<span class="material-symbols-outlined text-[18px] text-secondary">ac_unit</span>
<span class="font-label-sm text-label-sm text-on-surface">Central AC (18 PK)</span>
</div>
<div class="flex items-center gap-1.5 p-2 rounded-lg bg-surface-container-low">
<span class="material-symbols-outlined text-[18px] text-secondary">videocam</span>
<span class="font-label-sm text-label-sm text-on-surface">Videotron 12x4m</span>
</div>
<div class="flex items-center gap-1.5 p-2 rounded-lg bg-surface-container-low">
<span class="material-symbols-outlined text-[18px] text-secondary">speaker</span>
<span class="font-label-sm text-label-sm text-on-surface">Line Array 10kW</span>
</div>
<div class="flex items-center gap-1.5 p-2 rounded-lg bg-surface-container-low">
<span class="material-symbols-outlined text-[18px] text-secondary">chair</span>
<span class="font-label-sm text-label-sm text-on-surface">1.500 Kursi Lipat</span>
</div>
<div class="flex items-center gap-1.5 p-2 rounded-lg bg-surface-container-low">
<span class="material-symbols-outlined text-[18px] text-secondary">podium</span>
<span class="font-label-sm text-label-sm text-on-surface">Panggung Utama</span>
</div>
<div class="flex items-center gap-1.5 p-2 rounded-lg bg-surface-container-low">
<span class="material-symbols-outlined text-[18px] text-secondary">wifi</span>
<span class="font-label-sm text-label-sm text-on-surface">Dedicated Fiber 1Gbps</span>
</div>
</div>
</div>
</div>
</div>
<!-- Section: Rincian Kegiatan & Pelaksanaan -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm flex flex-col">
<div class="px-space-lg py-space-md bg-surface-container-low/60 flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[22px]">event_note</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">2. Detail Agenda &amp; Waktu Pelaksanaan</h2>
</div>
<a class="text-secondary hover:text-secondary-container font-label-md text-label-md flex items-center gap-1 transition-colors" href="{{ route('fasilitas.show') }}">
<span class="material-symbols-outlined text-[16px]">edit</span> Ubah Jadwal
            </a>
</div>
<div class="p-space-lg flex flex-col gap-space-md">
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
<div class="p-space-md rounded-lg bg-surface-container-low flex flex-col gap-1">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Nama Agenda / Kegiatan</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold">Seminar Nasional &amp; Expo TI 2025</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Akronim Resmi: SEMNAS TI 2025</span>
</div>
<div class="p-space-md rounded-lg bg-surface-container-low flex flex-col gap-1">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Tanggal &amp; Alokasi Jam</span>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold text-secondary">Selasa, 28 Oktober 2025</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">07.00 - 17.00 WIB (Durasi 10 Jam Penuh)</span>
</div>
</div>
<div class="p-space-md rounded-lg bg-surface-container-low flex flex-col gap-2">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Deskripsi Singkat Acara</span>
<p class="font-body-md text-body-md text-on-surface leading-relaxed">
                Seminar teknologi berskala nasional yang mengundang para praktisi Artificial Intelligence dari industri teknologi terkemuka, dirangkai dengan pameran karya inovasi skripsi mahasiswa Teknologi Informasi. Total estimasi target audiens adalah 1.500 partisipan luring.
              </p>
</div>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-space-sm pt-space-xs">
<div class="px-space-md py-2.5 rounded-lg bg-surface-container flex items-center justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">Estimasi Partisipan</span>
<span class="font-label-md text-label-md font-bold text-on-surface">1.500 Orang</span>
</div>
<div class="px-space-md py-2.5 rounded-lg bg-surface-container flex items-center justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">Tipe Kegiatan</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Akademik / Ormawa</span>
</div>
<div class="px-space-md py-2.5 rounded-lg bg-surface-container flex items-center justify-between">
<span class="font-label-sm text-label-sm text-on-surface-variant">Sumber Dana</span>
<span class="font-label-md text-label-md font-bold text-on-surface">DIPA Jurusan + Sponsor</span>
</div>
</div>
</div>
</div>
<!-- Section: Dokumen Terlampir & Upload Area -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm flex flex-col">
<div class="px-space-lg py-space-md bg-surface-container-low/60 flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[22px]">attach_file</span>
<h2 class="font-headline-sm text-headline-sm text-on-surface">3. Berkas &amp; Dokumen Persyaratan (3 File Terunggah)</h2>
</div>
<span class="px-2.5 py-0.5 rounded-full bg-tertiary-fixed text-on-tertiary-fixed font-label-sm text-[11px] font-bold">Lengkap</span>
</div>
<div class="p-space-lg flex flex-col gap-space-md">
<!-- File Item 1 -->
<div class="flex items-center justify-between p-space-md rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors">
<div class="flex items-center gap-space-md min-w-0">
<div class="w-10 h-10 rounded-lg bg-error-container text-error flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">picture_as_pdf</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md text-on-surface truncate font-semibold">Proposal_SEMNAS_TI_2025_Final.pdf</span>
<div class="flex items-center gap-2 text-on-surface-variant font-body-sm text-[12px]">
<span>1.8 MB</span>
<span>•</span>
<span class="text-on-tertiary-container font-semibold flex items-center gap-0.5">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Tervalidasi Sistem
                    </span>
</div>
</div>
</div>
<div class="flex items-center gap-space-xs shrink-0">
<button class="h-8 px-2.5 rounded bg-surface-container-lowest text-on-surface hover:bg-surface-dim font-label-sm text-label-sm flex items-center gap-1 transition-colors" type="button">
<span class="material-symbols-outlined text-[16px]">visibility</span> Pratinjau
                </button>
<button class="w-8 h-8 rounded bg-surface-container-lowest text-error hover:bg-error-container/40 flex items-center justify-center transition-colors" title="Hapus Dokumen" type="button">
<span class="material-symbols-outlined text-[18px]">delete</span>
</button>
</div>
</div>
<!-- File Item 2 -->
<div class="flex items-center justify-between p-space-md rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors">
<div class="flex items-center gap-space-md min-w-0">
<div class="w-10 h-10 rounded-lg bg-error-container text-error flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">picture_as_pdf</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md text-on-surface truncate font-semibold">Surat_Pengantar_Ketua_Jurusan_TI.pdf</span>
<div class="flex items-center gap-2 text-on-surface-variant font-body-sm text-[12px]">
<span>640 KB</span>
<span>•</span>
<span class="text-on-tertiary-container font-semibold flex items-center gap-0.5">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Tanda Tangan Digital OK
                    </span>
</div>
</div>
</div>
<div class="flex items-center gap-space-xs shrink-0">
<button class="h-8 px-2.5 rounded bg-surface-container-lowest text-on-surface hover:bg-surface-dim font-label-sm text-label-sm flex items-center gap-1 transition-colors" type="button">
<span class="material-symbols-outlined text-[16px]">visibility</span> Pratinjau
                </button>
<button class="w-8 h-8 rounded bg-surface-container-lowest text-error hover:bg-error-container/40 flex items-center justify-center transition-colors" title="Hapus Dokumen" type="button">
<span class="material-symbols-outlined text-[18px]">delete</span>
</button>
</div>
</div>
<!-- File Item 3 -->
<div class="flex items-center justify-between p-space-md rounded-lg bg-surface-container-low hover:bg-surface-container transition-colors">
<div class="flex items-center gap-space-md min-w-0">
<div class="w-10 h-10 rounded-lg bg-error-container text-error flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[24px]">picture_as_pdf</span>
</div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md text-on-surface truncate font-semibold">Rundown_Acara_dan_Layout_Graha.pdf</span>
<div class="flex items-center gap-2 text-on-surface-variant font-body-sm text-[12px]">
<span>920 KB</span>
<span>•</span>
<span class="text-on-tertiary-container font-semibold flex items-center gap-0.5">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Denah Stage Terverifikasi
                    </span>
</div>
</div>
</div>
<div class="flex items-center gap-space-xs shrink-0">
<button class="h-8 px-2.5 rounded bg-surface-container-lowest text-on-surface hover:bg-surface-dim font-label-sm text-label-sm flex items-center gap-1 transition-colors" type="button">
<span class="material-symbols-outlined text-[16px]">visibility</span> Pratinjau
                </button>
<button class="w-8 h-8 rounded bg-surface-container-lowest text-error hover:bg-error-container/40 flex items-center justify-center transition-colors" title="Hapus Dokumen" type="button">
<span class="material-symbols-outlined text-[18px]">delete</span>
</button>
</div>
</div>
<!-- Dropzone Tambahan Dokumen -->
<div class="p-space-md rounded-lg bg-surface-container-low/40 flex flex-col items-center justify-center text-center gap-2 hover:bg-surface-container-low transition-all cursor-pointer">
<div class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[22px]">cloud_upload</span>
</div>
<div>
<span class="font-label-md text-label-md text-on-surface font-semibold">Tarik berkas tambahan ke sini, atau klik untuk memilih file</span>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Format pendukung: PDF, DOCX, PNG (Maks 10 MB per berkas)</p>
</div>
</div>
</div>
</div>
<!-- Section: Pernyataan & Tombol Aksi Final -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
<label class="flex items-start gap-space-sm p-space-md rounded-lg bg-surface-container-low cursor-pointer select-none">
<input checked="" class="mt-1 w-4 h-4 rounded text-secondary focus:ring-0" id="terms-checkbox" type="checkbox"/>
<span class="font-body-md text-body-md text-on-surface">
              Saya menyatakan seluruh data dan lampiran proposal adalah <strong>benar</strong> serta sanggup mematuhi tata tertib pemakaian fasilitas Graha Polinema, menjaga kebersihan, ketertiban, dan keselamatan aset kampus selama kegiatan berlangsung.
            </span>
</label>
<div class="flex flex-col sm:flex-row items-center justify-between gap-space-md pt-space-xs">
<button class="w-full sm:w-auto px-space-lg h-11 rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md text-label-md flex items-center justify-center gap-2 transition-colors" type="button">
<span class="material-symbols-outlined text-[18px]">arrow_back</span>
              Kembali Ubah Dokumen
            </button>
<a class="w-full sm:w-auto px- space-xl h-11 px-8 rounded-lg bg-primary-container hover:bg-primary text-on-primary font-label-md text-label-md shadow-md flex items-center justify-center gap-2 transition-all" href="{{ route('peminjaman.track') }}" id="submit-btn">
<span class="material-symbols-outlined text-[18px]">send</span>
              Ajukan Peminjaman Sekarang (Kirim Berkas)
            </a>
</div>
</div>
</div>
<!-- Right Column: Approver Chain, PIC Profile & Policy Card (4 Cols) -->
<div class="lg:col-span-4 flex flex-col gap-space-lg">
<!-- PIC & Dosen Pembimbing Identity Card -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
<div class="flex items-center justify-between pb-space-xs border-b border-surface-container-high/60">
<h3 class="font-headline-sm text-headline-sm text-on-surface">Penanggung Jawab (PIC)</h3>
<span class="material-symbols-outlined text-secondary text-[20px]">badge</span>
</div>
<div class="flex items-center gap-space-sm p-space-sm rounded-lg bg-surface-container-low">
<div class="w-12 h-12 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center font-bold text-headline-sm shrink-0">
              RP
            </div>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md text-on-surface font-bold truncate">Rizky Pratama</span>
<span class="font-body-sm text-body-sm text-on-surface-variant truncate">NIM: 2241720099</span>
<span class="font-label-sm text-[11px] text-secondary font-semibold">Ketua Umum HMTI Polinema</span>
</div>
</div>
<div class="flex flex-col gap-1 pt-space-xs">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">Dosen Pembina Ormawa</span>
<div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
<span class="font-label-md text-label-md text-on-surface font-semibold">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</span>
<span class="font-body-sm text-[12px] text-on-surface-variant">NIP: 198010102005011001</span>
<div class="mt-2 flex items-center gap-1 text-on-tertiary-container font-label-sm text-[11px]">
<span class="material-symbols-outlined text-[14px]">thumb_up</span> Telah Menyetujui Secara Internal
              </div>
</div>
</div>
<div class="flex flex-col gap-2 pt-space-xs border-t border-surface-container-high/40 text-on-surface-variant font-body-sm text-[12px]">
<div class="flex items-center justify-between">
<span>Organisasi Mahasiswa:</span>
<span class="font-semibold text-on-surface">HMTI Polinema</span>
</div>
<div class="flex items-center justify-between">
<span>Jurusan / Prodi:</span>
<span class="font-semibold text-on-surface">Teknologi Informasi</span>
</div>
<div class="flex items-center justify-between">
<span>Kontak Aktif:</span>
<span class="font-semibold text-on-surface">0812-3456-7890</span>
</div>
</div>
</div>
<!-- Workflow / Rute Persetujuan Sarpras -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
<div class="flex items-center justify-between pb-space-xs border-b border-surface-container-high/60">
<h3 class="font-headline-sm text-headline-sm text-on-surface">Alur Verifikasi Berkas</h3>
<span class="material-symbols-outlined text-on-surface-variant text-[20px]">account_tree</span>
</div>
<div class="flex flex-col gap-3 relative before:absolute before:left-3.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-surface-container-highest">
<!-- Step Approval 1 -->
<div class="flex items-start gap-space-sm relative">
<div class="w-7 h-7 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 z-10">
<span class="material-symbols-outlined text-[16px]">check</span>
</div>
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface font-semibold">1. Validasi Ormawa &amp; Pembimbing</span>
<span class="font-body-sm text-[12px] text-on-surface-variant">Selesai diverifikasi sebelum submit</span>
</div>
</div>
<!-- Step Approval 2 -->
<div class="flex items-start gap-space-sm relative">
<div class="w-7 h-7 rounded-full bg-surface-container-highest text-on-surface flex items-center justify-center shrink-0 z-10 font-bold text-label-sm">
                2
              </div>
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface font-semibold">2. Verifikasi BEM &amp; Kemahasiswaan</span>
<span class="font-body-sm text-[12px] text-on-surface-variant">Antrean 1x24 jam kerja</span>
</div>
</div>
<!-- Step Approval 3 -->
<div class="flex items-start gap-space-sm relative">
<div class="w-7 h-7 rounded-full bg-surface-container-highest text-on-surface flex items-center justify-center shrink-0 z-10 font-bold text-label-sm">
                3
              </div>
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface font-semibold">3. Persetujuan Unit Sarpras / BMN</span>
<span class="font-body-sm text-[12px] text-on-surface-variant">Penjadwalan kunci fisik &amp; teknisi</span>
</div>
</div>
<!-- Step Approval 4 -->
<div class="flex items-start gap-space-sm relative">
<div class="w-7 h-7 rounded-full bg-surface-container-highest text-on-surface flex items-center justify-center shrink-0 z-10 font-bold text-label-sm">
                4
              </div>
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-surface font-semibold">4. Penerbitan Surat Izin Resmi (SIP)</span>
<span class="font-body-sm text-[12px] text-on-surface-variant">Barcode akses resmi digenerate</span>
</div>
</div>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low text-on-surface-variant font-body-sm text-[12px] flex items-start gap-2">
<span class="material-symbols-outlined text-[18px] text-secondary shrink-0">info</span>
<span>Estimasi durasi alur persetujuan lengkap rata-rata memakan waktu 2 hingga 3 hari kerja.</span>
</div>
</div>
<!-- Call Center / Quick Help Widget -->
<div class="bg-surface-container-lowest rounded-xl p-space-md shadow-sm flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-lg bg-secondary/10 text-secondary flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]">contact_support</span>
</div>
<div class="flex flex-col min-w-0 flex-1">
<span class="font-label-md text-label-md text-on-surface font-bold">Butuh Bantuan Segera?</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Admin Sarpras Gedung AA Lt. 1</span>
</div>
<a class="px-2.5 py-1 rounded bg-surface-container hover:bg-surface-container-high text-on-surface font-label-sm text-label-sm transition-colors" href="#">
            Hubungi
          </a>
</div>
</div>
</div>
</div>
</div>
<script>
  (function() {
    const checkbox = document.getElementById('terms-checkbox');
    const submitBtn = document.getElementById('submit-btn');

    if (checkbox && submitBtn) {
      checkbox.addEventListener('change', function() {
        if (!this.checked) {
          submitBtn.classList.add('opacity-50', 'pointer-events-none');
        } else {
          submitBtn.classList.remove('opacity-50', 'pointer-events-none');
        }
      });

      submitBtn.addEventListener('click', function() {
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span> Mengirimkan Berkas...';
        submitBtn.classList.add('pointer-events-none');

        setTimeout(function() {
          alert('Pengajuan Peminjaman Graha Polinema berhasil dikirim! Silakan pantau status pada tab "Pengajuan Saya".');
          submitBtn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check</span> Berhasil Terkirim';
          submitBtn.classList.remove('bg-primary-container', 'hover:bg-primary');
          submitBtn.classList.add('bg-tertiary-container', 'text-on-tertiary');
        }, 1200);
      });
    }
  })();
</script></main></div>
@endsection
