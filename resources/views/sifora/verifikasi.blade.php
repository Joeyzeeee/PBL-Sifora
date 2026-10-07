@extends('layouts.sifora')

@section('title', "SIFORA - Politeknik Negeri Malang")
@section('bodyClass', "bg-surface font-body-md text-on-surface antialiased")

@section('content')
<header class="fixed top-0 left-0 right-0 z-50 bg-surface-container-lowest/95 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-[72px] max-w-[1440px] mx-auto px-margin-mobile lg:px-margin flex items-center justify-between gap-space-md"><div class="flex items-center gap-space-md flex-shrink-0"><img alt="Logo SIFORA Polinema" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><span class="font-headline-sm text-headline-sm text-on-surface leading-tight tracking-tight font-bold">SIFORA</span><span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Polinema</span></div></div><nav class="hidden lg:flex items-center gap-space-xs" data-active-classes="text-secondary font-bold bg-surface-container-low rounded-lg"><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="beranda" href="{{ route('home') }}">Beranda</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="daftar-fasilitas" data-route-label="daftar fasilitas" href="{{ route('fasilitas.index') }}">Fasilitas</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="persetujuan-dokumen" data-route-label="persetujuan dokumen" href="{{ route('admin.approval') }}">Persetujuan</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="surat-izin-verifikasi" data-route-label="surat izin &amp; verifikasi" href="{{ route('surat-izin.show') }}">Surat Izin</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="cek-jadwal-ketersediaan" data-route-label="cek jadwal &amp; ketersediaan" href="{{ route('fasilitas.show') }}">Jadwal</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="alur-peminjaman" data-route-label="alur peminjaman" href="#">Alur Pinjam</a><a class="px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors" data-path="lacak-pengajuan" href="{{ route('peminjaman.track') }}">Lacak Pengajuan</a></nav><div class="flex items-center gap-space-sm flex-shrink-0"><details class="sf-drop sf-desktop-only"><summary><span>Bantuan</span><span class="material-symbols-outlined text-[18px]">expand_more</span></summary><div class="sf-drop-panel"><a class="hover:text-surface-bright transition-colors" data-path="panduan-sop" href="#">Panduan &amp; SOP</a><a class="hover:text-surface-bright transition-colors" data-path="layanan-bantuan" href="#">Layanan Bantuan</a></div></details><a class="inline-flex items-center justify-center h-10 px-4 rounded-lg bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-secondary transition-colors shadow-sm" data-path="login-sso" href="{{ route('admin.approval') }}">Portal Approval</a></div></div></header><main class="w-full pt-[72px] bg-surface"><div class="flex flex-col w-full">
<!-- Verification Context Header Section -->
<section class="relative w-full overflow-hidden bg-primary-container text-on-primary py-space-xl">
<div class="absolute inset-0 opacity-10 bg-[radial-gradient(#316bf3_1px,transparent_1px)] [background-size:20px_20px] pointer-events-none"></div>
<div class="relative max-w-[1440px] mx-auto px-margin-mobile lg:px-margin flex flex-col gap-space-md">
<!-- Breadcrumbs -->
<nav class="flex items-center gap-space-xs font-label-md text-label-md text-on-primary-container">
<a class="hover:text-surface-bright transition-colors flex items-center gap-1" data-path="beranda" href="{{ route('home') }}">
<span class="material-symbols-outlined text-[16px]">home</span> Beranda
        </a>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="text-surface-bright font-semibold">Portal Validasi Dokumen Digital</span>
</nav>
<!-- Main Portal Heading with Logo -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-space-lg pt-space-xs">
<div class="flex items-start md:items-center gap-space-md">
<div class="w-14 h-14 rounded-xl bg-surface-container-lowest p-2 shadow-md flex-shrink-0 flex items-center justify-center">
<img alt="Logo SIFORA Polinema Validasi" class="w-full h-full object-contain" src="{{ asset('assets/sifora/logo.png') }}"/>
</div>
<div class="flex flex-col">
<div class="inline-flex items-center gap-2 mb-1">
<span class="px-2 py-0.5 rounded-full text-label-sm font-label-sm bg-on-tertiary-container/30 text-tertiary-fixed font-bold tracking-wide">
                OTORISASI RESMI SATU PINTU
              </span>
<span class="text-label-sm font-label-sm text-on-primary-container font-mono">v2.4 - QR VALIDATOR</span>
</div>
<h1 class="font-headline-lg text-headline-lg font-bold text-surface-bright tracking-tight">
              Layanan Publik Verifikasi Dokumen &amp; Surat Izin SIFORA
            </h1>
<p class="font-body-md text-body-md text-on-primary-container max-w-2xl mt-0.5">
              Sistem verifikasi instan peminjaman fasilitas kampus untuk Petugas Keamanan (Satpam), Pengelola Gedung, dan Panitia Pelaksana di lingkungan Politeknik Negeri Malang.
            </p>
