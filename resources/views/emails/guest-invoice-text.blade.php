{{ (\App\Support\ProductionDemo::enabled() || \App\Support\ProductionDemo::marked($invoice->booking)) ? '[DEMONSTRASI] ' : '' }}SIFORA — Tagihan Penyewaan Graha
@if(app(\App\Support\StagingDemoMode::class)->isDemoBooking($invoice->booking))
{{ \App\Support\StagingDemoMode::LABEL }}
@endif
@if(\App\Support\ProductionDemo::enabled() || \App\Support\ProductionDemo::marked($invoice->booking))
{{ \App\Support\ProductionDemo::INVOICE_LABEL }}
{{ \App\Support\ProductionDemo::TRANSACTION_LABEL }}
Demonstrasi sistem PBL SIFORA — bukan tagihan resmi institusi dan tidak menimbulkan kewajiban pembayaran uang sungguhan (Midtrans Sandbox).
@endif

Yth. {{ $invoice->booking->guestApplicant->name }},
Pengajuan Anda telah diverifikasi BAU dan disetujui Wadir II.

Nomor pengajuan: {{ $invoice->booking->booking_code }}
Nomor invoice: {{ $invoice->invoice_number }}
Kegiatan: {{ $invoice->booking->event_name }}
Tanggal penggunaan: {{ $invoice->booking->start_at->timezone(config('app.timezone'))->format('d M Y') }} – {{ $invoice->booking->end_at->timezone(config('app.timezone'))->format('d M Y') }}
Jumlah hari: {{ $invoice->billable_days }}
Tarif harian: Rp {{ number_format((float) $invoice->daily_rate, 0, ',', '.') }}
Total tagihan: Rp {{ number_format((float) $invoice->total, 0, ',', '.') }}
Batas pembayaran: {{ $invoice->due_at->timezone(config('app.timezone'))->format('d M Y H:i') }} WIB

Lihat Tagihan & Bayar: {{ $url }}
Tautan ini bersifat pribadi dan berlaku sementara. Untuk bantuan, hubungi admin BAU dengan nomor pengajuan Anda.
