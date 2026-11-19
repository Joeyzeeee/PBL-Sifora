<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Support\SiforaMail;

class GuestTrackingLink extends Notification
{
    public function __construct(private string $code, private string $url, private string $verificationUrl) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return SiforaMail::notification(
            'SIFORA — Pengajuan Diterima dan Verifikasi Email',
            'Pengajuan Anda telah diterima',
            ['Pengajuan fasilitas menunggu pemeriksaan BAU.', 'Verifikasi alamat email agar tagihan dapat dikirim setelah seluruh persetujuan selesai.'],
            ['Kode pengajuan' => $this->code],
            [['label' => 'Verifikasi Email', 'url' => $this->verificationUrl], ['label' => 'Lacak Pengajuan', 'url' => $this->url]],
            'Tautan verifikasi berlaku 2 hari. Tautan lacak pribadi berlaku 90 hari. Jangan bagikan tautan pribadi ini.'
        );
    }
}