</div>
</div>
<div class="hidden lg:flex flex-col items-end text-right border-l border-outline/30 pl-6">
<span class="text-label-sm font-label-sm text-on-primary-container">POSKO VERIFIKASI DIGITAL</span>
<span class="text-headline-sm font-headline-sm text-surface-bright font-bold">SENTRAL POLINEMA</span>
<span class="inline-flex items-center gap-1 text-label-sm font-label-sm text-emerald-400 mt-1">
<span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> Server Database Aktif
          </span>
</div>
</div>
<!-- Quick Token & QR Lookup Bar -->
<div class="mt-space-sm bg-surface-container-lowest text-on-surface rounded-xl p-space-md shadow-xl max-w-4xl">
<form class="flex flex-col md:flex-row gap-space-sm" id="token-search-form" onsubmit="event.preventDefault(); switchVerificationState('valid');">
<div class="relative flex-grow">
<div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
<span class="material-symbols-outlined text-outline">qr_code_scanner</span>
</div>
<input class="w-full h-11 pl-10 pr-4 rounded-lg bg-surface-container-low font-headline-sm text-headline-sm font-mono text-on-surface uppercase focus:outline-none focus:bg-surface-container-lowest focus:ring-2 focus:ring-secondary transition-all" id="verification-token-input" placeholder="Ketik Token Registrasi / Pindai Kode QR Surat..." type="text" value="PLNM-SIP-2025-1082"/>
</div>
<div class="flex items-center gap-space-xs flex-shrink-0">
<button class="h-11 px-6 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg hover:bg-secondary-container transition-all flex items-center justify-center gap-2 shadow-sm font-semibold" type="submit">
<span class="material-symbols-outlined text-[20px]">verified</span>
              Cek Keaslian Berkas
            </button>
<button class="h-11 w-11 rounded-lg bg-surface-container-high text-on-secondary-fixed hover:bg-secondary-fixed flex items-center justify-center transition-colors" onclick="document.getElementById('verification-token-input').value='PLNM-SIP-2025-1082'; switchVerificationState('valid');" title="Reset Kode Standar" type="button">
<span class="material-symbols-outlined text-[20px]">restart_alt</span>
</button>
</div>
</form>
<div class="flex flex-wrap items-center justify-between gap-space-xs mt-3 pt-3 border-t border-surface-container-high font-label-sm text-label-sm text-on-surface-variant">
<span class="flex items-center gap-1.5">
<span class="material-symbols-outlined text-[16px] text-secondary">info</span>
            Kamera pemindai satpam mendukung standar format ISO/IEC 18004
          </span>
<div class="flex items-center gap-space-md">
<span>Contoh Token Valid: <strong class="text-on-surface font-mono">PLNM-SIP-2025-1082</strong></span>
<span>Kadaluarsa: <strong class="text-on-surface font-mono">PLNM-SIP-2025-0419</strong></span>
</div>
</div>
</div>
</div>
</section>
<!-- Interactive State Toggle Subheader (Simulation Bar) -->
<section class="w-full bg-surface-container-low py-3 border-b border-surface-container">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin flex flex-wrap items-center justify-between gap-space-sm">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[20px]">tune</span>
<span class="font-label-md text-label-md text-on-surface font-bold uppercase tracking-wider">Simulasi Skenario Lapangan:</span>
</div>
<div class="inline-flex rounded-lg bg-surface-container p-1 gap-1">
<button class="px-3.5 py-1.5 rounded-md font-label-md text-label-md font-semibold transition-all bg-surface-container-lowest text-secondary shadow-sm flex items-center gap-1.5" id="btn-tab-valid" onclick="switchVerificationState('valid')">
<span class="w-2 h-2 rounded-full bg-emerald-500"></span> Status Sah &amp; Valid
        </button>
<button class="px-3.5 py-1.5 rounded-md font-label-md text-label-md font-semibold text-on-surface-variant hover:text-on-surface transition-all flex items-center gap-1.5" id="btn-tab-expired" onclick="switchVerificationState('expired')">
<span class="w-2 h-2 rounded-full bg-amber-500"></span> Status Kadaluarsa (Expired)
        </button>
<button class="px-3.5 py-1.5 rounded-md font-label-md text-label-md font-semibold text-on-surface-variant hover:text-on-surface transition-all flex items-center gap-1.5" id="btn-tab-invalid" onclick="switchVerificationState('invalid')">
<span class="w-2 h-2 rounded-full bg-rose-600"></span> Status Palsu / Tak Ditemukan
        </button>
