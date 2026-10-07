@extends('layouts.sifora')

@section('title', "SIFORA Polinema - Portal Layanan Sewa & Fasilitas Mitra")
@section('bodyClass', "bg-background font-body-md text-on-surface antialiased")

@section('content')
<header class="fixed top-0 left-0 right-0 z-50 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="max-w-[1440px] mx-auto px-gutter"><div class="h-20 flex items-center justify-between gap-space-md"><div class="flex items-center gap-space-md shrink-0"><img alt="Brand logo. - Primary color: #0f172a
- Font: plusJakartaSans
- Mode: light
- Roundness: rounded-sm
" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/><div class="flex flex-col"><div class="flex items-center gap-space-sm"><span class="font-headline-sm text-headline-sm text-on-surface font-bold tracking-tight">SIFORA</span><span class="px-space-sm py-0.5 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm">Mitra</span></div></div></div><nav class="hidden lg:flex items-center gap-space-lg" data-active-classes="text-secondary font-semibold border-b-2 border-secondary py-2"><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="katalog-fasilitas" data-route-label="katalog fasilitas" href="{{ route('fasilitas.index') }}">Fasilitas</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="tata-cara-sewa-mitra" data-route-label="tata cara sewa mitra" href="{{ route('mitra.home') }}">Tata Cara Sewa</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="cek-tarif-pnbp-dan-ketersediaan" data-route-label="cek tarif pnbp &amp; ketersediaan" href="{{ route('mitra.home') }}">Tarif &amp; Jadwal</a><a aria-current="page" class="transition-colors text-secondary font-semibold border-b-2 border-secondary py-2" data-path="lacak-pengajuan-mitra" data-route-label="lacak pengajuan mitra" href="{{ route('mitra.track') }}">Lacak Pengajuan</a><a class="font-label-lg text-label-lg text-on-surface-variant hover:text-on-surface transition-colors py-2" data-path="verifikasi-sk" href="{{ route('verifikasi') }}">Verifikasi SK</a></nav><div class="flex items-center gap-space-sm shrink-0"><a class="inline-flex items-center justify-center px-space-md py-2 rounded-lg bg-secondary text-on-secondary hover:bg-on-secondary-fixed-variant font-label-md text-label-md transition-colors shadow-sm" data-path="masuk-akun-mitra" data-route-label="masuk akun mitra / sso" href="{{ route('login') }}">Masuk</a></div></div></div></header><main class="w-full pt-20 bg-background min-h-screen"><div class="flex flex-col w-full">
<!-- Interactive Style Fixes for Animations -->
<style>
    @keyframes shimmerPulse {
      0% { opacity: 0.45; }
      50% { opacity: 0.95; }
      100% { opacity: 0.45; }
    }
    .animate-shimmer {
      animation: shimmerPulse 1.8s cubic-bezier(0.4, 0, 0.6, 1) infinite;
    }
  </style>
<!-- Hero Tracking & Institutional Overview Section -->
<section class="relative w-full overflow-hidden bg-surface-container-low py-space-xl">
<div class="max-w-[1440px] mx-auto px-gutter relative z-10">
<!-- Breadcrumb & System State Metadata -->
<div class="flex flex-wrap items-center justify-between gap-space-sm mb-space-lg">
<div class="flex items-center gap-space-xs font-body-sm text-body-sm text-on-surface-variant">
<span class="flex items-center gap-1 hover:text-secondary cursor-pointer">
<span class="material-symbols-outlined text-[16px]">domain</span>
            Beranda Layanan
          </span>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="hover:text-secondary cursor-pointer">Portal Mitra PNBP</span>
<span class="material-symbols-outlined text-[14px]">chevron_right</span>
<span class="font-semibold text-secondary">Lacak Permohonan &amp; Spesifikasi UI State</span>
</div>
<div class="flex items-center gap-space-sm">
<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-highest text-on-primary-fixed-variant font-label-sm text-label-sm">
<span class="w-2 h-2 rounded-full bg-secondary-container animate-ping"></span>
            Node SIM-PNBP Online (v3.4.2)
          </span>
<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-highest text-on-surface-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px]">verified</span>
            ISO/IEC 27001 Certified
          </span>
</div>
</div>
<!-- Main Tracking Hero Grid -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg items-stretch">
<!-- Left: Search & Information Prompt -->
<div class="lg:col-span-5 flex flex-col justify-between bg-surface-container-lowest p-space-lg rounded-xl shadow-sm">
<div>
<div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm mb-space-md">
<span class="material-symbols-outlined text-[16px]">search_check</span>
              Lacak Pengajuan Mitra Eksternal
            </div>
<h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight mb-space-sm">
              Monitoring Transparan Izin &amp; Sewa Fasilitas
            </h1>
<p class="font-body-md text-body-md text-on-surface-variant mb-space-lg">
              Pantau disposisi permohonan sarana kampus Politeknik Negeri Malang secara real-time. Cukup masukkan kode registrasi pengajuan resmi untuk memeriksa tahapan verifikasi tarif PNBP, verifikasi legalitas, hingga penerbitan billing SIMPONI Kemenkeu.
            </p>
<!-- Search Form Component -->
<form class="flex flex-col gap-space-sm" id="trackingForm" onsubmit="event.preventDefault();">
<label class="font-label-md text-label-md text-on-surface-variant font-semibold" for="trackingInput">
                Nomor Registrasi Pengajuan Mitra
              </label>
<div class="relative flex items-center">
<span class="material-symbols-outlined absolute left-3 text-outline text-[20px]">pin</span>
<input class="w-full h-[46px] pl-10 pr-24 rounded-lg bg-surface text-on-surface font-body-md text-body-md shadow-sm outline-none transition-all placeholder:text-outline/70 focus:bg-surface-container-lowest" id="trackingInput" placeholder="Masukkan Nomor Registrasi Mitra (Contoh: #MITRA-PLNM-2025-042)" type="text" value="#MITRA-PLNM-2025-042"/>
<button class="absolute right-1.5 px-4 h-[36px] rounded-lg bg-secondary text-on-secondary font-label-md text-label-md hover:bg-on-secondary-fixed-variant transition-colors flex items-center gap-1 shadow-sm" type="button">
<span class="material-symbols-outlined text-[16px]">travel_explore</span>
                  Lacak
                </button>
