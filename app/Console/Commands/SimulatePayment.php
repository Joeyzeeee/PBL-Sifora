<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Notifications\GuestPaymentConfirmed;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\PermitService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SimulatePayment extends Command
{
    protected $signature = 'booking:simulate-payment {code : Kode pengajuan booking (contoh: EXT-20261118-D5GIIE)}';
    protected $description = 'Simulasikan pelunasan pembayaran booking eksternal di lokal tanpa gateway Midtrans';

    public function handle(BookingWorkflowService $workflow, PermitService $permitService): int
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

        $invoice = $booking->invoices()->whereIn('status', ['issued'])->latest()->first();

        DB::transaction(function () use ($booking, $payment, $invoice, $workflow, $permitService) {
            if ($payment) {
                $payment->update([
                    'status' => 'paid',
                    'transaction_id' => 'SIMULATED-' . time(),
                    'payment_type' => 'bank_transfer_simulation',
                    'paid_at' => now(),
                ]);
            }

            if ($invoice) {
                $invoice->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);
            }

            $workflow->changeStatus($booking, 'approved', null, 'Pembayaran diverifikasi via simulasi lokal.');
            $booking->update(['approved_at' => now()]);

            $fresh = Booking::with(['guestApplicant', 'facility', 'approvals.approver', 'sessions'])->find($booking->id);
            $permit = $permitService->issueIfReady($fresh);

            if ($fresh->guestApplicant?->email) {
                $paidInvoice = $fresh->invoices()->where('status', 'paid')->latest()->first();
                if ($paidInvoice) {
                    Notification::route('mail', $fresh->guestApplicant->email)->notify(new GuestPaymentConfirmed(
                        $fresh->booking_code,
                        $paidInvoice->invoice_number,
                        (string) $paidInvoice->total,
                        $permit !== null,
                    ));
                }
            }
        });

        $this->info("Berhasil! Pembayaran untuk booking [{$code}] telah diset LUNAS (PAID).");
        $this->info("- Status Booking: Disetujui (Approved)");
        $this->info("- Surat Izin: Diterbitkan");
        $this->info("- Email Konfirmasi Pembayaran: Dikirim ke Mailpit ({$booking->guestApplicant?->email})");

        return self::SUCCESS;
    }
}
