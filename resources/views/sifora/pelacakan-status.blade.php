@extends('layouts.sifora')

@section('title', "SIFORA Polinema")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<aside class="fixed left-0 top-0 h-screen w-64 bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-50 flex flex-col justify-between select-none"><div class="flex flex-col"><div class="h-16 px-space-md flex items-center gap-space-sm bg-surface-container-low/40"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-on-surface tracking-tight leading-tight">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Mahasiswa</span></div></div><div class="px-space-md py-space-sm sf-hide"><span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider px-space-xs">Menu Utama</span></div><nav class="flex flex-col gap-space-xs px-space-sm" data-active-classes="bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]"><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="dashboard" href="{{ route('mahasiswa.dashboard') }}"><span class="material-symbols-outlined text-[20px]">grid_view</span><span>Dashboard</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="fasilitas" href="{{ route('fasilitas.index') }}"><span class="material-symbols-outlined text-[20px]">apartment</span><span>Fasilitas</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="jadwal" href="{{ route('fasilitas.show') }}"><span class="material-symbols-outlined text-[20px]">calendar_month</span><span>Jadwal</span></a><a aria-current="page" class="flex items-center gap-space-sm px-space-md py-2.5 transition-all bg-secondary-container text-on-secondary-container font-label-lg rounded-xl shadow-[0_1px_4px_rgba(0,0,0,0.08)]" data-path="pengajuan" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">edit_calendar</span><span>Pengajuan Saya</span></a><a class="flex items-center gap-space-sm px-space-md py-2.5 rounded-xl font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-all" data-path="riwayat" href="{{ route('peminjaman.track') }}"><span class="material-symbols-outlined text-[20px]">history_edu</span><span>Riwayat</span></a></nav></div><div class="p-space-sm flex flex-col gap-space-sm"><a class="flex items-center gap-space-sm px-space-md py-2 rounded-lg font-label-md text-label-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface transition-colors" data-path="bantuan-sop" data-route-label="bantuan &amp; sop sarpras" href="{{ route('home') }}"><span class="material-symbols-outlined text-[18px]">help_center</span><span>Bantuan</span></a><div class="sf-org" title="Status Ormawa: Terverifikasi - Teknologi Informasi"><span class="material-symbols-outlined text-[18px] text-secondary">verified</span><span class="font-label-md text-label-md text-on-surface truncate">HMTI Polinema</span></div></div></aside><div class="pl-64 flex flex-col min-h-screen"><header class="fixed top-0 left-64 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 flex items-center justify-between px-space-lg"><div class="flex items-center flex-1 max-w-xl"><div class="relative w-full"><span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span><input class="w-full h-10 pl-10 pr-space-md bg-surface-container-low rounded-lg font-body-md text-body-md text-on-surface placeholder:text-on-surface-variant focus:outline-none focus:bg-surface-container-lowest shadow-[inset_0_0_0_1px_rgba(118,119,125,0.2)] transition-all" placeholder="Cari fasilitas atau pengajuan" type="text"/></div></div><div class="flex items-center gap-space-md ml-space-lg"><a class="inline-flex items-center gap-space-xs h-9 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors shadow-[0_1px_4px_rgba(0,81,213,0.25)]" href="{{ route('peminjaman.create') }}"><span class="material-symbols-outlined text-[18px]">add</span><span>Ajukan Pinjam</span></a><div class="relative flex items-center"><button class="w-9 h-9 flex items-center justify-center rounded-lg text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface transition-colors" type="button"><span class="material-symbols-outlined text-[22px]">notifications</span></button><span class="absolute top-1 right-1 w-4 h-4 bg-error text-on-error rounded-full flex items-center justify-center text-[10px] font-bold leading-none pointer-events-none">3</span></div><div class="h-6 w-px bg-surface-container-highest"></div><div class="flex items-center gap-space-sm pl-space-xs cursor-pointer group"><img alt="Profile" class="w-8 h-8 rounded-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCu2DXO7t5dFar_-jd8DgPvJaIlmtwOEdkMz-iYCxk9yfUDCus8ou64odJpXhAaj4XH2sGNSnhkUzVgt1hQy1irbvdOpkMgLt3aM4jlDaOfOiIHgtuRdXLJk5zWD4g7ABvvvDI6G0yDjTHhxf1C34T4DTTFqbjSOTa2hh5Zn2cCiGeOvdfxU6bNTrWbFhFIN1lv-H5e1VB85GKk6d-WZ-SIL5rsJpZ6Zu2MXw_3foK7PHLpuJXBLYha"/><div class="flex flex-col text-left"><span class="font-label-md text-label-md text-on-surface leading-tight group-hover:text-secondary transition-colors">Rizky Pratama</span></div><span class="material-symbols-outlined text-on-surface-variant text-[18px] group-hover:text-on-surface transition-colors">expand_more</span></div></div></header><main class="w-full pt-16 bg-surface flex-1"><div class="flex flex-col w-full">
<div class="p-space-lg max-w-[1440px] mx-auto w-full space-y-space-lg">
<!-- Breadcrumb & Top Utility Row -->
<div class="flex flex-wrap items-center justify-between gap-space-sm">
<div class="flex items-center gap-space-xs font-label-md text-label-md text-on-surface-variant">
<a class="hover:text-secondary transition-colors" href="{{ route('peminjaman.track') }}">Pengajuan Saya</a>
<span class="material-symbols-outlined text-[16px]">chevron_right</span>
<span class="text-on-surface font-headline-sm text-headline-sm">Lacak Berkas #POL-2025-089</span>
</div>
<div class="flex items-center gap-space-sm">
<button class="inline-flex items-center gap-space-xs px-space-md py-2 bg-surface-container text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors shadow-sm" id="btn-print">
<span class="material-symbols-outlined text-[18px]">print</span>
<span>Cetak Bukti Registrasi</span>
</button>
<button class="inline-flex items-center gap-space-xs px-space-md py-2 bg-surface-container text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors shadow-sm" id="btn-share">
<span class="material-symbols-outlined text-[18px]">share</span>
<span>Bagikan Status</span>
</button>
</div>
</div>
<!-- Main Header Hero Card with Facility Vignette -->
<div class="relative overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
<div class="grid grid-cols-1 lg:grid-cols-12">
<!-- Text & Meta Info (8 cols) -->
<div class="lg:col-span-8 p-space-xl flex flex-col justify-between space-y-space-md">
<div class="space-y-space-sm">
<div class="flex flex-wrap items-center gap-space-sm">
<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-amber-50 text-amber-800 font-label-sm text-label-sm font-bold tracking-wide shadow-sm animate-pulse">
<span class="w-2 h-2 rounded-full bg-amber-500"></span>
                SEDANG DITINJAU: PERSETUJUAN DOSEN PEMBINA
              </span>
