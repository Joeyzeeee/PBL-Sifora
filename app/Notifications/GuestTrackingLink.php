<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestTrackingLink extends Notification
{
    public function __construct(private string $code, private string $url, private string $verificationUrl) {}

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
            ->line('Verifikasi alamat email ini untuk menerima invoice otomatis setelah Wadir II menyetujui. Tautan verifikasi berlaku dua hari.')
            ->action('Verifikasi email', $this->verificationUrl)
            ->line('Tautan pribadi untuk PDF permohonan dan tagihan: '.$this->url)
            ->line('Jangan bagikan tautan pribadi tersebut.');
    }
}
