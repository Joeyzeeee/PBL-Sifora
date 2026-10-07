@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<aside class="fixed left-0 top-0 h-screen w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-md flex items-center gap-space-sm bg-surface-container-low/40"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight leading-tight">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Mahasiswa</span></div></div><div class="px-space-md py-space-sm sf-hide"><span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider px-space-xs">Menu Utama</span></div><nav class="flex flex-col gap-space-xs px-space-sm" data-active-classes="bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]"><a aria-current="page" class="flex items-center gap-space-sm px-space-md py-2.5 transition-all bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]" data-path="dashboard" href="{{ route('mahasiswa.dashboard') }}"><span class="material-symbols-outlined text-[20px]">grid_view</span><span class="">Dashboard</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="fasilitas" href="{{ route('fasilitas.index') }}"><span class="material-symbols-outlined text-[20px]">apartment</span><span class="">Fasilitas</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="jadwal" href="{{ route('fasilitas.show') }}"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span class="">Jadwal</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="pengajuan" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">edit_calendar</span><span class="">Pengajuan Saya</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="riwayat" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">history_edu</span><span class="">Riwayat</span></a></nav></div><div class="p-space-sm flex flex-col gap-space-sm"><a class="flex items-center gap-space-sm px-space-md py-2 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" data-path="bantuan-sop" data-route-label="bantuan &amp; sop sarpras" href="{{ route('home') }}"><span class="material-symbols-outlined text-[18px]">help_center</span><span class="">Bantuan</span></a><div class="sf-org" title="Status Ormawa: Terverifikasi - Teknologi Informasi"><span class="material-symbols-outlined text-[18px] text-secondary">verified</span><span class="font-label-md text-label-md text-on-surface truncate">HMTI Polinema</span></div></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:bg-surface-container-lowest shadow-[inset_0_0_0_1px_rgba(118,119,125,0.2)] transition-all" placeholder="Cari fasilitas atau pengajuan" type="text"/></div></div><div class="flex items-center gap-space-md ml-space-lg"><a class="inline-flex items-center gap-space-xs h-9 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-[0_1px_4px_rgba(0,81,213,0.25)]" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span class="">Ajukan Pinjam</span></a><div class="relative flex items-center"><button class="w-9 h-9 flex items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" type="button"><span class="material-symbols-outlined text-[22px]">notifications</span></button><span class="absolute top-1 right-1 w-4 h-4 bg-error text-on-error rounded-full flex items-center justify-center text-[10px] font-bold leading-none pointer-events-none">3</span></div><div class="h-6 w-px bg-surface-container-highest"></div><div class="flex items-center gap-space-sm pl-space-xs cursor-pointer group"><img alt="Profile" class="w-8 h-8 rounded-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCu2DXO7t5dFar_-jd8DgPvJaIlmtwOEdkMz-iYCxk9yfUDCus8ou64odJpXhAaj4XH2sGNSnhkUzVgt1hQy1irbvdOpkMgLt3aM4jlDaOfOiIHgtuRdXLJk5zWD4g7ABvvvDI6G0yDjTHhxf1C34T4DTTFqbjSOTa2hh5Zn2cCiGeOvdfxU6bNTrWbFhFIN1lv-H5e1VB85GKk6d-WZ-SIL5rsJpZ6Zu2MXw_3foK7PHLpuJXBLYha"/><div class="flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface leading-tight group-hover:text-secondary transition-colors">Rizky Pratama</span></div><span class="material-symbols-outlined text-on-surface-variant text-[18px] group-hover:text-on-surface transition-colors">expand_more</span></div></div></header><main class="w-full pt-16 bg-surface flex-1"><div class="flex flex-col w-full">
<div class="max-w-[1440px] w-full mx-auto px-space-md lg:px-space-xl py-space-lg flex flex-col gap-space-xl"><div class="flex flex-col gap-8 pb-12">
<!-- Header Banner Section: Clean, restrained & institutional -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-6 pb-6 border-b border-surface-container-high/60">
<div class="flex flex-col gap-2 max-w-2xl">
<div class="inline-flex items-center gap-2 text-[12px] font-medium text-on-surface-variant">
<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-surface-container font-mono text-[11px] text-secondary font-semibold">
          TA 2025/2026
        </span>
