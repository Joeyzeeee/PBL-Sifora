@php($active = $active ?? '')
@php($borrowUrl = auth()->check() && ! auth()->user()->hasRole('external') ? \App\Support\SafeRoute::to('peminjaman.create') : route('guest.booking.create'))
@php($trackUrl = auth()->check() && ! auth()->user()->hasRole('external') ? \App\Support\SafeRoute::to('peminjaman.track') : route('guest.track.index'))
@php($guestBorrowRestricted = app(\App\Support\StagingDemoMode::class)->shouldHideGrahaFromVisitor(request()))
<header class="sf-clay-nav" id="top-nav">
    <a href="{{ route('home') }}" class="sf-brand" aria-label="SIFORA, kembali ke beranda">
        <img src="{{ asset('assets/sifora/logo.png') }}" alt="Logo SIFORA" class="sf-brand-logo">
        <span class="sf-brand-copy"><strong>SIFORA</strong><small>Sistem Informasi Fasilitas &amp; Sarana</small></span>
    </a>

    <!-- Desktop Navigation -->
    <nav class="sf-main-nav" aria-label="Navigasi utama">
        <a @class(['is-active' => $active === 'home']) href="{{ route('home') }}" @if($active === 'home') aria-current="page" @endif>Beranda</a>
        <details class="sf-nav-menu">
            <summary @class(['is-active' => $active === 'fasilitas']) @if($active === 'fasilitas') aria-current="page" @endif>Fasilitas</summary>
            <div class="sf-nav-submenu">
                <a href="{{ route('fasilitas.index') }}">Katalog Fasilitas</a>
                @if($guestBorrowRestricted)
                    <a class="sf-nav-restricted" href="{{ \App\Support\SafeRoute::to('login') }}" title="Masuk menggunakan akun internal">Pinjam Fasilitas <small>Masuk akun internal</small></a>
                @else
                    <a href="{{ $borrowUrl }}">Pinjam Fasilitas</a>
                @endif
            </div>
        </details>
        <a @class(['is-active' => $active === 'kalender']) href="{{ route('kalender') }}" @if($active === 'kalender') aria-current="page" @endif>Kalender</a>
        <a @class(['is-active' => $active === 'panduan']) href="{{ route('panduan') }}" @if($active === 'panduan') aria-current="page" @endif>Panduan</a>
        <a @class(['is-active' => $active === 'lacak']) href="{{ $trackUrl }}" @if($active === 'lacak') aria-current="page" @endif>Lacak</a>
    </nav>

    <!-- Nav Actions (Login + Mobile Hamburger Toggle) -->
    <div class="sf-nav-actions">
        @auth
            <a class="sf-button sf-button-primary sf-nav-login" href="{{ \App\Support\SafeRoute::to('dashboard') }}">Dashboard</a>
        @else
            <a class="sf-button sf-button-primary sf-nav-login" href="{{ \App\Support\SafeRoute::to('login') }}">Login</a>
        @endauth

        <button type="button" class="sf-hamburger-btn" id="sf-mobile-menu-toggle" aria-expanded="false" aria-controls="sf-mobile-drawer" aria-label="Buka menu navigasi">
            <span class="sf-hamburger-bar" aria-hidden="true"></span>
            <span class="sf-hamburger-bar" aria-hidden="true"></span>
            <span class="sf-hamburger-bar" aria-hidden="true"></span>
        </button>
    </div>

    <!-- Mobile Drawer (Collapsible via Hamburger) -->
    <div class="sf-mobile-drawer" id="sf-mobile-drawer" hidden>
        <nav class="sf-mobile-nav" aria-label="Navigasi utama mobile">
            <a @class(['is-active' => $active === 'home']) href="{{ route('home') }}" @if($active === 'home') aria-current="page" @endif>Beranda</a>
            <details class="sf-nav-menu">
                <summary @class(['is-active' => $active === 'fasilitas']) @if($active === 'fasilitas') aria-current="page" @endif>Fasilitas</summary>
                <div class="sf-nav-submenu">
                    <a href="{{ route('fasilitas.index') }}">Katalog Fasilitas</a>
                    @if($guestBorrowRestricted)
                        <a class="sf-nav-restricted" href="{{ \App\Support\SafeRoute::to('login') }}" title="Masuk menggunakan akun internal">Pinjam Fasilitas <small>Masuk akun internal</small></a>
                    @else
                        <a href="{{ $borrowUrl }}">Pinjam Fasilitas</a>
                    @endif
                </div>
            </details>
            <a @class(['is-active' => $active === 'kalender']) href="{{ route('kalender') }}" @if($active === 'kalender') aria-current="page" @endif>Kalender</a>
        <a @class(['is-active' => $active === 'panduan']) href="{{ route('panduan') }}" @if($active === 'panduan') aria-current="page" @endif>Panduan</a>
            <a @class(['is-active' => $active === 'lacak']) href="{{ $trackUrl }}" @if($active === 'lacak') aria-current="page" @endif>Lacak</a>
        </nav>
    </div>
</header>

<script>
    (function () {
        const toggle = document.getElementById('sf-mobile-menu-toggle');
        const drawer = document.getElementById('sf-mobile-drawer');
        if (!toggle || !drawer) return;

        function openDrawer() {
            toggle.setAttribute('aria-expanded', 'true');
            toggle.setAttribute('aria-label', 'Tutup menu navigasi');
            toggle.classList.add('is-active');
            drawer.removeAttribute('hidden');
        }

        function closeDrawer() {
            toggle.setAttribute('aria-expanded', 'false');
            toggle.setAttribute('aria-label', 'Buka menu navigasi');
            toggle.classList.remove('is-active');
            drawer.setAttribute('hidden', '');
        }

        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = toggle.getAttribute('aria-expanded') === 'true';
            if (isOpen) {
                closeDrawer();
            } else {
                openDrawer();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                closeDrawer();
                toggle.focus();
            }
        });

        document.addEventListener('click', function (e) {
            if (!drawer.contains(e.target) && !toggle.contains(e.target)) {
                closeDrawer();
            }
        });
    })();
</script>
