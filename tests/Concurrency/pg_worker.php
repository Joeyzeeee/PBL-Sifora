<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\Payment;
use App\Services\Booking\BookingValidationService;
use App\Services\Booking\GrahaInvoiceService;
use App\Services\Booking\MidtransPaymentProcessor;
use App\Services\Booking\MidtransReconciliationService;
use App\Services\Booking\PermitService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require __DIR__.'/pg_bootstrap.php';
[$script, $action, $id, $signal, $delay, $optionsJson] = $argv;
$options = json_decode($optionsJson, true, 512, JSON_THROW_ON_ERROR);
$wait = static function () use ($signal, $delay): void {
    if ($signal !== '-') {
        touch($signal);
    }
    usleep((int) $delay * 1000);
};
$payload = static function (Payment $payment, string $status): array {
    $amount = number_format((float) $payment->amount, 2, '.', '');
    $code = $status === 'pending' ? '201' : '200';

    return [
        'order_id' => $payment->order_id,
        'status_code' => $code,
        'gross_amount' => $amount,
        'currency' => 'IDR',
        'signature_key' => hash('sha512', $payment->order_id.$code.$amount.'test_server_key'),
        'transaction_status' => $status,
        'transaction_id' => 'TRX-'.$payment->order_id,
        'payment_type' => 'bank_transfer',
        'fraud_status' => 'accept',
    ];
};

try {
    $result = match ($action) {
        'webhook', 'pending', 'reconcile' => DB::transaction(function () use ($id, $action, $wait, $payload): array {
            $payment = Payment::whereKey($id)->lockForUpdate()->firstOrFail();
            $wait();
            $status = $action === 'pending' ? 'pending' : 'settlement';
            $signed = $payload($payment, $status);
            if ($action === 'reconcile') {
                Http::fake(['api.sandbox.midtrans.com/*' => Http::response($signed, 200)]);

                return app(MidtransReconciliationService::class)->reconcile($payment);
            }

            return app(MidtransPaymentProcessor::class)->process($signed);
        }),
        'permit', 'fail_permit' => DB::transaction(function () use ($id, $action, $wait): array {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();
            $wait();
            if ($action === 'fail_permit') {
                config(['filesystems.disks.local.root' => dirname(__DIR__, 2).'/output/stage6b1/not-a-directory']);
                Storage::forgetDisk('local');
            }
            $document = app(PermitService::class)->issueIfReady($booking);

            return ['document_id' => $document?->id, 'document_number' => $document?->document_number];
        }),
        'invoice' => DB::transaction(function () use ($id, $options, $wait): array {
            $booking = Booking::whereKey($id)->lockForUpdate()->firstOrFail();
            $wait();
            $approval = BookingApproval::findOrFail($options['approval_id']);
            $invoice = app(GrahaInvoiceService::class)->issue($booking, $approval);

            return ['invoice_id' => $invoice->id, 'invoice_number' => $invoice->invoice_number];
        }),
        'slot' => DB::transaction(function () use ($id, $options, $wait): array {
            $facility = Facility::whereKey($id)->lockForUpdate()->firstOrFail();
            $wait();
            $start = \Carbon\Carbon::parse($options['start']);
            $end = \Carbon\Carbon::parse($options['end']);
            app(BookingValidationService::class)->lockAndVerifyAvailability($facility, $start, $end);
            $booking = Booking::create([
                'booking_code' => 'PG-CONC-'.Str::upper(Str::random(10)),
                'facility_id' => $facility->id,
                'user_id' => null,
                'applicant_type' => 'external',
                'event_name' => 'Uji bentrok konkuren',
                'start_at' => $start,
                'end_at' => $end,
                'status' => 'approved',
            ]);

            return ['booking_id' => $booking->id];
        }),
        default => throw new RuntimeException('Unknown worker action'),
    };
    echo json_encode(['outcome' => 'ok', 'result' => $result], JSON_THROW_ON_ERROR);
} catch (ValidationException $exception) {
    echo json_encode(['outcome' => 'rejected', 'reason' => 'schedule_conflict'], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    if ($action === 'fail_permit') {
        echo json_encode(['outcome' => 'failed_expected', 'type' => get_class($exception)], JSON_THROW_ON_ERROR);
    } else {
        fwrite(STDERR, get_class($exception).': '.$exception->getMessage());
        exit(1);
    }
}