<span class="">•</span>
<span class="">Himpunan Mahasiswa Teknologi Informasi (HMTI)</span>
</div>
<h1 class="text-[26px] font-bold text-on-surface tracking-tight leading-tight">
        Dashboard Peminjaman Fasilitas
      </h1>
<p class="text-body-md text-on-surface-variant leading-relaxed">
        Pantau status permohonan reservasi ruang, dokumen izin, dan ketersediaan sarana prasarana Polinema secara terintegrasi.
      </p>
</div>
<div class="flex items-center gap-2.5 flex-shrink-0">
<a class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-lg border border-outline-variant/50 bg-surface-container-lowest text-on-surface font-label-md text-label-md hover:bg-surface-container-low transition-colors shadow-sm" href="{{ route('home') }}">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant">menu_book</span>
<span class="">Panduan SOP</span>
</a>
<a class="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-sm" href="{{ route('peminjaman.create') }}">
<span class="material-symbols-outlined text-[18px]">add</span>
<span class="">Buat Pengajuan</span>
</a>
</div>
</div>
<!-- Refined Metrics Row: High-end, balanced numbers, subtle 1px borders -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
<!-- Metric 1 -->
<div class="p-5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-4">
<div class="flex items-center justify-between">
<span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Pengajuan Aktif</span>
<span class="w-8 h-8 rounded-md bg-secondary-fixed/50 flex items-center justify-center text-secondary">
<span class="material-symbols-outlined text-[18px]">pending_actions</span>
</span>
</div>
<div class="flex items-baseline justify-between">
<div class="text-[28px] font-bold tracking-tight text-on-surface leading-none">02</div>
<span class="inline-flex items-center gap-1 text-[11px] font-medium text-secondary bg-surface-container px-2 py-0.5 rounded">
<span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> Berjalan
        </span>
</div>
</div>
<!-- Metric 2 -->
<div class="p-5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-4">
<div class="flex items-center justify-between">
<span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Menunggu Review</span>
<span class="w-8 h-8 rounded-md bg-surface-container-high flex items-center justify-center text-on-surface-variant">
<span class="material-symbols-outlined text-[18px]">hourglass_top</span>
</span>
</div>
<div class="flex items-baseline justify-between">
<div class="text-[28px] font-bold tracking-tight text-on-surface leading-none">01</div>
<span class="text-[11px] text-on-surface-variant">Est. 1–2 hari kerja</span>
</div>
</div>
<!-- Metric 3 -->
<div class="p-5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-4">
<div class="flex items-center justify-between">
<span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Disetujui / SK</span>
<span class="w-8 h-8 rounded-md bg-tertiary-fixed/40 flex items-center justify-center text-on-tertiary-container">
<span class="material-symbols-outlined text-[18px]">verified</span>
</span>
</div>
<div class="flex items-baseline justify-between">
<div class="text-[28px] font-bold tracking-tight text-on-surface leading-none">08</div>
<span class="text-[11px] text-on-surface-variant">Total semester ini</span>
</div>
</div>
<!-- Metric 4 -->
<div class="p-5 rounded-lg bg-surface-container-lowest border border-outline-variant/40 shadow-sm flex flex-col justify-between gap-4">
<div class="flex items-center justify-between">
<span class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant font-mono">Perlu Revisi</span>
<span class="w-8 h-8 rounded-md bg-error-container/60 flex items-center justify-center text-error">
<span class="material-symbols-outlined text-[18px]">edit_note</span>
</span>
</div>
<div class="flex items-baseline justify-between">
<div class="text-[28px] font-bold tracking-tight text-error leading-none">01</div>
<span class="inline-flex items-center gap-1 text-[11px] font-medium text-error bg-error-container/50 px-2 py-0.5 rounded">
          Lampiran TTD
        </span>
</div>
</div>
</div>
<!-- Two-Column Primary Layout (7 / 5) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
<!-- Left Column: Streamlined Stepper & Clean Applications Table (7 cols) -->
<div class="lg:col-span-7 flex flex-col gap-6">
<!-- Precise Timeline Stepper Card -->
<div class="bg-surface-container-lowest rounded-lg border border-outline-variant/40 shadow-sm p-5 flex flex-col gap-4">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-surface-container-low">
<div class="flex items-center gap-2">
<span class="w-2 h-2 rounded-full bg-secondary"></span>
<span class="text-[14px] font-semibold text-on-surface">Progres Pengajuan Aktif</span>
<span class="font-mono text-[12px] text-secondary font-semibold bg-surface-container px-2 py-0.5 rounded">#POL-2025-089</span>
</div>
<span class="text-[11px] font-medium text-on-surface-variant bg-surface-container-low px-2 py-0.5 rounded">
            Tahap 3 dari 5 • Sedang Ditinjau
          </span>
