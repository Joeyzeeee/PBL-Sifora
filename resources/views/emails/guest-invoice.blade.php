<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:24px;background:#f5f6fc;color:#15173d;font-family:Arial,sans-serif">
<div style="max-width:600px;margin:auto;background:#fff;border:1px solid #e2e5f3;border-radius:18px;overflow:hidden">
    <div style="background:#5146e8;color:#fff;padding:24px 30px"><strong style="font-size:24px">SIFORA</strong><div>Politeknik Negeri Malang</div></div>
    <div style="padding:30px">
        <h1 style="font-size:23px;margin-top:0">Tagihan Penyewaan Graha</h1>
        <p>Yth. {{ $invoice->booking->guestApplicant->name }},</p>
        <p>Pengajuan Anda telah diverifikasi BAU dan disetujui Wadir II. Tagihan berikut telah diterbitkan.</p>
        <table style="width:100%;border-collapse:collapse">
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
                <tr><th style="text-align:left;padding:10px;border-bottom:1px solid #eceef8;color:#646b8c;font-weight:normal">{{ $label }}</th><td style="text-align:right;padding:10px;border-bottom:1px solid #eceef8;font-weight:bold">{{ $value }}</td></tr>
            @endforeach
        </table>
        <p style="margin:28px 0"><a href="{{ $url }}" style="background:#5146e8;color:#fff;padding:14px 20px;border-radius:10px;text-decoration:none;font-weight:bold">Lihat Tagihan &amp; Bayar</a></p>
        <p style="font-size:13px;color:#646b8c">Tautan pribadi ini berlaku sementara. Jika membutuhkan bantuan, hubungi admin BAU dengan nomor pengajuan Anda. Jangan bagikan tautan ini.</p>
        <p style="font-size:12px;word-break:break-all"><a href="{{ $url }}">{{ $url }}</a></p>
    </div>
</div></body></html>
