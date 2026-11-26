<?php

namespace App\Support;

use Illuminate\Notifications\Messages\MailMessage;

class SiforaMail
{
    public const DEMO_NOTICE = 'Email ini berasal dari lingkungan Demonstrasi Sistem PBL SIFORA (bukan layanan operasional resmi institusi dan tidak menimbulkan kewajiban pembayaran uang sungguhan).';

    public static function notification(
        string $subject,
        string $title,
        array $paragraphs,
        array $rows = [],
        array $actions = [],
        ?string $note = null,
        bool $productionDemo = false,
    ): MailMessage {
        $isProductionDemo = $productionDemo || ProductionDemo::enabled();

        if ($isProductionDemo && ! str_starts_with($subject, '[DEMONSTRASI]')) {
            $subject = '[DEMONSTRASI] '.$subject;
        }

        $data = compact('title', 'paragraphs', 'rows', 'actions', 'note', 'isProductionDemo');

        return (new MailMessage)
            ->from(config('mail.from.address'), 'SIFORA')
            ->subject($subject)
            ->view('emails.notification', $data)
            ->text('emails.notification-text', $data);
    }
}
