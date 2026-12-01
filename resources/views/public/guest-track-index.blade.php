@extends('layouts.sifora')
@section('title', 'Lacak Pengajuan Eksternal - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')
    <meta name="robots" content="noindex,nofollow">
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}?v={{ filemtime(public_path('assets/sifora/guest.css')) }}">
@endpush
@section('content')
@php($guestBorrowRestricted = app(\App\Support\StagingDemoMode::class)->shouldHideGrahaFromVisitor(request()))
<div class="sf-public-shell">
    @include('public.partials.header', ['active' => 'lacak'])
    <main class="sf-guest-main">
        <div class="sf-guest-heading">
            <span class="sf-section-label">Status pengajuan</span>
            <h1>Lacak pengajuan eksternal</h1>
            <p>Masukkan kode pengajuan yang tampil setelah formulir dikirim dan dikirim ke email PIC.</p>
        </div>
        <div class="sf-guest-card">
            @if(session('tracking_link_expired'))<div class="sf-guest-alert" role="alert">{{ session('tracking_link_expired') }}</div>@endif
            <form method="GET" action="{{ route('guest.track.index') }}" class="sf-track-form">
                <label for="tracking-code">Kode pengajuan</label>
                <div class="sf-track-form-row">
                    <input id="tracking-code" name="kode" value="{{ $code }}" placeholder="EXT-20261108-ABC123" maxlength="24" autocomplete="off" spellcheck="false" required aria-describedby="tracking-help">
                    <button class="sf-button sf-button-primary" type="submit">Lacak Pengajuan</button>
                </div>
                <p id="tracking-help">Contoh: EXT-20261108-ABC123. Gunakan kode dari halaman berhasil atau email pengajuan.</p>
            </form>
            <form id="tautan-pribadi" method="POST" action="{{ route('guest.track.renew') }}" class="sf-track-form sf-track-renew">
                @csrf
                <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden;">
                    <label for="renew_website_url">Situs web</label>
                    <input type="text" id="renew_website_url" name="website_url" value="" tabindex="-1" autocomplete="off">
                </div>
                <h2>Minta tautan lacak pribadi</h2>
                <p>Jika tautan pribadi hilang atau kedaluwarsa, masukkan kode pengajuan dan email PIC yang terdaftar. Tautan sebelumnya akan diganti.</p>
                <label for="renew-code">Kode pengajuan</label>
                <input id="renew-code" name="code" value="{{ old('code', $code) }}" placeholder="EXT-20261108-ABC123" maxlength="24" required>
                <label for="renew-email">Email PIC</label>
                <input id="renew-email" name="email" type="email" value="{{ old('email') }}" required>
                <button class="sf-button sf-button-light" type="submit">Kirim tautan baru</button>
                @error('code')<p role="alert">{{ $message }}</p>@enderror
                @error('email')<p role="alert">{{ $message }}</p>@enderror
                @if(session('tracking_renew_status'))<p class="sf-guest-alert" role="status">{{ session('tracking_renew_status') }}</p>@endif
            </form>

            @if($searched)
                @if($booking)
                    <section class="sf-track-result" aria-labelledby="tracking-result-title" role="status">
                        <span class="sf-section-label">Hasil pelacakan</span>
                        @if(\App\Support\ProductionDemo::marked($booking))<p class="sf-guest-alert" role="alert"><strong>{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}</strong></p>@endif
                        <h2 id="tracking-result-title">{{ $booking->booking_code }}</h2>
                        <dl class="sf-guest-review">
                            <div><dt>Status</dt><dd>{{ match($booking->status) { 'submitted' => 'Menunggu Review BAU', 'under_review' => 'Diverifikasi BAU · Menunggu Wadir II', 'awaiting_payment' => 'Disetujui Wadir II · Menunggu Pembayaran', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'payment_expired', 'expired' => 'Dibatalkan: pembayaran melewati tenggat', 'cancelled' => 'Dibatalkan', default => 'Dalam Proses' } }}</dd></div>
                        </dl>
                        <p>Untuk melihat dokumen pribadi, invoice, dan rincian pengajuan, gunakan tautan dari email PIC yang terdaftar. Jika tautan hilang, gunakan formulir permintaan tautan baru.</p>
                    </section>
                @else
                    <div class="sf-guest-alert" role="alert">{{ $invalid ? 'Format kode belum sesuai. Periksa kembali kode pengajuan.' : 'Kode pengajuan tidak ditemukan. Periksa kembali kode dari email atau halaman berhasil.' }}</div>
                @endif
            @endif
        </div>
        <p class="sf-track-secondary">
            @if($guestBorrowRestricted)
                Pengajuan tamu baru hanya tersedia melalui akses penguji yang diberikan BAU.
            @else
                Belum mengajukan? <a href="{{ route('guest.booking.create') }}">Mulai peminjaman fasilitas</a>
            @endif
        </p>
    </main>
    @include('public.partials.footer')
</div>
@endsection
