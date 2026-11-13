<?php

namespace App\Jobs;

use App\Mail\GuestInvoiceMail;
use App\Models\RentalInvoice;
use App\Support\SimplePdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class SendGuestInvoiceEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(public string $invoiceId) {}

    public function handle(): void
    {
        $invoice = RentalInvoice::with(['booking.guestApplicant', 'booking.facility'])
            ->findOrFail($this->invoiceId);
        if ($invoice->email_status === 'sent' || $invoice->status !== 'issued') {
            return;
        }
        if (! $invoice->booking->guestApplicant?->email) {
            $invoice->update(['email_status' => 'failed', 'email_error' => 'Email pemohon tidak tersedia.']);
            return;
        }
        try {
            if (! Storage::disk('local')->exists($invoice->pdf_path)) {
                $pdf = SimplePdf::render('Tagihan Penyewaan Graha', [
                    'Invoice: '.$invoice->invoice_number,
                    'Pengajuan: '.$invoice->booking->booking_code,
                    'Kegiatan: '.$invoice->booking->event_name,
                    'Pemohon: '.$invoice->booking->guestApplicant->name,
                    'Fasilitas: '.$invoice->booking->facility->name,
                    'Mulai: '.$invoice->booking->start_at->timezone(config('app.timezone'))->format('d-m-Y H:i'),
                    'Selesai: '.$invoice->booking->end_at->timezone(config('app.timezone'))->format('d-m-Y H:i'),
                    'Jumlah hari: '.$invoice->billable_days,
                    'Tarif per hari: Rp '.number_format((float) $invoice->daily_rate, 0, ',', '.'),
                    'Total: Rp '.number_format((float) $invoice->total, 0, ',', '.'),
                    'Batas pembayaran: '.$invoice->due_at->timezone(config('app.timezone'))->format('d-m-Y H:i'),
                    'Status: '.strtoupper($invoice->status),
                ]);
                Storage::disk('local')->put($invoice->pdf_path, $pdf);
            }
            if (! $invoice->booking->guestApplicant->email_verified_at) {
                $invoice->update(['email_status' => 'waiting_verification']);
                return;
            }
            $url = URL::temporarySignedRoute('guest.invoice.show', now()->addDays((int) config('sifora.invoice_link_days', 7)), ['invoice' => $invoice->id]);
            Mail::to($invoice->booking->guestApplicant->email)->send(new GuestInvoiceMail($invoice, $url));
            $invoice->update(['email_status' => 'sent', 'email_sent_at' => now(), 'email_error' => null]);
        } catch (\Throwable $exception) {
            $invoice->update(['email_status' => 'failed', 'email_error' => Str::limit($exception->getMessage(), 1000)]);
            throw $exception;
        }
    }

    public function failed(\Throwable $exception): void
    {
        RentalInvoice::whereKey($this->invoiceId)->where('email_status', '!=', 'sent')->update([
            'email_status' => 'failed', 'email_error' => Str::limit($exception->getMessage(), 1000),
        ]);
    }
}