</div>
<!-- Stepper Visual -->
<div class="grid grid-cols-5 gap-2 pt-2">
<!-- Step 1 -->
<div class="flex flex-col gap-1.5">
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="flex flex-col">
<span class="text-[11px] font-semibold text-on-surface">Terkirim</span>
<span class="text-[10px] text-on-surface-variant">18 Okt • Admin</span>
</div>
</div>
<!-- Step 2 -->
<div class="flex flex-col gap-1.5">
<div class="h-1.5 rounded-full bg-secondary"></div>
<div class="flex flex-col">
<span class="text-[11px] font-semibold text-on-surface">BEM Kampus</span>
<span class="text-[10px] text-on-surface-variant">19 Okt • Lolos</span>
</div>
</div>
<!-- Step 3 (Active) -->
<div class="flex flex-col gap-1.5">
<div class="h-1.5 rounded-full bg-secondary animate-pulse"></div>
<div class="flex flex-col">
<span class="text-[11px] font-bold text-secondary">Dosen Pembina</span>
<span class="text-[10px] text-on-surface font-medium truncate" title="Dr. Eng. Rosa, M.T.">Dr. Eng. Rosa</span>
</div>
</div>
<!-- Step 4 -->
<div class="flex flex-col gap-1.5 opacity-40">
<div class="h-1.5 rounded-full bg-surface-container-highest"></div>
<div class="flex flex-col">
<span class="text-[11px] font-medium text-on-surface-variant">Wadir III</span>
<span class="text-[10px] text-on-surface-variant">Kemahasiswaan</span>
</div>
</div>
<!-- Step 5 -->
<div class="flex flex-col gap-1.5 opacity-40">
<div class="h-1.5 rounded-full bg-surface-container-highest"></div>
<div class="flex flex-col">
<span class="text-[11px] font-medium text-on-surface-variant">SK &amp; QR</span>
<span class="text-[10px] text-on-surface-variant">Sarpras Pusat</span>
</div>
</div>
</div>
<div class="mt-1 flex items-center justify-between text-[11px] bg-surface-container-low px-3 py-2 rounded text-on-surface-variant">
<span class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[15px] text-secondary">schedule</span>
            Dokumen berada di meja verifikasi Pembina Himpunan sejak 20 Okt, 09.15 WIB
          </span>
<a class="text-secondary font-medium hover:underline inline-flex items-center gap-0.5" href="{{ route('peminjaman.track') }}">
            Lacak Detail <span class="material-symbols-outlined text-[13px]">chevron_right</span>