</div>
</div>
</section>
<!-- Content Container -->
<main class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-lg flex flex-col gap-space-lg">
<!-- STATE 1: SUCCESS VERIFICATION STATE (ACTIVE BY DEFAULT) -->
<div class="w-full flex flex-col lg:flex-row gap-space-lg transition-all duration-300" id="state-valid">
<!-- Primary Core Verification Column -->
<div class="w-full lg:w-8/12 flex flex-col gap-space-md">
<!-- Big Trust Badge Hero Card -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm border-l-8 border-emerald-500 flex flex-col gap-space-md">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-sm border-b border-surface-container-low">
<div class="flex items-center gap-space-sm">
<div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[32px]" style="font-variation-settings: 'FILL' 1;">verified</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-emerald-700 font-bold">Verifikasi Kriptografis Berhasil</span>
<h2 class="font-headline-lg text-headline-lg font-bold text-on-surface leading-tight text-emerald-800">
                  DOKUMEN ASLI &amp; TERVERIFIKASI SISTEM
                </h2>
</div>
</div>
<div class="inline-flex items-center gap-1 px-3 py-1 bg-emerald-100 text-emerald-800 rounded-full font-label-md text-label-md font-bold self-start sm:self-center">
<span class="material-symbols-outlined text-[16px]">check_circle</span> STATUS AKTIF
            </div>
</div>
<p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">
            Surat Izin Peminjaman Sarana Prasarana (SIP) ini sah, telah melewati rantai persetujuan resmi 3-tingkat, dan terdaftar resmi di basis data Biro Administrasi Umum &amp; Sarpras Politeknik Negeri Malang.
          </p>
<!-- Detail Meta Box Table -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-sm bg-surface-container-low rounded-lg p-space-md">
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase font-semibold">Nomor Surat Izin Resmi</span>
<span class="font-headline-sm text-headline-sm font-mono text-on-surface font-bold tracking-tight">1842/PL2/BAU/SARPRAS/SIP/X/2025</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase font-semibold">Kode Token Registrasi QR</span>
<span class="font-headline-sm text-headline-sm font-mono text-secondary font-bold">#REQ-PLNM-1082</span>
</div>
<div class="flex flex-col mt-1">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase font-semibold">Periode Keberlakuan Izin</span>
<span class="font-label-lg text-label-lg text-emerald-700 font-bold flex items-center gap-1">
<span class="material-symbols-outlined text-[18px]">calendar_today</span>
                AKTIF (Selasa, 28 Oktober 2025)
              </span>
</div>
<div class="flex flex-col mt-1">
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase font-semibold">Waktu Penerbitan Dokumen</span>
<span class="font-label-lg text-label-lg text-on-surface font-medium flex items-center gap-1">
<span class="material-symbols-outlined text-[18px]">schedule</span>
                20 Oktober 2025, Pukul 14.15 WIB
              </span>
</div>
</div>
</div>
<!-- Rincian Otorisasi Peminjaman (Satpam Operational Data) -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
<div class="flex items-center justify-between border-b border-surface-container pb-3">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[22px]">badge</span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">
                Rincian Otorisasi Peminjaman Fasilitas
              </h3>
</div>
<span class="px-2.5 py-0.5 rounded bg-surface-container-high text-on-secondary-fixed text-label-sm font-label-sm font-bold">
              PRIORITAS SATURASI TINGGI
            </span>
</div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-space-md">
<!-- Entitas Peminjam -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm uppercase tracking-wide text-on-surface-variant">Entitas Pemohon / Peminjam</span>
<span class="font-headline-sm text-headline-sm font-bold text-on-surface mt-1">
                Himpunan Mahasiswa Teknologi Informasi (HMTI)
              </span>
<span class="text-label-sm font-label-sm text-on-surface-variant mt-0.5">Organisasi Mahasiswa Intra Kampus</span>
</div>
<!-- PIC -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm uppercase tracking-wide text-on-surface-variant">Penanggung Jawab Lapangan (PIC)</span>
<div class="flex items-center gap-2 mt-1">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Rizky Pratama</span>
<span class="px-2 py-0.5 rounded text-label-sm font-label-sm bg-surface-container-highest text-on-surface font-mono">
                  NIM: 2241720099
                </span>
</div>
<span class="text-label-sm font-label-sm text-secondary font-semibold mt-0.5 flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">call</span> (+62) 812-3344-5566
              </span>
</div>
<!-- Fasilitas -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col sm:col-span-2">
<span class="text-label-sm font-label-sm uppercase tracking-wide text-on-surface-variant">Fasilitas Kampus yang Diizinkan</span>
<div class="flex items-center gap-2 mt-1">
<span class="material-symbols-outlined text-secondary">apartment</span>
<span class="font-headline-md text-headline-md font-bold text-on-surface">
                  Graha Polinema
                </span>
