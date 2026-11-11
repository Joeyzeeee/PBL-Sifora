@php($active = $active ?? '')
@php($borrowUrl = auth()->check() && ! auth()->user()->hasRole('external') ? \App\Support\SafeRoute::to('peminjaman.create') : route('guest.booking.create'))
@php($trackUrl = auth()->check() && ! auth()->user()->hasRole('external') ? \App\Support\SafeRoute::to('peminjaman.track') : route('guest.track.index'))
<header class="sf-clay-nav">
    <a href="{{ route('home') }}" class="sf-brand" aria-label="SIFORA, kembali ke beranda">
        <span class="sf-brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <span class="sf-brand-copy"><strong>SIFORA</strong><small>Sistem Informasi Fasilitas &amp; Sarana</small></span>
    </a>
    <nav class="sf-main-nav" aria-label="Navigasi utama">
        <a @class(['is-active' => $active === 'home']) href="{{ route('home') }}" @if($active === 'home') aria-current="page" @endif>Beranda</a>
        <details class="sf-nav-menu">
            <summary @class(['is-active' => $active === 'fasilitas']) @if($active === 'fasilitas') aria-current="page" @endif>Fasilitas</summary>
            <div class="sf-nav-submenu"><a href="{{ route('fasilitas.index') }}">Katalog Fasilitas</a><a href="{{ $borrowUrl }}">Pinjam Fasilitas</a></div>
        </details>
        <a @class(['is-active' => $active === 'panduan']) href="{{ route('panduan') }}" @if($active === 'panduan') aria-current="page" @endif>Panduan</a>
        <a @class(['is-active' => $active === 'lacak']) href="{{ $trackUrl }}" @if($active === 'lacak') aria-current="page" @endif>Lacak</a>
        <a @class(['is-active' => $active === 'maintenance']) href="{{ route('maintenance.public.index') }}" @if($active === 'maintenance') aria-current="page" @endif>Laporan Maintenance</a>
    </nav>
    <div class="sf-nav-actions">
        @auth
            <a class="sf-button sf-button-primary" href="{{ \App\Support\SafeRoute::to('dashboard') }}">Dashboard</a>
        @else
            <a class="sf-button sf-button-light" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk Internal</a>
            <a class="sf-button sf-button-primary sf-register-button" href="{{ route('guest.booking.create') }}">Pinjam sebagai Tamu</a>
        @endauth
    </div>
    <nav class="sf-mobile-nav" aria-label="Navigasi utama mobile">
        <a @class(['is-active' => $active === 'home']) href="{{ route('home') }}" @if($active === 'home') aria-current="page" @endif>Beranda</a>
        <details class="sf-nav-menu">
            <summary @class(['is-active' => $active === 'fasilitas']) @if($active === 'fasilitas') aria-current="page" @endif>Fasilitas</summary>
            <div class="sf-nav-submenu"><a href="{{ route('fasilitas.index') }}">Katalog Fasilitas</a><a href="{{ $borrowUrl }}">Pinjam Fasilitas</a></div>
        </details>
        <a @class(['is-active' => $active === 'panduan']) href="{{ route('panduan') }}" @if($active === 'panduan') aria-current="page" @endif>Panduan</a>
        <a @class(['is-active' => $active === 'lacak']) href="{{ $trackUrl }}" @if($active === 'lacak') aria-current="page" @endif>Lacak</a>
        <a @class(['is-active' => $active === 'maintenance']) href="{{ route('maintenance.public.index') }}" @if($active === 'maintenance') aria-current="page" @endif>Laporan Maintenance</a>
    </nav>
</header>