</a>
</div>
</div>
<!-- Institutional Table Card: Clean lines, spacious padding -->
<div class="bg-surface-container-lowest rounded-lg border border-outline-variant/40 shadow-sm overflow-hidden flex flex-col">
<div class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-surface-container-low">
<div>
<h2 class="text-[15px] font-bold text-on-surface">Daftar Pengajuan Terkini</h2>
<p class="text-[12px] text-on-surface-variant">Riwayat permohonan sarana prasarana HMTI tahun 2025</p>
</div>
<div class="inline-flex p-0.5 bg-surface-container-low rounded text-[11px] font-medium">
<button class="px-2.5 py-1 rounded bg-surface-container-lowest text-on-surface font-semibold shadow-sm" type="button">Semua</button>
<button class="px-2.5 py-1 text-on-surface-variant hover:text-on-surface transition-colors" type="button">Dalam Proses</button>
<button class="px-2.5 py-1 text-on-surface-variant hover:text-on-surface transition-colors" type="button">Selesai</button>
</div>
</div>
<div class="overflow-x-auto w-full">
<table class="w-full text-left text-body-sm border-collapse">
<thead>
<tr class="border-b border-outline-variant/30 text-[11px] uppercase tracking-wider text-on-surface-variant font-mono bg-surface-container-low/40">
<th class="py-2.5 px-4 font-semibold">No. Berkas</th>
<th class="py-2.5 px-4 font-semibold">Fasilitas &amp; Agenda</th>
<th class="py-2.5 px-4 font-semibold">Jadwal</th>
<th class="py-2.5 px-4 font-semibold">Status</th>
<th class="py-2.5 px-4 font-semibold text-right">Aksi</th>
</tr>
</thead>
<tbody class="divide-y divide-outline-variant/20">
<!-- Row 1 -->
<tr class="hover:bg-surface-container-low/40 transition-colors">
<td class="py-3.5 px-4 align-top">
<div class="flex items-center gap-1 font-mono text-[12px] font-bold text-on-surface">
<span class="">#POL-089</span>
</div>
<span class="text-[10px] text-on-surface-variant block mt-0.5">18 Okt 2025</span>
</td>
<td class="py-3.5 px-4 align-top">
<div class="font-medium text-on-surface text-[13px]">Graha Polinema - Main Hall</div>
<div class="text-[11px] text-on-surface-variant line-clamp-1 mt-0.5">Seminar Nasional &amp; Expo TI 2025</div>
<div class="flex items-center gap-2 mt-1 text-[10px] text-on-surface-variant">
<span class="inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[12px]">group</span> 1.500 Peserta</span>
<span class="">•</span>
<span class="inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[12px]">volume_up</span> Full Audio</span>
</div>
</td>
<td class="py-3.5 px-4 align-top whitespace-nowrap">
<div class="text-[12px] font-medium text-on-surface">28 Okt 2025</div>
<div class="text-[10px] text-on-surface-variant">07.30 - 16.30 WIB</div>
<span class="inline-block mt-0.5 text-[10px] font-medium text-secondary">H-5 Pelaksanaan</span>
</td>
<td class="py-3.5 px-4 align-top whitespace-nowrap">
<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-surface-container text-on-surface">
<span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> Review Pembina
                  </span>
</td>
<td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
<a class="h-7 px-2.5 rounded border border-outline-variant/40 text-[11px] font-medium text-on-surface hover:bg-surface-container transition-colors" href="{{ route('peminjaman.track') }}">
                    Detail
                  </a>
</td>
</tr>
<!-- Row 2 -->
<tr class="hover:bg-surface-container-low/40 transition-colors">
<td class="py-3.5 px-4 align-top">
<div class="flex items-center gap-1 font-mono text-[12px] font-bold text-on-surface">
<span class="">#POL-074</span>
</div>
<span class="text-[10px] text-on-surface-variant block mt-0.5">10 Okt 2025</span>
</td>
<td class="py-3.5 px-4 align-top">
<div class="font-medium text-on-surface text-[13px]">GOR Futsal &amp; Basket</div>
<div class="text-[11px] text-on-surface-variant line-clamp-1 mt-0.5">Turnamen Dies Natalis Futsal Cup</div>
<div class="flex items-center gap-2 mt-1 text-[10px] text-on-surface-variant">
<span class="inline-flex items-center gap-0.5"><span class="material-symbols-outlined text-[12px]">stadium</span> Lapangan Indoor A</span>
</div>
</td>
<td class="py-3.5 px-4 align-top whitespace-nowrap">
<div class="text-[12px] font-medium text-on-surface">05 Nov 2025</div>
<div class="text-[10px] text-on-surface-variant">08.00 - 18.00 WIB</div>
<span class="inline-block mt-0.5 text-[10px] text-on-surface-variant">H-13 Pelaksanaan</span>
</td>
<td class="py-3.5 px-4 align-top whitespace-nowrap">
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-tertiary-fixed/30 text-on-tertiary-container">
<span class="material-symbols-outlined text-[12px]">check_circle</span> SK Terbit
                  </span>