</div>
<p class="font-body-md text-body-md text-on-surface font-medium mt-1">
                Area Akses: <span class="bg-surface-container-high px-1.5 py-0.5 rounded text-on-secondary-fixed font-semibold">Grand Hall Lt. 1</span>, <span class="bg-surface-container-high px-1.5 py-0.5 rounded text-on-secondary-fixed font-semibold">Mezanin</span>, dan <span class="bg-surface-container-high px-1.5 py-0.5 rounded text-on-secondary-fixed font-semibold">Foyer Depan Parkir Barat</span>.
              </p>
</div>
<!-- Agenda -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm uppercase tracking-wide text-on-surface-variant">Nama Agenda / Kegiatan</span>
<span class="font-headline-sm text-headline-sm font-bold text-on-surface mt-1">
                Seminar Nasional &amp; Expo Teknologi Informasi 2025 (SEMNASTI)
              </span>
</div>
<!-- Rentang Waktu -->
<div class="p-3 bg-surface-container-low rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm uppercase tracking-wide text-on-surface-variant">Jadwal &amp; Rentang Waktu Acara</span>
<span class="font-headline-sm text-headline-sm font-bold text-on-surface mt-1">
                Selasa, 28 Oktober 2025
              </span>
<span class="text-label-md font-label-md text-secondary font-bold mt-0.5 flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">pace</span> 07.00 - 17.00 WIB (Durasi 10 Jam)
              </span>
</div>
</div>
<!-- Hak Akses Khusus Loading / Logistik -->
<div class="bg-secondary-fixed/50 p-space-md rounded-lg flex items-start gap-space-sm">
<span class="material-symbols-outlined text-secondary text-[24px] flex-shrink-0 mt-0.5">local_shipping</span>
<div class="flex flex-col">
<span class="font-label-md text-label-md text-on-secondary-fixed font-bold uppercase tracking-wider">
                Hak Akses Khusus Logistik &amp; Panggung (Disetujui BAU):
              </span>
<p class="font-body-md text-body-md text-on-secondary-fixed-variant font-medium mt-0.5">
                Diizinkan bongkar muatan truk sound system, dekorasi backdrop, dan peralatan vendor pada <strong>H-1 (Senin, 27 Okt 2025 mulai pukul 18.00 - 23.00 WIB)</strong> melalui Gerbang Barat Graha.
              </p>
</div>
</div>
</div>
<!-- Legal Approval Signatures (3-Tier Institutional Chain) -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-md">
<div class="flex items-center justify-between border-b border-surface-container pb-3">
<div class="flex items-center gap-2">
<span class="material-symbols-outlined text-secondary text-[22px]">history_edu</span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">
                Rantai Otorisasi &amp; Tanda Tangan Elektronik
              </h3>
</div>
<span class="font-label-sm text-label-sm text-emerald-700 bg-emerald-50 px-2 py-1 rounded font-bold">
              TEROTENTIKASI 3/3 TAHAP
            </span>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-sm">
<!-- Approver 1 -->
<div class="p-3.5 bg-surface-container-low rounded-lg flex flex-col justify-between">
<div>
<div class="flex items-center justify-between">
<span class="text-label-sm font-label-sm text-on-surface-variant font-semibold">Tahap 1: Pembina Ormawa</span>
<span class="material-symbols-outlined text-emerald-600 text-[18px]">verified</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-2 leading-tight">
                  Dr. Eng. Rosa Andrie Asmara, S.T., M.T.
                </h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Dosen Pembina HMTI</p>
</div>
<div class="mt-4 pt-2 border-t border-surface-container font-label-sm text-label-sm text-emerald-700 font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">check</span> Disetujui 19 Okt 2025
              </div>
</div>
<!-- Approver 2 -->
<div class="p-3.5 bg-surface-container-low rounded-lg flex flex-col justify-between">
<div>
<div class="flex items-center justify-between">
<span class="text-label-sm font-label-sm text-on-surface-variant font-semibold">Tahap 2: Koord. Sarpras</span>
<span class="material-symbols-outlined text-emerald-600 text-[18px]">verified</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-2 leading-tight">
                  Ir. Bambang Sugiarto, M.T.
                </h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Koordinator Sarana Prasarana BAU</p>
</div>
<div class="mt-4 pt-2 border-t border-surface-container font-label-sm text-label-sm text-emerald-700 font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">check</span> Disetujui 20 Okt 2025
              </div>
</div>
<!-- Approver 3 -->
<div class="p-3.5 bg-surface-container-low rounded-lg flex flex-col justify-between">
<div>
<div class="flex items-center justify-between">
<span class="text-label-sm font-label-sm text-on-surface-variant font-semibold">Tahap 3: Pimpinan Kampus</span>
<span class="material-symbols-outlined text-emerald-600 text-[18px]">verified</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mt-2 leading-tight">
                  Dr. Eng. Anggit Murdani, S.T., M.Eng.
                </h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">Wakil Direktur III Bidang Kemahasiswaan</p>
