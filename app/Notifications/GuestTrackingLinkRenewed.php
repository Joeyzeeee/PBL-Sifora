<?php

namespace App\Notifications;

use App\Support\SiforaMail;
use App\Support\StagingDemoMode;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestTrackingLinkRenewed extends Notification
{
    public function __construct(private string $code, private string $url, private ?string $verificationUrl = null, private bool $stagingDemo = false, private bool $productionDemo = false) {}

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

        $paragraphs = ['Tautan baru di bawah menggantikan tautan lacak sebelumnya.'.($this->verificationUrl ? ' Verifikasi email diperlukan untuk menerima tagihan.' : '')];
        if ($this->productionDemo) {
            array_unshift($paragraphs, \App\Support\ProductionDemo::TRANSACTION_LABEL);
        } elseif ($this->stagingDemo) {
            array_unshift($paragraphs, StagingDemoMode::LABEL);
        }

        return SiforaMail::notification(
            'SIFORA — Tautan Pelacakan Pengajuan Anda',
            'Tautan pribadi terbaru',
            $paragraphs,
            ['Kode pengajuan' => $this->code],
            $actions,
            'Tautan lacak berlaku 90 hari; tautan verifikasi email berlaku 2 hari. Jangan bagikan tautan pribadi ini.'
        );
    }
}
