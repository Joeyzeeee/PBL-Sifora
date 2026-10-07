@extends('layouts.sifora')

@section('title', "SIFORA Polinema - Portal Layanan Sewa & Fasilitas Mitra")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<header class="fixed top-0 left-0 right-0 z-50 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="max-w-[1440px] mx-auto px-gutter"><div class="h-20 flex items-center justify-between gap-space-md"><div class="flex items-center gap-space-md shrink-0"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><div class="flex items-center gap-space-sm"><span class="font-headline-sm text-headline-sm text-on-surface font-bold tracking-tight">SIFORA</span><span class="px-space-sm py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm">Mitra</span></div></div></div><nav class="hidden lg:flex items-center gap-space-lg" data-active-classes="text-secondary font-semibold border-b-2 border-secondary py-2"><a aria-current="page" class="transition-colors text-secondary font-semibold border-b-2 border-secondary py-2" data-path="katalog-fasilitas" data-route-label="katalog fasilitas" href="{{ route('fasilitas.index') }}">Fasilitas</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="tata-cara-sewa-mitra" data-route-label="tata cara sewa mitra" href="{{ route('mitra.home') }}">Tata Cara Sewa</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="cek-tarif-pnbp-dan-ketersediaan" data-route-label="cek tarif pnbp &amp; ketersediaan" href="{{ route('mitra.home') }}">Tarif &amp; Jadwal</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="lacak-pengajuan-mitra" data-route-label="lacak pengajuan mitra" href="{{ route('mitra.track') }}">Lacak Pengajuan</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="verifikasi-sk" href="{{ route('verifikasi') }}">Verifikasi SK</a></nav><div class="flex items-center gap-space-sm shrink-0"><a class="inline-flex items-center justify-center px-space-md py-2 rounded-lg bg-secondary text-on-secondary hover:bg-on-secondary-fixed-variant font-label-md text-label-md transition-colors shadow-sm" data-path="masuk-akun-mitra" data-route-label="masuk akun mitra / sso" href="{{ route('login') }}">Masuk</a></div></div></div></header><main class="w-full pt-20 bg-background min-h-screen"><div class="flex flex-col w-full">
<!-- Banner / Header Notification -->
<section class="w-full bg-primary text-on-primary">
<div class="max-w-[1440px] mx-auto px-gutter py-space-md flex flex-wrap items-center justify-between gap-space-sm font-body-sm text-body-sm">
<div class="flex items-center gap-space-sm">
<span class="flex h-2 w-2 rounded-full bg-tertiary-fixed-dim"></span>
<span class="font-semibold text-tertiary-fixed tracking-wide uppercase font-label-sm text-label-sm">Tarif Resmi BMN 2025</span>
<span class="hidden sm:inline text-primary-fixed-dim">|</span>
<span class="text-surface-container-high hidden sm:inline">Penyewaan aset kampus terintegrasi langsung dengan portal SIMPONI Kementerian Keuangan RI.</span>
</div>
<div class="flex items-center gap-space-md text-primary-fixed">
<a class="hover:text-tertiary-fixed transition-colors flex items-center gap-1" href="#">
<span class="material-symbols-outlined text-[15px]">file_download</span>
<span>Buku Pedoman Sewa (PDF)</span>
</a>
<span class="text-outline-variant">/</span>
<a class="hover:text-tertiary-fixed transition-colors flex items-center gap-1" href="#">
<span class="material-symbols-outlined text-[15px]">support_agent</span>
<span>Helpdesk BMN (0341) 404424 Ext 119</span>
</a>
</div>
</div>
</section>
<!-- Hero Section -->
<section class="w-full bg-surface-container-lowest relative overflow-hidden py-space-xl">
<div class="absolute inset-0 opacity-[0.03] bg-[radial-gradient(#0051d5_1px,transparent_1px)] [background-size:24px_24px] pointer-events-none"></div>
<div class="max-w-[1440px] mx-auto px-gutter relative z-10">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-center">
<div class="lg:col-span-7 flex flex-col gap-space-md">
<div class="flex flex-wrap items-center gap-space-xs">
<span class="px-space-sm py-1 rounded bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm uppercase font-bold tracking-wider">
              Layanan Sewa Sarpras Publik &amp; Mitra Industri
            </span>
<span class="px-space-sm py-1 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-on-tertiary-container">verified</span>
              Penerimaan Negara Bukan Pajak (PNBP)
            </span>
</div>
<h1 class="font-display text-display text-on-surface tracking-tight leading-tight">
            Pemanfaatan Sarana &amp; Gedung Strategis Kampus untuk Mitra Eksternal
          </h1>
<p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl leading-relaxed">
            Pemanfaatan aset Barang Milik Negara (BMN) resmi Politeknik Negeri Malang untuk seminar nasional, simposium industri, ekshibisi korporasi, turnamen olahraga, dan resepsi kedinasan maupun kemasyarakatan.
          </p>