</div>
<div class="mt-4 pt-2 border-t border-surface-container font-label-sm text-label-sm text-emerald-700 font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px]">done_all</span> Otorisasi Final 20 Okt 2025
              </div>
</div>
</div>
</div>
</div>
<!-- Action Panel & Security Instructions Column -->
<div class="w-full lg:w-4/12 flex flex-col gap-space-md">
<!-- POS SATPAM INSTRUCTION CARD -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm border-t-4 border-primary">
<div class="flex items-center gap-2 mb-3">
<span class="material-symbols-outlined text-primary text-[24px]">local_police</span>
<h3 class="font-headline-sm text-headline-sm font-bold text-on-surface">
              Instruksi Petugas Pos Jaga / Satpam
            </h3>
</div>
<div class="bg-surface-container-low p-3.5 rounded-lg mb-4 text-on-surface font-body-md text-body-md leading-relaxed">
<span class="font-bold text-on-surface block mb-1">Standard Prosedur Keamanan:</span>
            Izinkan panitia yang menggunakan tanda pengenal resmi (ID Card HMTI) dan kendaraan logistik pengangkut alat masuk ke area Graha Polinema sesuai jadwal. Periksa kelengkapan pemadam api darurat (APAR) serta pastikan tidak ada paku/kerusakan pada lantai Grand Hall. Segera hubungi piket pusat bila ada kendala.
          </div>
<div class="flex flex-col gap-2 font-label-sm text-label-sm text-on-surface-variant mb-4">
<div class="flex items-center justify-between">
<span>Posko Bertugas:</span>
<span class="font-bold text-on-surface">Pos Jaga Utama Gerbang Barat</span>
</div>
<div class="flex items-center justify-between">
<span>Status Pintu Graha:</span>
<span class="text-emerald-700 font-bold">Siap Buka Kunci (06.30 WIB)</span>
</div>
<div class="flex items-center justify-between">
<span>Batas Akhir Pemakaian:</span>
<span class="font-bold text-rose-700">17.00 WIB (Toleransi 30 Menit)</span>
</div>
</div>
<div class="flex flex-col gap-space-xs">
<a class="w-full h-11 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg hover:bg-on-surface-variant flex items-center justify-center gap-2 transition-all font-semibold" href="#" onclick="alert('Mengunduh Salinan Dokumen Surat Izin Peminjaman (SIP) Polinema Format PDF Terotentikasi...'); return false;">
<span class="material-symbols-outlined text-[20px]">download</span>
              Unduh Salinan Surat Izin (PDF)
            </a>
<button class="w-full h-11 rounded-lg bg-surface-container-high text-on-secondary-fixed font-label-lg text-label-lg hover:bg-secondary-fixed flex items-center justify-center gap-2 transition-colors font-semibold" onclick="window.print()">
<span class="material-symbols-outlined text-[20px]">print</span>
              Cetak Bukti Verifikasi Pos Jaga
            </button>
</div>
</div>
<!-- Venue Inspection Checklist Widget -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm">
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface flex items-center gap-2">
<span class="material-symbols-outlined text-secondary">checklist</span>
            Checklist Serah Terima Fisik
          </h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Pengecekan fasilitas sebelum diserahkan kepada PIC HMTI:
          </p>
<div class="space-y-2 mt-2 font-label-md text-label-md">
<label class="flex items-center gap-2.5 p-2 rounded bg-surface-container-low cursor-pointer hover:bg-surface-container">
<input checked="" class="w-4 h-4 rounded text-secondary" type="checkbox"/>
<span>Kunci Utama Grand Hall &amp; Mezanin</span>
</label>
<label class="flex items-center gap-2.5 p-2 rounded bg-surface-container-low cursor-pointer hover:bg-surface-container">
<input checked="" class="w-4 h-4 rounded text-secondary" type="checkbox"/>
<span>Panel Listrik &amp; Breaker 50 KVA Graha</span>
</label>
<label class="flex items-center gap-2.5 p-2 rounded bg-surface-container-low cursor-pointer hover:bg-surface-container">
<input class="w-4 h-4 rounded text-secondary" type="checkbox"/>
<span>Fasilitas Sound System BMN &amp; Mic Wireless</span>
</label>
<label class="flex items-center gap-2.5 p-2 rounded bg-surface-container-low cursor-pointer hover:bg-surface-container">
<input class="w-4 h-4 rounded text-secondary" type="checkbox"/>
<span>AC Central &amp; Lampu Sorot Stage</span>
</label>
</div>
<div class="mt-2 text-right">
<span class="text-label-sm font-label-sm text-secondary font-semibold cursor-pointer hover:underline">
              Formulir Berita Acara Kerusakan (BAP) ↁE            </span>
