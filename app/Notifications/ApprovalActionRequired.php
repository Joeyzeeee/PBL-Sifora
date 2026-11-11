<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalActionRequired extends Notification
{
    public function __construct(
        public readonly string $approvalId,
        public readonly string $bookingCode,
        public readonly string $stepName,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Tinjau pengajuan SIFORA {$this->bookingCode}")
            ->greeting('Halo, '.$notifiable->name)
            ->line("Pengajuan {$this->bookingCode} menunggu tindakan Anda pada tahap {$this->stepName}.")
            ->line('Formulir permohonan dan lampiran tersedia melalui tautan aman setelah masuk ke SIFORA.')
            ->action('Tinjau berkas', route('approval.review', $this->approvalId))
            ->line('Abaikan email ini jika tahap tersebut telah diproses.');
    }
}
