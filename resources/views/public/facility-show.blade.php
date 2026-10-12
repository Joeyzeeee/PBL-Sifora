@extends('layouts.sifora')

@section('title', $facility->name.' - SIFORA Polinema')
@section('bodyClass', 'bg-surface font-body-md text-on-surface antialiased')

@section('content')
@include('public.partials.header', ['active' => 'fasilitas'])
@php
    $images = $facility->images;
    $primary = $images->first()?->url();
    $reasonText = [
        \App\Support\FacilityAvailability::REASON_CLOSED_HOURS => 'Di luar jam operasional fasilitas.',
        \App\Support\FacilityAvailability::REASON_BLOCKED => 'Fasilitas tidak dapat digunakan pada waktu tersebut.',
        \App\Support\FacilityAvailability::REASON_BOOKED => 'Sudah ada peminjaman lain pada waktu tersebut.',
    ];
    $apply = \App\Support\SafeRoute::to('peminjaman.create', array_filter([
        'fasilitas' => $facility->code,
        'tanggal' => request('tanggal'), 'mulai' => request('mulai'), 'selesai' => request('selesai'),
    ]));
@endphp
<main class="w-full pt-[72px] bg-surface">
<div class="max-w-[1440px] mx-auto px-margin-mobile lg:px-margin py-space-lg flex flex-col gap-space-lg">
    <nav aria-label="Breadcrumb" class="text-label-md font-label-md text-on-surface-variant">
        <a href="{{ route('home') }}" class="hover:text-secondary">Beranda</a> /
        <a href="{{ route('fasilitas.index') }}" class="hover:text-secondary">Fasilitas</a> /
        <span class="text-on-surface">{{ $facility->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-space-lg">
        {{-- Kolom utama --}}
        <div class="lg:col-span-2 flex flex-col gap-space-lg">
            <div class="relative h-72 md:h-96 w-full overflow-hidden rounded-xl bg-surface-container">
                <div class="absolute inset-0 flex items-center justify-center bg-gradient-to-br from-surface-container-low to-surface-container-high text-secondary/40">
                    <span class="material-symbols-outlined text-[96px]">domain</span>
                </div>
                @if ($primary)
                    <img src="{{ $primary }}" alt="{{ $facility->name }}" onerror="this.remove()" class="absolute inset-0 w-full h-full object-cover"/>
                @endif
            </div>
            @if ($images->count() > 1)
                <div class="grid grid-cols-4 gap-space-sm">
                    @foreach ($images->skip(1)->take(4) as $img)
                        <img src="{{ $img->url() }}" alt="Foto {{ $facility->name }}" loading="lazy" onerror="this.remove()" class="h-24 w-full object-cover rounded-lg bg-surface-container"/>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-col gap-space-sm">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-1 rounded-md bg-primary-container text-on-primary text-label-sm font-label-sm">{{ $facility->category?->name ?? 'Fasilitas' }}</span>
                    @if ($facility->allow_external)
                        <span class="px-2.5 py-1 rounded-md bg-secondary text-on-secondary text-label-sm font-label-sm">Terbuka untuk eksternal</span>
                    @else
                        <span class="px-2.5 py-1 rounded-md bg-surface-container text-on-surface-variant text-label-sm font-label-sm">Internal Polinema</span>
                    @endif
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight">{{ $facility->name }}</h1>
                @if ($facility->description)
                    <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed">{{ $facility->description }}</p>
                @endif
            </div>

            @if (filled($facility->terms))
                <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm">
                    <h2 class="font-headline-sm text-headline-sm text-on-surface mb-space-xs">Ketentuan penggunaan</h2>
                    <p class="font-body-md text-body-md text-on-surface-variant leading-relaxed whitespace-pre-line">{{ $facility->terms }}</p>
                </section>
            @endif
        </div>

        {{-- Kolom samping --}}
        <aside class="flex flex-col gap-space-lg">
            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Informasi</h2>
                <dl class="flex flex-col gap-space-sm text-body-md font-body-md">
                    @if ($facility->location)
                        <div class="flex gap-2"><span class="material-symbols-outlined text-[20px] text-secondary">pin_drop</span><div><dt class="text-label-sm font-label-sm text-on-surface-variant">Lokasi</dt><dd>{{ $facility->location }}</dd></div></div>
                    @endif
                    <div class="flex gap-2"><span class="material-symbols-outlined text-[20px] text-secondary">groups</span><div><dt class="text-label-sm font-label-sm text-on-surface-variant">Kapasitas</dt><dd>{{ number_format($facility->capacity, 0, ',', '.') }} orang</dd></div></div>
                    <div class="flex gap-2"><span class="material-symbols-outlined text-[20px] text-secondary">schedule</span><div><dt class="text-label-sm font-label-sm text-on-surface-variant">Jam operasional</dt><dd>{{ $facility->hoursLabel() }}</dd></div></div>
                    <div class="flex gap-2"><span class="material-symbols-outlined text-[20px] text-secondary">payments</span><div><dt class="text-label-sm font-label-sm text-on-surface-variant">Tarif</dt><dd>{{ $facility->priceLabel() }}</dd></div></div>
                </dl>
            </section>

            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm" id="cek-ketersediaan">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Cek ketersediaan</h2>
                <form method="GET" action="{{ route('fasilitas.show', ['facility' => $facility->code]) }}#cek-ketersediaan" class="grid grid-cols-1 gap-space-sm">
                    <div class="flex flex-col gap-1.5">
                        <label for="d-date" class="font-label-md text-label-md text-on-surface-variant">Tanggal</label>
                        <input id="d-date" name="tanggal" type="date" value="{{ request('tanggal') }}" min="{{ now()->format('Y-m-d') }}" class="w-full h-11 px-3 bg-surface-container-low rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                        @isset($windowErrors['date'])<p class="text-label-sm font-label-sm text-error" role="alert">{{ $windowErrors['date'] }}</p>@endisset
                    </div>
                    <div class="grid grid-cols-2 gap-space-sm">
                        <div class="flex flex-col gap-1.5">
                            <label for="d-start" class="font-label-md text-label-md text-on-surface-variant">Mulai</label>
                            <input id="d-start" name="mulai" type="time" value="{{ request('mulai') }}" class="w-full h-11 px-3 bg-surface-container-low rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                            @isset($windowErrors['start'])<p class="text-label-sm font-label-sm text-error" role="alert">{{ $windowErrors['start'] }}</p>@endisset
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <label for="d-end" class="font-label-md text-label-md text-on-surface-variant">Selesai</label>
                            <input id="d-end" name="selesai" type="time" value="{{ request('selesai') }}" class="w-full h-11 px-3 bg-surface-container-low rounded-lg focus:outline-none focus:ring-2 focus:ring-secondary/30"/>
                            @isset($windowErrors['end'])<p class="text-label-sm font-label-sm text-error" role="alert">{{ $windowErrors['end'] }}</p>@endisset
                        </div>
                    </div>
                    <button type="submit" class="h-11 px-4 rounded-lg bg-secondary text-on-secondary font-label-lg text-label-lg hover:bg-on-secondary-fixed-variant transition-colors">Periksa</button>
                </form>

                @if ($window)
                    @if ($reason === null)
                        <div class="rounded-lg bg-surface-container-low p-space-sm flex items-start gap-2 text-secondary" role="status">
                            <span class="material-symbols-outlined">check_circle</span>
                            <p class="font-body-md text-body-md">Tersedia pada {{ $window['start']->translatedFormat('d F Y') }}, {{ $window['start']->format('H.i') }}–{{ $window['end']->format('H.i') }} WIB.</p>
                        </div>
                    @else
                        <div class="rounded-lg bg-error-container p-space-sm flex items-start gap-2 text-on-error-container" role="status">
                            <span class="material-symbols-outlined">event_busy</span>
                            <p class="font-body-md text-body-md">{{ $reasonText[$reason] }}</p>
                        </div>
                    @endif
                    <p class="text-label-sm font-label-sm text-on-surface-variant">Ketersediaan bersifat informatif; keputusan akhir ditetapkan saat pengajuan diproses.</p>
                @endif

                <a href="{{ $apply }}" class="inline-flex items-center justify-center gap-space-xs h-11 rounded-lg bg-primary-container text-on-primary font-label-lg text-label-lg hover:bg-secondary transition-colors">Ajukan peminjaman</a>
                <p class="text-label-sm font-label-sm text-on-surface-variant">Pengajuan memerlukan akun. <a class="text-secondary hover:underline" href="{{ \App\Support\SafeRoute::to('login') }}">Masuk</a>
                    atau <a class="text-secondary hover:underline" href="{{ \App\Support\SafeRoute::to('register') }}">daftar sebagai pihak eksternal</a>.</p>
            </section>

            <section class="bg-surface-container-lowest rounded-xl p-space-lg shadow-sm flex flex-col gap-space-sm">
                <h2 class="font-headline-sm text-headline-sm text-on-surface">Jam terisi, {{ $day->translatedFormat('d F Y') }}</h2>
                @forelse ($busy as $range)
                    <div class="flex items-center justify-between rounded-lg bg-surface-container-low px-3 py-2 text-body-md font-body-md">
                        <span>{{ $range['start']->format('H.i') }}–{{ $range['end']->format('H.i') }}</span>
                        <span class="text-label-sm font-label-sm text-on-surface-variant">{{ $range['type'] === \App\Support\FacilityAvailability::REASON_BLOCKED ? 'Tidak tersedia' : 'Terpakai' }}</span>
                    </div>
                @empty
                    <p class="text-body-md font-body-md text-on-surface-variant">Belum ada jam yang terisi pada hari ini.</p>
                @endforelse
            </section>
        </aside>
    </div>
</div>
</main>
@include('public.partials.footer')
@endsection