</div>
</div>
<!-- Technical Telemetry & Cryptographic Seal -->
<div class="bg-surface-container-low rounded-xl p-space-md flex flex-col gap-2 font-mono text-label-sm text-label-sm text-on-surface-variant">
<div class="flex items-center justify-between text-on-surface font-sans font-bold">
<span class="flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-emerald-600">lock</span> Otentikasi Digital
            </span>
<span class="text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded text-[10px]">SHA-256 MATCH</span>
</div>
<p class="truncate text-[11px] bg-surface-container-lowest p-1.5 rounded">
            Hash: 8f4b23c91e102fa10243bfd82910fae13994ab92019cfa19024f
          </p>
<div class="text-[11px] flex justify-between">
<span>Algoritma: ECDSA-P256</span>
<span>Koneksi: SSL TLS 1.3</span>
</div>
</div>
</div>
</div>
<!-- STATE 2: EXPIRED VERIFICATION STATE (TOGGLEABLE) -->
<div class="hidden w-full flex-col gap-space-md transition-all duration-300" id="state-expired">
<div class="bg-surface-container-lowest rounded-xl p-space-xl shadow-sm border-l-8 border-amber-500 flex flex-col gap-space-md">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-sm border-b border-surface-container">
<div class="flex items-center gap-space-sm">
<div class="w-14 h-14 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[36px]" style="font-variation-settings: 'FILL' 1;">warning</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-amber-700 font-bold">Masa Berlaku Berakhir</span>
<h2 class="font-headline-lg text-headline-lg font-bold text-amber-900 leading-tight">
                ⚠ DOKUMEN TELAH KADALUARSA (EXPIRED)
              </h2>
</div>
</div>
<div class="inline-flex items-center gap-1 px-3 py-1 bg-amber-100 text-amber-800 rounded-full font-label-md text-label-md font-bold self-start sm:self-center">
<span class="material-symbols-outlined text-[16px]">history</span> TIDAK BERLAKU
          </div>
</div>
<div class="bg-amber-50 p-space-md rounded-lg text-amber-950 font-body-md text-body-md">
<strong>Perhatian Petugas Satpam:</strong> Surat Izin Peminjaman nomor registrasi <strong>#SIP-2025-0419</strong> telah melewati masa berlaku kegiatan pada tanggal <strong>12 Oktober 2025 (Pukul 22.00 WIB)</strong>. Akses masuk fasilitas Graha Polinema dan penggunaan sarana kampus untuk rombongan ini <u>DITOLAK / TIDAK DIIZINKAN</u>.
        </div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md mt-2">
<div class="bg-surface-container-low p-3.5 rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm text-on-surface-variant font-semibold">Nomor Berkas:</span>
<span class="font-headline-sm text-headline-sm font-mono text-on-surface mt-1">1204/PL2/BAU/SARPRAS/SIP/IX/2025</span>
</div>
<div class="bg-surface-container-low p-3.5 rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm text-on-surface-variant font-semibold">Organisasi Terdaftar:</span>
<span class="font-headline-sm text-headline-sm text-on-surface mt-1">UKM Musik Polinema</span>
</div>
<div class="bg-surface-container-low p-3.5 rounded-lg flex flex-col">
<span class="text-label-sm font-label-sm text-on-surface-variant font-semibold">Waktu Berakhir:</span>
<span class="font-headline-sm text-headline-sm text-rose-700 font-bold mt-1">12 Okt 2025 (6 Hari Lalu)</span>
</div>
</div>
<div class="flex items-center justify-between pt-4 border-t border-surface-container">
<span class="text-body-sm font-body-sm text-on-surface-variant">Bila pihak pemohon merasa telah memperpanjang izin, arahkan untuk konfirmasi langsung ke Biro Sarpras Gedung Pusat.</span>
<button class="px-4 py-2 bg-surface-container-high text-on-secondary-fixed rounded-lg text-label-md font-label-md font-bold hover:bg-secondary-fixed" onclick="switchVerificationState('valid')">
            Kembali ke Status Valid
          </button>
</div>
</div>
</div>
<!-- STATE 3: INVALID / FAKE / NOT FOUND (TOGGLEABLE) -->
<div class="hidden w-full flex-col gap-space-md transition-all duration-300" id="state-invalid">
<div class="bg-surface-container-lowest rounded-xl p-space-xl shadow-sm border-l-8 border-rose-600 flex flex-col gap-space-md">
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-space-sm pb-space-sm border-b border-surface-container">
<div class="flex items-center gap-space-sm">
<div class="w-14 h-14 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[36px]" style="font-variation-settings: 'FILL' 1;">gpp_bad</span>
</div>
<div class="flex flex-col">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-rose-700 font-bold">Peringatan Keamanan</span>
<h2 class="font-headline-lg text-headline-lg font-bold text-rose-900 leading-tight">
                ✁EDOKUMEN TIDAK TERDAFTAR ATAU KODE TIDAK VALID
              </h2>
