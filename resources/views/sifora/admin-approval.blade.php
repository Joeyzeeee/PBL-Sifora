@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased min-h-screen selection:bg-secondary-fixed selection:text-on-secondary-fixed")

@section('content')
<aside class="fixed left-0 top-0 h-full w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-lg flex items-center gap-space-sm bg-surface-container-low"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col min-w-0"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight uppercase leading-none font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant truncate">Approval</span></div></div><div class="px-space-lg pt-space-md pb-space-xs sf-hide"><p class="font-label-sm text-label-sm uppercase tracking-wider text-outline font-semibold">HIERARKI &amp; ALUR PERSETUJUAN</p></div><nav class="px-space-sm space-y-1 mt-space-xs" data-active-classes="bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg"><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="dashboard" data-route-label="dashboard sarpras" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">dashboard</span><span class="font-label-lg text-label-lg">Dashboard</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="disposisi" data-route-label="disposisi sarpras" href="{{ route('admin.disposisi') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">move_up</span><span class="font-label-lg text-label-lg">Disposisi</span></div></a><a aria-current="page" class="flex items-center justify-between px-space-md py-space-sm transition-all group bg-secondary text-on-secondary shadow-sm font-semibold rounded-lg" data-path="approval-dosen-pembina" data-route-label="approval dosen pembina" href="{{ route('admin.approval') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">how_to_reg</span><span class="font-label-lg text-label-lg">Dosen Pembina</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="approval-wakil-direktur" data-route-label="approval wakil direktur" href="{{ route('admin.approval') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">verified_user</span><span class="font-label-lg text-label-lg">Wakil Direktur</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="persetujuan-dokumen" data-route-label="persetujuan dokumen" href="{{ route('admin.approval') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">task_alt</span><span class="font-label-lg text-label-lg">Dokumen</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="surat-izin-verifikasi" data-route-label="surat izin &amp; verifikasi" href="{{ route('surat-izin.show') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">workspace_premium</span><span class="font-label-lg text-label-lg">Surat Izin</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="fasilitas" href="{{ route('admin.fasilitas') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="font-label-lg text-label-lg">Fasilitas</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="jadwal" href="{{ route('admin.dashboard') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="font-label-lg text-label-lg">Jadwal</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="maintenance" href="{{ route('admin.maintenance') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">build</span><span class="font-label-lg text-label-lg">Maintenance</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="pengajuan" href="{{ route('admin.pengajuan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">description</span><span class="font-label-lg text-label-lg">Pengajuan</span></div></a><a class="flex items-center justify-between px-space-md py-space-sm rounded-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-all group" data-path="laporan" href="{{ route('admin.laporan') }}"><div class="flex items-center gap-space-sm"><span class="material-symbols-outlined text-[20px]">bar_chart</span><span class="font-label-lg text-label-lg">Laporan</span></div></a></nav></div><div class="sf-side-foot"><a class="sf-link" data-path="bantuan-sistem" data-route-label="bantuan sistem bau" href="{{ route('home') }}"><span class="material-symbols-outlined text-[20px]">help_center</span><span>Bantuan</span></a><a class="sf-link sf-link-danger" data-route-label="keluar / ganti role" href="{{ route('login') }}"><span class="material-symbols-outlined text-[20px]">logout</span><span>Keluar</span></a></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg gap-space-md"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full flex items-center"><span class="material-symbols-outlined absolute left-3 text-outline text-[20px] pointer-events-none">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:ring-2 focus:ring-secondary/30 transition-all" placeholder="Cari pemohon, surat, SK" type="search"/></div></div><div class="flex items-center gap-space-md flex-shrink-0"><div class="hidden xl:flex items-center gap-1.5 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant"><span class="w-2 h-2 rounded-full bg-secondary"></span><span>2025/2026 Ganjil</span></div><a class="inline-flex items-center gap-space-xs px-space-md h-10 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg shadow-sm hover:bg-secondary-container transition-colors" data-route-label="tinjau berkas masuk" href="{{ route('admin.approval') }}"><span class="material-symbols-outlined text-[18px]">assignment_turned_in</span><span>Tinjau Berkas</span></a><div class="relative flex items-center"><button aria-label="Notifikasi" class="w-10 h-10 flex items-center justify-center rounded-lg bg-surface-container-low text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors relative" type="button"><span class="material-symbols-outlined text-[20px]">notifications</span><span class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-error text-on-error font-label-sm text-[10px] leading-none flex items-center justify-center font-bold">5</span></button></div><div class="h-8 w-px bg-surface-container-high hidden sm:block"></div><div class="flex items-center gap-space-sm pl-space-xs"><img alt="Profile" class="w-8 h-8 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCi03lhtFRLLtGl5k-nFeSkoTA_YvBqw3rCjzYqIqJnJ5y6PdBSW6OmTwuoXnWfwYhXTwc-h-7n3abi9sn6AW4tp2xchoDyKWml70lXs0exdNHgrjZIDhCnQwJMvk8ZQyOWeZXqY6XTtyyVGc_-DnSp1OfDQj4DJjBbkC92Se1Gn9Jj4nzWocQUvLLDdONtiG-yYHRDo_c_Pq58VkrYLlfWM2_l6r47ql8601p0ibGjpFUbOOyyo5-I"/><div class="hidden md:flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface font-semibold leading-tight">Prof. Dr. Eng. Supriyadi, M.T.</span></div></div></div></header><main class="flex-1 w-full pt-16 px-space-lg py-space-lg bg-background"><div class="flex flex-col w-full">
<!-- BREADCRUMBS & CONTEXT SWITCHER -->
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-space-md mb-space-md">
<div class="flex flex-col gap-space-xs">
<nav class="flex items-center gap-space-xs font-label-sm text-label-sm text-outline">
<a class="hover:text-secondary transition-colors" href="{{ route('admin.dashboard') }}">Beranda</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<a class="hover:text-secondary transition-colors" href="{{ route('admin.approval') }}">Otorisasi Berkas</a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-on-surface font-semibold">Telaah Permohonan #REQ-PLNM-1082</span>
</nav>
<div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">Telaah &amp; Otorisasi Pengajuan Peminjaman</h1>
<span class="inline-flex items-center gap-1 px-space-sm py-0.5 rounded-full bg-surface-container-high text-secondary font-label-sm text-label-sm">
<span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
          Tahap 3: Review Dosen Pembina Ormawa
        </span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant max-w-3xl">
        Verifikasi kelayakan berkas proposal kegiatan mahasiswa, jadwal ketersediaan sarana, dan pengesahan Tanda Tangan Elektronik internal.
      </p>
</div>
<!-- Perspective Toggle Controls -->
<div class="flex items-center self-start lg:self-center bg-surface-container-low p-1 rounded-xl shadow-sm">
<button class="flex items-center gap-1.5 px-space-md py-space-sm rounded-lg bg-surface-container-lowest text-on-surface font-label-md text-label-md shadow-sm transition-all" id="toggle-pembina" onclick="switchRole('pembina')">
<span class="material-symbols-outlined text-[16px] text-secondary">school</span>
<span>Dosen Pembina</span>
</button>
<button class="flex items-center gap-1.5 px-space-md py-space-sm rounded-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all" id="toggle-wadir" onclick="switchRole('wadir')">
<span class="material-symbols-outlined text-[16px]">verified_user</span>
<span>Wadir III Kemahasiswaan</span>
</button>
</div>
</div>
<!-- MAIN 2-COLUMN GRID (65% / 35%) -->
<div class="grid grid-cols-1 xl:grid-cols-12 gap-space-lg items-start">
<!-- LEFT COLUMN: Executive Summary, Document Previewer, Technical Notes (Approx 65%) -->
<div class="xl:col-span-8 flex flex-col gap-space-lg min-w-0">
<!-- 1. Executive Summary Banner & Details Card -->
<section class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<!-- Urgency Alert Strip -->
<div class="bg-primary text-on-primary px-space-lg py-space-sm flex items-center justify-between gap-space-md flex-wrap">
<div class="flex items-center gap-space-sm">
<span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-secondary text-on-secondary">
<span class="material-symbols-outlined text-[16px]">bolt</span>
</span>
<span class="font-label-md text-label-md tracking-wide uppercase font-bold text-inverse-on-surface">
              Prioritas Utama — Seminar Nasional Berskala Kampus (H-7 Pelaksanaan)
            </span>
</div>
<div class="flex items-center gap-space-xs font-label-sm text-label-sm text-inverse-primary">
<span class="material-symbols-outlined text-[16px]">event_repeat</span>
<span>Diajukan: 18 Okt 2025 • 14:22 WIB</span>
</div>
</div>
<!-- Grid Info -->
<div class="p-space-lg grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-md bg-surface-container-lowest">
<!-- Pemohon -->
<div class="flex flex-col gap-1 p-space-sm rounded-lg bg-surface-container-low">
<div class="flex items-center gap-1.5 text-outline">
<span class="material-symbols-outlined text-[16px]">groups</span>
<span class="font-label-sm text-label-sm uppercase">Organisasi Pemohon</span>
</div>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold leading-snug">HMTI Polinema</span>
<div class="flex items-center gap-1 font-body-sm text-body-sm text-on-surface-variant">
<span class="material-symbols-outlined text-[14px]">person</span>
<span>PIC: Rizky Pratama</span>
</div>
<a class="font-label-sm text-label-sm text-secondary hover:underline flex items-center gap-1" href="tel:081234567890">
<span class="material-symbols-outlined text-[12px]">call</span> 0812-3456-7890
            </a>
</div>
<!-- Fasilitas & Lokasi -->
<div class="flex flex-col gap-1 p-space-sm rounded-lg bg-surface-container-low">
<div class="flex items-center gap-1.5 text-outline">
<span class="material-symbols-outlined text-[16px]">apartment</span>
<span class="font-label-sm text-label-sm uppercase">Lokasi Sarpras</span>
</div>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold leading-snug">Graha Polinema</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Grand Hall Lt. 1 &amp; Mezzanine Lt. 2</span>
<span class="font-label-sm text-label-sm text-outline flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">crop_free</span> Area Kapasitas Penuh
            </span>
</div>
<!-- Jadwal & Durasi -->
<div class="flex flex-col gap-1 p-space-sm rounded-lg bg-surface-container-low">
<div class="flex items-center gap-1.5 text-outline">
<span class="material-symbols-outlined text-[16px]">calendar_today</span>
<span class="font-label-sm text-label-sm uppercase">Waktu Penggunaan</span>
</div>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold leading-snug">Selasa, 28 Okt 2025</span>
<span class="font-body-sm text-body-sm text-secondary font-semibold">07.00 - 17.00 WIB (10 Jam)</span>
<span class="font-label-sm text-label-sm text-outline">Termasuk gladi resik 1 jam</span>
</div>
<!-- Estimasi Partisipan -->
<div class="flex flex-col gap-1 p-space-sm rounded-lg bg-surface-container-low">
<div class="flex items-center gap-1.5 text-outline">
<span class="material-symbols-outlined text-[16px]">badge</span>
<span class="font-label-sm text-label-sm uppercase">Estimasi Partisipan</span>
</div>
<div class="flex items-baseline gap-1.5">
<span class="font-headline-md text-headline-md text-on-surface font-bold">1.500</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Mahasiswa &amp; Undangan</span>
</div>
<span class="font-label-sm text-label-sm text-outline">Batas Kapasitas Gedung: 2.200 Orang</span>
</div>
<!-- Kategori & Tipe Kegiatan -->
<div class="flex flex-col gap-1 p-space-sm rounded-lg bg-surface-container-low md:col-span-1 lg:col-span-2">
<div class="flex items-center gap-1.5 text-outline">
<span class="material-symbols-outlined text-[16px]">category</span>
<span class="font-label-sm text-label-sm uppercase">Klasifikasi Kegiatan Ormawa</span>
</div>
<span class="font-headline-sm text-headline-sm text-on-surface font-bold leading-snug">Seminar Nasional &amp; Expo Teknologi Informasi 2025</span>
<div class="flex flex-wrap gap-space-xs mt-1">
<span class="px-space-xs py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Akademik &amp; Riset</span>
<span class="px-space-xs py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Tingkat Nasional</span>
<span class="px-space-xs py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Sponsorship DUDI</span>
</div>
</div>
</div>
</section>
<!-- 2. LIVE DOCUMENT VIEWER & TABBED IN-PAGE PREVIEW -->
<section class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<!-- Tab Bar Header -->
<div class="flex items-center justify-between bg-surface-container-low px-space-md pt-space-xs overflow-x-auto gap-space-xs select-none">
<div class="flex items-center gap-1">
<button class="flex items-center gap-1.5 px-space-md py-2.5 rounded-t-lg bg-surface-container-lowest text-secondary font-label-md text-label-md font-bold shadow-sm transition-all" id="doc-tab-0" onclick="setDocTab(0)">
<span class="material-symbols-outlined text-[18px]">description</span>
<span>Proposal Kegiatan (.pdf)</span>
<span class="w-2 h-2 rounded-full bg-secondary ml-1"></span>
</button>
<button class="flex items-center gap-1.5 px-space-md py-2.5 rounded-t-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all" id="doc-tab-1" onclick="setDocTab(1)">
<span class="material-symbols-outlined text-[18px]">forward_to_inbox</span>
<span>Surat Pengantar Kajur (.pdf)</span>
</button>
<button class="flex items-center gap-1.5 px-space-md py-2.5 rounded-t-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all" id="doc-tab-2" onclick="setDocTab(2)">
<span class="material-symbols-outlined text-[18px]">view_timeline</span>
<span>Rundown &amp; Layout (.pdf)</span>
</button>
<button class="flex items-center gap-1.5 px-space-md py-2.5 rounded-t-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all" id="doc-tab-3" onclick="setDocTab(3)">
<span class="material-symbols-outlined text-[18px]">approval</span>
<span>SK Pengurus Ormawa (.pdf)</span>
</button>
</div>
<!-- Document Quick Status Badge -->
<div class="hidden md:flex items-center gap-1 px-space-sm py-1 rounded bg-surface-container text-on-tertiary-container font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px]">verified</span>
<span>Bebas Bentrok Sistem BAU</span>
</div>
</div>
<!-- Document Action Toolbar -->
<div class="flex items-center justify-between px-space-md py-space-xs bg-surface-container-lowest text-on-surface-variant shadow-sm text-[13px]">
<div class="flex items-center gap-space-sm">
<span class="font-label-sm text-label-sm text-outline">Halaman 1 / 14</span>
<div class="flex items-center bg-surface-container-low rounded-lg p-0.5">
<button class="w-7 h-7 flex items-center justify-center rounded hover:bg-surface-container text-outline hover:text-on-surface" title="Perkecil">
<span class="material-symbols-outlined text-[16px]">zoom_out</span>
</button>
<span class="font-label-sm text-label-sm px-1.5 text-on-surface">100%</span>
<button class="w-7 h-7 flex items-center justify-center rounded hover:bg-surface-container text-outline hover:text-on-surface" title="Perbesar">
<span class="material-symbols-outlined text-[16px]">zoom_in</span>
</button>
</div>
<button class="hidden sm:inline-flex items-center gap-1 px-2 py-1 rounded hover:bg-surface-container text-outline hover:text-on-surface font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">fit_screen</span> Sesuaikan Lebar
            </button>
</div>
<div class="flex items-center gap-space-xs">
<button class="inline-flex items-center gap-1 px-space-sm py-1 rounded bg-surface-container-low hover:bg-surface-container text-on-surface font-label-sm text-label-sm transition-colors">
<span class="material-symbols-outlined text-[16px]">file_download</span>
<span>Unduh Berkas</span>
</button>
<button class="inline-flex items-center gap-1 px-space-sm py-1 rounded bg-surface-container-low hover:bg-surface-container text-on-surface font-label-sm text-label-sm transition-colors">
<span class="material-symbols-outlined text-[16px]">open_in_full</span>
<span>Fullscreen</span>
</button>
</div>
</div>
<!-- Embedded Document Canvas Mockup -->
<div class="p-space-lg bg-surface-container flex justify-center overflow-x-auto min-h-[580px]">
<!-- Sheet Page 1 (Simulated High-Fidelity PDF rendering) -->
<div class="w-full max-w-2xl bg-surface-container-lowest shadow-md p-space-xl flex flex-col justify-between text-on-surface relative">
<!-- Document Formal Header -->
<div>
<div class="flex items-center justify-between pb-space-md bg-surface-container-lowest">
<div class="flex items-center gap-space-sm">
<img alt="Politeknik Negeri Malang Logo" class="w-12 h-12 object-contain" src="{{ asset('assets/sifora/logo.png') }}"/>
<div class="flex flex-col">
<span class="font-headline-sm text-[15px] font-extrabold uppercase tracking-tight text-on-surface">Kementerian Pendidikan Tinggi, Sains, dan Teknologi</span>
<span class="font-headline-md text-headline-md font-bold tracking-tight text-secondary">POLITEKNIK NEGERI MALANG</span>
<span class="font-label-sm text-label-sm text-outline">Jalan Soekarno Hatta No. 9 Jatimulyo, Lowokwaru, Malang 65141</span>
</div>
</div>
<div class="text-right">
<span class="px-2 py-0.5 rounded bg-surface-container text-outline font-label-sm text-[10px] uppercase font-bold tracking-widest block">LAMPIRAN RESMI</span>
<span class="font-label-sm text-[11px] text-on-surface-variant">Dokumen Id: 1082/PLNM/HMTI/2025</span>
</div>
</div>
<!-- Proposal Title -->
<div class="text-center my-space-lg">
<p class="font-label-sm text-label-sm uppercase tracking-widest text-outline font-semibold">PROPOSAL PERMOHONAN SARPRAS KAMPUS</p>
<h2 class="font-headline-lg text-[22px] font-extrabold text-on-surface mt-1 leading-snug">SEMINAR NASIONAL &amp; EXPO IT INNOVATION 2025</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant italic mt-1">“Akselerasi Talenta AI &amp; Keamanan Siber Menuju Kedaulatan Digital Indonesia 2045”</p>
</div>
<!-- Formal Rundown Table inside Doc -->
<div class="space-y-space-md">
<div>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface uppercase mb-space-xs flex items-center gap-1.5">
<span class="w-1.5 h-3 bg-secondary rounded-sm"></span>
                    1. Susunan Sesi Utama (28 Oktober 2025)
                  </h3>
<div class="rounded-lg bg-surface-container-low overflow-hidden">
<table class="w-full text-left font-body-sm text-[13px]">
<thead class="bg-surface-container text-on-surface-variant font-label-sm text-label-sm">
<tr>
<th class="p-2">Waktu</th>
<th class="p-2">Agenda Kegiatan</th>
<th class="p-2">Penanggung Jawab / Pemateri</th>
<th class="p-2">Kebutuhan Fasilitas</th>
</tr>
</thead>
<tbody class="divide-none text-on-surface">
<tr class="bg-surface-container-lowest">
<td class="p-2 font-mono text-outline font-semibold">07:00 - 08:30</td>
<td class="p-2 font-semibold">Registrasi &amp; Open Gate Expo</td>
<td class="p-2">Sie Kesekretariatan HMTI</td>
<td class="p-2 text-outline-variant">Meja Foyer &amp; Gate Scanner</td>
</tr>
<tr class="bg-surface-container-low">
<td class="p-2 font-mono text-outline font-semibold">08:30 - 09:30</td>
<td class="p-2 font-semibold">Opening Ceremony &amp; Sambutan Direktur</td>
<td class="p-2">Pimpinan Polinema &amp; Tamu VVIP</td>
<td class="p-2 text-outline-variant">Panggung Utama, Audio 10kW</td>
</tr>
<tr class="bg-surface-container-lowest">
<td class="p-2 font-mono text-outline font-semibold">09:30 - 12:00</td>
<td class="p-2 font-semibold">Keynote Session: Future AI Architecture</td>
<td class="p-2">Dr. Ir. Rahmat Hidayat (BSSN)</td>
<td class="p-2 text-outline-variant">Videotron P2.5 &amp; Mic Wireless</td>
</tr>
<tr class="bg-surface-container-low">
<td class="p-2 font-mono text-outline font-semibold">13:00 - 16:30</td>
<td class="p-2 font-semibold">Paralel IT Expo &amp; Startup Pitching</td>
<td class="p-2">18 Booth Finalis Mahasiswa</td>
<td class="p-2 text-outline-variant">Grand Hall Lt. 1 Booth Power</td>
</tr>
</tbody>
</table>
</div>
</div>
<!-- Requisition & Compliance Details inside Doc -->
<div>
<h3 class="font-label-lg text-label-lg font-bold text-on-surface uppercase mb-space-xs flex items-center gap-1.5">
<span class="w-1.5 h-3 bg-secondary rounded-sm"></span>
                    2. Rincian Peminjaman Perangkat &amp; Sarpras Graha Polinema
                  </h3>
<div class="grid grid-cols-3 gap-space-sm">
<div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
<span class="font-label-sm text-label-sm text-outline font-semibold">Sistem Tata Suara</span>
<span class="font-body-md text-body-md font-bold text-on-surface">Audio Line Array 10.000W</span>
<span class="font-label-sm text-[11px] text-on-tertiary-container mt-1">Status: Tersedia di BAU</span>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
<span class="font-label-sm text-label-sm text-outline font-semibold">Tata Udara &amp; Kelistrikan</span>
<span class="font-body-md text-body-md font-bold text-on-surface">AC Sentral + Daya 80 kVA</span>
<span class="font-label-sm text-[11px] text-on-tertiary-container mt-1">Status: Siap Alokasi</span>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-low flex flex-col">
<span class="font-label-sm text-label-sm text-outline font-semibold">Visual Multimedia</span>
<span class="font-body-md text-body-md font-bold text-on-surface">Videotron Panggung Utama</span>
<span class="font-label-sm text-[11px] text-on-tertiary-container mt-1">Status: Teknisi Terjadwal</span>
</div>
</div>
</div>
</div>
</div>
<!-- Doc Signoff Footer Mock -->
<div class="pt-space-md mt-space-md bg-surface-container-low p-space-sm rounded-lg flex items-center justify-between text-outline font-label-sm text-label-sm">
<span>Pengesahan Proposal: Ketua Panitia &amp; Ketua Umum HMTI Polinema</span>
<span class="flex items-center gap-1 text-secondary font-semibold">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Terverifikasi BEM
              </span>
</div>
</div>
</div>
</section>
<!-- 3. Catatan Teknis & Sarana BAU Terkait -->
<section class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-sm">
<div class="flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<div class="w-8 h-8 rounded-lg bg-surface-container-high flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[20px]">engineering</span>
</div>
<div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-bold">Catatan Teknis &amp; Rekomendasi Sarpras BAU</h3>
<p class="font-label-sm text-label-sm text-outline">Pemeriksaan infrastruktur oleh Sub-Bagian Rumah Tangga &amp; Sarpras Kampus</p>
</div>
</div>
<span class="px-space-sm py-1 rounded bg-surface-container text-on-tertiary-container font-label-sm text-label-sm font-semibold">
            Status: Clear (Tanpa Hambatan)
          </span>
</div>
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col sm:flex-row gap-space-md items-start">
<div class="p-space-xs rounded bg-surface-container text-secondary flex-shrink-0">
<span class="material-symbols-outlined text-[24px]">power</span>
</div>
<div class="flex flex-col gap-1 text-on-surface">
<div class="flex items-center gap-2">
<span class="font-label-md text-label-md font-bold">Alokasi Beban Daya Listrik: 80 kVA</span>
<span class="text-outline font-label-sm text-[11px]">• Catatan Petugas: Joko Purwanto (Subag Sarpras)</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
              Daya listrik 80 kVA telah dialokasikan cadangan genset otomatis 120 kVA jika terjadi pemadaman mendadak. Tidak ada bentrok dengan pemeliharaan gedung rutin, dan jadwal sanitasi kebersihan disiapkan pasca-acara pukul 17.30 WIB.
            </p>
</div>
</div>
</section>
</div>
<!-- RIGHT COLUMN: Sticky Approval Hierarchy, SLA & Decision Panel (Approx 35%) -->
<div class="xl:col-span-4 flex flex-col gap-space-lg xl:sticky xl:top-20">
<!-- 1. SLA Countdown Card -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container-high flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[22px]">timer</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase text-outline">Target Waktu Respon SLA</span>
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Sisa 18 Jam 42 Menit</span>
</div>
</div>
<div class="px-space-sm py-1 rounded-full bg-surface-container-high text-secondary font-label-sm text-label-sm font-bold">
          Prioritas H-7
        </div>
</div>
<!-- 2. Approval Hierarchy Timeline (Rekam Jejak Otorisasi) -->
<section class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Alur Hierarki Persetujuan</h2>
<span class="font-label-sm text-label-sm text-outline">3 dari 5 Tahap</span>
</div>
<!-- Timeline Steps -->
<div class="relative flex flex-col gap-space-md pl-6 before:content-[''] before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-surface-container-high">
<!-- Step 1: Completed -->
<div class="relative flex flex-col">
<span class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-secondary text-on-secondary flex items-center justify-center text-[12px] font-bold">
<span class="material-symbols-outlined text-[14px]">check</span>
</span>
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">1. Pengajuan Masuk</span>
<span class="font-label-sm text-[11px] text-outline">18 Okt 2025</span>
</div>
<p class="font-body-sm text-[12px] text-on-surface-variant">Diajukan oleh Sekretaris HMTI Polinema</p>
</div>
<!-- Step 2: Completed -->
<div class="relative flex flex-col">
<span class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-secondary text-on-secondary flex items-center justify-center text-[12px] font-bold">
<span class="material-symbols-outlined text-[14px]">check</span>
</span>
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">2. Verifikasi BEM &amp; Sarpras</span>
<span class="font-label-sm text-[11px] text-outline">19 Okt 2025</span>
</div>
<p class="font-body-sm text-[12px] text-on-surface-variant">Lolos Validasi Kelengkapan Dokumen &amp; Jadwal</p>
</div>
<!-- Step 3: Current Active (Dosen Pembina) -->
<div class="relative flex flex-col p-space-sm rounded-lg bg-surface-container-low shadow-sm">
<span class="absolute -left-[30px] top-3 w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center text-[12px] font-bold shadow-sm">
<span class="material-symbols-outlined text-[14px] animate-spin">refresh</span>
</span>
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-secondary">3. Dosen Pembina HMTI</span>
<span class="px-1.5 py-0.5 rounded bg-surface-container text-secondary font-label-sm text-[10px] font-bold">Sedang Ditinjau</span>
</div>
<div class="flex items-center gap-space-xs mt-1">
<img alt="Dosen Pembina" class="w-6 h-6 rounded-full object-cover" src="https://lh3.googleusercontent.com/aida/AEtjO1W8TRztKGcMRTfmKLQGPlAsxwWXWgRzQN5iueFQiQnw3gvOI8PRpZBGfF0frdM18P42jGK3Vi_1H6C7J2w9eOR7pydeWZK_pXx_SVQh27sP6w1x4QtI4PnfsRI9LY--CD-7OX-8cxRhTfb4l9m5tFmTcUYXQBajjm0d4HygE-Bi7_NXjlyGpiGMTsCiNLncLDMlFX_eu1dAZkNeozVQ_aTk0TKDLN_xoC2R5vB6nyuuR_NNKXg8uI8IWIo"/>
<span class="font-label-sm text-label-sm font-semibold text-on-surface">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</span>
</div>
<span class="font-label-sm text-[11px] text-outline mt-0.5">NIP: 198010102005011002</span>
</div>
<!-- Step 4: Next in line -->
<div class="relative flex flex-col opacity-60">
<span class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-surface-container text-outline flex items-center justify-center text-[12px] font-bold">
              4
            </span>
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">4. Disposisi BAU Sarpras</span>
<span class="font-label-sm text-[11px] text-outline">Antrean Berikutnya</span>
</div>
<p class="font-body-sm text-[12px] text-on-surface-variant">Ir. Bambang Sugiarto, M.T. (Kabag Umum)</p>
</div>
<!-- Step 5: Final Authorization -->
<div class="relative flex flex-col opacity-60">
<span class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-surface-container text-outline flex items-center justify-center text-[12px] font-bold">
              5
            </span>
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md font-bold text-on-surface">5. Pengesahan Wadir III</span>
<span class="font-label-sm text-[11px] text-outline">Persetujuan Akhir</span>
</div>
<p class="font-body-sm text-[12px] text-on-surface-variant">Dr. Eng. Anggit Murdani, S.T., M.Eng.</p>
</div>
</div>
</section>
<!-- 3. ACTION BOX & INTERACTIVE DECISION SIMULATOR -->
<section class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<h2 class="font-headline-sm text-headline-sm font-bold text-on-surface">Formulir Keputusan Otorisasi</h2>
<span class="material-symbols-outlined text-[20px] text-outline">draw</span>
</div>
<!-- Role Inspector Identity Indicator -->
<div class="flex items-center gap-space-sm p-space-sm rounded-lg bg-surface-container-low" id="active-signer-card">
<img alt="Pejabat Pemeriksa" class="w-10 h-10 rounded-full object-cover shadow-sm" src="https://lh3.googleusercontent.com/aida/AEtjO1W8TRztKGcMRTfmKLQGPlAsxwWXWgRzQN5iueFQiQnw3gvOI8PRpZBGfF0frdM18P42jGK3Vi_1H6C7J2w9eOR7pydeWZK_pXx_SVQh27sP6w1x4QtI4PnfsRI9LY--CD-7OX-8cxRhTfb4l9m5tFmTcUYXQBajjm0d4HygE-Bi7_NXjlyGpiGMTsCiNLncLDMlFX_eu1dAZkNeozVQ_aTk0TKDLN_xoC2R5vB6nyuuR_NNKXg8uI8IWIo"/>
<div class="flex flex-col min-w-0">
<span class="font-label-md text-label-md font-bold text-on-surface truncate" id="signer-name">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</span>
<span class="font-label-sm text-label-sm text-outline truncate" id="signer-role">Dosen Pembina Himpunan Mahasiswa TI</span>
</div>
</div>
<!-- Official Internal Note Textarea -->
<div class="flex flex-col gap-1">
<label class="font-label-md text-label-md font-semibold text-on-surface" for="catatan-pejabat">
            Catatan Arahan &amp; Disposisi Pejabat
          </label>
<textarea class="w-full p-space-sm bg-surface-container-low rounded-lg font-body-sm text-body-sm text-on-surface placeholder:text-outline focus:outline-none focus:bg-surface-container transition-all resize-none" id="catatan-pejabat" placeholder="Tuliskan catatan pertimbangan teknis, arahan pembina, atau disposisi tindak lanjut..." rows="3"></textarea>
<span class="font-label-sm text-[11px] text-outline">Catatan ini akan tercatat dalam buku ekspedisi persetujuan digital Polinema.</span>
</div>
<!-- Compliance Checkbox -->
<label class="flex items-start gap-space-sm cursor-pointer select-none group">
<input class="mt-1 w-4 h-4 rounded text-secondary bg-surface-container-low focus:ring-0 cursor-pointer" id="compliance-check" onchange="toggleSignButton()" type="checkbox"/>
<span class="font-body-sm text-[13px] text-on-surface leading-snug group-hover:text-secondary transition-colors">
            Saya telah memeriksa kesesuaian anggaran, susunan kepanitiaan ormawa, dan kepatuhan terhadap kode etik kemahasiswaan Politeknik Negeri Malang.
          </span>
</label>
<!-- Preview of Internal Administrative E-Signature (Non-Certified TTE) -->
<div class="p-space-sm rounded-xl bg-surface-container-low flex flex-col gap-2">
<div class="flex items-center justify-between text-outline">
<span class="font-label-sm text-[11px] uppercase font-bold tracking-wider">Spesimen Tanda Tangan Elektronik</span>
<span class="flex items-center gap-1 font-label-sm text-[10px] text-secondary font-semibold">
<span class="material-symbols-outlined text-[12px]">fingerprint</span> TTE Sah SIFORA
            </span>
</div>
<div class="p-space-sm rounded-lg bg-surface-container-lowest flex items-center justify-between gap-space-sm">
<div class="flex flex-col">
<span class="font-headline-sm text-[13px] font-bold text-on-surface" id="tte-name">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</span>
<span class="font-mono text-[10px] text-outline">SHA256-POLINEMA-TTE-89301</span>
<span class="font-label-sm text-[10px] text-outline-variant mt-0.5">Tata Kelola Administrasi Internal Politeknik Negeri Malang</span>
</div>
<div class="w-12 h-12 rounded bg-surface-container flex items-center justify-center text-secondary flex-shrink-0">
<span class="material-symbols-outlined text-[28px]">qr_code_2</span>
</div>
</div>
</div>
<!-- Three Tier Distinct Action Buttons -->
<div class="flex flex-col gap-space-xs pt-space-xs">
<!-- Primary Approve Button -->
<button class="w-full py-2.5 px-space-md rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 opacity-50 cursor-not-allowed hover:bg-secondary-container transition-all shadow-sm" disabled="" id="btn-approve" onclick="openModal()">
<span class="material-symbols-outlined text-[18px]">verified</span>
<span>Setujui &amp; Bubuhkan TTE</span>
</button>
<div class="grid grid-cols-2 gap-space-xs">
<!-- Warning Revision Button -->
<button class="w-full py-2 px-space-sm rounded-lg bg-surface-container-low hover:bg-surface-container text-on-surface font-label-md text-label-md font-semibold flex items-center justify-center gap-1.5 transition-colors" onclick="promptRevision()">
<span class="material-symbols-outlined text-[16px] text-on-surface-variant">history_edu</span>
<span>Minta Revisi</span>
</button>
<!-- Danger Reject Button -->
<button class="w-full py-2 px-space-sm rounded-lg bg-surface-container-low hover:bg-error-container text-error hover:text-on-error-container font-label-md text-label-md font-semibold flex items-center justify-center gap-1.5 transition-colors" onclick="promptReject()">
<span class="material-symbols-outlined text-[16px]">cancel</span>
<span>Tolak Berkas</span>
</button>
</div>
</div>
<div class="flex items-center justify-center gap-1 text-outline font-label-sm text-[11px] text-center">
<span class="material-symbols-outlined text-[13px]">lock</span>
<span>Tindakan otorisasi dienkripsi dengan log audit terpusat BAU.</span>
</div>
</section>
</div>
</div>
<!-- MODAL PREVIEW SIMULATION OVERLAY: Konfirmasi Otorisasi & Bubuhkan TTE -->
<div class="fixed inset-0 z-50 flex items-center justify-center p-space-md bg-inverse-surface/40 backdrop-blur-sm hidden" id="approval-modal">
<div class="w-full max-w-lg bg-surface-container-lowest rounded-xl shadow-xl overflow-hidden flex flex-col animate-in fade-in zoom-in-95 duration-200">
<!-- Modal Header -->
<div class="p-space-lg bg-primary text-on-primary flex items-center justify-between">
<div class="flex items-center gap-space-sm">
<div class="w-8 h-8 rounded-lg bg-secondary text-on-secondary flex items-center justify-center">
<span class="material-symbols-outlined text-[18px]">gavel</span>
</div>
<div>
<h3 class="font-headline-sm text-headline-sm font-bold text-inverse-on-surface">Konfirmasi Pengesahan Dokumen</h3>
<p class="font-label-sm text-label-sm text-inverse-primary">SIFORA Internal Administrative TTE System</p>
</div>
</div>
<button class="w-8 h-8 rounded-lg text-inverse-primary hover:text-on-primary hover:bg-primary-container flex items-center justify-center transition-colors" onclick="closeModal()">
<span class="material-symbols-outlined text-[20px]">close</span>
</button>
</div>
<!-- Modal Body -->
<div class="p-space-lg flex flex-col gap-space-md text-on-surface">
<p class="font-body-md text-body-md text-on-surface-variant">
          Anda akan menandatangani secara digital berkas permohonan peminjaman fasilitas <strong class="text-on-surface">Graha Polinema</strong> untuk kegiatan <strong class="text-on-surface">Seminar Nasional &amp; Expo IT 2025</strong>.
        </p>
<!-- Signature Card Preview -->
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-space-sm">
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm font-bold text-outline">ATRIBUT PENANDATANGAN ELEKTRONIK</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-tertiary-container font-label-sm text-[11px] font-bold">SAH INTERNAL</span>
</div>
<div class="flex items-center gap-space-md">
<div class="w-14 h-14 rounded-lg bg-surface-container-lowest flex items-center justify-center text-secondary shadow-sm">
<span class="material-symbols-outlined text-[32px]">shield_person</span>
</div>
<div class="flex flex-col">
<span class="font-headline-sm text-headline-sm font-bold" id="modal-signer-name">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</span>
<span class="font-body-sm text-[12px] text-outline" id="modal-signer-nip">NIP: 198010102005011002</span>
<span class="font-mono text-[11px] text-secondary font-semibold mt-0.5">TOKEN: SHA256-TTE-PLNM-09419</span>
</div>
</div>
<div class="p-space-xs rounded bg-surface-container font-label-sm text-[11px] text-outline leading-tight">
            Pernyataan: Otorisasi ini memvalidasi kelayakan teknis ormawa dan mengalihkan status ke tahap Disposisi BAU Sarpras.
          </div>
</div>
<div class="flex items-center gap-2 p-space-sm rounded-lg bg-surface-container-high text-on-surface-variant text-[12px]">
<span class="material-symbols-outlined text-[18px] text-secondary">info</span>
<span>Setelah dikonfirmasi, salinan digital bertanda tangan akan otomatis dikirimkan ke email ormawa dan sistem BAU.</span>
</div>
</div>
<!-- Modal Footer -->
<div class="p-space-md bg-surface-container-low flex items-center justify-end gap-space-sm">
<button class="px-space-md py-2 rounded-lg bg-surface-container-lowest hover:bg-surface-container text-on-surface font-label-md text-label-md transition-colors" onclick="closeModal()">
          Batal
        </button>
<button class="px-space-lg py-2 rounded-lg bg-secondary hover:bg-secondary-container text-on-secondary font-label-md text-label-md font-bold flex items-center gap-1.5 shadow-sm transition-colors" onclick="executeApproval()">
<span class="material-symbols-outlined text-[18px]">done_all</span>
<span>Konfirmasi &amp; Terbitkan TTE</span>
</button>
</div>
</div>
</div>
<!-- Interactive JavaScript -->
<script>
    function toggleSignButton() {
      const checkbox = document.getElementById('compliance-check');
      const btn = document.getElementById('btn-approve');
      if (checkbox.checked) {
        btn.disabled = false;
        btn.classList.remove('opacity-50', 'cursor-not-allowed');
      } else {
        btn.disabled = true;
        btn.classList.add('opacity-50', 'cursor-not-allowed');
      }
    }

    function openModal() {
      const checkbox = document.getElementById('compliance-check');
      if (!checkbox.checked) return;
      document.getElementById('approval-modal').classList.remove('hidden');
    }

    function closeModal() {
      document.getElementById('approval-modal').classList.add('hidden');
    }

    function executeApproval() {
      closeModal();
      alert('Persetujuan berhasil disimpan! Dokumen #REQ-PLNM-1082 telah ditandatangani dan diteruskan ke Disposisi Sarpras BAU.');
      const btn = document.getElementById('btn-approve');
      btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">check_circle</span> Disetujui &amp; Disahkan';
      btn.classList.add('bg-primary');
      btn.disabled = true;
    }

    function promptRevision() {
      const reason = prompt('Masukkan catatan revisi yang wajib diperbaiki oleh mahasiswa HMTI:', 'Perbaiki rincian denah layout evakuasi dan sinkronkan gladi resik dengan jadwal kuliah umum gedung.');
      if (reason) {
        alert('Instruksi revisi telah dikirimkan ke PIC pemohon (Rizky Pratama). Status berkas: Menunggu Revisi Mahasiswa.');
      }
    }

    function promptReject() {
      const reason = prompt('Masukkan alasan penolakan permohonan peminjaman sarpras ini:');
      if (reason) {
        alert('Permohonan peminjaman #REQ-PLNM-1082 telah DITOLAK. Notifikasi resmi diteruskan ke ormawa dan pimpinan jurusan.');
      }
    }

    function switchRole(role) {
      const btnPembina = document.getElementById('toggle-pembina');
      const btnWadir = document.getElementById('toggle-wadir');
      const signerName = document.getElementById('signer-name');
      const signerRole = document.getElementById('signer-role');
      const tteName = document.getElementById('tte-name');
      const modalSignerName = document.getElementById('modal-signer-name');
      const modalSignerNip = document.getElementById('modal-signer-nip');

      if (role === 'wadir') {
        btnWadir.className = 'flex items-center gap-1.5 px-space-md py-space-sm rounded-lg bg-surface-container-lowest text-on-surface font-label-md text-label-md shadow-sm transition-all';
        btnPembina.className = 'flex items-center gap-1.5 px-space-md py-space-sm rounded-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all';
        
        signerName.textContent = 'Dr. Eng. Anggit Murdani, S.T., M.Eng.';
        signerRole.textContent = 'Wakil Direktur Bidang Kemahasiswaan & Kerjasama';
        tteName.textContent = 'Dr. Eng. Anggit Murdani, S.T., M.Eng.';
        modalSignerName.textContent = 'Dr. Eng. Anggit Murdani, S.T., M.Eng.';
        modalSignerNip.textContent = 'NIP: 197805182003121001';
      } else {
        btnPembina.className = 'flex items-center gap-1.5 px-space-md py-space-sm rounded-lg bg-surface-container-lowest text-on-surface font-label-md text-label-md shadow-sm transition-all';
        btnWadir.className = 'flex items-center gap-1.5 px-space-md py-space-sm rounded-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all';
        
        signerName.textContent = 'Dr. Eng. Rosa Andrie Asmara, S.T., M.T.';
        signerRole.textContent = 'Dosen Pembina Himpunan Mahasiswa TI';
        tteName.textContent = 'Dr. Eng. Rosa Andrie Asmara, S.T., M.T.';
        modalSignerName.textContent = 'Dr. Eng. Rosa Andrie Asmara, S.T., M.T.';
        modalSignerNip.textContent = 'NIP: 198010102005011002';
      }
    }

    function setDocTab(index) {
      for (let i = 0; i < 4; i++) {
        const tab = document.getElementById(`doc-tab-${i}`);
        if (!tab) continue;
        if (i === index) {
          tab.className = 'flex items-center gap-1.5 px-space-md py-2.5 rounded-t-lg bg-surface-container-lowest text-secondary font-label-md text-label-md font-bold shadow-sm transition-all';
        } else {
          tab.className = 'flex items-center gap-1.5 px-space-md py-2.5 rounded-t-lg text-outline hover:text-on-surface font-label-md text-label-md transition-all';
        }
      }
    }
  </script>
</div></main></div>
@endsection
