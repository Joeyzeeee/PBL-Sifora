@extends('layouts.sifora')

@section('title', 'Katalog Fasilitas — SIFORA Polinema')
@section('bodyClass', 'sf-public-page antialiased')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
@endpush

@section('content')
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>
<div id="top" class="sf-public-shell">
    @include('public.partials.header', ['active' => 'fasilitas'])
    <main id="main-content" class="sf-public-main">
        <section class="sf-public-hero">
            <div>
                <a class="sf-back-link" href="{{ route('home') }}">← Kembali ke beranda</a>
                <span class="sf-section-label">Eksplorasi kampus</span>
                <h1>Katalog Fasilitas Kampus</h1>
                <p>Cari ruang dan sarana Polinema, lalu periksa ketersediaannya pada tanggal dan jam yang Anda inginkan.</p>
            </div>
            <div class="sf-public-hero-art" aria-hidden="true"><span>▦</span><small>Fasilitas Polinema</small></div>
        </section>

        <livewire:facilities.facility-catalog />

        <aside class="sf-help-card">
            <span class="sf-help-icon" aria-hidden="true">?</span>
            <div><strong>Butuh fasilitas khusus atau laboratorium teknik bersama?</strong><p>Hubungi Tim Layanan Rumah Tangga &amp; Sarpras Gedung Pusat Polinema pada jam operasional 07.30–16.00 WIB.</p></div>
        </aside>
    </main>
    @include('public.partials.footer')
</div>
@endsection
