@php
    $invoice = $invoice ?? null;
    $canPay = $invoice && $invoice->status === 'issued' && $invoice->due_at?->isFuture()
        && $invoice->booking->status === 'awaiting_payment' && $invoice->payment?->status === 'pending';
@endphp
@if($invoice)
<section class="sf-guest-payment" aria-labelledby="invoice-heading">
    <h2 id="invoice-heading">Tagihan Penyewaan Graha</h2>
    <dl class="sf-guest-review">
        <div><dt>Nomor invoice</dt><dd>{{ $invoice->invoice_number }}</dd></div>
        <div><dt>Kegiatan</dt><dd>{{ $invoice->booking->event_name }}</dd></div>
        <div><dt>Tanggal penggunaan</dt><dd>{{ $invoice->booking->start_at?->format('d M Y') }} – {{ $invoice->booking->end_at?->format('d M Y') }}</dd></div>
        <div><dt>Jumlah hari</dt><dd>{{ $invoice->billable_days }} hari</dd></div>
        <div><dt>Tarif harian</dt><dd>Rp {{ number_format((float) $invoice->daily_rate, 0, ',', '.') }}</dd></div>
        <div><dt>Total pembayaran</dt><dd>Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}</dd></div>
        <div><dt>Batas pembayaran</dt><dd>{{ $invoice->due_at?->format('d M Y H:i') }} WIB</dd></div>
        <div><dt>Status tagihan</dt><dd>{{ match($invoice->status) { 'paid' => 'Lunas', 'void' => 'Dibatalkan', 'expired' => 'Kedaluwarsa', default => $invoice->due_at?->isPast() ? 'Kedaluwarsa' : 'Menunggu pembayaran' } }}</dd></div>
    </dl>
    @if(isset($invoice->booking->pricing_snapshot['estimated_total']) && (float) $invoice->booking->pricing_snapshot['estimated_total'] !== (float) $invoice->total)
        <p>Estimasi awal Rp {{ number_format((float) $invoice->booking->pricing_snapshot['estimated_total'], 0, ',', '.') }} berbeda dari tagihan final. Nominal resmi yang berlaku adalah total pada invoice ini.</p>
    @endif
    <div class="sf-guest-controls">
        <a class="sf-button sf-button-light" href="{{ $downloadUrl }}">Unduh Invoice PDF</a>
        @if($canPay)
            <form method="POST" action="{{ $payUrl }}">@csrf<button class="sf-button sf-button-primary" type="submit">Bayar Sekarang</button></form>
        @endif
    </div>
    @error('payment')<p role="alert">{{ $message }}</p>@enderror
</section>
@else
<div class="sf-guest-alert"><p>Tagihan belum terbit. Pembayaran belum diperlukan selama verifikasi BAU dan persetujuan Wadir II berlangsung.</p></div>
@endif
