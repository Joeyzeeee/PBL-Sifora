@extends('layouts.sifora')

@section('title', "SIFORA - Politeknik Negeri Malang")
@section('bodyClass', "bg-surface font-body-md text-on-surface antialiased")

@section('content')
@include('public.partials.header', ['active' => 'home'])<main class="w-full pt-[72px] bg-surface"><div class="flex flex-col w-full">
<!-- HERO SECTION -->
<section class="relative w-full overflow-hidden bg-gradient-to-b from-surface-container-low via-surface to-surface pb-space-xl">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pt-space-lg lg:pt-space-xl">
<div class="grid grid-cols-1 lg:grid-cols-12 gap-space-lg lg:gap-space-xl items-center">
<!-- Left Column: Primary Copy & CTAs -->
<div class="lg:col-span-7 flex flex-col gap-space-md">
<!-- Announcement Chip -->
<div class="inline-flex items-center gap-space-xs px-3 py-1.5 rounded-full bg-secondary-fixed text-on-secondary-fixed text-label-md font-label-md w-fit shadow-sm">
<span class="material-symbols-outlined text-[16px] text-secondary">verified</span>
<span>Sistem Informasi Resmi Sarana &amp; Prasarana Kampus Polinema</span>
</div>
<!-- Main Value Proposition -->
<h1 class="font-display text-display text-on-surface tracking-tight leading-[1.15]">
            Peminjaman fasilitas kampus, <span class="text-secondary underline decoration-secondary/30 underline-offset-8">lebih mudah</span>, transparan, dan terintegrasi.
          </h1>
<p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl leading-relaxed">
            Layanan terpadu reservasi fasilitas Graha Polinema, aula serbaguna, auditorium, dan sarana olahraga indoor untuk kegiatan akademik, ormawa, serta acara institusional dengan validasi digital QR code.
          </p>
<!-- CTAs -->
<div class="flex flex-wrap items-center gap-space-sm pt-space-xs">
<a class="inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-secondary transition-all shadow-md hover:shadow-lg group" href="{{ route('fasilitas.index') }}">
<span>Lihat fasilitas</span>
<span class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">arrow_forward</span>
</a>
<a class="inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-surface-container-lowest text-on-surface font-label-lg text-label-lg hover:bg-surface-container transition-colors shadow-sm" href="{{ \App\Support\SafeRoute::to('login') }}">
<span class="material-symbols-outlined text-[18px] text-secondary">login</span>
<span>Masuk</span>
</a>
</div>
<!-- Quick Metrics Bar -->
<div class="grid grid-cols-3 gap-space-sm pt-space-md mt-space-xs">
<div class="flex flex-col p-3 rounded-lg bg-surface-container-lowest shadow-sm">
<span class="font-headline-md text-headline-md text-secondary font-bold">{{ $facilityCount }}</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Fasilitas Tersedia</span>
</div>
<div class="flex flex-col p-3 rounded-lg bg-surface-container-lowest shadow-sm">
<span class="font-headline-md text-headline-md text-secondary font-bold">{{ $categoryCount }}</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Kategori Fasilitas</span>
</div>
<div class="flex flex-col p-3 rounded-lg bg-surface-container-lowest shadow-sm">
<span class="font-headline-md text-headline-md text-secondary font-bold">QR</span>
<span class="font-label-sm text-label-sm text-on-surface-variant">Verifikasi Surat Izin</span>
</div>
</div>
</div>
<!-- Right Column: Interactive Admin Telemetry Widget -->
<div class="lg:col-span-5 relative">
<div class="relative bg-surface-container-lowest rounded-xl shadow-xl p-space-lg flex flex-col gap-space-md">
<!-- Widget Header -->
<div class="flex items-center justify-between">
<div class="flex items-center gap-space-xs">
<span class="w-3 h-3 rounded-full bg-secondary animate-pulse"></span>
<span class="font-headline-sm text-headline-sm text-on-surface">Pratinjau Ketersediaan</span>
</div>
<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-secondary-fixed text-on-secondary-fixed text-label-sm font-label-sm">
<span class="material-symbols-outlined text-[14px]">format_image_left</span>
                Sistem Aktif
              </span>
