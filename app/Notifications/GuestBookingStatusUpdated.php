<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Support\SiforaMail;

class GuestBookingStatusUpdated extends Notification
{
    public function __construct(private string $code, private string $status) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = match ($this->status) {
            'under_review' => 'Pengajuan Anda telah diverifikasi BAU dan sedang menunggu persetujuan Wadir II. Pembayaran belum tersedia.',
            'awaiting_payment' => 'Pengajuan Anda telah disetujui Wadir II. Tagihan tersedia; gunakan tautan pribadi dari email saat pengajuan dikirim untuk membuka pembayaran.',
            'approved' => 'Pengajuan Anda telah disetujui. Gunakan tautan pribadi dari email saat pengajuan dikirim untuk mengunduh Surat Izin.',
            'rejected' => 'Pengajuan Anda ditolak. Lihat status melalui halaman Lacak dan hubungi BAU jika memerlukan penjelasan.',
            'revision_required' => 'BAU meminta perbaikan data pengajuan. Buka tautan pribadi dari email pertama untuk membaca catatan dan mengirim revisi.',
            default => 'Status pengajuan Anda telah diperbarui.',
        };

        return SiforaMail::notification(
            'SIFORA — Pembaruan Pengajuan '.$this->code,
            'Status pengajuan diperbarui',
            [$message],
            ['Kode pengajuan' => $this->code],
            [['label' => 'Lacak Pengajuan', 'url' => route('guest.track.index', ['kode' => $this->code])]],
            'Untuk melihat dokumen pribadi, gunakan tautan lacak pribadi dari email Anda.'
        );
    }
}