<span class="px-2.5 py-1 rounded-md bg-surface-container text-on-surface-variant font-label-sm text-label-sm font-semibold">
                ID Dokumen: #POL-2025-089
              </span>
<span class="px-2.5 py-1 rounded-md bg-secondary-fixed text-on-secondary-fixed font-label-sm text-label-sm font-semibold">
                Reguler HMTI
              </span>
</div>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight leading-snug pt-1">
              Seminar Nasional &amp; Expo Teknologi Informasi 2025
            </h1>
<div class="flex flex-wrap items-center gap-x-space-lg gap-y-space-xs pt-1 text-on-surface-variant font-body-md text-body-md">
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-secondary">apartment</span>
<span class="font-semibold text-on-surface">Graha Polinema</span>
<span>(Lantai 1 &amp; Main Auditorium)</span>
</div>
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-secondary">event</span>
<span>28 - 29 November 2025</span>
</div>
<div class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[18px] text-secondary">group</span>
<span>Est. 1.200 Peserta</span>
</div>
</div>
</div>
<!-- Highlight Answer Prompt -->
<div class="mt-space-md p-space-md bg-surface-container-low rounded-lg flex items-start gap-space-md shadow-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container flex items-center justify-center shrink-0 text-secondary">
<span class="material-symbols-outlined text-[24px]">contact_support</span>
</div>
<div class="flex-1">
<div class="font-label-sm text-label-sm uppercase tracking-wider text-on-surface-variant">Posisi Saat Ini</div>
<p class="font-headline-sm text-headline-sm text-on-surface mt-0.5">
                Pengajuan Anda saat ini berada di <span class="text-secondary font-bold">Tahap 3 dari 5</span>
</p>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                Menunggu Tanda Tangan Digital Dosen Pembina Jurusan sebelum dilanjutkan verifikasi final Sarpras &amp; Penerbitan QR Gate Pass Graha Polinema.
              </p>