<!-- Trust Badges -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-space-md pt-space-xs">
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-1">
<div class="flex items-center gap-space-xs text-secondary">
<span class="material-symbols-outlined text-[20px]">gavel</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Dasar Hukum Jelas</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">SK Tarif Rektor No. 14/2024 tentang Standar Sewa PNBP.</span>
</div>
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-1">
<div class="flex items-center gap-space-xs text-on-tertiary-container">
<span class="material-symbols-outlined text-[20px]">account_balance</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Billing SIMPONI</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">Langsung kas negara via Virtual Account Bank BNI, Mandiri, BRI.</span>
</div>
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-1">
<div class="flex items-center gap-space-xs text-secondary">
<span class="material-symbols-outlined text-[20px]">schedule</span>
<span class="font-label-md text-label-md font-bold text-on-surface">SLA 48 Jam</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">Persetujuan disposisi teknis Bagian Umum &amp; Keuangan selesai cepat.</span>
</div>
</div>
</div>
<!-- Hero Venue Highlights Card -->
<div class="lg:col-span-5 flex flex-col gap-space-md">
<div class="bg-surface-container rounded-xl p-space-md flex flex-col gap-space-sm shadow-sm">
<div class="relative h-56 rounded-lg overflow-hidden group">
<img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" data-alt="Graha Polinema exterior building with contemporary architectural glass facade on a bright sunny day with green campus lawn and blue sky" src="https://lh3.googleusercontent.com/aida-public/AB6AXuB73QkUg7hQA8FwLfLxvDklzzErMyBmckIyNoxtSGV2ahlpkaph8KoQvNUEOIit7EQKTpLcIU-VaI-CwrXVrJcwycW9SbLTL0SSAEF6DVhZydRzIPalTWOBPFt9I6ga3oMIr_eK_BHInigJilHF8plgRf7pd-BTIa1islxvABLrijhGzUHQ9lvGLBkS0jaUxemxzgq6dX7qoOG3qY3xIZNx73UoTiHrBNmjcrafHomaCgVDBwVgL3Z6"/>
<div class="absolute inset-0 bg-gradient-to-t from-primary/80 via-primary/20 to-transparent"></div>
<div class="absolute bottom-3 left-3 right-3 flex items-end justify-between text-on-primary">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary-fixed font-bold">Fasilitas Unggulan #1</span>
<p class="font-headline-sm text-headline-sm font-bold">Graha Polinema (Grand Hall)</p>
</div>
<span class="px-space-sm py-1 rounded bg-secondary text-on-secondary font-label-sm text-label-sm font-bold">Kapasitas 4.000 Pax</span>
</div>
</div>
<div class="grid grid-cols-2 gap-space-sm text-on-surface">
<div class="bg-surface-container-lowest p-space-sm rounded-lg flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant">Paket 1 Hari Penuh</span>
<span class="font-headline-sm text-headline-sm font-bold text-secondary">Rp 25.000.000</span>
<span class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Termasuk AC Sentral &amp; Foyer</span>
</div>
<div class="bg-surface-container-lowest p-space-sm rounded-lg flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant">Tingkat Ketersediaan</span>
<span class="font-headline-sm text-headline-sm font-bold text-on-tertiary-container">82% Kuota Q2</span>
<span class="font-body-sm text-body-sm text-on-surface-variant mt-0.5">Booking minimal H-14</span>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
<!-- Step Process Bar -->
<section class="w-full bg-surface-container-high py-space-lg">
<div class="max-w-[1440px] mx-auto px-gutter">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md">
<div>
<span class="font-label-sm text-label-sm uppercase text-secondary font-bold tracking-wider">Tata Cara Pemanfaatan</span>
<h2 class="font-headline-md text-headline-md font-bold text-on-surface">4 Langkah Reservasi Mitra Eksternal</h2>
</div>
<div class="flex items-center gap-space-sm">
<span class="text-on-surface-variant font-body-sm text-body-sm">Format resmi sesuai PERMENKEU No. 115/PMK.06/2020</span>
</div>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-space-md mt-space-lg">
<!-- Step 1 -->
<div class="p-space-lg bg-surface-container-lowest rounded-xl flex flex-col gap-space-xs shadow-sm relative">
<div class="w-8 h-8 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-bold font-label-md text-label-md flex items-center justify-center">01</div>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-space-xs">Pengajuan Digital</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Isi formulir instansi, pilih venue &amp; tanggal, serta unggah surat permohonan resmi berstempel dan proposal kegiatan.
          </p>
<div class="mt-auto pt-space-xs flex items-center gap-1 text-secondary font-label-sm text-label-sm font-semibold">
<span>Estimasi: 15 Menit</span>
</div>
</div>
<!-- Step 2 -->
<div class="p-space-lg bg-surface-container-lowest rounded-xl flex flex-col gap-space-xs shadow-sm">
<div class="w-8 h-8 rounded-full bg-surface-container text-on-surface-variant font-bold font-label-md text-label-md flex items-center justify-center">02</div>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-space-xs">Verifikasi &amp; Disposisi</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Tim Tata Usaha Sarpras &amp; BMN Polinema memvalidasi jadwal, kelayakan teknis acara, dan menetapkan kalkulasi PNBP final.
          </p>
<div class="mt-auto pt-space-xs flex items-center gap-1 text-on-tertiary-container font-label-sm text-label-sm font-semibold">
<span>SLA: Maks 48 Jam Kerja</span>
</div>
</div>
<!-- Step 3 -->
<div class="p-space-lg bg-surface-container-lowest rounded-xl flex flex-col gap-space-xs shadow-sm">
<div class="w-8 h-8 rounded-full bg-surface-container text-on-surface-variant font-bold font-label-md text-label-md flex items-center justify-center">03</div>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-space-xs">Billing SIMPONI</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Sistem menerbitkan Kode Billing Pembayaran Kas Negara. Pemohon membayar ke rekening penampungan PNBP resmi tanpa calo.
          </p>
<div class="mt-auto pt-space-xs flex items-center gap-1 text-on-surface-variant font-label-sm text-label-sm font-semibold">
<span>Jatuh Tempo: 3 Hari Kerja</span>
</div>
</div>
<!-- Step 4 -->
<div class="p-space-lg bg-surface-container-lowest rounded-xl flex flex-col gap-space-xs shadow-sm">
<div class="w-8 h-8 rounded-full bg-surface-container text-on-surface-variant font-bold font-label-md text-label-md flex items-center justify-center">04</div>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-space-xs">SK Izin &amp; QR Pass</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Surat Ketetapan Sewa (SK Rektor) bertandatangan digital terbit otomatis beserta QR Pass Gate Keamanan kampus untuk load-in.
          </p>
