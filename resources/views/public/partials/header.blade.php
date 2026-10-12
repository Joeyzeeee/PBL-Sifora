{{-- Header publik bersama (landing, katalog, detail). Variabel: $active = home|fasilitas|'' --}}
@php
    $active = $active ?? '';
    $on = 'px-3 py-2 transition-colors text-secondary font-bold bg-surface-container-low rounded-lg';
    $off = 'px-3 py-2 font-label-lg text-label-lg text-on-surface-variant hover:bg-surface-container hover:text-on-surface rounded-lg transition-colors';
@endphp
<header class="fixed top-0 left-0 right-0 z-50 bg-surface-container-lowest/95 backdrop-blur-md shadow-[0_1px_8px_rgba(0,0,0,0.04)]"><div class="h-[72px] max-w-[1440px] mx-auto px-margin-mobile lg:px-margin flex items-center justify-between gap-space-md"><a href="{{ route('home') }}" class="flex items-center gap-space-md flex-shrink-0">
    <img alt="Logo SIFORA Polinema" class="h-8 w-auto object-contain" src="{{ asset('assets/sifora/logo.png') }}"/>
    <div class="flex flex-col">
        <span class="font-headline-sm text-headline-sm text-on-surface leading-tight tracking-tight font-bold">SIFORA</span>
        <span class="font-label-sm text-label-sm text-on-surface-variant leading-none">Polinema</span>
    </div>
</a><nav class="hidden lg:flex items-center gap-space-xs" data-active-classes="text-secondary font-bold bg-surface-container-low rounded-lg">
    <a @if ($active === 'home') aria-current="page" @endif class="{{ $active === 'home' ? $on : $off }}" href="{{ route('home') }}">Beranda</a>
    <a @if ($active === 'fasilitas') aria-current="page" @endif class="{{ $active === 'fasilitas' ? $on : $off }}" href="{{ route('fasilitas.index') }}">Fasilitas</a>
    <a class="{{ $off }}" href="{{ route('home') }}#jadwal-ketersediaan">Ketersediaan</a>
    <a class="{{ $off }}" href="{{ route('home') }}#alur-peminjaman">Alur Pinjam</a>
    <a class="{{ $off }}" href="{{ \App\Support\SafeRoute::to('peminjaman.track') }}">Lacak Pengajuan</a>
    <a class="{{ $off }}" href="{{ \App\Support\SafeRoute::to('verifikasi') }}">Verifikasi Surat</a>
</nav><div class="flex items-center gap-space-sm flex-shrink-0"><a class="inline-flex items-center justify-center h-10 px-4 rounded-lg bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-secondary transition-colors shadow-sm" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk</a></div></div></header>
@push('scripts')
<script src="{{ asset('js/sifora/theme-nav.js') }}"></script>
@endpush