</div>
</div>
</div>
<!-- Facility Photo Preview (4 cols) -->
<div class="lg:col-span-4 relative min-h-[220px] lg:min-h-full bg-surface-container">
<img class="w-full h-full object-cover" data-alt="Graha Polinema building with modern glass facade architecture, lush green campus park lawn in foreground, bright blue sky with light clouds, university students walking in blue almamater suits, high-end architectural exterior photography in natural sunny morning lighting." src="https://lh3.googleusercontent.com/aida-public/AB6AXuA-8uCrLfdhJGRPK1dr_zvZpQPCjsQJXMTOIZCkiYSz0Yr9j1WbNyccjcn4ZFPVzJWGS0DuErVHgNvbVsfwuw9nZTcUAlVwvk6y9DWHZ6p6DL0TL23fo192WM3bxH91x-0YSD032F72TNK7v98gtsXQk220SRo-JhSjSFobIY2ejrAxrQYZWD145rUsNH_hmNXVxSM6ojLELnWfxVlvC6lrt4UB0JI-8f_J0YaekyzX2Q-ZDTZevw-O"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary-container/80 via-transparent to-transparent flex flex-col justify-end p-space-md">
<span class="text-on-secondary font-label-md text-label-md drop-shadow-sm flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-tertiary-fixed">verified</span> Gedung Graha Polinema
            </span>
<span class="text-on-secondary-fixed-variant font-body-sm text-body-sm text-surface-container-low">Kampus Utama Jl. Soekarno Hatta No. 9 Malang</span>
</div>
</div>
</div>
<!-- Linear Stepper Bar Indicator -->
<div class="bg-surface-container-low px-space-xl py-space-sm flex flex-col sm:flex-row items-center justify-between gap-space-sm shadow-sm">
<div class="flex items-center gap-space-sm text-on-surface-variant font-label-sm text-label-sm">
<span>Progres Berkas:</span>
<span class="font-bold text-secondary">60% Selesai</span>
</div>
<div class="w-full sm:max-w-md h-2 bg-surface-container rounded-full overflow-hidden">
<div class="bg-secondary h-full rounded-full transition-all duration-700" style="width: 60%;"></div>
</div>
<div class="flex items-center gap-space-xs text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">schedule</span>
<span>Estimasi Keputusan: 20 Okt 2025, 17.00 WIB</span>
</div>
</div>
</div>
<!-- Main Content Dual Grid: Left Timeline (7 cols) & Right State Simulator & QR Hub (5 cols) -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-start">
<!-- LEFT COLUMN: Detailed Stepped Tracking Timeline -->
<div class="lg:col-span-7 space-y-space-md">
<div class="bg-surface-container-lowest p-space-xl rounded-xl shadow-sm">
<div class="flex items-center justify-between mb-space-lg">
<div>
<h2 class="font-headline-md text-headline-md text-on-surface">Jalur Pelacakan Berjenjang</h2>
<p class="font-body-sm text-body-sm text-on-surface-variant">Transparansi alur otorisasi multi-level SIFORA Kampus Polinema</p>
</div>
<span class="px-2.5 py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant">5 Tahapan Standar</span>
</div>
<!-- Timeline Vertical Track -->
<div class="relative pl-6 space-y-space-lg before:content-[''] before:absolute before:left-3 before:top-3 before:bottom-3 before:w-0.5 before:bg-surface-container">
<!-- STAGE 1: COMPLETED -->
<div class="relative group">
<div class="absolute -left-[30px] top-0 w-7 h-7 rounded-full bg-emerald-600 text-on-primary flex items-center justify-center shadow-sm">
<span class="material-symbols-outlined text-[18px]">check</span>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-lg shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-space-xs">
<div class="flex items-center gap-space-xs">
<span class="font-label-sm text-label-sm uppercase font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">Tahap 1</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Pengajuan Dikirim oleh Ormawa</h3>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">18 Okt 2025, 09.15 WIB</span>
</div>
<div class="mt-2 flex items-center gap-2 font-body-sm text-body-sm text-on-surface">
<span class="material-symbols-outlined text-[16px] text-on-surface-variant">person</span>
<span>Petugas: <strong class="font-label-md">Rizky Pratama</strong> (Ketua HMTI - 2141720088)</span>
</div>
<div class="mt-2 p-space-sm bg-surface-container-low rounded font-body-sm text-body-sm text-on-surface-variant">
                  “Berkas proposal acara dan surat pengantar jurusan telah berhasil diunggah lengkap sesuai SK Dirmawa No. 12/2024.”
                </div>
