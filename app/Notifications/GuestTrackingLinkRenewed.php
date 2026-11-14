<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestTrackingLinkRenewed extends Notification
{
    public function __construct(private string $code, private string $url, private ?string $verificationUrl = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Tautan lacak pribadi SIFORA '.$this->code)
            ->line('Berikut tautan pribadi terbaru untuk pengajuan '.$this->code.'. Tautan sebelumnya tidak berlaku setelah penggantian.');

        if ($this->verificationUrl) {
            $message->line('Alamat email ini belum diverifikasi. Verifikasi diperlukan agar email invoice dapat dikirim.')
                ->action('Verifikasi Email', $this->verificationUrl)
                ->line('Tautan pribadi Lacak Pengajuan: '.$this->url);
        } else {
            $message->action('Buka Lacak Pengajuan', $this->url);
        }

        return $message->line('Tautan lacak berlaku 90 hari. Jangan bagikan kepada orang lain.');
    }
}
