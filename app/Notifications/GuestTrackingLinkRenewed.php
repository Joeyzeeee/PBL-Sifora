<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Support\SiforaMail;

class GuestTrackingLinkRenewed extends Notification
{
    public function __construct(private string $code, private string $url, private ?string $verificationUrl = null) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $actions = [];
        if ($this->verificationUrl) {
            $actions[] = ['label' => 'Verifikasi Email', 'url' => $this->verificationUrl];
        }
        $actions[] = ['label' => 'Lacak Pengajuan', 'url' => $this->url];

        return SiforaMail::notification(
            'SIFORA — Tautan Pelacakan Pengajuan Anda',
            'Tautan pribadi terbaru',
            ['Tautan baru di bawah menggantikan tautan lacak sebelumnya.'.($this->verificationUrl ? ' Verifikasi email diperlukan untuk menerima tagihan.' : '')],
            ['Kode pengajuan' => $this->code],
            $actions,
            'Tautan lacak berlaku 90 hari; tautan verifikasi email berlaku 2 hari. Jangan bagikan tautan pribadi ini.'
        );
    }
}