</td>
<td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
<a class="h-7 px-2.5 rounded bg-secondary text-on-secondary text-[11px] font-medium hover:bg-secondary-container transition-colors inline-flex items-center gap-1" href="{{ route('surat-izin.show') }}">
<span class="material-symbols-outlined text-[13px]">qr_code</span>
<span class="">Izin QR</span>
</a>
</td>
</tr>
<!-- Row 3 -->
<tr class="hover:bg-surface-container-low/40 transition-colors">
<td class="py-3.5 px-4 align-top">
<div class="flex items-center gap-1 font-mono text-[12px] font-bold text-on-surface">
<span class="">#POL-061</span>
</div>
<span class="text-[10px] text-on-surface-variant block mt-0.5">02 Okt 2025</span>
</td>
<td class="py-3.5 px-4 align-top">
<div class="font-medium text-on-surface text-[13px]">Auditorium Gedung AH Lt. 2</div>
<div class="text-[11px] text-on-surface-variant line-clamp-1 mt-0.5">Workshop UI/UX Design &amp; Career Talk</div>
<div class="mt-1 text-[10px] text-error font-medium inline-flex items-center gap-1">
<span class="material-symbols-outlined text-[12px]">error_outline</span> TTD Pembina Buram
                  </div>
</td>
<td class="py-3.5 px-4 align-top whitespace-nowrap">
<div class="text-[12px] font-medium text-on-surface">12 Nov 2025</div>
<div class="text-[10px] text-on-surface-variant">09.00 - 15.00 WIB</div>
<span class="inline-block mt-0.5 text-[10px] text-on-surface-variant">H-20 Pelaksanaan</span>
</td>
<td class="py-3.5 px-4 align-top whitespace-nowrap">
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-medium bg-error-container text-error">
<span class="w-1.5 h-1.5 rounded-full bg-error"></span> Butuh Revisi
                  </span>
</td>
<td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
<a class="h-7 px-2.5 rounded bg-surface-container text-on-surface text-[11px] font-medium hover:bg-surface-container-high transition-colors" href="{{ route('peminjaman.create') }}">
                    Perbaiki
                  </a>
</td>
</tr>
</tbody>
</table>
</div>
<div class="px-4 py-2.5 bg-surface-container-low/30 border-t border-outline-variant/30 flex items-center justify-between text-[11px] text-on-surface-variant">
<span class="">Menampilkan 3 dari 11 pengajuan</span>
<a class="text-secondary font-medium hover:underline inline-flex items-center gap-0.5" href="{{ route('peminjaman.track') }}">
            Lihat Semua Arsip <span class="material-symbols-outlined text-[13px]">arrow_forward</span>
</a>
</div>
</div>
</div>
<!-- Right Column: Upcoming Booking Feature & Sarpras Dispatch Notice (5 cols) -->
<div class="lg:col-span-5 flex flex-col gap-6">
<!-- Featured Upcoming Reservation Card -->
<div class="bg-surface-container-lowest rounded-lg border border-outline-variant/40 shadow-sm overflow-hidden flex flex-col">
<div class="relative h-44 w-full overflow-hidden border-b border-outline-variant/30">
<img class="w-full h-full object-cover" data-alt="Modern architectural glass facade of Graha Polinema hall building during daylight with students walking on paved campus grounds under blue sky and surrounding tropical trees in Malang campus style" src="https://lh3.googleusercontent.com/aida-public/AB6AXuDFPwHlA4aJhce9Hor3nm0kVvCDfkbouW9qxFCKh6uWRoQslGruGIIEy5q_X1spALaW_ST5RSjyX_4koOGHxgMnhRKV3YR0rngaa_oEBfy1dnccd5rLCoZSH8Lj7OBBmkQ58XZvt9CYj5mUJhQO61Q0b6IuIdllX8eCRRd2XpdULRbjgcsk497NixzKfCStWLKOEb4c5n2AL1iOxnhKWDQkRCtNpnVYnTc9j82QjhcFNotDbktO4YWy"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/20 to-transparent"></div>
<div class="absolute top-2.5 left-2.5">
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-surface-container-lowest/90 backdrop-blur-md text-on-surface text-[10px] font-bold shadow-sm">
<span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> H-5 Pelaksanaan
            </span>
</div>
<div class="absolute bottom-2.5 left-3.5 right-3.5 flex items-end justify-between text-on-primary">
<div>
<span class="text-[10px] uppercase font-mono text-surface-container-highest tracking-wider block">Agenda Mendatang</span>
<span class="text-[16px] font-bold text-on-primary leading-snug">Graha Polinema (Lt. 1 &amp; 2)</span>
</div>
<span class="text-[10px] font-mono bg-surface-container-lowest/20 backdrop-blur-md px-1.5 py-0.5 rounded text-on-primary">
              2.000 org
            </span>
