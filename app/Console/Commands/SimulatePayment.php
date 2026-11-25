<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;

class SimulatePayment extends Command
{
    protected $signature = 'booking:simulate-payment {code : Kode pengajuan booking (contoh: EXT-20261118-D5GIIE)}';
    protected $description = 'Rekonsiliasi status pembayaran eksternal dari server Midtrans';

    public function handle(): int
    {
        $code = strtoupper(trim($this->argument('code')));
        $booking = Booking::with(['guestApplicant', 'invoices', 'payments'])->where('booking_code', $code)->first();

        if (! $booking) {
            $this->error("Booking dengan kode [{$code}] tidak ditemukan.");
            return self::FAILURE;
        }

        if ($booking->status === 'approved') {
            $this->info("Booking [{$code}] sudah berstatus Disetujui (Approved).");
            return self::SUCCESS;
        }

        $payment = $booking->payments()->whereIn('status', ['pending', 'failed'])->latest()->first();

        if ($payment && app(\App\Services\Booking\MidtransSnapService::class)->syncPaymentStatus($payment)) {
            $this->info("✅ Berhasil! Terverifikasi langsung dari server Midtrans (Settlement).");
            $this->info("- Status Booking: Disetujui (Approved)");
            $this->info("- Surat Izin: Diterbitkan otomatis");
            $this->info("- Email Konfirmasi: Dikirim ke Mailpit ({$booking->guestApplicant?->email})");
            return self::SUCCESS;
        }

        $this->error('Pembayaran belum terverifikasi oleh server Midtrans. Status booking dan dokumen tidak diubah.');

        return self::FAILURE;
    }
}