<div class="mt-auto pt-space-xs flex items-center gap-1 text-secondary font-label-sm text-label-sm font-semibold">
<span>Siap Digunakan</span>
</div>
</div>
</div>
</div>
</section>
<!-- Interactive Two-Column Portal Section -->
<section class="w-full bg-background py-space-xl">
<div class="max-w-[1440px] mx-auto px-gutter">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-xl items-start">
<!-- Left Column: Multi-Step Application Form -->
<div class="lg:col-span-8 flex flex-col gap-space-lg">
<!-- Stepper Tab Indicator -->
<div class="bg-surface-container-lowest p-space-md rounded-xl shadow-sm flex items-center justify-between overflow-x-auto">
<div class="flex items-center gap-space-sm shrink-0">
<span class="w-7 h-7 rounded-full bg-secondary text-on-secondary flex items-center justify-center font-label-sm text-label-sm font-bold">1</span>
<span class="font-label-md text-label-md text-secondary font-bold">Data Entitas Mitra</span>
</div>
<span class="w-8 h-0.5 bg-surface-container-highest shrink-0"></span>
<div class="flex items-center gap-space-sm shrink-0">
<span class="w-7 h-7 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center font-label-sm text-label-sm font-bold">2</span>
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Gedung &amp; Sesi Acara</span>
</div>
<span class="w-8 h-0.5 bg-surface-container-highest shrink-0"></span>
<div class="flex items-center gap-space-sm shrink-0">
<span class="w-7 h-7 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center font-label-sm text-label-sm font-bold">3</span>
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Fasilitas &amp; Dokumen</span>
</div>
<span class="w-8 h-0.5 bg-surface-container-highest shrink-0"></span>
<div class="flex items-center gap-space-sm shrink-0">
<span class="w-7 h-7 rounded-full bg-surface-container text-on-surface-variant flex items-center justify-center font-label-sm text-label-sm font-bold">4</span>
<span class="font-label-md text-label-md text-on-surface-variant font-medium">Verifikasi Final</span>
</div>
</div>
<!-- Section 1: Data Entitas & PIC -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-lg">
<div class="flex items-center justify-between pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg p-space-lg rounded-t-xl">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold">Langkah 1 dari 4</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Identitas Pemohon Eksternal</h3>
</div>
<span class="px-space-sm py-0.5 rounded bg-surface-container-highest text-on-surface-variant font-label-sm text-label-sm">Akun Mitra Non-SSO</span>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Kategori Entitas Pemohon <span class="text-error">*</span></label>
<select class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" id="applicantCategory">
<option value="corporate">Perusahaan Swasta / BUMN / BUMD</option>
<option value="gov">Instansi Pemerintah Pusat / Daerah</option>
<option value="organization">Organisasi Profesi / Yayasan / Komunitas</option>
<option value="general">Masyarakat Umum / Perorangan (Pernikahan/Pribadi)</option>
</select>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Nama Resmi Instansi / Badan Usaha <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" placeholder="e.g. PT Maju Bersama Jaya" type="text" value="PT Telekomunikasi Selular (Telkomsel) Regional Jatim"/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Nomor Pokok Wajib Pajak (NPWP) / NIB <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors font-mono" placeholder="16 Digit NPWP / NIB" type="text" value="01.234.567.8-054.000"/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Alamat Kantor / Domisili Hukum <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" placeholder="Alamat lengkap surat menyurat" type="text" value="Jl. Basuki Rahmat No. 12, Klojen, Kota Malang"/>
</div>
</div>
<div class="pt-space-xs">
<span class="font-label-md text-label-md text-on-surface font-bold">Penanggung Jawab Acara (Person in Charge / PIC)</span>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Nama Lengkap &amp; Gelar <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" type="text" value="Budi Santoso, S.T."/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Jabatan di Perusahaan/Organisasi <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" type="text" value="Head of Corporate Affairs"/>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Nomor WhatsApp Aktif <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" type="text" value="081234567890"/>
</div>
</div>
</div>
<!-- Section 2: Pemilihan Fasilitas & Sesi Sewa -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-lg">
<div class="flex items-center justify-between pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg p-space-lg rounded-t-xl">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold">Langkah 2 dari 4</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Pilihan Gedung &amp; Skenario Acara</h3>
</div>
<span class="px-space-sm py-0.5 rounded bg-surface-container text-on-secondary-fixed-variant font-label-sm text-label-sm font-semibold">Tersedia 3 Venue Representatif</span>
</div>
<div class="flex flex-col gap-space-sm">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Pilih Fasilitas Utama Politeknik Negeri Malang <span class="text-error">*</span></label>
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
<!-- Facility Radio 1: Graha Polinema -->
<label class="flex flex-col rounded-xl overflow-hidden cursor-pointer shadow-sm transition-all bg-surface-container-low relative">
<input checked="" class="peer sr-only" name="facilitySelected" type="radio" value="graha"/>
<div class="relative h-44 overflow-hidden">
<img class="w-full h-full object-cover" data-alt="Graha Polinema modern multi-storey facade architecture surrounded by tropical trees and students in outdoor courtyard" src="https://lh3.googleusercontent.com/aida-public/AB6AXuB6vJ5IGrZBWFE3UYJ9MuN5YzB17HTLRiDkTsVDd2BFl6evzsC5PuAioBNX5Dct19NfCx1MnULlVm2c12sEktdwrExVTHEnpSPARO4HjpDEvAKJYKGSCLqf_LFQnic-xrDrWXbjLIo6AOK7j3WEeMuy3mt3D9bLZlw77hoj_RkDGd-KvO-GCJxTWhCglwEG2aDl7j2axy0tw0-WL09Jd__pqiZog6878GvPVPt_Ax_orCVocrFrjgit"/>
<div class="absolute top-2 right-2 bg-secondary text-on-secondary px-2 py-0.5 rounded font-label-sm text-label-sm font-bold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">star</span> Pilihan Terpopuler
                    </div>