<div class="mt-3 flex items-center gap-space-sm text-secondary font-label-sm text-label-sm">
<a class="inline-flex items-center gap-1 hover:underline" href="#">
<span class="material-symbols-outlined text-[16px]">description</span>
<span>Proposal_Semnas_TI_2025_Final.pdf (3.8 MB)</span>
</a>
</div>
</div>
</div>
<!-- STAGE 2: COMPLETED -->
<div class="relative group">
<div class="absolute -left-[30px] top-0 w-7 h-7 rounded-full bg-emerald-600 text-on-primary flex items-center justify-center shadow-sm">
<span class="material-symbols-outlined text-[18px]">check</span>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-lg shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-space-xs">
<div class="flex items-center gap-space-xs">
<span class="font-label-sm text-label-sm uppercase font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">Tahap 2</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Verifikasi Administrasi BEM Polinema</h3>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">19 Okt 2025, 14.30 WIB</span>
</div>
<div class="mt-2 flex items-center gap-2 font-body-sm text-body-sm text-on-surface">
<span class="material-symbols-outlined text-[16px] text-on-surface-variant">verified_user</span>
<span>Petugas: <strong class="font-label-md">Biro Sarana BEM &amp; Bag. Kemahasiswaan</strong></span>
</div>
<div class="mt-2 p-space-sm bg-surface-container-low rounded font-body-sm text-body-sm text-on-surface-variant">
                  “Format proposal sesuai template baku, rincian susunan acara valid, dan tidak berbenturan dengan agenda ormawa lain di Graha.”
                </div>
<div class="mt-2 flex items-center gap-2">
<span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded">
<span class="material-symbols-outlined text-[14px]">task_alt</span> Lolos Validasi Kalender Kegiatan
                  </span>
</div>
</div>
</div>
<!-- STAGE 3: CURRENT ACTIVE STAGE -->
<div class="relative group">
<div class="absolute -left-[30px] top-0 w-7 h-7 rounded-full bg-secondary text-on-secondary flex items-center justify-center shadow-md ring-4 ring-secondary/20">
<span class="material-symbols-outlined text-[18px] animate-spin">refresh</span>
</div>
<div class="bg-surface-container-low p-space-md rounded-lg shadow-md border-l-4 border-l-secondary">
<div class="flex flex-wrap items-center justify-between gap-space-xs">
<div class="flex items-center gap-space-xs">
<span class="font-label-sm text-label-sm uppercase font-bold text-on-secondary bg-secondary px-2 py-0.5 rounded">Tahap 3 • Berlangsung</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Persetujuan Dosen Pembina Jurusan</h3>
</div>
<span class="font-label-sm text-label-sm font-semibold text-amber-700 bg-amber-100 px-2 py-0.5 rounded">Menunggu Tindakan</span>
</div>
<div class="mt-3 p-space-sm bg-surface-container-lowest rounded-lg">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center font-bold text-secondary">
                      RA
                    </div>
<div>
<div class="font-label-md text-label-md text-on-surface">Dr. Eng. Rosa Andrie Asmara, S.T., M.T.</div>
<div class="font-body-sm text-body-sm text-on-surface-variant">NIP. 198010102005011002 • Dosen Pembina HMTI Polinema</div>
</div>
</div>
</div>
<div class="mt-3 font-body-sm text-body-sm text-on-surface">
<p class="leading-relaxed">
                    Sistem telah mengirimkan berkas pengesahan ke akun SSO Portal Dosen Pembina. Dosen pembina diharapkan memeriksa dan membubuhkan Tanda Tangan Elektronik (TTE) tersertifikasi BSrE.
                  </p>