</div>
<!-- Mini Weekly Timeline Matrix -->
<div class="flex flex-col gap-space-xs bg-surface-container-low p-3 rounded-lg">
<div class="flex items-center justify-between text-label-sm font-label-sm text-on-surface-variant pb-1">
<span>Contoh tampilan jadwal</span>
<span class="text-secondary font-semibold">Kampus Utama Polinema</span>
</div>
<div class="grid grid-cols-7 gap-1 text-center">
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Sen</span>
<span class="text-label-md font-bold text-on-surface">20</span>
<span class="mt-1 w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Sel</span>
<span class="text-label-md font-bold text-on-surface">21</span>
<span class="mt-1 w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Rab</span>
<span class="text-label-md font-bold text-on-surface">22</span>
<span class="mt-1 w-2 h-2 rounded-full bg-error"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-secondary-container text-on-secondary-container rounded shadow-sm">
<span class="text-label-sm opacity-90">Kam</span>
<span class="text-label-md font-bold">23</span>
<span class="mt-1 w-2 h-2 rounded-full bg-surface-bright"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Jum</span>
<span class="text-label-md font-bold text-on-surface">24</span>
<span class="mt-1 w-2 h-2 rounded-full bg-secondary"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Sab</span>
<span class="text-label-md font-bold text-on-surface">25</span>
<span class="mt-1 w-2 h-2 rounded-full bg-error"></span>
</div>
<div class="flex flex-col items-center py-1.5 px-1 bg-surface-container-lowest rounded shadow-sm">
<span class="text-label-sm text-on-surface-variant">Min</span>
<span class="text-label-md font-bold text-on-surface">26</span>
<span class="mt-1 w-2 h-2 rounded-full bg-error"></span>
</div>
</div>
<div class="flex items-center justify-between text-label-sm text-on-surface-variant pt-1 px-1">
<span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-secondary"></span> Tersedia</span>
<span class="flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-error"></span> Terisi</span>
</div>
</div>
<!-- Live Tracking Progress Card -->
<div class="p-3.5 bg-surface-container-lowest rounded-lg shadow-sm flex flex-col gap-space-xs">
<div class="flex items-center justify-between">
<span class="text-label-sm font-semibold uppercase tracking-wider text-secondary">Contoh Alur Pengajuan</span>
<span class="text-label-sm text-on-surface-variant">Ilustrasi</span>
</div>
<h4 class="font-headline-sm text-headline-sm text-on-surface line-clamp-1">Dari pengajuan hingga surat izin</h4>
<p class="font-body-sm text-body-sm text-on-surface-variant">Persetujuan berjenjang hingga surat izin ber-QR.</p>
<!-- Progress Steps -->
<div class="grid grid-cols-3 gap-2 mt-2 pt-2 border-t border-surface-container">
<div class="flex flex-col">
<span class="text-[10px] font-bold text-secondary uppercase">Tahap 1</span>
<span class="font-label-sm text-label-sm text-on-surface font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-secondary">check_circle</span>
                    Pengajuan
                  </span>
</div>
<div class="flex flex-col">
<span class="text-[10px] font-bold text-secondary uppercase">Tahap 2</span>
<span class="font-label-sm text-label-sm text-on-surface font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-secondary">check_circle</span>
                    Persetujuan
                  </span>
</div>
<div class="flex flex-col">
<span class="text-[10px] font-bold text-secondary uppercase">Tahap 3</span>
<span class="font-label-sm text-label-sm text-secondary font-semibold flex items-center gap-1">
<span class="material-symbols-outlined text-[14px] text-secondary">verified</span>
                    Surat Izin
                  </span>