</div>
<div class="p-space-md flex flex-col gap-space-xs peer-checked:bg-surface-variant/40 transition-colors">
<div class="flex items-center justify-between">
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface">Graha Polinema</h4>
<span class="font-label-sm text-label-sm text-secondary font-bold">Rp 25.000.000 / Hari</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Grand Hall lantai 1 &amp; 2, Foyer VIP, AC Sentral 200 PK, Panggung Utama 16x8m, Kapasitas 4.000 peserta.</p>
<div class="flex flex-wrap gap-1 mt-2">
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Seminar Akbar</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Ekshibisi Industri</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Pernikahan</span>
</div>
</div>
</label>
<!-- Facility Radio 2: Auditorium Gedung AH -->
<label class="flex flex-col rounded-xl overflow-hidden cursor-pointer shadow-sm transition-all bg-surface-container-low relative">
<input class="peer sr-only" name="facilitySelected" type="radio" value="auditorium"/>
<div class="relative h-44 overflow-hidden">
<img class="w-full h-full object-cover" data-alt="Auditorium Gedung AH Polinema interior view with tiered velvet cinema seating, wooden acoustic paneling and main stage presentation" src="https://lh3.googleusercontent.com/aida-public/AB6AXuBgPDDxopW8-XrrthN01suZgeD2oJlFoGw6p4nxIAB3W1sU5370z3bLSWgSgWdjQqRuiKKK8mV0UwUSLpMNJwUTewZPGGqdiyFqUkMI7Dk80sIdVt4Hpbns-xZL5km-F-MiXhenrvAB5QvuuD9hdOHbkuZdMAXisXPt3ey9OagsPaRDCtBcJX1MLOuNDmNBbTzs_s-UxlHzYzGmow7ixCwhY11Up3IQCu3UE2ABOG_IR7G-xtjg1A1V"/>
<div class="absolute top-2 right-2 bg-surface-container-lowest/90 backdrop-blur text-on-surface px-2 py-0.5 rounded font-label-sm text-label-sm font-semibold">
                      Akustik &amp; Teater
                    </div>
</div>
<div class="p-space-md flex flex-col gap-space-xs peer-checked:bg-surface-variant/40 transition-colors">
<div class="flex items-center justify-between">
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface">Auditorium Gedung AH</h4>
<span class="font-label-sm text-label-sm text-secondary font-bold">Rp 12.500.000 / Hari</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Tiered theater seats 650 kursi busa, audio visual line array terintegrasi, ruang transit presenter ber-AC.</p>
<div class="flex flex-wrap gap-1 mt-2">
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Simposium Ilmiah</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Konferensi Pers</span>
<span class="px-2 py-0.5 rounded bg-surface-container text-on-surface-variant font-label-sm text-label-sm">Rapat Kerja BUMN</span>
</div>
</div>
</label>
</div>
</div>
<!-- Tanggal & Paket Sesi -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Tanggal Utama Acara <span class="text-error">*</span></label>
<input class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" type="date" value="2025-05-18"/>
<span class="font-body-sm text-body-sm text-on-tertiary-container flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">check_circle</span> Status: Slot Tersedia (Belum Terreservasi)
                </span>
</div>
<div class="flex flex-col gap-1.5">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Paket Sesi Waktu Sewa <span class="text-error">*</span></label>
<select class="h-[42px] px-3 rounded-lg bg-surface-container-lowest text-on-surface font-body-md text-body-md shadow-sm outline-none focus:bg-surface-container-low transition-colors" id="sessionPackage">
<option value="full">Paket Seharian Penuh (07.00 - 22.00 WIB) - 100% Tarif</option>
<option value="morning">Sesi Pagi-Siang (07.30 - 13.00 WIB) - 60% Tarif</option>
<option value="night">Sesi Sore-Malam (15.00 - 22.00 WIB) - 70% Tarif</option>
</select>
</div>
</div>
<!-- Opsi Gladi Resik / Load-in H-1 -->
<div class="p-space-md rounded-xl bg-surface-container-low flex items-start gap-space-sm">
<input checked="" class="mt-1 w-4 h-4 rounded text-secondary focus:ring-0 accent-secondary" id="gladiCheckbox" type="checkbox"/>
<div class="flex flex-col">
<label class="font-headline-sm text-headline-sm font-semibold text-on-surface cursor-pointer" for="gladiCheckbox">
                  Tambahkan Waktu Gladi Resik &amp; Loading Dekorasi (H-1)
                </label>
<p class="font-body-sm text-body-sm text-on-surface-variant">
                  Akses persiapan gedung 6 jam sebelum hari-H acara. Dikenakan tarif PNBP 25% dari biaya sewa dasar (Rp 6.250.000).
                </p>
