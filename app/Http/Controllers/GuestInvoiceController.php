<?php

namespace App\Http\Controllers;

use App\Jobs\SendGuestInvoiceEmail;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\RentalInvoice;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\GrahaInvoiceService;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\MidtransSnapService;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Services\Booking\PermitService;
use App\Support\GuestPaymentReturnAccess;
use App\Support\SimplePdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuestInvoiceController extends Controller
{
    public function show(RentalInvoice $invoice): Response
    {
        $this->guestInvoice($invoice);
        abort_unless($invoice->booking->guestApplicant?->email_verified_at, 403);
        $this->ensureInvoicePdfExists($invoice);

        // Sinkronisasi status pembayaran dengan Midtrans jika masih awaiting_payment
        if (in_array($invoice->booking->status, ['awaiting_payment', 'waiting_payment'], true)) {
            $pendingPayment = $invoice->booking->payments()->where('status', 'pending')->latest()->first();
            if ($pendingPayment) {
                app(MidtransSnapService::class)->syncPaymentStatus($pendingPayment);
                $invoice = $invoice->fresh(['booking.facility', 'booking.guestApplicant', 'payment']);
            }
        }

        $invoice->load(['booking.facility', 'booking.guestApplicant', 'payment']);
        $downloadUrl = URL::temporarySignedRoute('guest.invoice.download', now()->addMinutes(30), ['invoice' => $invoice->id]);
        $payUrl = URL::temporarySignedRoute('guest.invoice.pay', now()->addMinutes(30), ['invoice' => $invoice->id]);

        return response()->view('public.guest-invoice', compact('invoice', 'downloadUrl', 'payUrl'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function download(RentalInvoice $invoice): BinaryFileResponse
    {
        $this->guestInvoice($invoice);
        abort_unless($invoice->booking->guestApplicant?->email_verified_at, 403);
        $this->ensureInvoicePdfExists($invoice);
        abort_unless(Storage::disk('local')->exists($invoice->pdf_path), 404);

        return response()->download(Storage::disk('local')->path($invoice->pdf_path), $invoice->invoice_number.'.pdf', [
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    public function pay(
        Request $request,
        RentalInvoice $invoice,
        MidtransSnapService $gateway,
        GuestPaymentReturnAccess $returnAccess,
    ): RedirectResponse {
        $this->guestInvoice($invoice);
        abort_unless($invoice->booking->guestApplicant?->email_verified_at, 403);
        abort_if(! app(\App\Support\StagingDemoMode::class)->isDemoBooking($invoice->booking)
            && app(\App\Support\StagingDemoMode::class)->isSimulationRate($invoice->rate), 409);
        if ($invoice->status === 'paid' || $invoice->payment?->status === 'paid') {
            abort(409, 'Tagihan sudah lunas. Tidak dapat melakukan pembayaran ulang.');
        }
        abort_unless($invoice->status === 'issued' && $invoice->due_at->isFuture()
            && $invoice->booking->status === 'awaiting_payment'
            && $invoice->payment?->status === 'pending'
            && (int) $invoice->payment->amount === (int) $invoice->total, 409);
        abort_unless($invoice->booking->approvals()->where('role_name', 'bau')->reorder()->orderByDesc('step_order')->value('status') === 'approved'
            && $invoice->booking->approvals()->where('role_name', 'leadership')->reorder()->orderByDesc('step_order')->value('status') === 'approved', 409);

        try {
            $payment = $gateway->initiate($invoice->payment);
            $returnAccess->grant($request, $payment);
        } catch (\Throwable $exception) {
            report($exception);
            if ($exception->getCode() === 401) {
                return back()->withErrors(['payment' => 'Midtrans menolak autentikasi pembayaran. Hubungi BAU.']);
            }

            return back()->withErrors(['payment' => 'Tautan pembayaran belum tersedia. Coba lagi atau hubungi BAU.']);
        }
        $url = $payment->redirect_url;

        return $url ? redirect()->away($url) : back()->withErrors(['payment' => 'Tautan pembayaran belum tersedia.']);
    }

    public function paymentReturn(
        Request $request,
        RentalInvoice $invoice,
        GuestPaymentReturnAccess $returnAccess,
    ): Response {
        $this->guestInvoice($invoice);
        abort_unless($invoice->booking->guestApplicant?->email_verified_at, 403);
        $payment = $invoice->payment;
        abort_unless($payment && $payment->booking_id === $invoice->booking_id, 404);
        $returnedOrderId = $request->query('order_id');
        abort_if(is_string($returnedOrderId) && ! hash_equals($payment->order_id, $returnedOrderId), 403);
        $returnAccess->clear($request);

        // Rekonsiliasi langsung dengan Midtrans Get Status API agar status diperbarui segera
        if (in_array($payment->status, ['pending', 'unpaid'], true)) {
            try {
                app(MidtransSnapService::class)->syncPaymentStatus($payment);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $invoice = $invoice->fresh(['booking.facility', 'booking.guestApplicant', 'booking.payments', 'booking.invoices', 'payment']);
        $booking = $invoice->booking;
        abort_unless($booking && $booking->guestApplicant, 404);

        return app(GuestBookingController::class)->renderTrackingResponse(
            $booking->guestApplicant,
            token: null,
            paymentReturn: true,
            syncPayment: false
        );
    }

    private function ensureInvoicePdfExists(RentalInvoice $invoice): void
    {
        if ($invoice->pdf_path && ! Storage::disk('local')->exists($invoice->pdf_path)) {
            try {
                $invoice->loadMissing(['booking.guestApplicant', 'booking.facility', 'booking.sessions', 'payment']);
                $pdf = SimplePdf::renderInvoice(app(OfficialDocumentDataFactory::class)->invoice($invoice));
                Storage::disk('local')->put($invoice->pdf_path, $pdf);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    public function resend(Request $request, RentalInvoice $invoice): RedirectResponse
    {
        $this->guestInvoice($invoice);

        if ($invoice->email_status === 'uncertain') {
            $request->validate([
                'confirm_uncertain_resend' => ['accepted'],
            ], [
                'confirm_uncertain_resend.accepted' => 'Konfirmasi verifikasi operator wajib dicentang sebelum mengirim ulang invoice dengan status tidak pasti.',
            ]);
        }

        DB::transaction(function () use ($request, $invoice): void {
            $locked = RentalInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->guestInvoice($locked);

            abort_unless($locked->status === 'issued'
                && in_array($locked->email_status, ['failed', 'simulated', 'blocked', 'uncertain'], true), 409);

            $payment = $locked->payment()->lockForUpdate()->first();
            abort_if(in_array($payment?->status, ['paid', 'paid_late'], true), 409);
            abort_if($locked->due_at && $locked->due_at->isPast(), 409);

            $booking = $locked->booking()->with('guestApplicant')->firstOrFail();
            abort_unless(in_array($booking->status, ['awaiting_payment', 'waiting_payment'], true), 409);

            $guest = $booking->guestApplicant;
            abort_unless($guest && $guest->email_verified_at && \App\Support\EmailDeliveryGuard::isValidEmailAddress($guest->email), 409);

            $previousStatus = $locked->email_status;
            $locked->update(['email_status' => 'pending', 'email_error' => null]);

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => $previousStatus === 'uncertain'
                    ? 'invoice_email.uncertain_rescheduled'
                    : 'invoice_email.resend_scheduled',
                'subject_type' => RentalInvoice::class,
                'subject_id' => $locked->id,
                'description' => $previousStatus === 'uncertain'
                    ? 'Operator menjadwalkan ulang pengiriman email invoice berstatus uncertain setelah verifikasi.'
                    : "Operator BAU menjadwalkan ulang pengiriman email invoice dari status {$previousStatus}.",
                'ip_address' => $request->ip(),
            ]);
        }, 3);

        try {
            SendGuestInvoiceEmail::dispatch($invoice->id);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['email' => 'Pengiriman ulang belum berhasil. Invoice tetap tersimpan.']);
        }

        return back()->with('status', 'Pengiriman ulang email invoice dijadwalkan.');
    }

    public function recover(Booking $booking, GrahaInvoiceService $issuer): RedirectResponse
    {
        DB::transaction(function () use ($booking, $issuer): void {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless($booking->user_id === null && $booking->applicant_type === 'external'
                && $booking->facility?->code === config('sifora.graha_facility_code')
                && $booking->status === 'awaiting_payment' && $booking->payment_due_at?->isFuture()
                && ! $booking->invoices()->exists() && ! $booking->payments()->exists(), 409);

            $bau = $booking->approvals()->where('role_name', 'bau')->orderByDesc('step_order')->first();
            $wad = $booking->approvals()->where('role_name', 'leadership')->orderByDesc('step_order')->first();
            abort_unless($bau?->status === 'approved' && $wad?->status === 'approved'
                && $wad->step_order > $bau->step_order && $wad->approver_id, 409);

            $invoice = $issuer->issue($booking, $wad, recovery: true);
            $booking->update(['price_amount' => $invoice->total, 'payment_due_at' => $invoice->due_at]);
            ActivityLog::create([
                'user_id' => request()->user()->id,
                'action' => 'invoice.recovered',
                'subject_type' => RentalInvoice::class,
                'subject_id' => $invoice->id,
                'description' => 'Invoice lama yang hilang diterbitkan ulang melalui tindakan BAU.',
                'ip_address' => request()->ip(),
            ]);
        });

        return back()->with('status', 'Invoice diterbitkan dari pengajuan lama. Verifikasi tagihan dan status email sebelum menghubungi pemohon.');
    }

    public function void(Request $request, RentalInvoice $invoice): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:1000']]);
        DB::transaction(function () use ($invoice, $request, $data): void {
            $invoice = RentalInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($invoice->status === 'issued', 409);
            $payment = $invoice->payment()->lockForUpdate()->first();
            abort_if(in_array($payment?->status, ['paid', 'paid_late'], true), 409);
            $booking = $invoice->booking()->lockForUpdate()->firstOrFail();
            $invoice->update(['status' => 'void', 'void_reason' => $data['reason'], 'voided_by' => $request->user()->id, 'voided_at' => now()]);
            if ($payment?->status === 'pending') {
                $payment->update(['status' => 'cancelled']);
            }
            if ($booking->status === 'awaiting_payment') {
                app(BookingWorkflowService::class)->changeStatus($booking, 'payment_expired', $request->user(), 'Invoice dibatalkan BAU: '.$data['reason']);
            }
            ActivityLog::create([
                'user_id' => $request->user()->id, 'action' => 'invoice.void',
                'subject_type' => RentalInvoice::class, 'subject_id' => $invoice->id,
                'description' => $data['reason'], 'ip_address' => $request->ip(),
            ]);
        });

        return back()->with('status', 'Invoice dibatalkan. Riwayat tetap tersimpan.');
    }

    private function guestInvoice(RentalInvoice $invoice): void
    {
        abort_unless($invoice->booking->user_id === null
            && $invoice->booking->applicant_type === 'external'
            && $invoice->booking->facility?->code === config('sifora.graha_facility_code'), 404);
    }
}
