<?php

namespace App\Services\Booking;

use App\Jobs\SendGuestInvoiceEmail;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\FacilityDailyRate;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Services\Maintenance\MaintenanceSchedulingService;
use App\Support\SimplePdf;
use App\Support\StagingDemoMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GrahaInvoiceService
{
    /** Dipanggil di dalam transaksi keputusan Wadir II. */
    public function issue(Booking $booking, BookingApproval $approval, bool $recovery = false): RentalInvoice
    {
        if (! \App\Support\ProductionDemo::matches($booking)) {
            throw ValidationException::withMessages(['invoice' => 'Lingkungan invoice berbeda dari pengajuan.']);
        }
        $existing = RentalInvoice::where('approval_id', $approval->id)->first();
        if ($existing) {
            return $existing;
        }

        $booking->loadMissing('facility');
        if ($booking->user_id !== null || $booking->applicant_type !== 'external'
            || $booking->facility?->code !== config('sifora.graha_facility_code')
            || ! in_array($booking->status, $recovery ? ['awaiting_payment'] : ['under_review'], true)
            || $booking->approvals()->where('role_name', 'bau')->where('status', 'approved')->doesntExist()
            || $approval->role_name !== 'leadership' || $approval->status !== 'approved') {
            throw ValidationException::withMessages(['invoice' => 'Pengajuan belum memenuhi syarat penerbitan invoice Graha.']);
        }
        app(MaintenanceSchedulingService::class)->assertFacilityConfigured($booking->facility);

        $today = CarbonImmutable::now(config('app.timezone'))->toDateString();
        $demo = app(StagingDemoMode::class);
        if ($demo->isDemoBooking($booking)) {
            $demo->assertSafe();
        }
        $demoBooking = $demo->isDemoBooking($booking);
        $rate = FacilityDailyRate::where('facility_id', $booking->facility_id)
            ->where('status', 'approved')->whereNotNull('approved_by')->whereNotNull('approved_at')
            ->whereDate('effective_date', '<=', $today)
            ->when($demoBooking,
                fn ($query) => $query->where('note', 'like', '%'.StagingDemoMode::LABEL.'%'),
                fn ($query) => $query->where(fn ($q) => $q->whereNull('note')
                    ->orWhere('note', 'not like', '%'.StagingDemoMode::LABEL.'%')))
            ->orderByDesc('effective_date')->orderByDesc('approved_at')->orderByDesc('id')->first();
        if (! $rate || (float) $rate->daily_amount <= 0) {
            Log::warning('Invoice Graha ditahan: tarif yang memenuhi syarat tidak tersedia.', [
                'booking_id' => $booking->id, 'facility_id' => $booking->facility_id,
                'demo_booking' => $demoBooking,
            ]);
            throw ValidationException::withMessages(['invoice' => 'Tarif harian resmi Graha belum tersedia. BAU perlu mengajukan tarif untuk disahkan Wadir II.']);
        }

        $days = $this->billableDays($booking);
        $daily = (int) $rate->daily_amount;
        $total = $days * $daily;
        if ($total <= 0 || $total > 9999999999999) {
            throw ValidationException::withMessages(['invoice' => 'Nominal invoice tidak valid. Periksa tarif dan jadwal.']);
        }

        $now = now();
        $due = $now->copy()->addHours((int) config('sifora.invoice_due_hours', 24));
        $payment = Payment::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'order_id' => 'PAY-'.$booking->booking_code.'-'.Str::upper(Str::random(6)),
            'payment_phase' => 'rental',
            'amount' => $total,
            'currency' => 'IDR',
            'gateway' => 'midtrans',
            'status' => 'pending',
            'expires_at' => $due,
        ]);
        $invoice = RentalInvoice::create([
            'invoice_number' => 'INV-'.now()->format('Y').'-'.$booking->booking_code,
            'booking_id' => $booking->id,
            'approval_id' => $approval->id,
            'facility_daily_rate_id' => $rate->id,
            'payment_id' => $payment->id,
            'revision' => 1,
            'daily_rate' => $daily,
            'billable_days' => $days,
            'subtotal' => $total,
            'total' => $total,
            'status' => 'issued',
            'issued_at' => $now,
            'due_at' => $due,
            'issued_by' => $approval->approver_id,
            'pdf_path' => "private/invoices/{$booking->id}/invoice-{$booking->booking_code}.pdf",
        ]);

        try {
            if (! Storage::disk('local')->exists($invoice->pdf_path)) {
                $invoice->loadMissing(['booking.guestApplicant', 'booking.facility', 'booking.sessions', 'payment']);
                $pdf = SimplePdf::renderInvoice(app(OfficialDocumentDataFactory::class)->invoice($invoice));
                Storage::disk('local')->put($invoice->pdf_path, $pdf);
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        $invoiceId = $invoice->id;
        DB::afterCommit(function () use ($invoiceId): void {
            try {
                SendGuestInvoiceEmail::dispatch($invoiceId);
            } catch (\Throwable $exception) {
                RentalInvoice::whereKey($invoiceId)->update([
                    'email_status' => 'failed',
                    'email_error' => \App\Support\EmailDeliveryGuard::sanitizeErrorMessage($exception->getMessage()),
                ]);
                report($exception);
            }
        });

        return $invoice;
    }

    /** Setiap tanggal penggunaan lokal dihitung sekali, termasuk beberapa sesi pada tanggal yang sama. */
    public function billableDays(Booking $booking): int
    {
        $timezone = config('app.timezone', 'Asia/Jakarta');
        $dates = $booking->sessions()->where('status', '!=', 'cancelled')->get()
            ->map(fn ($session) => $session->start_at->copy()->timezone($timezone)->toDateString())
            ->unique();
        if ($dates->isNotEmpty()) {
            return $dates->count();
        }
        $start = CarbonImmutable::parse($booking->start_at)->timezone($timezone)->startOfDay();
        $end = CarbonImmutable::parse($booking->end_at)->timezone($timezone)->startOfDay();

        return max(1, $start->diffInDays($end) + 1);
    }
}