</div>
<div class="flex items-center justify-between text-on-surface-variant font-body-sm text-body-sm mt-1">
<span>Format baku: <code class="bg-surface-container-high px-1.5 py-0.5 rounded text-on-surface font-mono">#MITRA-PLNM-YYYY-XXX</code></span>
<button class="text-secondary hover:underline font-label-sm" type="button">Butuh bantuan?</button>
</div>
</form>
</div>
<!-- Quick Service Metric Micro-strip -->
<div class="mt-space-lg pt-space-md bg-surface-container-low rounded-lg p-space-md grid grid-cols-3 gap-2 text-center">
<div>
<span class="font-display-mobile text-display-mobile font-bold text-secondary">2.4 jam</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Rata-rata Telaah</p>
</div>
<div>
<span class="font-display-mobile text-display-mobile font-bold text-on-surface">100%</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Tarif PNBP Baku</p>
</div>
<div>
<span class="font-display-mobile text-display-mobile font-bold text-secondary">SIMPONI</span>
<p class="font-body-sm text-body-sm text-on-surface-variant">Integrasi Billing</p>
</div>
</div>
</div>
<!-- Right: Active Status Card (High Density Card) -->
<div class="lg:col-span-7 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div>
<!-- Card Header Badge row -->
<div class="flex flex-wrap items-center justify-between gap-space-sm pb-space-md">
<div class="flex items-center gap-space-sm">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed flex items-center justify-center text-on-secondary-fixed-variant font-bold text-headline-sm">
                  GP
                </span>
<div>
<div class="flex items-center gap-2">
<span class="font-headline-sm text-headline-sm text-on-surface font-bold">#MITRA-PLNM-2025-042</span>
<span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 font-label-sm text-label-sm font-semibold">
                      Sedang Diproses
                    </span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">Diajukan oleh: PT Telkomsel Regional Jawa Timur</p>
</div>
</div>
<div class="flex items-center gap-2">
<button class="px-3 py-1.5 rounded-lg bg-surface-container text-on-surface font-label-sm text-label-sm hover:bg-surface-container-high transition-colors flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">print</span>
                  Lembar Disposisi
                </button>
<button class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary font-label-sm text-label-sm hover:bg-on-secondary-fixed-variant transition-colors flex items-center gap-1 shadow-sm">
<span class="material-symbols-outlined text-[16px]">receipt_long</span>
                  Rincian PNBP
                </button>
</div>
</div>
<!-- Facility Detail Spotlight -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md my-space-md bg-surface-container-low p-space-md rounded-lg">
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider block">Fasilitas Utama</span>
<span class="font-headline-sm text-headline-sm font-semibold text-on-surface">Graha Polinema</span>
<span class="font-body-sm text-body-sm text-on-surface-variant block">Auditorium &amp; Exhibition Hall</span>
</div>
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider block">Rencana Pelaksanaan</span>
<span class="font-headline-sm text-headline-sm font-semibold text-on-surface">15 - 16 Nov 2025</span>
<span class="font-body-sm text-body-sm text-on-surface-variant block">Grand Tech Expo &amp; Seminar 2025</span>
</div>
<div>
<span class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider block">Estimasi Billing SIMPONI</span>
<span class="font-headline-sm text-headline-sm font-semibold text-secondary">Rp 45.000.000</span>
<span class="font-body-sm text-body-sm text-on-surface-variant block">Tarif Sesuai PMK Aset Polinema</span>
</div>
</div>
<!-- Current Phase Callout Box -->
<div class="bg-surface-container-high p-space-md rounded-lg mb-space-lg flex items-start gap-space-md">
<span class="material-symbols-outlined text-secondary text-[28px] mt-0.5">pending_actions</span>
<div class="flex-1">
<span class="font-label-md text-label-md font-semibold text-on-surface block">
                  Status Saat Ini: Tahap 2  EMenunggu Verifikasi Tarif &amp; Dokumen Legalitas oleh Petugas Sarpras BAU
                </span>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                  Berkas proposal kemitraan, NPWP perusahaan, dan surat jaminan kebersihan sedang direviu oleh Kepala Bagian Administrasi Umum &amp; Perlengkapan. Dokumen telaah teknis dijadwalkan rampung dalam kurun 1x24 jam kerja.
                </p>
</div>
</div>
<!-- Detailed Timeline Process Tracker -->
<div class="relative mt-space-md">
<div class="grid grid-cols-1 md:grid-cols-5 gap-space-sm relative">
<!-- Step 1 (Completed) -->
<div class="flex flex-col relative">
<div class="flex items-center gap-2 mb-2">
<div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-bold text-[12px] shadow-sm">
<span class="material-symbols-outlined text-[16px]">check</span>
</div>
<span class="h-1 flex-1 bg-emerald-600 hidden md:block rounded"></span>
</div>
<span class="font-label-md text-label-md font-bold text-on-surface">1. Pengajuan</span>
<span class="font-body-sm text-body-sm text-emerald-700 font-medium">19 Okt 2025 (10.15 WIB)</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Formulir &amp; Dokumen Diunggah</span>
</div>
<!-- Step 2 (Active Current) -->
<div class="flex flex-col relative">
<div class="flex items-center gap-2 mb-2">
<div class="w-8 h-8 rounded-full bg-secondary text-on-secondary flex items-center justify-center font-bold text-[13px] shadow-sm animate-pulse">
                      2
                    </div>
