<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestTrackingLink extends Notification
{
    public function __construct(private string $code, private string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode lacak pengajuan SIFORA '.$this->code)
            ->line('Pengajuan fasilitas '.$this->code.' diterima dan menunggu review BAU.')
            ->line('Kode lacak Anda: '.$this->code)
            ->line('Masukkan kode tersebut di '.route('guest.track.index').' untuk melihat status umum pengajuan.')
            ->line('Simpan tautan pribadi di bawah ini untuk mengunduh PDF permohonan dan melakukan pembayaran setelah BAU menyetujui. Jangan bagikan tautan pribadi ini.')
            ->action('Buka pengajuan pribadi', $this->url);
    }
}
