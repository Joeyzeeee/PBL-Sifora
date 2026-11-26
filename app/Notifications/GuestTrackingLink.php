<?php

namespace App\Notifications;

use App\Support\ProductionDemo;
use App\Support\SiforaMail;
use App\Support\StagingDemoMode;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestTrackingLink extends Notification
{
    public function __construct(
        private string $code,
        private string $url,
        private string $verificationUrl,
        private bool $stagingDemo = false,
        private bool $productionDemo = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isProductionDemo = $this->productionDemo || ProductionDemo::enabled();
        $paragraphs = [
            'Pengajuan fasilitas menunggu pemeriksaan BAU.',
            'Verifikasi alamat email agar tautan tagihan demonstrasi dapat dikirim setelah seluruh persetujuan selesai.',
        ];
        if ($isProductionDemo) {
            array_unshift(
                $paragraphs,
                ProductionDemo::TRANSACTION_LABEL,
                'Pengajuan ini merupakan demonstrasi sistem PBL SIFORA, tidak mengklaim persetujuan resmi institusi, dan tidak menimbulkan kewajiban pembayaran uang sungguhan.'
            );
        } elseif ($this->stagingDemo) {
            array_unshift($paragraphs, StagingDemoMode::LABEL);
        } else {
            $paragraphs = [
                'Pengajuan fasilitas menunggu pemeriksaan BAU.',
                'Verifikasi alamat email agar tagihan dapat dikirim setelah seluruh persetujuan selesai.',
            ];
        }

        return SiforaMail::notification(
            'SIFORA — Pengajuan Diterima dan Verifikasi Email',
            'Pengajuan Anda telah diterima',
            $paragraphs,
            ['Kode pengajuan' => $this->code],
            [['label' => 'Verifikasi Email', 'url' => $this->verificationUrl], ['label' => 'Lacak Pengajuan', 'url' => $this->url]],
            'Tautan verifikasi berlaku 2 hari. Tautan lacak pribadi berlaku 90 hari. Jangan bagikan tautan pribadi ini.',
            $isProductionDemo,
        );
    }
}