<span class="h-1 flex-1 bg-surface-container-highest hidden md:block rounded"></span>
</div>
<span class="font-label-md text-label-md font-bold text-secondary">2. Telaah Legal</span>
<span class="font-body-sm text-body-sm text-secondary font-semibold">Sedang Berjalan</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">BAU Sarpras Polinema</span>
</div>
<!-- Step 3 (Pending) -->
<div class="flex flex-col relative">
<div class="flex items-center gap-2 mb-2">
<div class="w-8 h-8 rounded-full bg-surface-container-high text-on-surface-variant flex items-center justify-center font-bold text-[13px]">
                      3
                    </div>
<span class="h-1 flex-1 bg-surface-container-highest hidden md:block rounded"></span>
</div>
<span class="font-label-md text-label-md font-semibold text-on-surface-variant">3. Kode Billing</span>
<span class="font-body-sm text-body-sm text-outline">Menunggu Tahap 2</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">SIMPONI Kemenkeu</span>
</div>
<!-- Step 4 (Pending) -->
<div class="flex flex-col relative">
<div class="flex items-center gap-2 mb-2">
<div class="w-8 h-8 rounded-full bg-surface-container-high text-on-surface-variant flex items-center justify-center font-bold text-[13px]">
                      4
                    </div>
<span class="h-1 flex-1 bg-surface-container-highest hidden md:block rounded"></span>
</div>
<span class="font-label-md text-label-md font-semibold text-on-surface-variant">4. Verifikasi Kas</span>
<span class="font-body-sm text-body-sm text-outline">Menunggu Pembayaran</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Rekening Bendahara PNBP</span>
</div>
<!-- Step 5 (Pending) -->
<div class="flex flex-col relative">
<div class="flex items-center gap-2 mb-2">
<div class="w-8 h-8 rounded-full bg-surface-container-high text-on-surface-variant flex items-center justify-center font-bold text-[13px]">
                      5
                    </div>
</div>
<span class="font-label-md text-label-md font-semibold text-on-surface-variant">5. SK &amp; QR Pass</span>
<span class="font-body-sm text-body-sm text-outline">Tahap Final</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Akses Gerbang Graha</span>
</div>
</div>
</div>
</div>
<!-- Quick Actions Footer -->
<div class="mt-space-lg pt-space-sm flex flex-wrap items-center justify-between gap-space-sm">
<span class="font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1">
<span class="material-symbols-outlined text-[16px] text-secondary">update</span>
              Terakhir dimutakhirkan: Hari ini pukul 09:32 WIB oleh Petugas Admin BAU
            </span>
<div class="flex items-center gap-2">
<button class="px-3 py-1.5 rounded-lg bg-surface text-on-surface font-label-sm text-label-sm hover:bg-surface-container transition-colors">
                Unduh Riwayat Log (.JSON)
              </button>
<button class="px-3 py-1.5 rounded-lg bg-secondary text-on-secondary font-label-sm text-label-sm hover:bg-on-secondary-fixed-variant transition-colors">
                Hubungi PIC Sarpras BAU
              </button>
</div>
</div>
</div>
</div>
</div>
</section>
<!-- Comprehensive System Component Showcase Section -->
<section class="w-full py-space-xl bg-background">
<div class="max-w-[1440px] mx-auto px-gutter flex flex-col gap-space-xl">
<!-- Section Header -->
<div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md">
<div>
<div class="flex items-center gap-2 text-secondary font-label-md text-label-md mb-1 uppercase tracking-wider font-bold">
<span class="material-symbols-outlined text-[18px]">design_services</span>
            Katalog State Sistem &amp; Komponen Produksi SIFORA
          </div>
<h2 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">
            Spesifikasi State Komponen &amp; Responsivitas SIFORA
          </h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-3xl mt-1">
            Matriks komponen UI terstandarisasi untuk implementasi Laravel Blade &amp; Tailwind CSS. Mencakup penanganan empty state, skeleton loading, progress unggah dokumen sertifikasi, serta banner feedback operasional kampus.
          </p>
</div>
<!-- Filter/View Toggle Buttons -->
<div class="flex items-center bg-surface-container-high p-1 rounded-lg">
<button class="px-3 py-1.5 rounded-md bg-surface-container-lowest text-on-surface font-label-md text-label-md shadow-sm font-semibold">Semua Komponen</button>
<button class="px-3 py-1.5 rounded-md text-on-surface-variant hover:text-on-surface font-label-md text-label-md">States Kosong</button>
<button class="px-3 py-1.5 rounded-md text-on-surface-variant hover:text-on-surface font-label-md text-label-md">Feedback Alert</button>
</div>
</div>
<!-- PART A: Empty States Matrix -->
<div class="flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2.5 h-6 bg-secondary rounded-full"></span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">A. Empty States (State Kosong)</h3>
<span class="font-body-sm text-body-sm text-on-surface-variant">(4 Kasus Skenario Umum)</span>
</div>
<span class="font-label-sm text-label-sm bg-surface-container text-on-surface px-2.5 py-1 rounded-md">Blade Component: &lt;x-sifora-empty-state /&gt;</span>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-space-lg">
<!-- Empty State 1: Belum Ada Pengajuan -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between items-center text-center">
<div class="flex flex-col items-center">
<div class="w-16 h-16 rounded-2xl bg-surface-container-low flex items-center justify-center text-secondary mb-space-md">
<span class="material-symbols-outlined text-[36px]">folder_off</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mb-space-xs">Belum Ada Pengajuan</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-lg max-w-xs">
                Anda belum memiliki riwayat pengajuan peminjaman fasilitas di Polinema untuk periode aktif saat ini.
              </p>
</div>
<a class="w-full h-10 px-4 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md hover:bg-on-secondary-fixed-variant transition-colors flex items-center justify-center gap-1.5 shadow-sm" href="{{ route('mitra.home') }}">
<span class="material-symbols-outlined text-[18px]">add_circle</span>
              + Ajukan Peminjaman Sekarang
            </a>