</div>
</div>
<div class="inline-flex items-center gap-1 px-3 py-1 bg-rose-100 text-rose-800 rounded-full font-label-md text-label-md font-bold self-start sm:self-center">
<span class="material-symbols-outlined text-[16px]">dangerous</span> TIDAK SAH
          </div>
</div>
<div class="bg-rose-50 p-space-md rounded-lg text-rose-950 font-body-md text-body-md leading-relaxed">
<strong>Peringatan Pelanggaran:</strong> Nomor token atau QR Code yang dipindai tidak ditemukan sama sekali di dalam database repositori Surat Izin Sarpras Politeknik Negeri Malang. Indikasi dokumen rekayasa fisik atau barcode palsu. <u>Tahan pemegang berkas untuk identifikasi lebih lanjut di Pos Satpam Pusat</u>.
        </div>
<div class="p-space-md bg-surface-container-low rounded-lg flex flex-col md:flex-row items-center justify-between gap-space-md">
<div class="flex items-center gap-3">
<span class="material-symbols-outlined text-rose-600 text-[28px]">phone_in_talk</span>
<div class="flex flex-col">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Panggil Posko Keamanan Kampus Pusat</span>
<span class="text-body-sm font-body-sm text-on-surface-variant">Layanan Darurat 24 Jam Satuan Pengamanan Polinema</span>
</div>
</div>
<a class="px-5 py-2.5 bg-rose-600 text-white rounded-lg text-label-lg font-label-lg font-bold hover:bg-rose-700 transition-colors flex items-center gap-2" href="tel:0341404424">
<span class="material-symbols-outlined text-[18px]">call</span>
            Hubungi Ext 110 (Piket Satpam)
          </a>
</div>
<div class="pt-2 text-right">
<button class="px-4 py-2 bg-surface-container-high text-on-secondary-fixed rounded-lg text-label-md font-label-md font-bold hover:bg-secondary-fixed" onclick="switchVerificationState('valid')">
            Coba Kode Demo Valid Lagi
          </button>
</div>
</div>
</div>
<!-- Security & Institutional Integrity Legal Footer -->
<div class="w-full bg-surface-container-lowest rounded-xl p-space-lg shadow-sm border border-outline-variant/30 flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md">
<div class="flex items-center gap-space-sm max-w-2xl">
<div class="w-10 h-10 rounded-full bg-surface-container-high text-secondary flex items-center justify-center flex-shrink-0">
<span class="material-symbols-outlined text-[22px]">policy</span>
</div>
<div class="flex flex-col">
<span class="font-headline-sm text-headline-sm font-bold text-on-surface">Ketentuan Hukum &amp; Keabsahan Tanda Tangan Elektronik</span>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed mt-0.5">
            Tanda tangan elektronik ini diterbitkan secara mandiri untuk tata kelola administrasi internal Politeknik Negeri Malang berdasarkan UU ITE No. 11/2008 &amp; PP No. 71/2019. Segala pemalsuan tanda tangan akan ditindak sesuai hukum pidana dan kode etik kemahasiswaan.
          </p>
</div>
</div>
<div class="flex flex-col sm:flex-row items-center gap-space-sm w-full md:w-auto flex-shrink-0">
<div class="flex flex-col items-end text-right w-full sm:w-auto font-label-sm text-label-sm text-on-surface-variant">
<span>Helpdesk Sarpras: <strong>(0341) 404424 Ext 110</strong></span>
<span class="text-secondary font-mono">bmn-verifikasi@polinema.ac.id</span>
</div>
</div>
</div>
</main>
</div>
<script>
  function switchVerificationState(state) {
    const validEl = document.getElementById('state-valid');
    const expiredEl = document.getElementById('state-expired');
    const invalidEl = document.getElementById('state-invalid');

    const tabValid = document.getElementById('btn-tab-valid');
    const tabExpired = document.getElementById('btn-tab-expired');
    const tabInvalid = document.getElementById('btn-tab-invalid');

    const tokenInput = document.getElementById('verification-token-input');

    // Reset tab active designs
    const inactiveClasses = ['text-on-surface-variant', 'hover:text-on-surface'];
    const activeClasses = ['bg-surface-container-lowest', 'shadow-sm'];

    [tabValid, tabExpired, tabInvalid].forEach(tab => {
      tab.classList.remove('bg-surface-container-lowest', 'text-secondary', 'text-amber-800', 'text-rose-700', 'shadow-sm');
      tab.classList.add('text-on-surface-variant');
    });

    if (state === 'valid') {
      validEl.classList.remove('hidden');
      validEl.classList.add('flex');
      expiredEl.classList.add('hidden');
      invalidEl.classList.add('hidden');

      tabValid.classList.add('bg-surface-container-lowest', 'text-secondary', 'shadow-sm');
      tabValid.classList.remove('text-on-surface-variant');
      if (tokenInput) tokenInput.value = 'PLNM-SIP-2025-1082';
    } else if (state === 'expired') {
      validEl.classList.add('hidden');
      expiredEl.classList.remove('hidden');
      expiredEl.classList.add('flex');
      invalidEl.classList.add('hidden');

      tabExpired.classList.add('bg-surface-container-lowest', 'text-amber-800', 'shadow-sm');
      tabExpired.classList.remove('text-on-surface-variant');
      if (tokenInput) tokenInput.value = 'PLNM-SIP-2025-0419';
    } else if (state === 'invalid') {
      validEl.classList.add('hidden');
      expiredEl.classList.add('hidden');
      invalidEl.classList.remove('hidden');
      invalidEl.classList.add('flex');

      tabInvalid.classList.add('bg-surface-container-lowest', 'text-rose-700', 'shadow-sm');
      tabInvalid.classList.remove('text-on-surface-variant');
      if (tokenInput) tokenInput.value = 'RANDOM-UNKNOWN-CODE-99';
    }
  }
