@php
    $invoice = $invoice ?? null;
    if ($invoice && $invoice->pdf_path && ! \Illuminate\Support\Facades\Storage::disk('local')->exists($invoice->pdf_path)) {
        try {
            $invoice->loadMissing(['booking.guestApplicant', 'booking.facility', 'booking.sessions', 'payment']);
            $pdf = \App\Support\SimplePdf::renderInvoice(app(\App\Services\Booking\OfficialDocumentDataFactory::class)->invoice($invoice));
            \Illuminate\Support\Facades\Storage::disk('local')->put($invoice->pdf_path, $pdf);
        } catch (\Throwable $e) {
            report($e);
        }
    }
    $canPay = $invoice && $invoice->status === 'issued' && $invoice->due_at?->isFuture()
        && $invoice->booking->status === 'awaiting_payment' && $invoice->payment?->status === 'pending';
    $canDownload = $invoice && $invoice->pdf_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($invoice->pdf_path);
@endphp
@if($invoice)
<section class="sf-guest-payment" aria-labelledby="invoice-heading">
    @if(! ($hideDemoBanner ?? false) && \App\Support\ProductionDemo::marked($invoice->booking))<p class="sf-guest-alert"><strong>{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}</strong></p>@endif
    @if(! ($hideDemoBanner ?? false) && app(\App\Support\StagingDemoMode::class)->isDemoBooking($invoice->booking))<div class="sf-guest-alert" role="alert"><strong>{{ \App\Support\StagingDemoMode::LABEL }}</strong></div>@endif
    <h2 id="invoice-heading">Tagihan Penyewaan Graha</h2>
    <dl class="sf-guest-review">
        <div><dt>Nomor invoice</dt><dd>{{ $invoice->invoice_number }}</dd></div>
        <div><dt>Kegiatan</dt><dd>{{ $invoice->booking->event_name }}</dd></div>
        <div><dt>Tanggal penggunaan</dt><dd>{{ $invoice->booking->start_at?->format('d M Y') }} – {{ $invoice->booking->end_at?->format('d M Y') }}</dd></div>
        <div><dt>Jumlah hari</dt><dd>{{ $invoice->billable_days }} hari</dd></div>
        <div><dt>Tarif harian</dt><dd>Rp {{ number_format((float) $invoice->daily_rate, 0, ',', '.') }}</dd></div>
        <div><dt>Total pembayaran</dt><dd>Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</dd></div>
        <div><dt>Diterbitkan</dt><dd>{{ $invoice->issued_at?->format('d M Y H:i') }} WIB</dd></div>
        <div><dt>Batas pembayaran</dt><dd>{{ $invoice->due_at?->format('d M Y H:i') }} WIB</dd></div>
        <div><dt>Status tagihan</dt><dd>{{ match($invoice->status) { 'paid' => 'Lunas', 'void' => 'Dibatalkan', 'expired' => 'Kedaluwarsa', default => $invoice->due_at?->isPast() ? 'Kedaluwarsa' : 'Menunggu pembayaran' } }}</dd></div>
        <div><dt>Status pembayaran</dt><dd>{{ match($invoice->payment?->status) { 'paid' => 'Berhasil', 'paid_late' => 'Perlu rekonsiliasi BAU', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', default => 'Menunggu pembayaran' } }}</dd></div>
    </dl>
    @if(isset($invoice->booking->pricing_snapshot['estimated_total']) && (float) $invoice->booking->pricing_snapshot['estimated_total'] !== (float) $invoice->total)
        <p>Estimasi awal Rp {{ number_format((float) $invoice->booking->pricing_snapshot['estimated_total'], 0, ',', '.') }} berbeda dari tagihan final. Nominal resmi yang berlaku adalah total pada invoice ini.</p>
    @endif
    <div class="sf-guest-controls">
        @if($canDownload)<a class="sf-button sf-button-light" href="{{ $downloadUrl }}">Unduh Invoice PDF</a>@else<p>PDF invoice sedang disiapkan. Periksa kembali beberapa saat.</p>@endif
        @if($canPay)
            <form method="POST" action="{{ $payUrl }}">@csrf<button class="sf-button sf-button-primary" type="submit">Bayar Sekarang</button></form>
        @elseif($invoice && ($invoice->status === 'paid' || $invoice->payment?->status === 'paid'))
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                Lunas & Terverifikasi
            </span>
        @endif
    </div>
    @error('payment')<p role="alert">{{ $message }}</p>@enderror
</section>
@else
<div class="sf-guest-alert"><p>Tagihan belum terbit. Pembayaran belum diperlukan selama verifikasi BAU dan persetujuan Wadir II berlangsung.</p></div>
@endif