</div>
<!-- Interactive Reminder Button -->
<div class="mt-4 flex flex-wrap items-center justify-between gap-space-sm pt-2">
<div class="flex items-center gap-1.5 text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-amber-600">timer</span>
<span>Batas toleransi: 1x24 Jam kerja</span>
</div>
<button class="inline-flex items-center gap-space-xs px-space-md py-1.5 bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-all active:scale-95 shadow-sm" id="btn-send-reminder" onclick="sendSantunReminder()">
<span class="material-symbols-outlined text-[16px]">notifications_active</span>
<span id="reminder-text">Kirim Pengingat Santun via Sistem</span>
</button>
</div>
<div class="hidden mt-2 p-2 rounded bg-emerald-100 text-emerald-800 font-label-sm text-label-sm flex items-center gap-1.5" id="reminder-alert">
<span class="material-symbols-outlined text-[16px]">done</span>
<span>Notifikasi WhatsApp &amp; Email resmi berhasil dikirim ke Dr. Eng. Rosa Andrie Asmara.</span>
</div>
</div>
</div>
<!-- STAGE 4: UPCOMING -->
<div class="relative group opacity-75">
<div class="absolute -left-[30px] top-0 w-7 h-7 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center shadow-sm">
<span class="material-symbols-outlined text-[18px]">hourglass_top</span>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-lg shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-space-xs">
<div class="flex items-center gap-space-xs">
<span class="font-label-sm text-label-sm uppercase font-semibold text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">Tahap 4</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface-variant">Otorisasi UPT Sarpras &amp; Pimpinan Polinema</h3>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Antrean Berikutnya</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-2">
                  Verifikasi ketersediaan daya listrik 150 kVA, operator sound system Graha, dan rekomendasi Wadir II/III Polinema.
                </p>
</div>
</div>
<!-- STAGE 5: UPCOMING FINAL -->
<div class="relative group opacity-60">
<div class="absolute -left-[30px] top-0 w-7 h-7 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center shadow-sm">
<span class="material-symbols-outlined text-[18px]">lock</span>
</div>
<div class="bg-surface-container-lowest p-space-md rounded-lg shadow-sm">
<div class="flex flex-wrap items-center justify-between gap-space-xs">
<div class="flex items-center gap-space-xs">
<span class="font-label-sm text-label-sm uppercase font-semibold text-on-surface-variant bg-surface-container px-2 py-0.5 rounded">Tahap 5</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface-variant">Surat Izin Resmi Terbit &amp; E-Gate QR Pass</h3>
</div>
<span class="font-label-sm text-label-sm text-on-surface-variant">Terkunci</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-2">
                  Dokumen persetujuan bermaterai digital otomatis terbit beserta QR Code Otorisasi untuk pos satpam gerbang Graha Polinema.
                </p>
</div>
</div>
</div>
</div>
<!-- Audit Trail / Log Disposisi Section -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm">
<div class="flex items-center justify-between mb-space-md">
<h3 class="font-headline-sm text-headline-sm text-on-surface flex items-center gap-2">
<span class="material-symbols-outlined text-[20px] text-secondary">history</span>
              Riwayat Disposisi &amp; Catatan Sistem
            </h3>
<span class="font-label-sm text-label-sm text-on-surface-variant">3 Catatan Tercatat</span>
</div>
<div class="space-y-space-sm font-body-sm text-body-sm">
<div class="p-space-sm bg-surface-container-low rounded-lg flex items-start gap-space-sm">
<span class="material-symbols-outlined text-[18px] text-emerald-600 mt-0.5">task_alt</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface">Validasi Kelayakan BEM Polinema</span>
<span class="text-[11px] text-on-surface-variant">19 Okt, 14:30 WIB</span>
</div>
<p class="text-on-surface-variant mt-0.5">“Proposal telah dicek. Fasilitas audio Graha &amp; kursi tribun telah dimasukkan ke daftar inventaris cadangan.” - <em>Staf Sekum BEM</em></p>
</div>
</div>
<div class="p-space-sm bg-surface-container-low rounded-lg flex items-start gap-space-sm">
<span class="material-symbols-outlined text-[18px] text-secondary mt-0.5">send</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface">Pengajuan Registrasi Awal</span>
<span class="text-[11px] text-on-surface-variant">18 Okt, 09:15 WIB</span>
</div>
<p class="text-on-surface-variant mt-0.5">Dokumen proposal versi 1.0 berhasil diunggah oleh Ketua HMTI melalui akun resmi Ormawa terverifikasi.</p>
</div>
</div>
<div class="p-space-sm bg-surface-container-low rounded-lg flex items-start gap-space-sm">
<span class="material-symbols-outlined text-[18px] text-on-surface-variant mt-0.5">shield</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-md text-label-md text-on-surface">Verifikasi Ormawa Aktif</span>
<span class="text-[11px] text-on-surface-variant">18 Okt, 09:10 WIB</span>
</div>
<p class="text-on-surface-variant mt-0.5">Pengecekan SK Kepengurusan Ormawa HMTI Periode 2024/2025: Terdaftar &amp; Sah.</p>
</div>
</div>
</div>
</div>
</div>
<!-- RIGHT COLUMN: Interactive Status Simulation & Preview Cards -->
<div class="lg:col-span-5 space-y-space-md">
<!-- Interactive State Tab Switcher -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm">
<div class="flex items-center justify-between mb-space-sm">
<span class="font-label-sm text-label-sm uppercase font-bold text-on-surface-variant tracking-wider">Simulasi Status Tinjauan</span>
<span class="font-label-sm text-[11px] text-secondary font-semibold bg-surface-container px-2 py-0.5 rounded">Mode Pratinjau Petugas</span>
</div>
<div class="grid grid-cols-3 gap-1 bg-surface-container p-1 rounded-lg text-center font-label-md text-label-md">
<button class="py-1.5 rounded-md bg-surface-container-lowest text-secondary shadow-sm transition-all font-semibold" id="tab-pending" onclick="switchPreviewState('pending')">
              Dalam Proses
            </button>
