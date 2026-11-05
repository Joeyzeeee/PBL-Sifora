@php($active = $active ?? '')
<header class="sf-public-nav">
    <a href="{{ route('home') }}" class="sf-brand" aria-label="SIFORA Polinema">
        <span class="sf-brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <span class="sf-brand-copy"><strong>SIFORA</strong><small>Sistem Informasi Fasilitas &amp; Sarana</small></span>
    </a>
    <nav class="sf-public-nav-links" aria-label="Navigasi publik">
        <a @class(['is-active' => $active === 'home']) href="{{ route('home') }}">Beranda</a>
        <a @class(['is-active' => $active === 'fasilitas']) href="{{ route('fasilitas.index') }}">Fasilitas</a>
        <a href="{{ route('home') }}#alur-peminjaman">Panduan</a>
        <a href="{{ \App\Support\SafeRoute::to('peminjaman.track') }}">Lacak</a>
    </nav>
    <div class="sf-public-nav-actions">
        <a class="sf-button sf-button-light" href="{{ \App\Support\SafeRoute::to('verifikasi') }}">Verifikasi</a>
        <a class="sf-button sf-button-primary" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk</a>
    </div>
    <nav class="sf-public-mobile-links" aria-label="Navigasi publik mobile">
        <a @class(['is-active' => $active === 'home']) href="{{ route('home') }}">Beranda</a>
        <a @class(['is-active' => $active === 'fasilitas']) href="{{ route('fasilitas.index') }}">Fasilitas</a>
        <a href="{{ route('home') }}#alur-peminjaman">Panduan</a>
        <a href="{{ \App\Support\SafeRoute::to('peminjaman.track') }}">Lacak</a>
    </nav>
</header>
