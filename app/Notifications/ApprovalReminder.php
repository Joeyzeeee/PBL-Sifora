<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public $bookingCode;
    public $stepName;

    /**
     * Buat instance notifikasi baru.
     */
    public function __construct($bookingCode, $stepName)
    {
        $this->bookingCode = $bookingCode;
        $this->stepName = $stepName;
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
        return (new MailMessage)
            ->subject('Pengingat Persetujuan Booking: ' . $this->bookingCode)
            ->line('Anda memiliki pending persetujuan untuk langkah: ' . $this->stepName)
            ->line('Kode Booking: ' . $this->bookingCode)
            ->action('Buka Sifora', url('/login'))
            ->line('Segera lakukan tindakan pada sistem.');
    }
}