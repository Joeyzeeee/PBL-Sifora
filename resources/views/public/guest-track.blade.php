@extends('layouts.sifora')
@section('title', 'Lacak '.$booking->booking_code.' - SIFORA')
@section('bodyClass', 'sf-public-page antialiased')
@push('head')<meta name="robots" content="noindex,nofollow"><meta name="referrer" content="no-referrer"><link rel="stylesheet" href="{{ asset('assets/sifora/landing.css') }}"><link rel="stylesheet" href="{{ asset('assets/sifora/public.css') }}"><link rel="stylesheet" href="{{ asset('assets/sifora/guest.css') }}">@endpush
@section('content')
<div class="sf-public-shell">@include('public.partials.header', ['active'=>'lacak'])
<main class="sf-guest-main">
    @if(app(\App\Support\StagingDemoMode::class)->isDemoBooking($booking))<div class="sf-guest-alert" role="alert"><strong>{{ \App\Support\StagingDemoMode::LABEL }}</strong></div>@endif
    @if(session('status'))<div class="sf-guest-alert is-success" role="status">{{ session('status') }}</div>@endif
    @if(request()->boolean('revised'))<div class="sf-guest-alert is-success" role="status">Revisi berhasil dikirim. BAU akan memeriksa kembali pengajuan Anda.</div>@endif
    @if(request()->boolean('submitted'))<div class="sf-guest-alert is-success"><strong>Pengajuan berhasil dikirim. PDF Form Permohonan sudah terbit.</strong><p>Kode lacak Anda: <strong>{{ $booking->booking_code }}</strong>. Kode ini juga dikirim ke email PIC. Simpan tautan pribadi halaman ini untuk PDF dan pembayaran.</p>@if($token && $application = $booking->documents->firstWhere('document_type', 'application_form'))<a class="sf-button sf-button-primary" href="{{ route('guest.document.download', ['token' => $token, 'document' => $application]) }}">Unduh PDF Form Permohonan</a>@endif</div>@endif
    <div class="sf-guest-heading"><span class="sf-section-label">Kode lacak pengajuan</span><h1>{{ $booking->booking_code }}</h1><p>{{ $booking->event_name }} · <a href="{{ route('guest.track.index', ['kode' => $booking->booking_code]) }}">Cek status melalui halaman Lacak</a></p></div>
    <div class="sf-guest-card"><dl class="sf-guest-review"><div><dt>Status</dt><dd>{{ match($booking->status) { 'submitted'=>'Menunggu Review BAU', 'under_review'=>'Diverifikasi BAU · Menunggu Wadir II', 'awaiting_payment'=>'Disetujui Wadir II · Menunggu Pembayaran', 'payment_expired','expired'=>'Dibatalkan: pembayaran melewati tenggat', 'approved'=>'Disetujui', 'rejected'=>'Ditolak', 'revision_required'=>'Perlu Revisi', default=>'Diproses' } }}</dd></div><div><dt>Fasilitas</dt><dd>{{ $booking->facility?->name }}</dd></div><div><dt>Jadwal</dt><dd>{{ $booking->start_at?->format('d M Y H:i') }} – {{ $booking->end_at?->format('H:i') }} WIB</dd></div><div><dt>Diajukan</dt><dd>{{ $booking->submitted_at?->format('d M Y H:i') }} WIB</dd></div></dl>
        @if($booking->status === 'revision_required')<div class="sf-guest-alert" role="alert"><strong>BAU meminta revisi.</strong><p>{{ $booking->statusHistories->firstWhere('new_status', 'revision_required')?->note }}</p>@if($token)<a class="sf-button sf-button-primary" href="{{ route('guest.revision.edit', $token) }}">Perbaiki Pengajuan</a>@endif</div>@endif
        @include('public.partials.invoice-card')
        @if($booking->payments->contains('status', 'paid_late'))<div class="sf-guest-alert" role="alert">Pembayaran diterima setelah batas waktu. Slot tidak otomatis dikembalikan. Hubungi admin BAU dengan kode pengajuan ini untuk rekonsiliasi.</div>@endif
        @php($permit = $booking->documents->firstWhere('document_type', 'surat_izin'))
        @if($booking->status === 'approved' && $permit && $permitDownloadUrl)
            <div class="sf-guest-alert is-success"><strong>Surat Izin telah terbit.</strong><p>Dokumen persetujuan peminjaman Anda siap diunduh.</p><a class="sf-button sf-button-primary" href="{{ $permitDownloadUrl }}">Unduh Surat Izin PDF</a></div>
        @endif
        <h2>Dokumen</h2><ul class="sf-guest-documents">@foreach($booking->documents->whereIn('document_type', ['application_form','surat_izin']) as $document)@if($document->document_type === 'surat_izin' && $permitDownloadUrl || $document->document_type === 'application_form' && $token)<li><span>{{ $document->document_type === 'application_form' ? 'Form Permohonan' : 'Surat Izin' }}</span><a href="{{ $document->document_type === 'surat_izin' ? $permitDownloadUrl : route('guest.document.download', ['token'=>$token,'document'=>$document]) }}">Unduh PDF</a></li>@endif @endforeach @if($invoice && $downloadUrl)<li><span>Tagihan / Invoice Graha ({{ $invoice->invoice_number }})</span><a href="{{ $downloadUrl }}">Unduh PDF</a></li>@endif</ul>
        <h2>Riwayat status</h2><ol class="sf-guest-history">@foreach($booking->statusHistories as $item)<li><time>{{ $item->created_at?->format('d M Y H:i') }}</time> {{ $item->note }}</li>@endforeach</ol>
    </div>
</main>@include('public.partials.footer')</div>
@endsection