</div>
<!-- Empty State 2: Tidak Ada Fasilitas Tersedia -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between items-center text-center">
<div class="flex flex-col items-center">
<div class="w-16 h-16 rounded-2xl bg-amber-50 flex items-center justify-center text-amber-700 mb-space-md">
<span class="material-symbols-outlined text-[36px]">domain_disabled</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mb-space-xs">Tidak Ada Fasilitas Tersedia</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-lg max-w-xs">
                Tidak ada slot fasilitas yang memenuhi kriteria filter tanggal dan kapasitas yang Anda pilih.
              </p>
</div>
<button class="w-full h-10 px-4 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors flex items-center justify-center gap-1.5">
<span class="material-symbols-outlined text-[18px]">filter_alt_off</span>
              Reset Filter Pencarian
            </button>
</div>
<!-- Empty State 3: Jadwal Kosong / Tidak Ada Booking -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between items-center text-center">
<div class="flex flex-col items-center">
<div class="w-16 h-16 rounded-2xl bg-emerald-50 flex items-center justify-center text-emerald-700 mb-space-md">
<span class="material-symbols-outlined text-[36px]">event_available</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mb-space-xs">Jadwal Kosong / Bebas</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-lg max-w-xs">
                Tidak ada reservasi yang tercatat untuk pekan ini. Semua slot ruangan siap diajukan untuk acara Anda.
              </p>
</div>
<button class="w-full h-10 px-4 rounded-lg bg-primary text-on-primary font-label-md text-label-md hover:bg-on-primary-fixed-variant transition-colors flex items-center justify-center gap-1.5 shadow-sm">
<span class="material-symbols-outlined text-[18px]">calendar_month</span>
              Lihat Jadwal Pekan Berikutnya
            </button>
</div>
<!-- Empty State 4: Tidak Ada Notifikasi -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between items-center text-center">
<div class="flex flex-col items-center">
<div class="w-16 h-16 rounded-2xl bg-surface-container flex items-center justify-center text-outline mb-space-md">
<span class="material-symbols-outlined text-[36px]">notifications_off</span>
</div>
<h4 class="font-headline-sm text-headline-sm font-bold text-on-surface mb-space-xs">Tidak Ada Notifikasi</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant mb-space-lg max-w-xs">
                Semua notifikasi disposisi dan pengingat jadwal telah dibaca bersih. Kotak masuk Anda rapi.
              </p>
</div>
<button class="w-full h-10 px-4 rounded-lg bg-surface-container text-on-surface font-label-md text-label-md hover:bg-surface-container-high transition-colors flex items-center justify-center gap-1.5">
<span class="material-symbols-outlined text-[18px]">refresh</span>
              Perbarui Laman
            </button>
</div>
</div>
</div>
<!-- PART B: Loading & Skeleton Loading States -->
<div class="flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2.5 h-6 bg-secondary-container rounded-full"></span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">B. Loading &amp; Skeleton Loaders</h3>
<span class="font-body-sm text-body-sm text-on-surface-variant">(Optimasi CLS &amp; Persepsi Respons Cepat)</span>
</div>
<span class="font-label-sm text-label-sm bg-surface-container text-on-surface px-2.5 py-1 rounded-md">Shimmer Animation Utility</span>
</div>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg">
<!-- Facility Card Skeleton (Col 5) -->
<div class="lg:col-span-4 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div>
<div class="flex items-center justify-between mb-space-md">
<span class="font-label-md text-label-md font-semibold text-on-surface">Skeleton Card Fasilitas</span>
<span class="font-label-sm text-label-sm text-on-surface-variant animate-pulse">Memuat Data...</span>
</div>
<!-- Skeleton Image Placeholder -->
<div class="w-full h-44 rounded-lg bg-surface-container-high animate-shimmer mb-space-md relative overflow-hidden">
<div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/30 to-transparent"></div>
</div>
<!-- Skeleton Title & Badge -->
<div class="flex items-center justify-between gap-2 mb-3">
<div class="h-6 w-3/5 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-5 w-16 bg-surface-container-high rounded-full animate-shimmer"></div>
</div>
<!-- Skeleton Metadata Chips -->
<div class="flex items-center gap-2 mb-space-md">
<div class="h-4 w-20 bg-surface-container rounded animate-shimmer"></div>
<div class="h-4 w-24 bg-surface-container rounded animate-shimmer"></div>
<div class="h-4 w-16 bg-surface-container rounded animate-shimmer"></div>
</div>
<!-- Skeleton Body Text -->
<div class="space-y-2 mb-space-lg">
<div class="h-3 w-full bg-surface-container rounded animate-shimmer"></div>
<div class="h-3 w-5/6 bg-surface-container rounded animate-shimmer"></div>
<div class="h-3 w-4/6 bg-surface-container rounded animate-shimmer"></div>
</div>
</div>
<!-- Skeleton Button -->
<div class="h-10 w-full bg-surface-container-high rounded-lg animate-shimmer"></div>
</div>
<!-- Table Skeleton Loader (Col 8) -->
<div class="lg:col-span-8 bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div>
<div class="flex items-center justify-between mb-space-md">
<div>
<span class="font-headline-sm text-headline-sm font-semibold text-on-surface block">
                    Skeleton Tabel Permohonan PNBP
                  </span>
<span class="font-body-sm text-body-sm text-on-surface-variant">
                    Placeholder asinkron saat fetch endpoint <code class="font-mono bg-surface-container px-1 py-0.5 rounded">/api/v1/mitra/submissions</code>