<button class="py-1.5 rounded-md text-on-surface-variant hover:text-on-surface transition-all" id="tab-approved" onclick="switchPreviewState('approved')">
              Disetujui (QR)
            </button>
<button class="py-1.5 rounded-md text-on-surface-variant hover:text-on-surface transition-all" id="tab-rejected" onclick="switchPreviewState('rejected')">
              Revisi / Ditolak
            </button>
</div>
</div>
<!-- STATE 1: PENDING CURRENT (DEFAULT) -->
<div class="bg-surface-container-lowest p-space-xl rounded-xl shadow-sm space-y-space-md" id="state-panel-pending">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]">pending_actions</span>
</div>
<div>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Menunggu Otorisasi Digital</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">Tiket pengajuan dalam antrean persetujuan dosen</p>
</div>
</div>
<div class="p-space-md bg-surface-container-low rounded-lg space-y-space-sm">
<div class="flex justify-between items-center text-body-sm font-body-sm">
<span class="text-on-surface-variant">Antrean Persetujuan:</span>
<span class="font-semibold text-on-surface">Urutan ke-2 hari ini</span>
</div>
<div class="flex justify-between items-center text-body-sm font-body-sm">
<span class="text-on-surface-variant">Layanan Penjamin Mutu:</span>
<span class="font-semibold text-emerald-700 flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Terverifikasi
              </span>
