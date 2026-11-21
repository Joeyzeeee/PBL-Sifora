@extends('layouts.sifora')

@section('title', $facility->name.' — SIFORA Polinema')
@section('bodyClass', 'sf-public-page antialiased')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
@endpush

@section('content')
@php
    $images = $facility->images;
    $primary = $images->first()?->url();
    $reasonText = [
        \App\Support\FacilityAvailability::REASON_CLOSED_HOURS => 'Di luar jam operasional fasilitas.',
        \App\Support\FacilityAvailability::REASON_BLOCKED => 'Fasilitas tidak dapat digunakan pada waktu tersebut.',
        \App\Support\FacilityAvailability::REASON_BOOKED => 'Sudah ada peminjaman lain pada waktu tersebut.',
        \App\Support\FacilityAvailability::REASON_PENDING => 'Ada pengajuan lain yang masih direview. Anda tetap dapat mengajukan.',
        \App\Support\FacilityAvailability::REASON_HELD => 'Slot ditahan sementara untuk pembayaran pengajuan lain.',
    ];
    $guestAvailable = $facility->allow_external && $facility->code === config('sifora.graha_facility_code');
    $guestFormAllowed = ! auth()->check()
        && $guestAvailable
        && ! app(\App\Support\StagingDemoMode::class)->shouldHideGrahaFromVisitor(request());
    $apply = $guestFormAllowed
        ? route('guest.booking.create', array_filter(['fasilitas' => $facility->code, 'tanggal' => request('tanggal'), 'mulai' => request('mulai'), 'selesai' => request('selesai')]))
        : \App\Support\SafeRoute::to('peminjaman.create', array_filter(['fasilitas' => $facility->code, 'tanggal' => request('tanggal'), 'mulai' => request('mulai'), 'selesai' => request('selesai')]));