</div>
</div>
</div>
<!-- QR Verification Teaser -->
<div class="flex items-center justify-between p-3 rounded-lg bg-surface-container-low text-on-surface">
<div class="flex items-center gap-space-xs">
<span class="material-symbols-outlined text-secondary text-[24px]">qr_code_scanner</span>
<div class="flex flex-col">
<span class="font-label-md text-label-md font-bold">Verifikasi Surat Izin QR</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">Otentikasi seketika oleh tim keamanan</span>
</div>
</div>
<a class="text-label-md font-label-md text-secondary hover:underline" data-path="verifikasi-surat-qr" href="{{ \App\Support\SafeRoute::to('verifikasi') }}">Periksa</a>
</div>
</div>
</div>
</div>
</div>
</section>
<!-- QUICK SEARCH / FILTER BAR -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin -mt-6 z-20">
<div class="bg-surface-container-lowest rounded-xl shadow-xl p-space-md lg:p-space-lg">
<form method="GET" action="{{ route('fasilitas.index') }}" class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-space-md items-end">
<div class="flex flex-col gap-1.5 lg:col-span-1">
<label for="h-kategori" class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-secondary">domain</span>Kategori</label>
<select id="h-kategori" name="kategori" class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30">
<option value="">Semua kategori</option>
@foreach ($categories as $cat)
<option value="{{ $cat->id }}">{{ $cat->name }}</option>
@endforeach
</select>
</div>
<div class="flex flex-col gap-1.5">
<label for="h-tanggal" class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-secondary">event</span>Tanggal</label>
<input id="h-tanggal" name="tanggal" type="date" min="{{ now()->format('Y-m-d') }}" class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
</div>
<div class="flex flex-col gap-1.5">
<label for="h-mulai" class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-secondary">schedule</span>Jam mulai</label>
<input id="h-mulai" name="mulai" type="time" class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
</div>
<div class="flex flex-col gap-1.5">
<label for="h-selesai" class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-secondary">schedule</span>Jam selesai</label>
<input id="h-selesai" name="selesai" type="time" class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
</div>
<div class="flex flex-col gap-1.5">
<label for="h-kapasitas" class="font-label-md text-label-md text-on-surface-variant flex items-center gap-1"><span class="material-symbols-outlined text-[16px] text-secondary">groups</span>Kapasitas minimum</label>
<select id="h-kapasitas" name="kapasitas" class="w-full h-11 px-3 bg-surface-container-low text-on-surface text-body-md font-body-md rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30">
<option value="">Berapa pun</option>
@foreach (\App\Models\Facility::CAPACITY_OPTIONS as $cap)
<option value="{{ $cap }}">≥ {{ number_format($cap, 0, ',', '.') }} orang</option>
@endforeach
</select>
</div>
<div>
<button class="w-full h-11 px-4 bg-secondary text-on-secondary hover:bg-on-secondary-fixed-variant rounded-lg font-label-lg text-label-lg flex items-center justify-center gap-space-xs transition-colors shadow-sm" type="submit">
<span class="material-symbols-outlined text-[20px]">search</span>
<span>Cek ketersediaan</span>
</button>
</div>
</form>
</div>
</section>
<!-- FEATURED FACILITIES (FASILITAS UNGGULAN KAMPUS) -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin pt-space-xl pb-space-lg" id="fasilitas-unggulan">
<div class="flex flex-col md:flex-row md:items-end justify-between gap-space-md mb-space-lg">
<div class="flex flex-col gap-space-xs">
<h2 class="font-headline-lg text-headline-lg text-on-surface">Fasilitas Utama Kampus Polinema</h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
          Ruang dan sarana untuk kegiatan akademik, organisasi mahasiswa, seminar, dan acara institusional.
        </p>
</div>
<a class="inline-flex items-center gap-space-xs text-secondary hover:text-on-secondary-fixed font-label-lg text-label-lg transition-colors flex-shrink-0" href="{{ route('fasilitas.index') }}">
<span>Lihat semua fasilitas ({{ $facilityCount }})</span>
<span class="material-symbols-outlined text-[18px]">arrow_forward</span>
</a>
</div>
@if ($dbError)
<div class="bg-error-container text-on-error-container rounded-xl p-space-lg flex items-start gap-space-sm" role="alert">
<span class="material-symbols-outlined">error</span>
<p class="font-body-md text-body-md">Data fasilitas belum dapat dimuat. Silakan muat ulang halaman beberapa saat lagi.</p>
</div>
@elseif ($featured->isEmpty())
<div class="bg-surface-container-lowest rounded-xl p-space-xl text-center shadow-sm">
<p class="font-headline-sm text-headline-sm text-on-surface">Belum ada fasilitas yang ditampilkan</p>
<p class="font-body-md text-body-md text-on-surface-variant">Fasilitas akan muncul di sini setelah ditambahkan oleh pengelola sarana.</p>
</div>
@else
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-space-lg">
@foreach ($featured as $facility)
@include('public.partials.facility-card', ['facility' => $facility])
@endforeach
</div>
@endif
</section>
<!-- HOW IT WORKS SECTION (ALUR PEMINJAMAN 4 LANGKAH) -->
<section class="w-full bg-surface-container-low py-space-xl mt-space-lg" id="alur-peminjaman">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin">
<div class="text-center max-w-2xl mx-auto mb-space-xl flex flex-col gap-space-xs">
<span class="font-label-md text-label-md font-bold text-secondary uppercase tracking-wider">Transparansi Prosedur</span>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Alur Peminjaman Cepat &amp; Transparan</h2>
<p class="font-body-md text-body-md text-on-surface-variant">
          Peminjaman sarana institusi kini tidak lagi membutuhkan tanda tangan manual berlembar-lembar. Semua terstruktur dalam 4 tahapan digital.
        </p>