</div>
<div class="flex justify-between items-center text-body-sm font-body-sm">
<span class="text-on-surface-variant">Keperluan Listrik Tambahan:</span>
<span class="font-semibold text-on-surface">150 kVA (Disetujui BEM)</span>
</div>
</div>
<div class="p-space-md bg-amber-50/80 rounded-lg text-amber-900 font-body-sm text-body-sm flex items-start gap-2">
<span class="material-symbols-outlined text-[20px] text-amber-700 shrink-0">info</span>
<div>
<p class="font-semibold font-label-md">Instruksi untuk Pengaju:</p>
<p class="mt-0.5">Anda tidak perlu mengunggah ulang dokumen apapun saat ini. Hubungi Dosen Pembina melalui tombol pengingat santun jika belum ada tindakan dalam 24 jam.</p>
</div>
</div>
<div class="pt-2">
<button class="w-full py-2.5 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-all flex items-center justify-center gap-2 shadow-sm" onclick="switchPreviewState('approved')">
<span>Lihat Simulasi Surat Izin &amp; QR Pass</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</button>
</div>
</div>
<!-- STATE 2: APPROVED & QR GATE PASS PREVIEW (HIDDEN INITIALLY) -->
<div class="hidden bg-surface-container-lowest p-space-xl rounded-xl shadow-sm space-y-space-md" id="state-panel-approved">
<div class="flex items-center justify-between pb-space-sm">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-[24px] text-emerald-600">verified</span>
<div>
<span class="font-label-sm text-label-sm uppercase font-bold text-emerald-700">Status Selesai</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Surat Izin Resmi Terbit</h3>
</div>
</div>
<span class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-800 font-label-sm text-label-sm font-bold">Resmi / Sah</span>
</div>
<!-- Official QR Access Pass Vignette -->
<div class="p-space-lg bg-surface-container-low rounded-xl flex flex-col items-center text-center space-y-space-sm shadow-inner">
<div class="bg-surface-container-lowest p-3 rounded-lg shadow-sm">
<!-- High Precision SVG QR Representation -->
<svg class="w-40 h-40 text-on-surface" fill="currentColor" viewbox="0 0 100 100">
<!-- Outer Corners -->
<rect fill="none" height="26" rx="2" stroke="currentColor" stroke-width="4" width="26" x="5" y="5"></rect>
<rect fill="currentColor" height="14" width="14" x="11" y="11"></rect>
<rect fill="none" height="26" rx="2" stroke="currentColor" stroke-width="4" width="26" x="69" y="5"></rect>
<rect fill="currentColor" height="14" width="14" x="75" y="11"></rect>
<rect fill="none" height="26" rx="2" stroke="currentColor" stroke-width="4" width="26" x="5" y="69"></rect>
<rect fill="currentColor" height="14" width="14" x="11" y="75"></rect>
<!-- QR Grid Elements -->
<rect height="8" width="8" x="36" y="8"></rect>
<rect height="12" width="6" x="48" y="14"></rect>
<rect height="6" width="12" x="36" y="24"></rect>
<rect height="6" width="10" x="8" y="36"></rect>
<rect height="12" width="6" x="22" y="42"></rect>
<rect fill="#0051d5" height="26" rx="2" width="26" x="36" y="38"></rect>
<circle cx="49" cy="51" fill="#ffffff" r="5"></circle>
<rect height="6" width="10" x="68" y="38"></rect>
<rect height="12" width="8" x="84" y="46"></rect>
<rect height="6" width="12" x="38" y="70"></rect>
<rect height="16" width="6" x="54" y="76"></rect>
<rect height="6" width="14" x="68" y="68"></rect>
<rect height="12" width="18" x="72" y="80"></rect>
<rect height="6" width="16" x="8" y="56"></rect>
</svg>
</div>
<div class="space-y-0.5">
<span class="font-headline-sm text-headline-sm text-on-surface">E-GATE PASS: #GP-883921</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Tunjukkan kode QR ini ke Satpam / Pos Jaga Graha Polinema</p>
</div>
<div class="w-full pt-space-xs text-left bg-surface-container-lowest p-space-sm rounded-lg font-body-sm text-body-sm space-y-1">
<div class="flex justify-between text-on-surface-variant">
<span>Waktu Akses Masuk:</span>
<span class="font-semibold text-on-surface">28 Nov 2025, 06.00 WIB</span>
</div>
<div class="flex justify-between text-on-surface-variant">
<span>Pintu Masuk Terdaftar:</span>
<span class="font-semibold text-on-surface">Gerbang Barat &amp; Drop Zone Depan</span>
</div>
<div class="flex justify-between text-on-surface-variant">
<span>Petugas Otorisasi:</span>
<span class="font-semibold text-emerald-700">Ir. Pembantu Direktur II Polinema</span>
</div>
</div>
</div>
<div class="flex flex-col sm:flex-row gap-space-sm">
<button class="flex-1 py-2 px-space-md bg-secondary text-on-secondary rounded-lg font-label-md text-label-md hover:bg-secondary-container transition-colors flex items-center justify-center gap-1.5 shadow-sm">
<span class="material-symbols-outlined text-[18px]">download</span>
<span>Unduh SK Resmi (PDF)</span>
</button>
<button class="py-2 px-space-md bg-surface-container text-on-surface rounded-lg font-label-md text-label-md hover:bg-surface-container-high transition-colors flex items-center justify-center gap-1.5 shadow-sm">
<span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
<span>Simpan QR</span>
</button>
</div>
</div>
<!-- STATE 3: REJECTED / NEEDS REVISION PREVIEW (HIDDEN INITIALLY) -->
<div class="hidden bg-surface-container-lowest p-space-xl rounded-xl shadow-sm space-y-space-md" id="state-panel-rejected">
<div class="flex items-center gap-space-sm">
<div class="w-10 h-10 rounded-full bg-error-container text-error flex items-center justify-center shrink-0">
<span class="material-symbols-outlined text-[22px]">error</span>
</div>
<div>
<span class="font-label-sm text-label-sm uppercase font-bold text-error">Revisi Diperlukan</span>
<h3 class="font-headline-sm text-headline-sm text-on-surface">Catatan Penolakan Berkas</h3>
</div>
</div>
<div class="p-space-md bg-red-50 rounded-lg space-y-space-sm text-red-950 font-body-sm text-body-sm">
<div class="flex items-center gap-1.5 font-label-md text-red-900 font-semibold">
<span class="material-symbols-outlined text-[18px] text-error">report_problem</span>
<span>Penyebab Pengembalian Dokumen:</span>
</div>
<p class="leading-relaxed">
              “Rundown hari ke-2 (29 Nov 2025) melewati batas operasional malam kampus (pukul 22.00 WIB). Mohon sesuaikan susunan acara maksimal pukul 21.00 WIB sesuai peraturan rektorat terbaru.”
            </p>