</span>
</div>
<div class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center animate-spin text-secondary">
<span class="material-symbols-outlined text-[18px]">progress_activity</span>
</div>
</div>
<!-- Mock Table Shell with pulsing bars -->
<div class="w-full overflow-hidden rounded-lg bg-surface">
<!-- Table Header -->
<div class="grid grid-cols-12 gap-2 bg-surface-container-low px-4 py-3 font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider font-semibold">
<div class="col-span-4">Pemohon / Mitra</div>
<div class="col-span-3">Fasilitas &amp; Gedung</div>
<div class="col-span-3">Tanggal Pelaksanaan</div>
<div class="col-span-2 text-right">Status Disposisi</div>
</div>
<!-- Skeleton Rows -->
<div class="divide-y divide-surface-container-low">
<!-- Row 1 -->
<div class="grid grid-cols-12 gap-2 px-4 py-3.5 items-center">
<div class="col-span-4 flex items-center gap-2.5">
<div class="w-7 h-7 rounded bg-surface-container-high animate-shimmer shrink-0"></div>
<div class="space-y-1.5 w-full">
<div class="h-3.5 w-4/5 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-1/2 bg-surface-container rounded animate-shimmer"></div>
</div>
</div>
<div class="col-span-3 space-y-1.5">
<div class="h-3.5 w-3/4 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-1/3 bg-surface-container rounded animate-shimmer"></div>
</div>
<div class="col-span-3 space-y-1.5">
<div class="h-3.5 w-2/3 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-1/2 bg-surface-container rounded animate-shimmer"></div>
</div>
<div class="col-span-2 flex justify-end">
<div class="h-6 w-20 bg-surface-container-high rounded-full animate-shimmer"></div>
</div>
</div>
<!-- Row 2 -->
<div class="grid grid-cols-12 gap-2 px-4 py-3.5 items-center">
<div class="col-span-4 flex items-center gap-2.5">
<div class="w-7 h-7 rounded bg-surface-container-high animate-shimmer shrink-0"></div>
<div class="space-y-1.5 w-full">
<div class="h-3.5 w-3/4 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-2/5 bg-surface-container rounded animate-shimmer"></div>
</div>
</div>
<div class="col-span-3 space-y-1.5">
<div class="h-3.5 w-2/3 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-1/4 bg-surface-container rounded animate-shimmer"></div>
</div>
<div class="col-span-3 space-y-1.5">
<div class="h-3.5 w-4/5 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-2/5 bg-surface-container rounded animate-shimmer"></div>
</div>
<div class="col-span-2 flex justify-end">
<div class="h-6 w-24 bg-surface-container-high rounded-full animate-shimmer"></div>
</div>
</div>
<!-- Row 3 -->
<div class="grid grid-cols-12 gap-2 px-4 py-3.5 items-center">
<div class="col-span-4 flex items-center gap-2.5">
<div class="w-7 h-7 rounded bg-surface-container-high animate-shimmer shrink-0"></div>
<div class="space-y-1.5 w-full">
<div class="h-3.5 w-4/5 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-3/5 bg-surface-container rounded animate-shimmer"></div>
</div>
</div>
<div class="col-span-3 space-y-1.5">
<div class="h-3.5 w-3/5 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-1/3 bg-surface-container rounded animate-shimmer"></div>
</div>
<div class="col-span-3 space-y-1.5">
<div class="h-3.5 w-1/2 bg-surface-container-high rounded animate-shimmer"></div>
<div class="h-2.5 w-1/3 bg-surface-container rounded animate-shimmer"></div>
</div>
<div class="col-span-2 flex justify-end">
<div class="h-6 w-20 bg-surface-container-high rounded-full animate-shimmer"></div>
</div>
</div>
</div>
</div>
</div>
<!-- Table Footer pagination mock -->
<div class="mt-space-md flex items-center justify-between">
<div class="h-4 w-32 bg-surface-container rounded animate-shimmer"></div>
<div class="flex gap-1">
<div class="h-7 w-7 bg-surface-container rounded animate-shimmer"></div>
<div class="h-7 w-7 bg-surface-container rounded animate-shimmer"></div>
<div class="h-7 w-7 bg-surface-container rounded animate-shimmer"></div>
</div>
</div>
</div>
</div>
</div>
<!-- PART C: File Upload States Matrix -->
<div class="flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2.5 h-6 bg-secondary rounded-full"></span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">C. File Upload States</h3>
<span class="font-body-sm text-body-sm text-on-surface-variant">(Alur Pengunggahan Legalitas &amp; Proposal)</span>
</div>
<span class="font-label-sm text-label-sm bg-surface-container text-on-surface px-2.5 py-1 rounded-md">Live Uploader Micro-UI</span>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-lg">
<!-- State 1: Uploading with Progress Bar -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div>
<div class="flex items-center justify-between mb-space-sm">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold">State: Sedang Mengunggah</span>
<span class="font-mono text-body-sm text-body-sm text-secondary font-semibold">68%</span>
</div>
<div class="flex items-start gap-space-sm mb-space-sm">
<div class="w-10 h-10 rounded-lg bg-surface-container-high flex items-center justify-center text-secondary shrink-0">
<span class="material-symbols-outlined text-[24px]">description</span>
</div>
<div class="flex-1 min-w-0">
<p class="font-label-md text-label-md font-semibold text-on-surface truncate">Proposal_DiesNatalis_2025.pdf</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">14.2 MB • Kecepatan 1.8 MB/s</p>
</div>
</div>
<!-- Progress bar indicator -->
<div class="w-full bg-surface-container-high h-2 rounded-full overflow-hidden mb-space-sm">
<div class="bg-secondary h-full rounded-full transition-all duration-300" style="width: 68%;"></div>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
                Mengunggah ke Object Storage Server Polinema... Harap jangan menutup jendela peramban.
              </p>
</div>
<div class="mt-space-md pt-space-xs flex justify-end">
<button class="px-3 py-1.5 rounded-lg bg-error-container text-on-error-container font-label-sm text-label-sm hover:opacity-90 transition-opacity flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">close</span>
                Batalkan Unggahan
              </button>
</div>
</div>
<!-- State 2: Upload Success & Verified -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div>
<div class="flex items-center justify-between mb-space-sm">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-emerald-800 font-bold">State: Unggah Berhasil</span>
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-800 font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px]">check_circle</span>
                  Valid
                </span>
