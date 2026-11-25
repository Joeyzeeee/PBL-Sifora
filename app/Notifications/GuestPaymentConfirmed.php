<?php

namespace App\Notifications;

use App\Support\SiforaMail;
use App\Support\StagingDemoMode;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestPaymentConfirmed extends Notification
{
    public function __construct(
        private string $bookingCode,
        private string $invoiceNumber,
        private string $amount,
        private string $facilityName,
        private string $permitUrl,
        private string $trackingUrl,
        private bool $stagingDemo = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $paragraphs = $this->stagingDemo
            ? [StagingDemoMode::LABEL, 'Pembayaran Sandbox terverifikasi. Dokumen uji simulasi tersedia sebagai PDF dan tidak berlaku sebagai Surat Izin resmi.']
            : ['Pembayaran pengajuan Anda telah diverifikasi oleh sistem. Surat Izin yang telah diterbitkan tersedia sebagai PDF.'];

        return SiforaMail::notification(
            $this->stagingDemo ? 'SIFORA - Pembayaran Uji dan Dokumen Simulasi' : 'SIFORA — Pembayaran Berhasil dan Surat Izin Tersedia',
            'Pembayaran terverifikasi',
            $paragraphs,
            ['Kode pengajuan' => $this->bookingCode, 'Nomor invoice' => $this->invoiceNumber,
                'Fasilitas' => $this->facilityName, 'Total pembayaran' => 'Rp '.number_format((float) $this->amount, 0, ',', '.')],
            [['label' => $this->stagingDemo ? 'Unduh Dokumen Uji (PDF)' : 'Unduh Surat Izin (PDF)', 'url' => $this->permitUrl],
                ['label' => 'Lacak Pengajuan', 'url' => $this->trackingUrl]],
            'Kedua tautan berlaku 7 hari. Jika kedaluwarsa, minta tautan pribadi baru melalui halaman Lacak. Jangan bagikan email ini.'
        );
    }
}
