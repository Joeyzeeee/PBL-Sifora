<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestPaymentConfirmed extends Notification
{
    public function __construct(private string $bookingCode, private string $invoiceNumber, private string $amount, private bool $permitIssued) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pembayaran SIFORA terkonfirmasi — '.$this->bookingCode)
            ->line('Pembayaran untuk pengajuan '.$this->bookingCode.' telah diverifikasi melalui Midtrans.')
            ->line('Invoice: '.$this->invoiceNumber)
            ->line('Total dibayar: Rp'.number_format((float) $this->amount, 0, ',', '.'))
            ->line($this->permitIssued
                ? 'Surat Izin telah diterbitkan. Unduh melalui tautan lacak pribadi dari email pengajuan. Jika tautan hilang, minta tautan baru di halaman Lacak.'
                : 'Surat Izin belum tersedia. Status penerbitannya dapat diperiksa di halaman lacak.')
            ->action('Lacak dan akses dokumen', route('guest.track.index', ['kode' => $this->bookingCode]).'#tautan-pribadi');
    }
}