</script></main><footer class="w-full bg-surface-container-low shadow-[0_1px_8px_rgba(0,0,0,0.04)] mt-space-xl"><div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pt-space-xl pb-space-lg"><div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-gutter lg:gap-space-xl"><div class="flex flex-col gap-space-sm"><div class="flex items-center gap-space-sm"><img alt="Logo SIFORA Polinema" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><span class="font-headline-sm text-headline-sm text-on-surface font-bold">SIFORA</span></div><p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">Sistem Informasi Peminjaman Fasilitas Kampus terpadu untuk sivitas akademika Politeknik Negeri Malang.</p><div class="font-body-sm text-body-sm text-on-surface-variant flex flex-col gap-space-xs mt-space-xs"><span class="font-label-md text-label-md text-on-surface font-semibold">Bagian Umum &amp; Rumah Tangga</span><span>Kampus Utama Jl. Soekarno Hatta No. 9</span><span>Malang 65141, Jawa Timur</span></div></div><div class="flex flex-col gap-space-sm"><h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Layanan Fasilitas</h4><ul class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Graha Polinema</a></li><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Lapangan Futsal &amp; Basket</a></li><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Lapangan Bulutangkis</a></li><li><a class="hover:text-secondary transition-colors" data-path="daftar-fasilitas" href="{{ route('fasilitas.show') }}">Auditorium Gedung AH &amp; Pertamina</a></li></ul></div><div class="flex flex-col gap-space-sm"><h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Prosedur &amp; Persetujuan</h4><ul class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><li><a class="hover:text-secondary transition-colors" data-path="persetujuan-dokumen" href="{{ route('admin.approval') }}">Persetujuan Dokumen Kegiatan</a></li><li><a class="hover:text-secondary transition-colors" data-path="surat-izin-verifikasi" href="{{ route('surat-izin.show') }}">Surat Izin &amp; Rekomendasi Wadir</a></li><li><a class="hover:text-secondary transition-colors" data-path="panduan-sop" href="#">SOP Verifikasi Ormawa/Jurusan</a></li><li><a class="hover:text-secondary transition-colors" data-path="alur-peminjaman" href="#">Panduan Penggunaan SIFORA</a></li></ul></div><div class="flex flex-col gap-space-sm"><h4 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Kontak &amp; Operasional</h4><div class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><span>Senin - Jumat 07.30 - 16.00 WIB</span><span>helpdesk@polinema.ac.id</span><span>(+62) 341 404424</span></div><div class="mt-space-xs"><a class="inline-flex items-center text-label-md font-label-md text-secondary hover:text-on-secondary-fixed transition-colors gap-space-xs" data-path="layanan-bantuan" href="#"><span class="material-symbols-outlined text-[16px]">support_agent</span>Pusat Bantuan Kampus</a></div></div></div><div class="mt-space-xl pt-space-md border-t border-outline-variant/30 flex flex-col sm:flex-row items-center justify-between gap-space-sm font-label-sm text-label-sm text-on-surface-variant"><span>© 2025 SIFORA Politeknik Negeri Malang. Hak Cipta Dilindungi Undang-Undang.</span><div class="flex items-center gap-space-md"><a class="hover:text-on-surface transition-colors" data-path="panduan-sop" href="#">Privasi &amp; Kebijakan</a><a class="hover:text-on-surface transition-colors" data-path="panduan-sop" href="#">Ketentuan Layanan Sarpras</a></div></div></div></footer>
@endsection

