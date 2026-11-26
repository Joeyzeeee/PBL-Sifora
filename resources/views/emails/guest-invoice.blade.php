@extends('emails.layouts.sifora')
@section('title', (\App\Support\ProductionDemo::enabled() || \App\Support\ProductionDemo::marked($invoice->booking)) ? '[DEMONSTRASI] SIFORA — Tagihan Penyewaan Graha' : 'SIFORA — Tagihan Penyewaan Graha')
@section('content')
@if(\App\Support\ProductionDemo::enabled() || \App\Support\ProductionDemo::marked($invoice->booking))<div style="margin:0 0 16px;padding:12px 14px;background:#fef9c3;color:#854d0e;border:1px solid #fde047;border-radius:8px;font-size:13px;line-height:1.5"><strong>{{ \App\Support\ProductionDemo::INVOICE_LABEL }}</strong><br>{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}<br>Pengajuan ini merupakan demonstrasi sistem PBL SIFORA (tidak mengklaim persetujuan resmi institusi dan tidak menimbulkan kewajiban pembayaran uang sungguhan; pembayaran uji menggunakan Midtrans Sandbox).</div>@endif
@if(app(\App\Support\StagingDemoMode::class)->isDemoBooking($invoice->booking))<p style="padding:12px;background:#fff1f2;color:#9f1239;font-weight:bold">{{ \App\Support\StagingDemoMode::LABEL }}</p>@endif
<h1 style="margin:0 0 18px;color:#12264a;font-size:23px">Tagihan Penyewaan Graha</h1>
<p style="line-height:1.6">Yth. {{ $invoice->booking->guestApplicant->name }},</p>
<p style="line-height:1.6">Pengajuan Anda telah diverifikasi BAU dan disetujui Wadir II. Tagihan berikut telah diterbitkan.</p>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="margin:22px 0;border-top:1px solid #dfe7f1">
@foreach([
    'Nomor pengajuan' => $invoice->booking->booking_code,
    'Nomor invoice' => $invoice->invoice_number,
    'Kegiatan' => $invoice->booking->event_name,
    'Tanggal penggunaan' => $invoice->booking->start_at->timezone(config('app.timezone'))->format('d M Y').' – '.$invoice->booking->end_at->timezone(config('app.timezone'))->format('d M Y'),
    'Jumlah hari' => $invoice->billable_days,
    'Tarif harian' => 'Rp '.number_format((float) $invoice->daily_rate, 0, ',', '.'),
    'Total tagihan' => 'Rp '.number_format((float) $invoice->total, 0, ',', '.'),
    'Batas pembayaran' => $invoice->due_at->timezone(config('app.timezone'))->format('d M Y H:i').' WIB',
] as $label => $value)
<tr><td style="padding:11px 4px;border-bottom:1px solid #dfe7f1;color:#62718d;font-size:14px">{{ $label }}</td><td align="right" style="padding:11px 4px;border-bottom:1px solid #dfe7f1;color:#14213d;font-size:14px;font-weight:bold">{{ $value }}</td></tr>
@endforeach
</table>
<table role="presentation" cellpadding="0" cellspacing="0"><tr><td><a href="{{ $url }}" style="display:inline-block;background:#2864e8;color:#fff;padding:13px 18px;border-radius:8px;text-decoration:none;font-weight:bold">Lihat Tagihan dan Bayar</a></td></tr></table>
<p style="margin-top:24px;padding-top:16px;border-top:1px solid #dfe7f1;color:#62718d;font-size:13px">Tautan ini bersifat pribadi dan berlaku sementara. Jangan bagikan kepada orang lain.</p>
<p style="font-size:12px;word-break:break-all;color:#62718d">Jika tombol tidak berfungsi, salin tautan ini:<br><a href="{{ $url }}" style="color:#245bb7">{{ $url }}</a></p>
@endsection
