@extends('layouts.sifora')

@section('title', 'Panduan Peminjaman - SIFORA Polinema')
@section('bodyClass', 'sf-public-page antialiased')

@push('head')
    <meta name="description" content="Persyaratan dan tata cara peminjaman fasilitas Polinema melalui SIFORA.">
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
@endpush

@section('content')
@php($guestBorrowRestricted = app(\App\Support\StagingDemoMode::class)->shouldHideGrahaFromVisitor(request()))
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>
<div id="top" class="sf-public-shell">
    @include('public.partials.header', ['active' => 'panduan'])
    <main id="main-content" class="sf-public-main">
        <section class="sf-public-hero">
            <div>
                <span class="sf-section-label">Panduan layanan</span>
                <h1>Persyaratan &amp; tata cara peminjaman</h1>
                <p>Siapkan identitas, rencana kegiatan, dan jadwal. Pihak eksternal akan menerima PDF permohonan otomatis setelah mengirim formulir.</p>
            </div>
            <div class="sf-public-hero-art" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sf-guide-book-icon" aria-hidden="true">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path>
                </svg>
                <small>Panduan SIFORA</small>
            </div>
        </section>

        <section class="sf-guide-panel" aria-labelledby="requirements-heading">
            <div class="sf-guide-heading"><div><span class="sf-section-label">Sebelum mengajukan</span><h2 id="requirements-heading">Persyaratan peminjaman</h2><p>Pilih kategori yang sesuai dengan pemohon dan kegiatan Anda.</p></div><a class="sf-button sf-button-primary" href="{{ route('panduan.pdf') }}">Unduh panduan PDF</a></div>
            <div class="sf-guide-grid">
                <article class="sf-guide-card"><span class="material-symbols-outlined">badge</span><h3>Sivitas kampus</h3><ul><li>Akun mahasiswa atau pegawai aktif.</li><li>Nama kegiatan, tanggal, jam, dan jumlah peserta.</li><li>Proposal atau dokumen pendukung jika diperlukan.</li></ul></article>
                <article class="sf-guide-card"><span class="material-symbols-outlined">groups</span><h3>Organisasi mahasiswa</h3><ul><li>Ketua atau penanggung jawab organisasi aktif.</li><li>Proposal kegiatan dan rincian penggunaan fasilitas.</li><li>Persetujuan dosen pembimbing sesuai alur organisasi.</li></ul></article>
                <article class="sf-guide-card"><span class="material-symbols-outlined">business_center</span><h3>Pihak eksternal</h3><ul><li>Tidak perlu akun atau unggah PDF permohonan.</li><li>Isi identitas PIC, instansi, kegiatan, peserta, dan jadwal.</li><li>Sistem membuat PDF Form Permohonan setelah formulir dikirim.</li></ul></article>
            </div>
            <p class="sf-guide-note">Panduan ini menjelaskan alur di SIFORA. Ketentuan resmi tambahan dan tarif setiap fasilitas mengikuti informasi pada detail fasilitas serta keputusan pihak kampus.</p>
        </section>

        <section class="sf-guide-panel" aria-labelledby="flow-heading">
            <div class="sf-guide-heading"><div><span class="sf-section-label">Langkah demi langkah</span><h2 id="flow-heading">Alur peminjaman</h2><p>Setiap tahapan dapat dipantau dari halaman lacak pengajuan.</p></div></div>
            <ol class="sf-guide-flow">
                <li><strong>1. Cari fasilitas</strong><span>Jelajahi katalog, baca ketentuan, dan periksa slot hijau pada jadwal.</span></li>
                <li><strong>2. Pilih jenis pemohon</strong><span>Sivitas kampus masuk dengan akun internal; pihak eksternal mengajukan sebagai tamu tanpa akun.</span></li>
                <li><strong>3. Isi dan kirim pengajuan</strong><span>Lengkapi identitas, kegiatan, dan jadwal; periksa ringkasannya. PDF permohonan terbit otomatis saat submit.</span></li>
                <li><strong>4. Review dan pembayaran</strong><span>BAU meninjau pengajuan tamu. Jika disetujui dan fasilitas berbayar, selesaikan pembayaran melalui tautan lacak.</span></li>
                <li><strong>5. Pantau keputusan</strong><span>Simpan tautan lacak pribadi, unduh PDF permohonan, lalu unduh Surat Izin setelah proses selesai.</span></li>
            </ol>
            <div class="sf-guide-actions">
                <a class="sf-button sf-button-primary" href="{{ route('fasilitas.index') }}">Lihat katalog fasilitas</a>
                @if($guestBorrowRestricted)
                    <a class="sf-button sf-button-light" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk untuk mengajukan</a>
                @else
                    <a class="sf-button sf-button-light" href="{{ route('guest.booking.create') }}">Mulai pengajuan eksternal</a>
                @endif
            </div>
        </section>
    </main>
    @include('public.partials.footer')
</div>
@endsection
