<?php

namespace App\Mail;

use App\Models\RentalInvoice;
use App\Support\ProductionDemo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GuestInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RentalInvoice $invoice, public string $url) {}

    public function build(): static
    {
        $subject = 'SIFORA — Tagihan Penyewaan Graha '.$this->invoice->invoice_number;
        if (ProductionDemo::enabled() || ProductionDemo::marked($this->invoice->booking)) {
            $subject = '[DEMONSTRASI] '.$subject;
        }

        return $this->subject($subject)
            ->from(config('mail.from.address'), 'SIFORA')
            ->view('emails.guest-invoice')
            ->text('emails.guest-invoice-text');
    }
}
