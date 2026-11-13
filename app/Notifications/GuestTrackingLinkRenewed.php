<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestTrackingLinkRenewed extends Notification
{
    public function __construct(private string $code, private string $url) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tautan lacak pribadi SIFORA '.$this->code)
            ->line('Berikut tautan pribadi terbaru untuk pengajuan '.$this->code.'. Tautan sebelumnya tidak berlaku setelah penggantian.')
            ->action('Buka Lacak Pengajuan', $this->url)
            ->line('Tautan ini berlaku 90 hari. Jangan bagikan kepada orang lain.');
    }
}