</div>
</div>
</div>
<!-- Section 3: Fasilitas Tambahan & Upload Dokumen -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-lg">
<div class="flex items-center justify-between pb-space-sm bg-surface-container-low -mx-space-lg -mt-space-lg p-space-lg rounded-t-xl">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold">Langkah 3 dari 4</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">Add-On Fasilitas &amp; Dokumen Legalitas</h3>
</div>
<span class="px-space-sm py-0.5 rounded bg-surface-container-highest text-on-surface-variant font-label-sm text-label-sm">Sesuai Lampiran SK PNBP</span>
</div>
<!-- Add-ons Checkboxes -->
<div class="flex flex-col gap-space-sm">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Pilih Layanan &amp; Peralatan Tambahan (Opsional)</label>
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-sm">
<!-- Add-on 1 -->
<label class="p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between cursor-pointer">
<div class="flex items-center gap-space-sm">
<input checked="" class="w-4 h-4 text-secondary accent-secondary rounded" type="checkbox"/>
<div>
<p class="font-label-lg text-label-lg font-bold text-on-surface">Videotron Indoor P2.5 (10x4m)</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Layar panggung utama Full HD + Video Processor</span>
</div>
</div>
<span class="font-label-sm text-label-sm font-semibold text-secondary whitespace-nowrap">+ Rp 4.500.000</span>
</label>
<!-- Add-on 2 -->
<label class="p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between cursor-pointer">
<div class="flex items-center gap-space-sm">
<input checked="" class="w-4 h-4 text-secondary accent-secondary rounded" type="checkbox"/>
<div>
<p class="font-label-lg text-label-lg font-bold text-on-surface">Genset Cadangan 150 kVA</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Termasuk operator standby + BBM 8 Jam</span>
</div>
</div>
<span class="font-label-sm text-label-sm font-semibold text-secondary whitespace-nowrap">+ Rp 3.000.000</span>
</label>
<!-- Add-on 3 -->
<label class="p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between cursor-pointer">
<div class="flex items-center gap-space-sm">
<input class="w-4 h-4 text-secondary accent-secondary rounded" type="checkbox"/>
<div>
<p class="font-label-lg text-label-lg font-bold text-on-surface">Kursi Tambahan 1.000 Unit (Futura)</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Lengkap cover kain putih dan pita gold</span>
</div>
</div>
<span class="font-label-sm text-label-sm font-semibold text-secondary whitespace-nowrap">+ Rp 2.500.000</span>
</label>
<!-- Add-on 4 -->
<label class="p-space-md rounded-xl bg-surface-container-low hover:bg-surface-container transition-colors flex items-center justify-between cursor-pointer">
<div class="flex items-center gap-space-sm">
<input class="w-4 h-4 text-secondary accent-secondary rounded" type="checkbox"/>
<div>
<p class="font-label-lg text-label-lg font-bold text-on-surface">Holding Room VVIP Lounge Khusus</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Kamar transit menteri/direksi, sofa &amp; pantry</span>
</div>
</div>
<span class="font-label-sm text-label-sm font-semibold text-secondary whitespace-nowrap">+ Rp 1.500.000</span>
</label>
</div>
</div>
<!-- Upload Zone -->
<div class="flex flex-col gap-space-sm pt-space-xs">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold">Unggah Dokumen Prasyarat Legalitas Mitra (Format .PDF, Max 10MB per file) <span class="text-error">*</span></label>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md">
<!-- File 1 -->
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-2 relative">
<div class="flex items-center justify-between text-secondary">
<span class="material-symbols-outlined text-[24px]">description</span>
<span class="px-1.5 py-0.5 rounded bg-surface-container text-on-tertiary-container font-label-sm text-label-sm font-bold">Wajib</span>
</div>
<div>
<p class="font-label-md text-label-md font-bold text-on-surface">Surat Permohonan Resmi</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Berttd Direktur / Pejabat Berwenang &amp; Kop Instansi</span>
</div>
<div class="mt-auto pt-2">
<div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-surface-container-lowest text-on-surface font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-on-tertiary-container">check</span>
<span class="truncate">Surat_Telkomsel_Sewa_Graha.pdf</span>
</div>
</div>
</div>
<!-- File 2 -->
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-2 relative">
<div class="flex items-center justify-between text-secondary">
<span class="material-symbols-outlined text-[24px]">badge</span>
<span class="px-1.5 py-0.5 rounded bg-surface-container text-on-tertiary-container font-label-sm text-label-sm font-bold">Wajib</span>
</div>
<div>
<p class="font-label-md text-label-md font-bold text-on-surface">NIB / NPWP Perusahaan</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Dokumen legalitas subjek hukum penyewa</span>
</div>
<div class="mt-auto pt-2">
<div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-surface-container-lowest text-on-surface font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-on-tertiary-container">check</span>
<span class="truncate">NIB_Telkomsel_2024.pdf</span>
</div>
</div>
</div>
<!-- File 3 -->
<div class="p-space-md rounded-xl bg-surface-container-low flex flex-col gap-2 relative">
<div class="flex items-center justify-between text-secondary">
<span class="material-symbols-outlined text-[24px]">menu_book</span>
<span class="px-1.5 py-0.5 rounded bg-surface-container text-on-tertiary-container font-label-sm text-label-sm font-bold">Wajib</span>
</div>
<div>
<p class="font-label-md text-label-md font-bold text-on-surface">Proposal &amp; Rundown Acara</p>
<span class="font-body-sm text-body-sm text-on-surface-variant">Susunan acara, estimasi massa &amp; layout booth</span>
</div>
<div class="mt-auto pt-2">
<div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-surface-container-lowest text-on-surface font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px] text-on-tertiary-container">check</span>
<span class="truncate">Proposal_Telkomsel_TechFest.pdf</span>
</div>
</div>
</div>
</div>
</div>
<!-- Pakta Integritas Mitra -->
<div class="p-space-md rounded-xl bg-surface-container-low flex items-start gap-space-sm">
<input checked="" class="mt-1 w-4 h-4 text-secondary accent-secondary rounded" id="integritas" type="checkbox"/>
<div class="flex flex-col">
<label class="font-label-md text-label-md font-bold text-on-surface cursor-pointer" for="integritas">
                  Pernyataan Kepatuhan Ketertiban &amp; Non-Gratifikasi Kampus
                </label>
<p class="font-body-sm text-body-sm text-on-surface-variant">
                  Kami menyatakan tunduk pada tata tertib kampus Politeknik Negeri Malang, tidak memindahtangankan sewa kepada pihak ketiga, menjamin kebersihan fasilitas, serta tidak memberikan imbalan/gratifikasi apapun kepada staf atau pejabat kampus selain tarif resmi yang disetorkan ke Kas Negara.
                </p>
