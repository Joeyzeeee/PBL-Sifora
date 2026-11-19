<?php

namespace App\Support;

use Illuminate\Notifications\Messages\MailMessage;

class SiforaMail
{
    public static function notification(string $subject, string $title, array $paragraphs, array $rows = [], array $actions = [], ?string $note = null): MailMessage
    {
        $data = compact('title', 'paragraphs', 'rows', 'actions', 'note');

        return (new MailMessage)
            ->from(config('mail.from.address'), 'SIFORA')
            ->subject($subject)
            ->view('emails.notification', $data)
            ->text('emails.notification-text', $data);
    }
}
