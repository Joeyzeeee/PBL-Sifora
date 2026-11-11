@extends('layouts.sifora')
@section('title', 'Lacak '.$booking->booking_code.' - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')<meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}"><link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}"><link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">@endpush
@section('content')
<div class="sf-public-shell">@include('public.partials.header', ['active'=>'lacak'])
<main class="sf-guest-main">
    @if(request()->boolean('submitted'))<div class="sf-guest-alert is-success"><strong>Pengajuan berhasil dikirim. PDF Form Permohonan sudah terbit.</strong><p>Kode lacak Anda: <strong>{{ $booking->booking_code }}</strong>. Kode ini juga dikirim ke email PIC. Simpan tautan pribadi halaman ini untuk PDF dan pembayaran.</p>@if($application = $booking->documents->firstWhere('document_type', 'application_form'))<a class="sf-button sf-button-primary" href="{{ route('guest.document.download', ['token' => $token, 'document' => $application]) }}">Unduh PDF Form Permohonan</a>@endif</div>@endif
    <div class="sf-guest-heading"><span class="sf-section-label">Kode lacak pengajuan</span><h1>{{ $booking->booking_code }}</h1><p>{{ $booking->event_name }} · <a href="{{ route('guest.track.index', ['kode' => $booking->booking_code]) }}">Cek status melalui halaman Lacak</a></p></div>
    <div class="sf-guest-card"><dl class="sf-guest-review"><div><dt>Status</dt><dd>{{ match($booking->status) { 'submitted'=>'Menunggu Review', 'under_review'=>'Sedang Direview', 'awaiting_payment'=>'Menunggu Pembayaran', 'payment_expired','expired'=>'Pembayaran Kedaluwarsa', 'approved'=>'Disetujui', 'rejected'=>'Ditolak', 'revision_required'=>'Perlu Revisi', default=>'Diproses' } }}</dd></div><div><dt>Fasilitas</dt><dd>{{ $booking->facility?->name }}</dd></div><div><dt>Jadwal</dt><dd>{{ $booking->start_at?->format('d M Y H:i') }} – {{ $booking->end_at?->format('H:i') }} WIB</dd></div><div><dt>Diajukan</dt><dd>{{ $booking->submitted_at?->format('d M Y H:i') }} WIB</dd></div></dl>
        @if($booking->status === 'awaiting_payment')
            <div class="sf-guest-payment"><h2>Pembayaran</h2><p>Batas pembayaran: {{ $booking->payment_due_at?->format('d M Y H:i') }} WIB. Nominal ditentukan dari tarif fasilitas oleh sistem.</p><strong>Rp {{ number_format((float)$booking->price_amount, 0, ',', '.') }}</strong>
            @php($payment = $booking->payments->sortByDesc('created_at')->first())
            @if($payment?->redirect_url)<a class="sf-button sf-button-primary" href="{{ $payment->redirect_url }}" rel="noopener noreferrer">Bayar melalui Midtrans</a>@else<form method="POST" action="{{ route('guest.payment.prepare', $token) }}">@csrf<button class="sf-button sf-button-primary" type="submit">Siapkan tautan pembayaran</button></form>@endif
            @error('payment')<p role="alert">{{ $message }}</p>@enderror
            </div>
        @endif
        @if($booking->payments->contains('status', 'paid_late'))<div class="sf-guest-alert" role="alert">Pembayaran diterima setelah batas waktu. Slot tidak otomatis dikembalikan. Hubungi admin BAU dengan kode pengajuan ini untuk rekonsiliasi.</div>@endif
        <h2>Dokumen</h2><ul class="sf-guest-documents">@foreach($booking->documents->whereIn('document_type', ['application_form','surat_izin']) as $document)<li><span>{{ $document->document_type === 'application_form' ? 'Form Permohonan' : 'Surat Izin' }}</span><a href="{{ route('guest.document.download', ['token'=>$token,'document'=>$document]) }}">Unduh PDF</a></li>@endforeach</ul>
        <h2>Riwayat status</h2><ol class="sf-guest-history">@foreach($booking->statusHistories as $item)<li><time>{{ $item->created_at?->format('d M Y H:i') }}</time> {{ $item->note }}</li>@endforeach</ol>
    </div>
</main>@include('public.partials.footer')</div>
@endsection
