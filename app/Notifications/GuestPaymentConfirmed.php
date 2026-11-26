<?php

namespace App\Notifications;

use App\Support\ProductionDemo;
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
        private bool $productionDemo = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isProductionDemo = $this->productionDemo || ProductionDemo::enabled();

        $paragraphs = $this->stagingDemo
            ? [StagingDemoMode::LABEL, 'Pembayaran Sandbox terverifikasi. Dokumen uji simulasi tersedia sebagai PDF dan tidak berlaku sebagai Surat Izin resmi.']
            : ['Pembayaran pengajuan Anda telah diverifikasi oleh sistem. Surat Izin yang telah diterbitkan tersedia sebagai PDF.'];

        if ($isProductionDemo) {
            $paragraphs = [
                ProductionDemo::TRANSACTION_LABEL,
                ProductionDemo::LABEL,
                'Pembayaran uji Midtrans Sandbox tercatat untuk demonstrasi sistem PBL SIFORA (bukan transaksi uang sungguhan, tidak mengklaim persetujuan resmi institusi, dan dokumen PDF tidak mengklaim tanda tangan elektronik resmi).',
            ];
        }

        return SiforaMail::notification(
            ($isProductionDemo || $this->stagingDemo) ? 'SIFORA — Pembayaran Uji Sandbox dan Dokumen Demonstrasi' : 'SIFORA — Pembayaran Berhasil dan Surat Izin Tersedia',
            'Pembayaran terverifikasi',
            $paragraphs,
            ['Kode pengajuan' => $this->bookingCode, 'Nomor invoice' => $this->invoiceNumber,
                'Fasilitas' => $this->facilityName, 'Total pembayaran' => 'Rp '.number_format((float) $this->amount, 0, ',', '.')],
            [['label' => ($isProductionDemo || $this->stagingDemo) ? 'Unduh Dokumen Uji (PDF)' : 'Unduh Surat Izin (PDF)', 'url' => $this->permitUrl],
                ['label' => 'Lacak Pengajuan', 'url' => $this->trackingUrl]],
            'Kedua tautan berlaku 7 hari. Jika kedaluwarsa, minta tautan pribadi baru melalui halaman Lacak. Jangan bagikan email ini.',
            $isProductionDemo,
        );
    }
}
