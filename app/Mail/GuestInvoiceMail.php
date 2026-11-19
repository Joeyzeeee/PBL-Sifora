<?php

namespace App\Mail;

use App\Models\RentalInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GuestInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RentalInvoice $invoice, public string $url) {}

    public function build(): static
    {
        return $this->subject('SIFORA — Tagihan Penyewaan Graha '.$this->invoice->invoice_number)
            ->from(config('mail.from.address'), 'SIFORA')
            ->view('emails.guest-invoice')
            ->text('emails.guest-invoice-text');
    }
}