</div>
</div>
</div>
<!-- Bottom Action Buttons -->
<div class="flex flex-col sm:flex-row items-center justify-between gap-space-md bg-surface-container-lowest p-space-lg rounded-xl shadow-sm">
<a class="px-space-md py-2.5 rounded-lg bg-surface-container text-on-surface hover:bg-surface-container-high transition-colors font-label-md text-label-md font-semibold flex items-center gap-2" href="#">
<span class="material-symbols-outlined text-[18px]">download</span>
<span>Unduh Formulir Manual Offline (.PDF)</span>
</a>
<div class="flex items-center gap-space-sm w-full sm:w-auto">
<button class="w-full sm:w-auto px-space-lg py-3 rounded-lg bg-secondary text-on-secondary hover:bg-on-secondary-fixed-variant transition-colors font-label-lg text-label-lg font-bold flex items-center justify-center gap-2 shadow-sm" type="button">
<span>Kirim Pengajuan Sewa Mitra</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</button>
</div>
</div>
</div>
<!-- Right Column: Sticky Estimator & Billing Breakdown -->
<div class="lg:col-span-4 sticky top-24 flex flex-col gap-space-lg">
<!-- Kalkulator Tarif Card -->
<div class="bg-surface-container-lowest rounded-xl shadow-sm overflow-hidden flex flex-col">
<div class="bg-primary text-on-primary p-space-lg flex flex-col gap-1">
<div class="flex items-center justify-between">
<span class="px-2 py-0.5 rounded bg-tertiary-container text-tertiary-fixed font-label-sm text-label-sm font-bold uppercase tracking-wider">
                  Kalkulator Sewa Resmi
                </span>
<span class="font-body-sm text-body-sm text-primary-fixed-dim">Status: Draft Simulasi</span>
</div>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-primary mt-1">Ringkasan Estimasi Tarif PNBP</h3>
<p class="font-body-sm text-body-sm text-surface-variant">Sesuai Peraturan Tarif BLU Politeknik Negeri Malang.</p>
</div>
<div class="p-space-lg flex flex-col gap-space-md">
<div class="flex flex-col gap-space-sm pb-space-sm">
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface">Sewa Graha Polinema (1 Hari)</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Paket 07.00 - 22.00 WIB (Kapasitas 4.000)</span>
</div>
<span class="font-label-md text-label-md font-bold text-on-surface">Rp 25.000.000</span>
</div>
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface">Gladi Resik &amp; Setup H-1</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">25% dari tarif dasar sewa (6 Jam)</span>
</div>
<span class="font-label-md text-label-md font-bold text-on-surface">Rp 6.250.000</span>
</div>
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface">Videotron P2.5 Indoor</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Ukuran 10 x 4 Meter + Operator</span>
</div>
<span class="font-label-md text-label-md font-bold text-on-surface">Rp 4.500.000</span>
</div>
<div class="flex items-start justify-between">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface">Genset Siaga 150 kVA</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Backup kelistrikan otomatis</span>
</div>
<span class="font-label-md text-label-md font-bold text-on-surface">Rp 3.000.000</span>
</div>
<div class="flex items-start justify-between p-space-sm bg-surface-container-low rounded-lg">
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold text-on-surface">Jaminan Pemeliharaan (Refundable)</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Dikembalikan 100% setelah acara selesai bersih</span>
</div>
<span class="font-label-md text-label-md font-bold text-secondary">Rp 5.000.000</span>
</div>
</div>
<!-- Total Card -->
<div class="p-space-md rounded-xl bg-surface-container flex flex-col gap-1">
<span class="font-label-sm text-label-sm uppercase font-bold text-on-surface-variant">Total Biaya PNBP yang Diterbitkan</span>
<div class="flex items-baseline justify-between">
<span class="font-display text-display font-extrabold text-secondary">Rp 43.750.000</span>
</div>
<span class="font-body-sm text-body-sm text-on-surface-variant">*Sudah termasuk PPN 11% sesuai ketentuan perpajakan negara.</span>
</div>
<!-- Warning Payment Flow Info -->
<div class="p-space-md rounded-xl bg-secondary-fixed text-on-secondary-fixed-variant flex items-start gap-space-xs">
<span class="material-symbols-outlined text-[20px] text-secondary shrink-0">info</span>
<p class="font-body-sm text-body-sm leading-snug">
<strong>Penting:</strong> Jangan melakukan transfer apapun sebelum menerima Surat Tagihan Billing Resmi (SIMPONI) yang divalidasi oleh Unit Pengelola BMN Polinema.
                </p>
</div>
<!-- Verification Badge -->
<div class="flex items-center gap-space-sm pt-space-xs text-on-surface-variant font-body-sm text-body-sm">
<span class="material-symbols-outlined text-[18px] text-on-tertiary-container">lock</span>
<span>Enkripsi sertifikat SSL 256-bit Kementerian Dikbudristek</span>
</div>
</div>
</div>
<!-- Helpdesk Box -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-sm">
<div class="flex items-center gap-space-xs text-secondary">
<span class="material-symbols-outlined text-[22px]">contact_phone</span>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface">Konsultasi Layanan Mitra</h4>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
              Membutuhkan survei lapangan teknis, perizinan kepolisian, atau format kontrak payung institusi (MoU)?
            </p>