</div>
<!-- Steps 4-Columns Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-md">
<!-- Step 1 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">01</span>
<span class="material-symbols-outlined text-secondary text-[28px]">search_check</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Pilih Fasilitas &amp; Cek Tanggal</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Eksplorasi katalog gedung, periksa kesesuaian kapasitas, fasilitas penunjang, dan jadwal kosong secara terbuka melalui kalender online.
          </p>
</div>
<!-- Step 2 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">02</span>
<span class="material-symbols-outlined text-secondary text-[28px]">upload_file</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Ajukan &amp; Unggah Berkas</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Masuk dengan SSO Polinema, isi rincian agenda, susunan panitia pelaksana, dan lampirkan softcopy proposal berformat resmi.
          </p>
</div>
<!-- Step 3 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">03</span>
<span class="material-symbols-outlined text-secondary text-[28px]">approval_delegation</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Persetujuan Berjenjang</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Sistem meneruskan berkas otomatis ke Pembina UKM/Ormawa, Kajur, hingga persetujuan akhir Kepala Bagian Umum &amp; Sarpras.
          </p>
</div>
<!-- Step 4 -->
<div class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm relative">
<div class="flex items-center justify-between">
<span class="w-10 h-10 rounded-lg bg-secondary-fixed text-on-secondary-fixed font-headline-sm text-headline-sm flex items-center justify-center font-bold">04</span>
<span class="material-symbols-outlined text-secondary text-[28px]">qr_code_2</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold pt-1">Surat Terbit &amp; Kode QR</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant">
            Dapatkan Surat Izin Penggunaan Fasilitas dengan stempel digital QR Code resmi untuk verifikasi keamanan pada hari acara.
          </p>
</div>
</div>
<!-- Download SOP Link -->
<div class="mt-space-lg text-center">
<a class="inline-flex items-center gap-space-xs font-label-lg text-label-lg text-secondary hover:underline" data-path="panduan-sop" href="#">
<span class="material-symbols-outlined text-[20px]">download_for_offline</span>
<span>Unduh Buku Panduan &amp; Format SOP Peminjaman Sarpras Polinema (.PDF)</span>
</a>
</div>
</div>
</section>
<!-- INTERACTIVE AVAILABILITY PREVIEW (CEK JADWAL REAL-TIME) -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-xl" id="jadwal-ketersediaan">
<div class="flex flex-col gap-space-xs mb-space-lg">
<h2 class="font-headline-lg text-headline-lg text-on-surface">Ketersediaan Hari Ini</h2>
<p class="font-body-md text-body-md text-on-surface-variant max-w-2xl">
          Status fasilitas saat ini berdasarkan jam operasional dan jadwal yang sudah terisi. Pilih tanggal dan jam tertentu di katalog untuk pemeriksaan lebih rinci.
        </p>
</div>
@if ($dbError)
<div class="bg-error-container text-on-error-container rounded-xl p-space-lg" role="alert">Status ketersediaan belum dapat dimuat.</div>
@elseif ($todayFacilities->isEmpty())
<div class="bg-surface-container-lowest rounded-xl p-space-lg text-on-surface-variant shadow-sm">Belum ada fasilitas untuk ditampilkan.</div>
@else
@php
    $statusView = [
        'open' => ['Tersedia sekarang', 'check_circle', 'text-secondary'],
        'in_use' => ['Sedang digunakan', 'event_busy', 'text-error'],
        'blocked' => ['Tidak tersedia', 'block', 'text-error'],
        'closed' => ['Di luar jam operasional', 'schedule', 'text-on-surface-variant'],
    ];