</div>
<div class="flex items-start gap-space-sm mb-space-sm">
<div class="w-10 h-10 rounded-lg bg-emerald-50 flex items-center justify-center text-emerald-700 shrink-0">
<span class="material-symbols-outlined text-[24px]">verified</span>
</div>
<div class="flex-1 min-w-0">
<p class="font-label-md text-label-md font-semibold text-on-surface truncate">Surat_Pengantar_Direktur.pdf</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">1.8 MB • SHA-256 Validated</p>
</div>
</div>
<!-- Metadata checksum -->
<div class="bg-surface-container-low p-2 rounded text-[11px] font-mono text-on-surface-variant truncate mb-space-sm">
                Checksum: a48b9c2e01df7892fc54...
              </div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
                Dokumen telah dienkripsi dan disimpan pada repositori digital BAU Polinema.
              </p>
</div>
<div class="mt-space-md pt-space-xs flex items-center justify-end gap-2">
<button class="px-3 py-1.5 rounded-lg bg-surface-container text-on-surface font-label-sm text-label-sm hover:bg-surface-container-high transition-colors flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">visibility</span>
                Lihat
              </button>
<button class="px-3 py-1.5 rounded-lg bg-error-container text-on-error-container font-label-sm text-label-sm hover:opacity-90 transition-opacity flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">delete</span>
                Hapus
              </button>
</div>
</div>
<!-- State 3: Validation Error State -->
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col justify-between">
<div>
<div class="flex items-center justify-between mb-space-sm">
<span class="font-label-sm text-label-sm uppercase tracking-wider text-error font-bold">State: Validasi Gagal</span>
<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-error-container text-on-error-container font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[14px]">error</span>
                  Format Ditolak
                </span>
</div>
<div class="flex items-start gap-space-sm mb-space-sm">
<div class="w-10 h-10 rounded-lg bg-error-container flex items-center justify-center text-on-error-container shrink-0">
<span class="material-symbols-outlined text-[24px]">block</span>
</div>
<div class="flex-1 min-w-0">
<p class="font-label-md text-label-md font-semibold text-error truncate">Setup_Installer_Patch.exe</p>
<p class="font-body-sm text-body-sm text-on-surface-variant">24.5 MB • Tipe MIME Mencurigakan</p>
</div>
</div>
<!-- Error Box -->
<div class="bg-red-50 p-2.5 rounded-lg text-red-900 font-body-sm text-body-sm mb-space-sm">
<strong>Peringatan Keamanan:</strong> File format <code class="font-mono bg-red-100 px-1 rounded">.exe</code> tidak diizinkan. Harap unggah format PDF atau DOCX dengan ukuran maksimal 10MB.
              </div>
<p class="font-body-sm text-body-sm text-on-surface-variant">
                Sistem keamanan kampus otomatis memblokir file biner executable demi integritas server.
              </p>
</div>
<div class="mt-space-md pt-space-xs flex justify-end">
<button class="px-3 py-1.5 rounded-lg bg-primary text-on-primary font-label-md text-label-md hover:bg-on-primary-fixed-variant transition-colors flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">file_upload</span>
                Unggah Ulang File Baru
              </button>
</div>
</div>
</div>
</div>
<!-- PART D: Operational & Restriction Feedback Banners -->
<div class="flex flex-col gap-space-md">
<div class="flex items-center justify-between">
<div class="flex items-center gap-2">
<span class="w-2.5 h-6 bg-secondary-fixed-dim rounded-full"></span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">D. Operational &amp; Restriction Feedback Banners</h3>
<span class="font-body-sm text-body-sm text-on-surface-variant">(Komponen Banner Notifikasi Berbasis Severity)</span>
</div>
<span class="font-label-sm text-label-sm bg-surface-container text-on-surface px-2.5 py-1 rounded-md">Alert System Specification</span>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 gap-space-md">
<!-- Banner 1: Schedule Conflict (Warning Amber) -->
<div class="bg-amber-50 p-space-md rounded-xl flex items-start gap-space-md">
<span class="material-symbols-outlined text-amber-800 text-[28px] shrink-0 mt-0.5">event_busy</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-lg text-label-lg font-bold text-amber-900">Bentrok Jadwal Terdeteksi</span>
<span class="px-2 py-0.5 rounded bg-amber-200/60 text-amber-950 font-label-sm text-label-sm font-semibold">Severity: Warning</span>
</div>
<p class="font-body-sm text-body-sm text-amber-900 mt-1">
<strong>Graha Polinema</strong> telah dibooking oleh UKM Teater untuk gladi resik pada sesi malam tanggal yang sama (15 Nov 2025, 18.00 - 22.00 WIB).
              </p>
<div class="mt-space-sm flex items-center gap-space-sm">
<button class="px-3 py-1 rounded-lg bg-amber-800 text-white font-label-sm text-label-sm hover:bg-amber-900 transition-colors">
                  Pilih Slot Waktu Lain
                </button>
<button class="px-3 py-1 rounded-lg bg-transparent text-amber-950 font-label-sm text-label-sm hover:underline">
                  Lihat Matriks Kalender
                </button>
</div>
</div>
</div>
<!-- Banner 2: Maintenance Restriction (Lockout Red) -->
<div class="bg-red-50 p-space-md rounded-xl flex items-start gap-space-md">
<span class="material-symbols-outlined text-red-700 text-[28px] shrink-0 mt-0.5">handyman</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-lg text-label-lg font-bold text-red-950">Fasilitas Dikunci Otomatis (Lockout)</span>
<span class="px-2 py-0.5 rounded bg-red-200/60 text-red-950 font-label-sm text-label-sm font-semibold">Severity: Critical</span>
</div>
<p class="font-body-sm text-body-sm text-red-900 mt-1">
<strong>Gelanggang Olahraga (GOR)</strong> sedang dalam masa perawatan rutin lantai parket &amp; instalasi tata suara hingga 26 Okt 2025. Seluruh reservasi baru dinonaktifkan sementara.
              </p>