<div class="flex flex-col gap-2 pt-1 font-body-sm text-body-sm text-on-surface">
<div class="flex items-center justify-between p-2 rounded bg-surface-container-low">
<span class="text-on-surface-variant">Helpdesk Sarpras:</span>
<span class="font-semibold font-mono">0812-4044-2411 (WA)</span>
</div>
<div class="flex items-center justify-between p-2 rounded bg-surface-container-low">
<span class="text-on-surface-variant">Email Kerjasama:</span>
<span class="font-semibold">sarpras.pnbp@polinema.ac.id</span>
</div>
<div class="flex items-center justify-between p-2 rounded bg-surface-container-low">
<span class="text-on-surface-variant">Jam Layanan:</span>
<span class="font-semibold">07.30 - 16.00 WIB (Hari Kerja)</span>
</div>
</div>
</div>
</div>
</div>
</div>
</section>
<!-- Live Facility Schedule Matrix Overview -->
<section class="w-full bg-surface-container-lowest py-space-xl">
<div class="max-w-[1440px] mx-auto px-gutter flex flex-col gap-space-lg">
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-md">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold">Transparansi Ketersediaan Sarpras</span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">Jadwal Reservasi Publik Terverifikasi (Mei - Juni 2025)</h3>
</div>
<div class="flex items-center gap-space-md">
<div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface-variant">
<span class="w-3 h-3 rounded-full bg-secondary"></span> <span>Mitra Industri/BUMN</span>
</div>
<div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface-variant">
<span class="w-3 h-3 rounded-full bg-on-tertiary-container"></span> <span>Pemerintah/Kementerian</span>
</div>
<div class="flex items-center gap-1.5 font-body-sm text-body-sm text-on-surface-variant">
<span class="w-3 h-3 rounded-full bg-surface-container-highest"></span> <span>Slot Terbuka</span>
</div>
</div>
</div>
<div class="overflow-x-auto bg-surface-container-low rounded-xl shadow-sm">
<table class="w-full text-left font-body-sm text-body-sm">
<thead class="bg-surface-container text-on-surface font-label-md text-label-md">
<tr>
<th class="py-space-md px-space-lg font-bold">Tanggal Kegiatan</th>
<th class="py-space-md px-space-md font-bold">Nama Fasilitas / Gedung</th>
<th class="py-space-md px-space-md font-bold">Instansi / Mitra Pemohon</th>
<th class="py-space-md px-space-md font-bold">Kategori Acara</th>
<th class="py-space-md px-space-md font-bold">Sesi Waktu</th>
<th class="py-space-md px-space-lg font-bold text-right">Status SK</th>
</tr>
</thead>
<tbody class="divide-y-0 text-on-surface">
<tr class="hover:bg-surface-container-lowest transition-colors">
<td class="py-space-md px-space-lg font-semibold">10 Mei 2025</td>
<td class="py-space-md px-space-md">Graha Polinema (Grand Hall)</td>
<td class="py-space-md px-space-md font-medium">Badan Kepegawaian Negara (BKN) RI</td>
<td class="py-space-md px-space-md">Seleksi Kompetensi Dasar CPNS</td>
<td class="py-space-md px-space-md">06.00 - 18.00 WIB</td>
<td class="py-space-md px-space-lg text-right">
<span class="px-2 py-1 rounded bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm font-bold">SK Rektor Terbit</span>
</td>
</tr>
<tr class="hover:bg-surface-container-lowest transition-colors">
<td class="py-space-md px-space-lg font-semibold">18 Mei 2025</td>
<td class="py-space-md px-space-md">Graha Polinema (Grand Hall)</td>
<td class="py-space-md px-space-md font-medium text-secondary">Pengajuan Anda (Telkomsel)</td>
<td class="py-space-md px-space-md">Jatim Digital Tech Festival</td>
<td class="py-space-md px-space-md">Seharian Penuh</td>
<td class="py-space-md px-space-lg text-right">
<span class="px-2 py-1 rounded bg-surface-container-high text-on-surface font-label-sm text-label-sm font-bold">Draft Disposisi</span>
</td>
</tr>
<tr class="hover:bg-surface-container-lowest transition-colors">
<td class="py-space-md px-space-lg font-semibold">24 Mei 2025</td>
<td class="py-space-md px-space-md">Auditorium Gedung AH</td>
<td class="py-space-md px-space-md font-medium">PT Bank Rakyat Indonesia (Persero) Tbk</td>
<td class="py-space-md px-space-md">Rapat Kerja Wilayah &amp; Awarding</td>
<td class="py-space-md px-space-md">08.00 - 15.00 WIB</td>
<td class="py-space-md px-space-lg text-right">
<span class="px-2 py-1 rounded bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm font-bold">Billing Terbayar</span>
</td>
</tr>
<tr class="hover:bg-surface-container-lowest transition-colors">
<td class="py-space-md px-space-lg font-semibold">01 Juni 2025</td>
<td class="py-space-md px-space-md">GOR Pertiwi (Indoor Sport)</td>
<td class="py-space-md px-space-md font-medium">Pengprov PBSI Jawa Timur</td>
<td class="py-space-md px-space-md">Kejuaraan Bulutangkis Antar Instansi</td>
<td class="py-space-md px-space-md">08.00 - 21.00 WIB</td>
<td class="py-space-md px-space-lg text-right">
<span class="px-2 py-1 rounded bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm font-bold">SK Rektor Terbit</span>
</td>
</tr>
</tbody>
</table>
</div>
</div>
</section>
<!-- FAQ Accordion Preview Section -->
<section class="w-full bg-surface-container-high py-space-xl">
<div class="max-w-[1440px] mx-auto px-gutter">
<div class="max-w-3xl mx-auto flex flex-col gap-space-lg">
<div class="text-center flex flex-col gap-1">
<span class="font-label-sm text-label-sm uppercase font-bold text-secondary tracking-wider">Pusat Informasi Sewa BMN</span>
<h3 class="font-headline-lg text-headline-lg font-bold text-on-surface">Pertanyaan Umum Mitra Eksternal</h3>
<p class="font-body-md text-body-md text-on-surface-variant">Ketentuan teknis operasional dan kebijakan pemanfaatan sarana Politeknik Negeri Malang.</p>
</div>
<div class="flex flex-col gap-space-sm">
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex flex-col gap-2">
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center justify-between">
<span>Berapa hari minimal pengajuan sebelum hari pelaksanaan acara?</span>
<span class="material-symbols-outlined text-secondary text-[20px]">expand_less</span>
</h4>
<p class="font-body-md text-body-md text-on-surface-variant">
              Untuk kelancaran verifikasi dokumen, penetapan billing SIMPONI, dan koordinasi pengamanan dengan pihak internal kampus maupun Kepolisian, surat permohonan wajib diunggah minimal 14 (empat belas) hari kerja sebelum tanggal pelaksanaan kegiatan.
            </p>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex flex-col gap-2">
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center justify-between">
<span>Bagaimana mekanisme pengembalian Jaminan Kebersihan &amp; Kerusakan (Deposit)?</span>
<span class="material-symbols-outlined text-secondary text-[20px]">expand_more</span>
</h4>
<p class="font-body-md text-body-md text-on-surface-variant">
              Dana jaminan Rp 5.000.000 akan ditransfer kembali secara utuh ke rekening bank mitra paling lambat 3x24 jam kerja setelah Berita Acara Pemeriksaan Fisik Gedung ditandatangani bersama Tim Sarpras tanpa temuan kerusakan aset atau sampah dekorasi tertinggal.
            </p>
