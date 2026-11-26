<?php

namespace App\Jobs;

use App\Mail\GuestInvoiceMail;
use App\Models\RentalInvoice;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Support\EmailDeliveryGuard;
use App\Support\SimplePdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class SendGuestInvoiceEmail implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 45;

    public int $uniqueFor = 120;

    private bool $transportAccepted = false;

    private bool $syncTransportThrew = false;

    public function __construct(public string $invoiceId) {}

    public function uniqueId(): string
    {
        return $this->invoiceId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(): void
    {
        $this->transportAccepted = false;
        $this->syncTransportThrew = false;
        $recipientEmail = null;

        /** @var RentalInvoice|null $claimed */
        $claimed = DB::transaction(function () use (&$recipientEmail): ?RentalInvoice {
            $locked = RentalInvoice::with(['booking.guestApplicant', 'booking.facility', 'booking.sessions', 'payment'])
                ->whereKey($this->invoiceId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'issued'
                || ($locked->due_at && $locked->due_at->isPast())
                || in_array($locked->booking?->status, ['payment_expired', 'expired', 'cancelled', 'rejected'], true)) {
                return null;
            }

            if (in_array($locked->email_status, ['sent', 'simulated', 'uncertain'], true)) {
                return null;
            }

            if ($locked->email_status === 'sending') {
                // Active worker lock (< 3 minutes): skip without modifying.
                if ($locked->updated_at && $locked->updated_at->gt(now()->subMinutes(3))) {
                    return null;
                }

                // Stale 'sending' (> 3 minutes, e.g. worker SIGKILL or post-SMTP DB failure):
                // transition safely to 'uncertain' and NEVER automatically resend.
                $locked->update([
                    'email_status' => 'uncertain',
                    'email_error' => 'Status pengiriman tidak pasti (proses terhenti saat/setelah transmisi). Diperlukan verifikasi operator sebelum kirim ulang.',
                ]);

                return null;
            }

            $guest = $locked->booking?->guestApplicant;
            if (! $guest?->email) {
                $locked->update(['email_status' => 'failed', 'email_error' => 'Email pemohon tidak tersedia.']);

                return null;
            }

            if (! $guest->email_verified_at) {
                $locked->update(['email_status' => 'waiting_verification', 'email_error' => null]);

                return null;
            }

            if (! EmailDeliveryGuard::isRecipientAllowed($guest->email)) {
                EmailDeliveryGuard::logBlocked('SendGuestInvoiceEmail', $guest->email, 'Penerima tidak diizinkan oleh kebijakan pengiriman email.');
                $locked->update([
                    'email_status' => 'blocked',
                    'email_sent_at' => null,
                    'email_error' => 'Pengiriman diblokir oleh kebijakan pengiriman email.',
                ]);

                return null;
            }

            if ($locked->pdf_path && ! Storage::disk('local')->exists($locked->pdf_path)) {
                $pdf = SimplePdf::renderInvoice(app(OfficialDocumentDataFactory::class)->invoice($locked));
                Storage::disk('local')->put($locked->pdf_path, $pdf);
            }

            $locked->update(['email_status' => 'sending', 'email_error' => null]);
            $recipientEmail = $guest->email;

            return $locked;
        }, 3);

        if (! $claimed || ! $recipientEmail) {
            return;
        }

        $quota = EmailDeliveryGuard::authorizeAndReserveQuota(
            EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
            $recipientEmail,
            enforceCooldown: false,
            enforceRecipientRate: false,
        );
        if (! $quota['allowed']) {
            $claimed->update([
                'email_status' => 'blocked',
                'email_sent_at' => null,
                'email_error' => $quota['reason'] ?? 'Pengiriman email invoice diblokir oleh batas kebijakan pengiriman.',
            ]);

            return;
        }

        try {
            $url = URL::temporarySignedRoute(
                'guest.invoice.show',
                now()->addDays((int) config('sifora.invoice_link_days', 7)),
                ['invoice' => $claimed->id]
            );
            $delivery = EmailDeliveryGuard::withAuthorizedContext(
                EmailDeliveryGuard::PURPOSE_GUEST_INVOICE,
                [$recipientEmail],
                fn () => EmailDeliveryGuard::trackMailDelivery(
                    fn () => Mail::to($recipientEmail)->send(new GuestInvoiceMail($claimed, $url)),
                    'mail'
                )
            );
        } catch (\Throwable $exception) {
            $this->syncTransportThrew = true;
            $claimed->update([
                'email_status' => 'failed',
                'email_error' => EmailDeliveryGuard::sanitizeErrorMessage($exception->getMessage()),
            ]);

            throw $exception;
        }

        if ($delivery['outcome'] === 'blocked') {
            $claimed->update([
                'email_status' => 'blocked',
                'email_sent_at' => null,
                'email_error' => 'Pengiriman dibatalkan oleh penjaga pengiriman email.',
            ]);

            return;
        }

        if ($delivery['outcome'] === 'simulated') {
            $claimed->update([
                'email_status' => 'simulated',
                'email_sent_at' => null,
                'email_error' => null,
            ]);

            return;
        }

        $this->transportAccepted = true;
        $sentAt = now();

        try {
            $claimed->update([
                'email_status' => 'sent',
                'email_sent_at' => $sentAt,
                'email_error' => null,
            ]);
        } catch (\Throwable $dbException) {
            $persisted = false;
            if (DB::connection()->getDriverName() !== 'sqlite' && DB::transactionLevel() === 0) {
                try {
                    DB::reconnect();
                    RentalInvoice::whereKey($claimed->id)->update([
                        'email_status' => 'sent',
                        'email_sent_at' => $sentAt,
                        'email_error' => null,
                    ]);
                    $persisted = true;
                } catch (\Throwable $retryDbException) {
                    report($retryDbException);
                }
            }

            if (! $persisted) {
                // Best-effort mark uncertain (if DB still accepts a simple update), else keep 'sending' — NEVER 'failed'.
                Log::critical('SendGuestInvoiceEmail: transport menerima email tetapi pembaruan DB gagal; retry otomatis dihentikan untuk mencegah duplikasi.', [
                    'invoice_id' => $claimed->id,
                    'booking_id' => $claimed->booking_id,
                ]);
                report($dbException);
            }
        }
    }

    public function failed(\Throwable $exception): void
    {
        if ($this->transportAccepted) {
            return;
        }

        $sanitized = EmailDeliveryGuard::sanitizeErrorMessage($exception->getMessage());

        if ($this->syncTransportThrew) {
            RentalInvoice::whereKey($this->invoiceId)
                ->whereNotIn('email_status', ['sent', 'simulated', 'blocked', 'uncertain'])
                ->update([
                    'email_status' => 'failed',
                    'email_error' => $sanitized,
                ]);

            return;
        }

        // Job failed outside handle()'s transport catch (e.g. worker SIGKILL, timeout, MaxAttemptsExceeded
        // while status is 'sending'). Never mark 'sending' as 'failed' — transition safely to 'uncertain'.
        RentalInvoice::whereKey($this->invoiceId)
            ->where('email_status', 'sending')
            ->update([
                'email_status' => 'uncertain',
                'email_error' => 'Job terhenti saat status sending ('.$sanitized.'). Verifikasi sebelum kirim ulang.',
            ]);

        RentalInvoice::whereKey($this->invoiceId)
            ->where('email_status', 'pending')
            ->update([
                'email_status' => 'failed',
                'email_error' => $sanitized,
            ]);
    }
}
