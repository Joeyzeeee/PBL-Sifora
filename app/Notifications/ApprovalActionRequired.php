<?php

namespace App\Notifications;

use App\Support\ProductionDemo;
use App\Support\SiforaMail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ApprovalActionRequired extends Notification
{
    public function __construct(
        public readonly string $approvalId,
        public readonly string $bookingCode,
        public readonly string $stepName,
        public readonly bool $productionDemo = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $isProductionDemo = $this->productionDemo || ProductionDemo::enabled();
        $subject = "Tinjau pengajuan SIFORA {$this->bookingCode}";
        if ($isProductionDemo) {
            $subject = "[DEMONSTRASI] SIFORA — Tinjau pengajuan {$this->bookingCode}";
        }

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting('Halo, '.$notifiable->name);

        if ($isProductionDemo) {
            $mail->line(ProductionDemo::TRANSACTION_LABEL)
                ->line(SiforaMail::DEMO_NOTICE);
        }

        return $mail
            ->line("Pengajuan {$this->bookingCode} menunggu tindakan Anda pada tahap {$this->stepName}.")
            ->line('Formulir permohonan dan lampiran tersedia melalui tautan aman setelah masuk ke SIFORA.')
            ->action('Tinjau berkas', route('approval.review', $this->approvalId))
            ->line('Abaikan email ini jika tahap tersebut telah diproses.');
    }
}
