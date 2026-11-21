@extends('layouts.sifora')

@section('title', 'SIFORA — Peminjaman Fasilitas Polinema')
@section('bodyClass', 'sf-landing-page font-body-md text-slate-800 antialiased')

@push('head')
    <meta name="description" content="SIFORA memudahkan sivitas akademika Polinema menemukan, memeriksa jadwal, dan mengajukan peminjaman fasilitas kampus.">
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}?v=1.4">
@endpush

@section('content')
@php($guestBorrowRestricted = app(\App\Support\StagingDemoMode::class)->shouldHideGrahaFromVisitor(request()))
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>

<div class="sf-landing-shell">
    @include('public.partials.header', ['active' => 'home'])

    <main id="main-content" class="sf-landing-main">
        <section id="beranda" class="sf-panel sf-hero" aria-labelledby="hero-title">
            <div class="sf-hero-copy">
                <h1 id="hero-title">Platform Peminjaman Fasilitas Polinema</h1>
                <p>Temukan fasilitas kampus, periksa ketersediaan jadwal, dan ajukan peminjaman dengan mudah melalui SIFORA.</p>
                <div class="sf-hero-actions">
                    @if($guestBorrowRestricted)
                        <a href="{{ \App\Support\SafeRoute::to('login') }}" class="sf-button sf-button-primary sf-button-large">Masuk untuk Mengajukan</a>
                    @else
                        <a href="{{ route('guest.booking.create') }}" class="sf-button sf-button-primary sf-button-large">Ajukan sebagai Tamu</a>
                    @endif
                    <a href="{{ route('fasilitas.index') }}" class="sf-button sf-button-light sf-button-large">Lihat Fasilitas</a>
                </div>
                <div class="sf-hero-stats" aria-label="Ringkasan layanan">
                    <div><strong>{{ $facilityCount }}</strong><span>Fasilitas aktif</span></div>
                    <div><strong>{{ $categoryCount }}</strong><span>Kategori</span></div>
                </div>
            </div>
            <div class="sf-hero-art" aria-hidden="true">
                <span class="sf-orb sf-orb-one"></span><span class="sf-orb sf-orb-two"></span><span class="sf-orb sf-orb-three"></span>
                <img src="{{ asset('images/mascot-siprima.png') }}?v=1.2" alt="Maskot SIPRIMA Polinema" class="sf-mascot-img" fetchpriority="high" loading="eager" width="567" height="671">
            </div>
        </section>

        <section id="fasilitas-unggulan" class="sf-panel sf-facilities" aria-labelledby="facilities-title">
            <div class="sf-section-heading">
                <div><span class="sf-section-label">Portofolio kampus</span><h2 id="facilities-title">Fasilitas Kampus Unggulan</h2><p>Cuplikan fasilitas aktif. Lihat katalog untuk detail dan jadwal penggunaannya.</p></div>
                <a href="{{ route('fasilitas.index') }}" class="sf-button sf-button-primary">Lihat Semua Fasilitas</a>
            </div>
            <form class="sf-search-bar" method="GET" action="{{ route('fasilitas.index') }}">
                <label class="sf-search-field"><span class="sf-search-icon" aria-hidden="true">⌕</span><span class="sr-only">Cari fasilitas</span><input type="search" name="q" placeholder="Cari nama atau lokasi fasilitas..."></label>
                <label class="sf-select-field"><span class="sr-only">Kategori fasilitas</span><select name="kategori"><option value="">Semua kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></label>
                <button class="sf-button sf-button-primary" type="submit">Cari fasilitas</button>
            </form>
            @if ($featured->isNotEmpty())
                <div class="sf-facility-grid">
                    @foreach ($featured as $facility)
                        @php($imageUrl = $facility->primaryImageUrl())
                        <article class="sf-facility-card">
                            <a class="sf-facility-image" href="{{ route('fasilitas.show', ['facility' => $facility->code]) }}" aria-label="Lihat detail {{ $facility->name }}">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="{{ $facility->name }}" loading="lazy" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                                    <span class="sf-building-placeholder" style="display: none;" aria-hidden="true">▦</span>
                                @else
                                    <span class="sf-building-placeholder" aria-hidden="true">▦</span>
                                @endif
                                <span class="sf-facility-category">{{ $facility->category?->name ?? 'Fasilitas' }}</span>
                            </a>
                            <div class="sf-facility-body">
                                <div class="sf-facility-title-row"><div><p><span aria-hidden="true">●</span>{{ $facility->location ?: 'Kampus Utama Polinema' }}</p><h3><a href="{{ route('fasilitas.show', ['facility' => $facility->code]) }}">{{ $facility->name }}</a></h3></div><span class="sf-status-dot" title="Fasilitas aktif"></span></div>
                                <div class="sf-facility-meta"><span><b>Kapasitas</b> {{ number_format($facility->capacity, 0, ',', '.') }} orang</span><span><b>Jam</b> {{ $facility->hoursLabel() }}</span></div>
                                <a class="sf-card-link" href="{{ route('fasilitas.show', ['facility' => $facility->code]) }}">Lihat Detail &amp; Jadwal</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="sf-empty-state"><span class="sf-empty-icon" aria-hidden="true">▦</span><h3>Belum ada fasilitas yang ditampilkan</h3><p>Daftar fasilitas aktif akan muncul di bagian ini.</p></div>
            @endif
        </section>

        <section class="sf-panel sf-cta" aria-labelledby="cta-title">
            <div><span class="sf-section-label">Mulai dari sini</span><h2 id="cta-title">Siap mengadakan kegiatan di Polinema?</h2><p>{{ $guestBorrowRestricted ? 'Pengajuan baru pada lingkungan pengujian ini digunakan oleh sivitas kampus melalui akun internal.' : 'Pihak eksternal dapat mengajukan tanpa akun. Sivitas kampus masuk dengan akun internal.' }}</p></div>
            <div class="sf-cta-actions">
                @unless($guestBorrowRestricted)<a class="sf-button sf-button-primary sf-button-large" href="{{ route('guest.booking.create') }}">Pinjam sebagai Tamu</a>@endunless
                <a class="sf-button sf-button-light sf-button-large" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk Internal</a>
            </div>
        </section>
    </main>

    @include('public.partials.footer')
</div>

@push('scripts')
@endpush
@endsection