<div class="mt-space-sm flex items-center gap-space-sm">
<button class="px-3 py-1 rounded-lg bg-red-700 text-white font-label-sm text-label-sm hover:bg-red-800 transition-colors">
                  Lihat Jadwal Selesai Pemeliharaan
                </button>
<button class="px-3 py-1 rounded-lg bg-transparent text-red-950 font-label-sm text-label-sm hover:underline">
                  Ajukan Dispensasi Tertulis
                </button>
</div>
</div>
</div>
<!-- Banner 3: Application Approved Toast (Green Success) -->
<div class="bg-emerald-50 p-space-md rounded-xl flex items-start gap-space-md">
<span class="material-symbols-outlined text-emerald-700 text-[28px] shrink-0 mt-0.5">verified_user</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-lg text-label-lg font-bold text-emerald-950">Pengesahan Izin Berhasil!</span>
<span class="px-2 py-0.5 rounded bg-emerald-200/60 text-emerald-950 font-label-sm text-label-sm font-semibold">Severity: Success</span>
</div>
<p class="font-body-sm text-body-sm text-emerald-900 mt-1">
                Surat Izin Peminjaman <strong>#REQ-PLNM-1082</strong> telah diterbitkan dengan QR Gate Pass aktif. Anda dapat menunjukkan QR Pass kepada petugas keamanan di pos gerbang kampus.
              </p>
<div class="mt-space-sm flex items-center gap-space-sm">
<button class="px-3 py-1 rounded-lg bg-emerald-800 text-white font-label-sm text-label-sm hover:bg-emerald-900 transition-colors flex items-center gap-1">
<span class="material-symbols-outlined text-[16px]">qr_code</span>
                  Tampilkan QR Gate Pass
                </button>
<button class="px-3 py-1 rounded-lg bg-transparent text-emerald-950 font-label-sm text-label-sm hover:underline">
                  Unduh Salinan PDF
                </button>
</div>
</div>
</div>
<!-- Banner 4: Application Rejected Banner (Red Danger) -->
<div class="bg-surface-container-high p-space-md rounded-xl flex items-start gap-space-md">
<span class="material-symbols-outlined text-error text-[28px] shrink-0 mt-0.5">cancel</span>
<div class="flex-1">
<div class="flex items-center justify-between">
<span class="font-label-lg text-label-lg font-bold text-on-surface">Pengajuan Ditolak oleh Tim Verifikasi</span>
<span class="px-2 py-0.5 rounded bg-error text-white font-label-sm text-label-sm font-semibold">Severity: Rejected</span>
</div>
<p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
<strong>Catatan Auditor:</strong> Dokumen proposal tidak mencantumkan persetujuan pembina institusi serta kegiatan melampaui batas jam operasional kampus (maksimal pukul 22.00 WIB).
              </p>
<div class="mt-space-sm flex items-center gap-space-sm">
<button class="px-3 py-1 rounded-lg bg-primary text-on-primary font-label-sm text-label-sm hover:bg-on-primary-fixed-variant transition-colors">
                  Revisi Berkas &amp; Ajukan Ulang
                </button>
<button class="px-3 py-1 rounded-lg bg-surface text-on-surface font-label-sm text-label-sm hover:bg-surface-container transition-colors">
                  Konsultasi dengan BAU Sarpras
                </button>
</div>
</div>
</div>
</div>
</div>
<!-- PART E: Mobile & Responsive Layout Indicator -->
<div class="w-full bg-surface-container-lowest p-space-lg rounded-xl shadow-sm">
<div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-space-md pb-space-md">
<div>
<span class="font-label-sm text-label-sm uppercase tracking-wider text-secondary font-bold block mb-1">
              E. Desain Arsitektur &amp; Pedoman Responsif
            </span>
<h3 class="font-headline-md text-headline-md font-bold text-on-surface">
              Panduan Layout Multi-Device SIFORA Polinema
            </h3>
</div>
<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm">
<span class="material-symbols-outlined text-[16px]">devices</span>
            Adaptive Grid 8pt
          </span>
</div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-space-md pt-space-sm">
<!-- Breakpoint Desktop -->
<div class="bg-surface-container-low p-space-md rounded-lg">
<div class="flex items-center gap-2 mb-2 text-secondary">
<span class="material-symbols-outlined text-[20px]">desktop_windows</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Desktop (≥ 1280px)</span>
</div>
<ul class="space-y-1.5 font-body-sm text-body-sm text-on-surface-variant">
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Grid 12 Kolom dengan max container width 1440px
              </li>
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Sidebar administrasi sticky 260px untuk petugas BAU
              </li>
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Hover flyout &amp; dialog modal multi-step penagihan PNBP
              </li>
</ul>
</div>
<!-- Breakpoint Tablet -->
<div class="bg-surface-container-low p-space-md rounded-lg">
<div class="flex items-center gap-2 mb-2 text-secondary">
<span class="material-symbols-outlined text-[20px]">tablet</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Tablet (768px - 1279px)</span>
</div>
<ul class="space-y-1.5 font-body-sm text-body-sm text-on-surface-variant">
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Grid 8 Kolom dengan drawer navigasi yang dapat dilipat
              </li>
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Scroll horizontal terkontrol pada tabel data izin sewa
              </li>
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Touch target terstandarisasi minimum 44px
              </li>
</ul>
</div>
<!-- Breakpoint Mobile -->
<div class="bg-surface-container-low p-space-md rounded-lg">
<div class="flex items-center gap-2 mb-2 text-secondary">
<span class="material-symbols-outlined text-[20px]">smartphone</span>
<span class="font-label-md text-label-md font-bold text-on-surface">Mobile (&lt; 768px)</span>
</div>
<ul class="space-y-1.5 font-body-sm text-body-sm text-on-surface-variant">
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Fluid 4 Kolom dengan vertical stack order otomatis
              </li>
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                Bottom navigation sheet untuk pelacakan pemohon instan
              </li>