@endphp
<div class="bg-surface-container-lowest rounded-xl shadow-sm divide-y divide-outline-variant/30">
@foreach ($todayFacilities as $f)
@php [$label, $icon, $tone] = $statusView[$statusMap[$f->id] ?? 'open']; @endphp
<a href="{{ route('fasilitas.show', ['facility' => $f->code]) }}" class="flex items-center justify-between gap-space-md px-space-md py-space-sm hover:bg-surface-container-low transition-colors">
<div class="flex flex-col">
<span class="font-label-lg text-label-lg text-on-surface font-semibold">{{ $f->name }}</span>
<span class="font-body-sm text-body-sm text-on-surface-variant">{{ $f->hoursLabel() }}</span>
</div>
<span class="inline-flex items-center gap-1 font-label-md text-label-md {{ $tone }}"><span class="material-symbols-outlined text-[18px]">{{ $icon }}</span>{{ $label }}</span>
</a>
@endforeach
</div>
@endif
</section>
<!-- TRUST & INSTITUTIONAL SECURITY SECTION -->
<section class="w-full bg-surface-container-low py-space-xl">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin">
<div class="text-center max-w-2xl mx-auto mb-space-xl flex flex-col gap-space-xs">
<span class="font-label-md text-label-md font-bold text-secondary uppercase tracking-wider">Tata Kelola Terpercaya</span>
<h2 class="font-headline-lg text-headline-lg text-on-surface">Mengapa Menggunakan SIFORA Polinema?</h2>
<p class="font-body-md text-body-md text-on-surface-variant">
          Peningkatan transparansi penggunaan sarana dan prasarana kampus berbasis tata kelola teknologi informasi modern yang akuntabel.
        </p>
</div>
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-space-lg">
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">assignment_turned_in</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Persetujuan Bebas Kertas</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Tidak ada lagi berkas proposal hilang di meja birokrasi. Disposisi pimpinan dilakukan langsung via aplikasi.
          </p>
</div>
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">route</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Pelacakan Transparan</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Pemohon dapat memantau posisi pengajuan secara real-time dari HP tanpa perlu konfirmasi manual berulang kali.
          </p>
</div>
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">security</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Arsip Cloud Terenkripsi</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Riwayat pemakaian gedung, berita acara serah terima fasilitas, dan dokumen tersimpan permanen di cloud server Polinema.
          </p>
</div>
<div class="bg-surface-container-lowest p-space-lg rounded-xl shadow-sm flex flex-col gap-space-xs">
<div class="w-12 h-12 rounded-lg bg-secondary-fixed text-secondary flex items-center justify-center mb-1">
<span class="material-symbols-outlined text-[28px]">qr_code_scanner</span>
</div>
<h3 class="font-headline-sm text-headline-sm text-on-surface font-semibold">Otentikasi Surat QR Cepat</h3>
<p class="font-body-sm text-body-sm text-on-surface-variant leading-relaxed">
            Petugas keamanan dan juru kunci fasilitas cukup memindai barcode surat izin untuk memastikan keabsahan kegiatan.
          </p>
</div>
</div>
</div>
</section>
<!-- BOTTOM CALL-TO-ACTION (CTA) BANNER -->
<section class="w-full max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-xl">
<div class="relative rounded-xl overflow-hidden bg-primary-container text-on-primary p-space-lg md:p-space-xl shadow-xl flex flex-col lg:flex-row items-center justify-between gap-space-lg">
<div class="flex flex-col gap-space-xs text-center lg:text-left max-w-2xl">
<span class="font-label-md text-label-md text-secondary-fixed font-bold uppercase tracking-wider">Mulai dari sini</span>
<h2 class="font-headline-lg text-headline-lg text-surface-bright font-bold">Siap Mengadakan Kegiatan di Kampus Polinema?</h2>
<p class="font-body-md text-body-md text-on-primary-container leading-relaxed">
          Mahasiswa, dosen, dan pegawai Polinema masuk dengan NIM atau NIP. Pihak eksternal dapat mendaftar akun untuk mengajukan fasilitas yang terbuka bagi umum.
        </p>
</div>
<div class="flex flex-col sm:flex-row items-center gap-space-sm flex-shrink-0 w-full sm:w-auto">
<a class="w-full sm:w-auto inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg hover:bg-secondary-container transition-all shadow-md" href="{{ \App\Support\SafeRoute::to('login') }}">
<span class="material-symbols-outlined text-[20px]">login</span>
<span>Masuk (NIM / NIP)</span>
</a>
<a class="w-full sm:w-auto inline-flex items-center justify-center gap-space-xs h-12 px-6 rounded-lg bg-surface-container-lowest/10 hover:bg-surface-container-lowest/20 text-surface-bright font-label-lg text-label-lg transition-colors" href="{{ \App\Support\SafeRoute::to('register') }}">
<span class="material-symbols-outlined text-[20px]">person_add</span>
<span>Daftar sebagai pihak eksternal</span>
</a>
</div>
</div>
</section>
</div></main>@include('public.partials.footer')
@endsection