</div>
<div class="p-space-md rounded-xl bg-surface-container-lowest shadow-sm flex flex-col gap-2">
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center justify-between">
<span>Apakah mitra diperbolehkan membawa katering dan vendor dekorasi dari luar?</span>
<span class="material-symbols-outlined text-secondary text-[20px]">expand_more</span>
</h4>
<p class="font-body-md text-body-md text-on-surface-variant">
              Ya, mitra bebas menggunakan vendor katering, sound system tambahan, maupun dekorasi eksternal berlisensi. Vendor eksternal diwajibkan mengikuti technical meeting bersama pengelola Graha Polinema paling lambat H-3 acara untuk penataan daya listrik dan titik pembuangan limbah.
            </p>
</div>
</div>
</div>
</div>
</section>
</div>
<script>
  // Simple interactive calculation logic
  document.addEventListener('DOMContentLoaded', () => {
    const gladiCheckbox = document.getElementById('gladiCheckbox');
    const sessionPackage = document.getElementById('sessionPackage');
    
    // Add real-time UI listener if required
    if(gladiCheckbox && sessionPackage) {
      gladiCheckbox.addEventListener('change', () => {
        // Toggle visual feedback
      });
    }
  });
</script></main><footer class="w-full bg-surface-container-low text-on-surface py-space-xl border-t border-outline-variant/40"><div class="max-w-[1440px] mx-auto px-gutter"><div class="grid grid-cols-1 md:grid-cols-4 gap-space-xl mb-space-xl"><div class="md:col-span-2 flex flex-col gap-space-sm"><div class="flex items-center gap-space-sm mb-space-xs"><span class="font-headline-md text-headline-md font-bold tracking-tight text-on-surface">SIFORA Polinema</span><span class="px-space-sm py-0.5 rounded-lg bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm">Portal Publik &amp; PNBP</span></div><p class="font-body-md text-body-md text-on-surface-variant max-w-lg">Sistem Informasi Reservasi dan Fasilitas Kampus Terpadu Politeknik Negeri Malang untuk penyelenggaraan kegiatan akademik, kemitraan BUMN/swasta, institusi pemerintahan, serta masyarakat umum.</p><div class="flex flex-col gap-1 mt-space-sm font-body-sm text-body-sm text-on-surface-variant"><span class="font-semibold text-on-surface">Alamat Resmi:</span><span>Jl. Soekarno Hatta No.9, Jatimulyo, Kec. Lowokwaru, Kota Malang, Jawa Timur 65141</span><span>Gedung Kantor Pusat Layanan &amp; Pengelolaan Aset PNBP Polinema</span></div></div><div class="flex flex-col gap-space-sm"><span class="font-headline-sm text-headline-sm font-semibold text-on-surface">Layanan Informasi Mitra</span><ul class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><li><a class="hover:text-secondary transition-colors" data-path="katalog-fasilitas" href="{{ route('fasilitas.index') }}">Daftar Gedung &amp; Aula Pertemuan</a></li><li><a class="hover:text-secondary transition-colors" data-path="cek-tarif-pnbp-dan-ketersediaan" href="{{ route('mitra.home') }}">Simulasi Tarif Sewa Resmi PNBP</a></li><li><a class="hover:text-secondary transition-colors" data-path="tata-cara-sewa-mitra" href="{{ route('mitra.home') }}">Pedoman Kerjasama &amp; Legalitas Mitra</a></li><li><a class="hover:text-secondary transition-colors" data-path="lacak-pengajuan-mitra" href="{{ route('mitra.track') }}">Monitoring Disposisi Permohonan</a></li><li><a class="hover:text-secondary transition-colors" data-path="verifikasi-sk" href="{{ route('verifikasi') }}">Autentikasi SK Izin Tempat Digital</a></li></ul></div><div class="flex flex-col gap-space-sm"><span class="font-headline-sm text-headline-sm font-semibold text-on-surface">Kontak &amp; Bantuan</span><div class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px] text-secondary">call</span><span>(0341) 404424 / 404425 Ext. 119</span></div><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px] text-secondary">mail</span><span>sarpras.pnbp@polinema.ac.id</span></div><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px] text-secondary">schedule</span><span>Senin - Jumat: 07.30 - 16.00 WIB</span></div></div><div class="mt-space-sm flex flex-col gap-1"><span class="font-label-md text-label-md font-semibold text-on-surface">Kanal Aduan Integritas</span><span class="font-body-sm text-body-sm text-on-surface-variant">WBS Polinema &amp; Layanan Aspirasi SP4N LAPOR</span></div></div></div><div class="pt-space-lg border-t border-outline-variant/30 flex flex-col md:flex-row items-center justify-between gap-space-md font-body-sm text-body-sm text-on-surface-variant"><p>© 2025 Politeknik Negeri Malang. Seluruh hak cipta dilindungi undang-undang.</p><div class="flex items-center gap-space-lg"><a class="hover:text-secondary transition-colors" href="#">Ketentuan Layanan Sewa PNBP</a><a class="hover:text-secondary transition-colors" href="#">Kebijakan Privasi Data Mitra</a><a class="hover:text-secondary transition-colors" href="#">Standar Operasional Prosedur (SOP)</a></div></div></div></footer>
@endsection

