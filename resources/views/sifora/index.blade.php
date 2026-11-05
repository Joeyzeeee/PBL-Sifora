@extends('layouts.sifora')

@section('title', 'SIFORA — Peminjaman Fasilitas Polinema')
@section('bodyClass', 'sf-landing-page font-body-md text-slate-800 antialiased')

@push('head')
    <meta name="description" content="SIFORA memudahkan sivitas akademika Polinema menemukan, memeriksa jadwal, dan mengajukan peminjaman fasilitas kampus.">
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
@endpush

@section('content')
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>

<div class="sf-landing-shell">
    <header class="sf-clay-nav">
        <a href="#beranda" class="sf-brand" aria-label="SIFORA, kembali ke beranda">
            <span class="sf-brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
            <span class="sf-brand-copy"><strong>SIFORA</strong><small>Sistem Informasi Fasilitas &amp; Sarana</small></span>
        </a>
        <nav class="sf-main-nav" aria-label="Navigasi landing page">
            <a class="is-active" href="#beranda">Beranda</a>
            <a href="#alur-peminjaman">Panduan</a>
            <a href="#fasilitas-unggulan">Fasilitas</a>
        </nav>
        <div class="sf-nav-actions">
            @auth
                <a class="sf-button sf-button-primary" href="{{ \App\Support\SafeRoute::to('dashboard') }}">Dashboard</a>
            @else
                <a class="sf-button sf-button-light" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk</a>
                <a class="sf-button sf-button-primary sf-register-button" href="{{ \App\Support\SafeRoute::to('register') }}">
                    <span aria-hidden="true">＋</span><span>Daftar Akun</span>
                </a>
            @endauth
        </div>
        <nav class="sf-mobile-nav" aria-label="Navigasi landing page mobile">
            <a class="is-active" href="#beranda">Beranda</a>
            <a href="#alur-peminjaman">Panduan</a>
            <a href="#fasilitas-unggulan">Fasilitas</a>
        </nav>
    </header>

    <main id="main-content" class="sf-landing-main">
        <section id="beranda" class="sf-panel sf-hero" aria-labelledby="hero-title">
            <div class="sf-hero-copy">
                <span class="sf-eyebrow"><span></span> Layanan resmi sarana Polinema</span>
                <h1 id="hero-title">Kelola penggunaan fasilitas kampus dengan mudah</h1>
                <p>Temukan fasilitas, lihat ketersediaan jadwal, dan ajukan peminjaman secara transparan untuk kegiatan akademik, kemahasiswaan, maupun institusional.</p>
                <div class="sf-hero-actions">
                    <a href="{{ \App\Support\SafeRoute::to('login') }}" class="sf-button sf-button-primary sf-button-large">Masuk untuk Meminjam <span aria-hidden="true">→</span></a>
                    <a href="{{ route('fasilitas.index') }}" class="sf-button sf-button-light sf-button-large">Lihat fasilitas</a>
                </div>
                <div class="sf-hero-stats" aria-label="Ringkasan layanan">
                    <div><strong>{{ $facilityCount }}</strong><span>Fasilitas aktif</span></div>
                    <div><strong>{{ $categoryCount }}</strong><span>Kategori</span></div>
                    <div><strong>QR</strong><span>Surat terverifikasi</span></div>
                </div>
            </div>
            <div class="sf-hero-art" aria-hidden="true">
                <span class="sf-orb sf-orb-one"></span><span class="sf-orb sf-orb-two"></span><span class="sf-orb sf-orb-three"></span>
                <img src="{{ asset('assets/sifora/landing/building-calendar.webp') }}" alt="" fetchpriority="high">
            </div>
        </section>

        <section id="alur-peminjaman" class="sf-panel sf-guide" aria-labelledby="guide-title">
            <div class="sf-section-heading">
                <div><span class="sf-section-label">Proses sederhana</span><h2 id="guide-title">Alur Peminjaman</h2><p>Tiga langkah untuk mendapatkan izin penggunaan fasilitas kampus.</p></div>
                <a href="{{ \App\Support\SafeRoute::to('peminjaman.track') }}" class="sf-text-link">Lacak pengajuan <span aria-hidden="true">→</span></a>
            </div>
            <div class="sf-step-grid">
                <article class="sf-step-card"><span class="sf-step-number">1</span><span class="sf-step-icon" aria-hidden="true">⌕</span><h3>Pilih fasilitas &amp; jadwal</h3><p>Cari ruang atau sarana yang sesuai, lalu periksa slot waktu yang tersedia.</p></article>
                <article class="sf-step-card"><span class="sf-step-number">2</span><span class="sf-step-icon" aria-hidden="true">≡</span><h3>Ajukan peminjaman</h3><p>Masuk dengan akun Anda, lengkapi kegiatan, dan unggah dokumen pendukung.</p></article>
                <article class="sf-step-card"><span class="sf-step-number">3</span><span class="sf-step-icon" aria-hidden="true">✓</span><h3>Persetujuan &amp; surat izin</h3><p>Pantau persetujuan berjenjang dan terima surat izin resmi dengan kode QR.</p></article>
            </div>
        </section>

        <section id="fasilitas-unggulan" class="sf-panel sf-facilities" aria-labelledby="facilities-title">
            <div class="sf-section-heading">
                <div><span class="sf-section-label">Pilihan untuk kegiatan Anda</span><h2 id="facilities-title">Fasilitas Kampus Unggulan</h2><p>Jelajahi fasilitas aktif dan lihat detail jadwal penggunaannya.</p></div>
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
                                @if ($imageUrl)<img src="{{ $imageUrl }}" alt="{{ $facility->name }}" loading="lazy" onerror="this.remove()">@else<span class="sf-building-placeholder" aria-hidden="true">▦</span>@endif
                                <span class="sf-facility-category">{{ $facility->category?->name ?? 'Fasilitas' }}</span>
                            </a>
                            <div class="sf-facility-body">
                                <div class="sf-facility-title-row"><div><p><span aria-hidden="true">●</span>{{ $facility->location ?: 'Kampus Utama Polinema' }}</p><h3><a href="{{ route('fasilitas.show', ['facility' => $facility->code]) }}">{{ $facility->name }}</a></h3></div><span class="sf-status-dot" title="Fasilitas aktif"></span></div>
                                <div class="sf-facility-meta"><span><b>Kapasitas</b> {{ number_format($facility->capacity, 0, ',', '.') }} orang</span><span><b>Jam</b> {{ $facility->hoursLabel() }}</span></div>
                                <a class="sf-card-link" href="{{ route('fasilitas.show', ['facility' => $facility->code]) }}">Lihat detail &amp; jadwal <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="sf-empty-state"><span class="sf-empty-icon" aria-hidden="true">▦</span><h3>Belum ada fasilitas yang ditampilkan</h3><p>Daftar fasilitas aktif akan muncul di bagian ini.</p></div>
            @endif
        </section>

        <section class="sf-panel sf-cta" aria-labelledby="cta-title">
            <div><span class="sf-section-label">Mulai dari sini</span><h2 id="cta-title">Siap mengadakan kegiatan di Polinema?</h2><p>Masuk sebagai sivitas akademika atau buat akun untuk organisasi dan pihak eksternal.</p></div>
            <div class="sf-cta-actions"><a class="sf-button sf-button-primary sf-button-large" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk (NIM / NIP)</a><a class="sf-button sf-button-light sf-button-large" href="{{ \App\Support\SafeRoute::to('register') }}">Daftar sebagai pihak eksternal</a></div>
        </section>
    </main>

    <footer class="sf-landing-footer">
        <div class="sf-footer-brand"><span class="sf-brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><div><strong>SIFORA</strong><p>Sistem terpadu peminjaman fasilitas Politeknik Negeri Malang.</p></div></div>
        <div><strong>Layanan</strong><a href="{{ route('fasilitas.index') }}">Daftar fasilitas</a><a href="{{ \App\Support\SafeRoute::to('peminjaman.track') }}">Lacak pengajuan</a><a href="{{ \App\Support\SafeRoute::to('verifikasi') }}">Verifikasi surat</a></div>
        <div><strong>Politeknik Negeri Malang</strong><p>Jl. Soekarno Hatta No. 9<br>Malang, Jawa Timur 65141</p></div>
        <div class="sf-footer-bottom"><span>&copy; {{ date('Y') }} SIFORA Politeknik Negeri Malang.</span><a href="#beranda">Kembali ke atas ↑</a></div>
    </footer>
</div>

@push('scripts')
<script>
(() => {
    const links = [...document.querySelectorAll('.sf-main-nav a, .sf-mobile-nav a')];
    const sections = [...document.querySelectorAll('#beranda, #alur-peminjaman, #fasilitas-unggulan')];
    if (!('IntersectionObserver' in window)) return;
    const observer = new IntersectionObserver((entries) => {
        const current = entries.filter(entry => entry.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
        if (!current) return;
        links.forEach(link => { const active = link.getAttribute('href') === `#${current.target.id}`; link.classList.toggle('is-active', active); active ? link.setAttribute('aria-current', 'page') : link.removeAttribute('aria-current'); });
    }, { rootMargin: '-25% 0px -60% 0px', threshold: [0, .25, .5] });
    sections.forEach(section => observer.observe(section));
})();
</script>
@endpush
@endsection