<li class="flex items-start gap-1.5">
<span class="material-symbols-outlined text-[14px] text-secondary mt-0.5">check</span>
                QR gate pass mode full-width mudah di-scan petugas pos
              </li>
</ul>
</div>
</div>
<div class="mt-space-md pt-space-sm flex flex-wrap items-center justify-between gap-space-sm font-body-sm text-body-sm text-on-surface-variant">
<span>Standar Pengkodean: Tailwind CSS v3.4+ • WAI-ARIA Accessible • High Contrast Compliant</span>
<div class="flex items-center gap-3">
<span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Passed WCAG AA</span>
<span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-full bg-secondary"></span> Blade Reusable Set</span>
</div>
</div>
</div>
</div>
</section>
<!-- Interactive Client-side Micro-interactions -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
      // Dynamic Tracking Form Demo Filter
      const trackingInput = document.getElementById('trackingInput');
      const trackingForm = document.getElementById('trackingForm');

      if (trackingForm && trackingInput) {
        trackingForm.addEventListener('submit', function(e) {
          e.preventDefault();
          const val = trackingInput.value.trim();
          if (!val) {
            alert('Silakan masukkan nomor registrasi permohonan.');
            return;
          }
          // Visual feedback pulse
          trackingInput.classList.add('ring-2', 'ring-secondary');
          setTimeout(() => {
            trackingInput.classList.remove('ring-2', 'ring-secondary');
          }, 800);
        });
      }
    });
  </script>
</div></main><footer class="w-full bg-surface-container-low text-on-surface py-space-xl border-t border-outline-variant/40"><div class="max-w-[1440px] mx-auto px-gutter"><div class="grid grid-cols-1 md:grid-cols-4 gap-space-xl mb-space-xl"><div class="md:col-span-2 flex flex-col gap-space-sm"><div class="flex items-center gap-space-sm mb-space-xs"><span class="font-headline-md text-headline-md font-bold tracking-tight text-on-surface">SIFORA Polinema</span><span class="px-space-sm py-0.5 rounded-lg bg-secondary-fixed text-on-secondary-fixed-variant font-label-sm text-label-sm">Portal Publik &amp; PNBP</span></div><p class="font-body-md text-body-md text-on-surface-variant max-w-lg">Sistem Informasi Reservasi dan Fasilitas Kampus Terpadu Politeknik Negeri Malang untuk penyelenggaraan kegiatan akademik, kemitraan BUMN/swasta, institusi pemerintahan, serta masyarakat umum.</p><div class="flex flex-col gap-1 mt-space-sm font-body-sm text-body-sm text-on-surface-variant"><span class="font-semibold text-on-surface">Alamat Resmi:</span><span>Jl. Soekarno Hatta No.9, Jatimulyo, Kec. Lowokwaru, Kota Malang, Jawa Timur 65141</span><span>Gedung Kantor Pusat Layanan &amp; Pengelolaan Aset PNBP Polinema</span></div></div><div class="flex flex-col gap-space-sm"><span class="font-headline-sm text-headline-sm font-semibold text-on-surface">Layanan Informasi Mitra</span><ul class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><li><a class="hover:text-secondary transition-colors" data-path="katalog-fasilitas" href="{{ route('fasilitas.index') }}">Daftar Gedung &amp; Aula Pertemuan</a></li><li><a class="hover:text-secondary transition-colors" data-path="cek-tarif-pnbp-dan-ketersediaan" href="{{ route('mitra.home') }}">Simulasi Tarif Sewa Resmi PNBP</a></li><li><a class="hover:text-secondary transition-colors" data-path="tata-cara-sewa-mitra" href="{{ route('mitra.home') }}">Pedoman Kerjasama &amp; Legalitas Mitra</a></li><li><a class="hover:text-secondary transition-colors" data-path="lacak-pengajuan-mitra" href="{{ route('mitra.track') }}">Monitoring Disposisi Permohonan</a></li><li><a class="hover:text-secondary transition-colors" data-path="verifikasi-sk" href="{{ route('verifikasi') }}">Autentikasi SK Izin Tempat Digital</a></li></ul></div><div class="flex flex-col gap-space-sm"><span class="font-headline-sm text-headline-sm font-semibold text-on-surface">Kontak &amp; Bantuan</span><div class="flex flex-col gap-space-xs font-body-sm text-body-sm text-on-surface-variant"><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px] text-secondary">call</span><span>(0341) 404424 / 404425 Ext. 119</span></div><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px] text-secondary">mail</span><span>sarpras.pnbp@polinema.ac.id</span></div><div class="flex items-center gap-space-xs"><span class="material-symbols-outlined text-[16px] text-secondary">schedule</span><span>Senin - Jumat: 07.30 - 16.00 WIB</span></div></div><div class="mt-space-sm flex flex-col gap-1"><span class="font-label-md text-label-md font-semibold text-on-surface">Kanal Aduan Integritas</span><span class="font-body-sm text-body-sm text-on-surface-variant">WBS Polinema &amp; Layanan Aspirasi SP4N LAPOR</span></div></div></div><div class="pt-space-lg border-t border-outline-variant/30 flex flex-col md:flex-row items-center justify-between gap-space-md font-body-sm text-body-sm text-on-surface-variant"><p>© 2025 Politeknik Negeri Malang. Seluruh hak cipta dilindungi undang-undang.</p><div class="flex items-center gap-space-lg"><a class="hover:text-secondary transition-colors" href="#">Ketentuan Layanan Sewa PNBP</a><a class="hover:text-secondary transition-colors" href="#">Kebijakan Privasi Data Mitra</a><a class="hover:text-secondary transition-colors" href="#">Standar Operasional Prosedur (SOP)</a></div></div></div></footer>
@endsection