<div class="pt-1 text-[11px] text-red-700 font-semibold">
              Disposisi oleh: Bagian Sarana &amp; Prasarana (UPT Sarpras Polinema)
            </div>
</div>
<!-- Conflict Schedule Warning Alert -->
<div class="p-space-sm bg-surface-container-high rounded-lg flex items-center gap-space-sm">
<span class="material-symbols-outlined text-[20px] text-amber-700 shrink-0">event_busy</span>
<div class="font-body-sm text-body-sm text-on-surface">
<span class="font-bold">Potensi Bentrok Jadwal:</span> Pada 27 Nov terdapat Gladi Bersih Wisuda Polinema Gelombang II. Loading barang diperbolehkan mulai jam 23.00 WIB.
            </div>
</div>
<!-- Action upload revised document -->
<div class="space-y-space-xs pt-1">
<label class="font-label-md text-label-md text-on-surface">Unggah Revisi Lembar Rundown &amp; Proposal</label>
<div class="flex items-center gap-space-sm">
<input class="w-full text-body-sm file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-label-sm file:font-semibold file:bg-surface-container file:text-on-surface hover:file:bg-surface-container-high cursor-pointer" id="file-revision" type="file"/>
<button class="px-space-md py-2 bg-error text-on-error rounded-lg font-label-md text-label-md hover:opacity-90 transition-opacity whitespace-nowrap shadow-sm">
                Kirim Revisi
              </button>
</div>
</div>
</div>
<!-- Ormawa Quick Reference Card -->
<div class="bg-surface-container-low p-space-md rounded-xl shadow-sm space-y-space-sm">
<div class="flex items-center justify-between">
<span class="font-label-sm text-label-sm uppercase font-bold text-on-surface-variant">Kontak Helpdesk Sarpras</span>
<span class="material-symbols-outlined text-[16px] text-on-surface-variant">headset_mic</span>
</div>
<div class="font-body-sm text-body-sm text-on-surface">
            Butuh klarifikasi terkait durasi peninjauan atau fasilitas teknis?
          </div>
<div class="flex items-center justify-between pt-1">
<span class="font-label-md text-label-md text-secondary">Gedung UPT Sarpras Lantai 1</span>
<a class="inline-flex items-center gap-1 font-label-sm text-label-sm text-on-surface bg-surface-container-lowest px-2.5 py-1 rounded shadow-sm hover:bg-surface-container transition-colors" href="https://wa.me/628123456789" target="_blank">
<span class="material-symbols-outlined text-[14px] text-emerald-600">chat</span> WhatsApp CS
            </a>
</div>
</div>
</div>
</div>
</div>
</div>
<script>
  function switchPreviewState(state) {
    const states = ['pending', 'approved', 'rejected'];
    states.forEach(s => {
      const panel = document.getElementById('state-panel-' + s);
      const tab = document.getElementById('tab-' + s);
      if (s === state) {
        panel.classList.remove('hidden');
        tab.className = "py-1.5 rounded-md bg-surface-container-lowest text-secondary shadow-sm transition-all font-semibold";
      } else {
        panel.classList.add('hidden');
        tab.className = "py-1.5 rounded-md text-on-surface-variant hover:text-on-surface transition-all";
      }
    });
  }

  function sendSantunReminder() {
    const btn = document.getElementById('btn-send-reminder');
    const txt = document.getElementById('reminder-text');
    const alertBox = document.getElementById('reminder-alert');
    
    txt.innerText = 'Mengirim Pesan...';
    btn.disabled = true;
    
    setTimeout(() => {
      txt.innerText = 'Pengingat Terkirim ✓';
      btn.className = "inline-flex items-center gap-space-xs px-space-md py-1.5 bg-surface-container text-on-surface-variant rounded-lg font-label-md text-label-md cursor-not-allowed";
      alertBox.classList.remove('hidden');
    }, 800);
  }

  document.getElementById('btn-print')?.addEventListener('click', () => {
    window.print();
  });
</script></main></div>
@endsection
