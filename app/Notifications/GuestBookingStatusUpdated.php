<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestBookingStatusUpdated extends Notification
{
    public function __construct(private string $code, private string $status) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = match ($this->status) {
            'awaiting_payment' => 'Pengajuan Anda disetujui BAU dan menunggu pembayaran. Gunakan tautan pribadi dari email saat pengajuan dikirim untuk membuka pembayaran.',
            'approved' => 'Pengajuan Anda telah disetujui. Gunakan tautan pribadi dari email saat pengajuan dikirim untuk mengunduh Surat Izin.',
            'rejected' => 'Pengajuan Anda ditolak. Lihat status melalui halaman Lacak dan hubungi BAU jika memerlukan penjelasan.',
            default => 'Status pengajuan Anda telah diperbarui.',
        };

        return (new MailMessage)
            ->subject('Pembaruan pengajuan SIFORA '.$this->code)
            ->line('Kode lacak: '.$this->code)
            ->line($message)
            ->action('Lacak status pengajuan', route('guest.track.index', ['kode' => $this->code]));
    }
}
