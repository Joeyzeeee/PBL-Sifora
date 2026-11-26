<?php

namespace App\Notifications;

use App\Support\ProductionDemo;
use App\Support\SiforaMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public $bookingCode;

    public $stepName;

    public bool $productionDemo;

    /**
     * Buat instance notifikasi baru.
     */
    public function __construct($bookingCode, $stepName, bool $productionDemo = false)
    {
        $this->bookingCode = $bookingCode;
        $this->stepName = $stepName;
        $this->productionDemo = $productionDemo;
    }

    /**
     * Tentukan saluran pengiriman notifikasi (misal: mail, database).
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Dapatkan representasi email dari notifikasi.
     */
    public function toMail($notifiable): MailMessage
    {
        $isProductionDemo = $this->productionDemo || ProductionDemo::enabled();
        $subject = 'Pengingat Persetujuan Booking: '.$this->bookingCode;
        if ($isProductionDemo) {
            $subject = '[DEMONSTRASI] SIFORA — Pengingat Persetujuan Booking: '.$this->bookingCode;
        }

        $mail = (new MailMessage)->subject($subject);

        if ($isProductionDemo) {
            $mail->line(ProductionDemo::TRANSACTION_LABEL)
                ->line(SiforaMail::DEMO_NOTICE);
        }

        return $mail
            ->line('Anda memiliki pending persetujuan untuk langkah: '.$this->stepName)
            ->line('Kode Booking: '.$this->bookingCode)
            ->action('Buka Sifora', url('/login'))
            ->line('Segera lakukan tindakan pada sistem.');
    }
}