@endphp
<a href="#main-content" class="sf-skip-link">Lewati ke konten utama</a>
<div id="top" class="sf-public-shell">
    @include('public.partials.header', ['active' => 'fasilitas'])
    <main id="main-content" class="sf-public-main">
        <nav class="sf-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Beranda</a><span>›</span><a href="{{ route('fasilitas.index') }}">Fasilitas</a><span>›</span><strong>{{ $facility->name }}</strong></nav>

        <div class="sf-detail-layout">
            <div class="sf-detail-main">
                <section class="sf-detail-card sf-detail-gallery" aria-labelledby="facility-heading">
                    <div class="sf-detail-cover">
                        @if ($primary)
                            <img src="{{ $primary }}" alt="{{ $facility->name }}" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='flex';">
                            <span class="sf-building-placeholder" style="display: none;" aria-hidden="true">▦</span>
                        @else
                            <span class="sf-building-placeholder" aria-hidden="true">▦</span>
                        @endif
                        <span class="sf-detail-status"><i></i> Fasilitas aktif</span>
                    </div>
                    @if ($images->count() > 1)<div class="sf-detail-thumbs">@foreach ($images->skip(1)->take(4) as $img)<img src="{{ $img->url() }}" alt="Foto {{ $facility->name }}" loading="lazy" onerror="this.remove()">@endforeach</div>@endif
                    <div class="sf-detail-intro">
                        <div class="sf-detail-badges"><span>{{ $facility->category?->name ?? 'Fasilitas' }}</span><span>{{ $guestAvailable ? 'Peminjaman eksternal tanpa akun' : 'Peminjaman melalui akun kampus' }}</span></div>
                        <h1 id="facility-heading">{{ $facility->name }}</h1>
                        @if ($facility->description)<p>{{ $facility->description }}</p>@else<p>Informasi fasilitas dan jadwal penggunaan dapat diperiksa melalui panel ketersediaan.</p>@endif
                    </div>
                </section>

                <section class="sf-detail-card sf-detail-info" aria-labelledby="info-title">
                    <div class="sf-detail-section-heading"><span class="sf-section-label">Ringkasan fasilitas</span><h2 id="info-title">Informasi utama</h2></div>
                    <dl>
                        @if ($facility->location)<div><dt>Lokasi</dt><dd>{{ $facility->location }}</dd></div>@endif
                        <div><dt>Kapasitas</dt><dd>{{ number_format($facility->capacity, 0, ',', '.') }} orang</dd></div>
                        <div><dt>Jam operasional</dt><dd>{{ $facility->hoursLabel() }}</dd></div>
                        @if($facility->maintenance_duration_minutes !== null)<div><dt>Maintenance setelah peminjaman</dt><dd>{{ $facility->maintenance_duration_minutes }} menit{{ $facility->handover_minutes ? ' + '. $facility->handover_minutes .' menit serah terima' : '' }}</dd></div>@endif
                        <div><dt>Tarif</dt><dd>{{ $facility->priceLabel() }}</dd></div>
                    </dl>
                </section>

                @if (filled($facility->terms))
                    <section class="sf-detail-card sf-detail-terms"><span class="sf-section-label">Sebelum mengajukan</span><h2>Ketentuan penggunaan</h2><p>{{ $facility->terms }}</p></section>
                @endif
            </div>

            <aside class="sf-detail-sidebar">
                <section id="cek-ketersediaan" class="sf-detail-card sf-availability-card">
                    <span class="sf-section-label">Pilih waktu penggunaan</span><h2>Cek ketersediaan</h2><p>Masukkan tanggal dan jam untuk memeriksa slot fasilitas.</p>
                    <form method="GET" action="{{ route('fasilitas.show', ['facility' => $facility->code]) }}#cek-ketersediaan">
                        <label><span>Tanggal</span><input id="d-date" name="tanggal" type="date" value="{{ request('tanggal') }}" min="{{ now()->format('Y-m-d') }}">@isset($windowErrors['date'])<small role="alert">{{ $windowErrors['date'] }}</small>@endisset</label>
                        <div class="sf-time-grid">
                            <label><span>Mulai</span><input id="d-start" name="mulai" type="time" value="{{ request('mulai') }}">@isset($windowErrors['start'])<small role="alert">{{ $windowErrors['start'] }}</small>@endisset</label>
                            <label><span>Selesai</span><input id="d-end" name="selesai" type="time" value="{{ request('selesai') }}">@isset($windowErrors['end'])<small role="alert">{{ $windowErrors['end'] }}</small>@endisset</label>
                        </div>
                        <button type="submit" class="sf-button sf-button-primary">Periksa ketersediaan</button>
                    </form>
                    @if ($window)
                        @if ($reason === null)<div class="sf-availability-result is-available" role="status"><strong>Tersedia pada</strong><span>{{ $window['start']->translatedFormat('d F Y') }}, {{ $window['start']->format('H.i') }}–{{ $window['end']->format('H.i') }} WIB.</span></div>
                        @elseif ($reason === \App\Support\FacilityAvailability::REASON_PENDING)<div class="sf-availability-result is-pending" role="status"><strong>Menunggu keputusan</strong><span>{{ $reasonText[$reason] }}</span></div>
                        @else<div class="sf-availability-result is-unavailable" role="status"><strong>Tidak tersedia</strong><span>{{ $reasonText[$reason] ?? 'Jadwal tidak tersedia.' }}</span></div>@endif
                        <p class="sf-note">Ketersediaan bersifat informatif; keputusan akhir ditetapkan saat pengajuan diproses.</p>
                    @endif
                    <a href="{{ $apply }}" class="sf-button sf-button-primary sf-apply-button">Ajukan Peminjaman</a>
                    <p class="sf-signin-note">{{ $guestFormAllowed ? 'Pihak eksternal dapat mengajukan Graha tanpa akun, minimal H-7 sebelum kegiatan.' : 'Pengajuan fasilitas pada sesi ini dilakukan melalui akun internal.' }} Pengguna kampus dapat <a href="{{ \App\Support\SafeRoute::to('login') }}">masuk sebagai sivitas internal</a>.</p>
                </section>

                <section class="sf-detail-card sf-busy-card">
                    <div class="sf-detail-section-heading"><span class="sf-section-label">Jadwal harian</span><h2>Slot penggunaan</h2><p>{{ $day->translatedFormat('d F Y') }}</p></div>
                    <div class="sf-slot-legend"><span><i class="is-available"></i> Tersedia</span><span><i class="is-pending"></i> Pengajuan masuk</span><span><i class="is-held"></i> Menunggu pembayaran</span><span><i class="is-booked"></i> Disetujui</span><span><i class="is-blocked"></i> Diblokir</span></div>
                    <div class="sf-slot-grid" aria-label="Jadwal fasilitas {{ $day->translatedFormat('d F Y') }}">
                        @forelse($dailySlots as $slot)
                            <div class="sf-slot is-{{ $slot['status'] }}"><strong>{{ $slot['start'] }} - {{ $slot['end'] }}</strong><small>{{ match($slot['status']) { 'pending' => 'Pengajuan masuk', 'held' => 'Ditahan sementara', 'booked' => 'Sudah dipinjam', 'blocked' => 'Diblokir', 'past' => 'Waktu berlalu', default => 'Tersedia' } }}</small></div>
                        @empty
                            <p>Jam operasional fasilitas belum dapat ditampilkan.</p>
                        @endforelse
                    </div>
                    <div class="sf-detail-section-heading"><span class="sf-section-label">Agenda fasilitas</span><h2>Jam terisi</h2><p>{{ $day->translatedFormat('d F Y') }}</p></div>
                    <div class="sf-busy-list">
                        @forelse ($busy as $range)<div><span>{{ $range['start']->format('H.i') }}–{{ $range['end']->format('H.i') }}</span><b>{{ match($range['type']) { 'pending' => 'Menunggu review', 'held' => 'Ditahan sementara', 'blocked' => 'Diblokir', default => 'Terpakai' } }}</b></div>
                        @empty<p>Belum ada jam yang terisi pada hari ini.</p>@endforelse
                    </div>
                </section>
            </aside>
        </div>
    </main>
    @include('public.partials.footer')
</div>
@endsection