</div>
</div>
<div class="p-4 flex flex-col gap-3">
<div>
<h3 class="text-[14px] font-bold text-on-surface leading-tight">Seminar Nasional &amp; Expo TI 2025</h3>
<p class="text-[11px] text-on-surface-variant mt-0.5">Departemen Pengembangan Teknologi HMTI Polinema</p>
</div>
<div class="grid grid-cols-2 gap-2 text-[11px] bg-surface-container-low p-2.5 rounded">
<div>
<span class="text-[10px] text-on-surface-variant uppercase font-medium block">Waktu</span>
<span class="font-medium text-on-surface">Selasa, 28 Okt 2025</span>
<span class="text-on-surface-variant block text-[10px]">07.30 - 16.30 WIB</span>
</div>
<div>
<span class="text-[10px] text-on-surface-variant uppercase font-medium block">Lokasi</span>
<span class="font-medium text-on-surface">Kampus Utama</span>
<span class="text-on-surface-variant block text-[10px] truncate">Jl. Soekarno Hatta No. 9</span>
</div>
</div>
<div class="flex items-center justify-between py-1 border-t border-b border-surface-container-high/50 text-[11px]">
<span class="text-on-surface-variant">PIC: <strong class="text-on-surface font-semibold">Rizky Pratama</strong></span>
<span class="font-mono text-on-surface font-medium">0812-3456-7890</span>
</div>
<div class="flex items-center gap-2 pt-1">
<a class="flex-1 h-8 rounded bg-secondary text-on-secondary text-[11px] font-semibold hover:bg-secondary-container transition-colors inline-flex items-center justify-center gap-1 shadow-sm" href="{{ route('surat-izin.show') }}">
<span class="material-symbols-outlined text-[15px]">qr_code_2</span>
<span class="">Tampilkan QR</span>
</a>
<a class="h-8 px-3 rounded border border-outline-variant/40 text-on-surface text-[11px] font-medium hover:bg-surface-container transition-colors inline-flex items-center justify-center gap-1" href="{{ route('surat-izin.show') }}">
<span class="material-symbols-outlined text-[15px]">description</span>
<span class="">Draft Surat</span>
</a>
</div>
</div>
</div>
<!-- Official Notices & Announcements -->
<div class="bg-surface-container-lowest rounded-lg border border-outline-variant/40 shadow-sm p-4 flex flex-col gap-3">
<div class="flex items-center justify-between pb-2 border-b border-surface-container-low">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-secondary text-[17px]">campaign</span>
<span class="text-[13px] font-bold text-on-surface">Informasi Sarpras</span>
</div>
<span class="text-[10px] text-on-surface-variant font-mono">UPT Sarpras</span>
</div>
<div class="flex flex-col gap-2.5">
<div class="p-2.5 rounded bg-surface-container-low flex flex-col gap-1">
<div class="flex items-center justify-between text-[11px]">
<span class="font-semibold text-on-surface">Pemeliharaan Sound Graha</span>
<span class="text-[10px] text-secondary font-mono font-medium">24 Okt</span>
</div>
<p class="text-[11px] text-on-surface-variant leading-snug">
              Kalibrasi tata suara tuntas sebelum tanggal 28 Okt. Agenda HMTI dipastikan aman beroperasi.
            </p>
</div>
<div class="p-2.5 rounded bg-surface-container-low flex flex-col gap-1">
<div class="flex items-center justify-between text-[11px]">
<span class="font-semibold text-on-surface">SOP Pengambilan Kunci Fisik</span>
<span class="text-[10px] text-on-surface-variant font-mono">H-1 Acara</span>
</div>
<p class="text-[11px] text-on-surface-variant leading-snug">
              Kunci ruangan dan mic wireless dapat diambil di Kantor Pengelola Gedung Pusat Lt. 1 dengan QR Izin.
            </p>
</div>
</div>
<div class="pt-1 flex items-center justify-between text-[11px] text-on-surface-variant">
<span class="inline-flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">support_agent</span> Hotline: (0341) 404424
          </span>
<a class="text-secondary font-medium hover:underline" href="{{ route('fasilitas.show') }}">Cek Kalender Gedung →</a>
</div>
</div>
</div>
</div>
</div></div>
</div></main></div>

@endsection
