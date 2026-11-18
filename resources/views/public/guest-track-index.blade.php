@extends('layouts.sifora')
@section('title', 'Lacak Pengajuan Eksternal - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')
    <meta name="robots" content="noindex,nofollow">
    <link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">
@endpush
@section('content')
<div class="sf-public-shell">
    @include('public.partials.header', ['active' => 'lacak'])
    <main class="sf-guest-main">
        <div class="sf-guest-heading">
            <span class="sf-section-label">Status pengajuan</span>
            <h1>Lacak pengajuan eksternal</h1>
            <p>Masukkan kode pengajuan yang tampil setelah formulir dikirim dan dikirim ke email PIC.</p>
        </div>
        <div class="sf-guest-card">
            <form method="GET" action="{{ route('guest.track.index') }}" class="sf-track-form">
                <label for="tracking-code">Kode pengajuan</label>
                <div class="sf-track-form-row">
                    <input id="tracking-code" name="kode" value="{{ $code }}" placeholder="EXT-20261108-ABC123" maxlength="19" autocomplete="off" spellcheck="false" required aria-describedby="tracking-help">
                    <button class="sf-button sf-button-primary" type="submit">Lacak Pengajuan</button>
                </div>
                <p id="tracking-help">Contoh: EXT-20261108-ABC123. Gunakan kode dari halaman berhasil atau email pengajuan.</p>
            </form>
            <form id="tautan-pribadi" method="POST" action="{{ route('guest.track.renew') }}" class="sf-track-form sf-track-renew">
                @csrf
                <h2>Minta tautan lacak pribadi</h2>
                <p>Jika tautan pribadi hilang atau kedaluwarsa, masukkan kode pengajuan dan email PIC yang terdaftar. Tautan sebelumnya akan diganti.</p>
                <label for="renew-code">Kode pengajuan</label>
                <input id="renew-code" name="code" value="{{ old('code', $code) }}" placeholder="EXT-20261108-ABC123" maxlength="19" required>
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
                        <h2 id="tracking-result-title">{{ $booking->booking_code }}</h2>
                        <dl class="sf-guest-review">
                            <div><dt>Status</dt><dd>{{ match($booking->status) { 'submitted' => 'Menunggu Review BAU', 'under_review' => 'Diverifikasi BAU · Menunggu Wadir II', 'awaiting_payment' => 'Disetujui Wadir II · Menunggu Pembayaran', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'payment_expired', 'expired' => 'Dibatalkan: pembayaran melewati tenggat', 'cancelled' => 'Dibatalkan', default => 'Dalam Proses' } }}</dd></div>
                            <div><dt>Fasilitas</dt><dd>{{ $booking->facility?->name ?? 'Fasilitas kampus' }}</dd></div>
                            <div><dt>Jadwal</dt><dd>{{ $booking->start_at?->format('d M Y H:i') }}–{{ $booking->end_at?->format('H:i') }} WIB</dd></div>
                            <div><dt>Diajukan</dt><dd>{{ $booking->submitted_at?->format('d M Y H:i') }} WIB</dd></div>
                        </dl>
                        <p>
                            @if($booking->status === 'awaiting_payment')
                                @if($booking->payment_due_at?->isPast())Batas pembayaran telah lewat. Hubungi BAU untuk meninjau pengajuan ini.
                                @elseif($booking->invoices->contains('status', 'issued'))Invoice sudah terbit. Gunakan tautan pribadi dari email PIC untuk melihat PDF dan membayar.
                                @else Invoice belum terbit. Hubungi BAU untuk meninjau penerbitan tagihan.
                                @endif
                                Jika tautan hilang atau belum diterima, gunakan formulir permintaan tautan baru.
                            @elseif($booking->status === 'approved' && $permitAvailable)
                                Surat Izin resmi telah diterbitkan. Silakan unduh dokumen di bawah ini.
                            @else
                                Untuk melihat dokumen pribadi, gunakan tautan dari email PIC. Jika tautan hilang atau belum diterima, gunakan formulir permintaan tautan baru.
                            @endif
                        </p>
                        @if($booking->status === 'approved' && $permitAvailable)
                            <div class="sf-guest-alert is-success" role="status" style="margin-top: 1rem; margin-bottom: 1rem;">
                                <strong>Surat Izin Resmi Siap Diunduh</strong>
                                <p>Pengajuan peminjaman fasilitas Anda telah disetujui dan pembayaran terverifikasi.</p>
                                @if(!empty($permitDownloadUrl))
                                    <div style="margin-top: 0.75rem;">
                                        <a class="sf-button sf-button-primary" href="{{ $permitDownloadUrl }}">Unduh Surat Izin PDF</a>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </section>
                @else
                    <div class="sf-guest-alert" role="alert">{{ $invalid ? 'Format kode belum sesuai. Periksa kembali kode pengajuan.' : 'Kode pengajuan tidak ditemukan. Periksa kembali kode dari email atau halaman berhasil.' }}</div>
                @endif
            @endif
        </div>
        <p class="sf-track-secondary">Belum mengajukan? <a href="{{ route('guest.booking.create') }}">Mulai peminjaman fasilitas</a></p>
    </main>
    @include('public.partials.footer')
</div>
@endsection
