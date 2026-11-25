<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\GeneratedDocument;
use App\Models\GuestApplicant;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Services\Booking\PermitService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

require __DIR__.'/pg_bootstrap.php';

if (DB::connection()->getDatabaseName() !== 'sifora_stage6b1_concurrency') {
    throw new RuntimeException('Migration ditolak: database bukan database konkurensi khusus.');
}
Artisan::call('migrate:fresh', ['--force' => true]);

$root = dirname(__DIR__, 2);
$output = $root.'/output/stage6b1';
if (! is_dir($output)) {
    mkdir($output, 0777, true);
}
$categoryId = (string) Str::uuid();
DB::table('facility_categories')->insert(['id' => $categoryId, 'name' => 'Kategori konkurensi']);
$approver = User::factory()->create(['account_status' => 'active']);
$serial = 0;
$facility = static function (bool $graha = true) use ($categoryId, &$serial): Facility {
    $serial++;
    return Facility::create([
        'facility_category_id' => $categoryId,
        'code' => $graha ? 'GRH-01' : 'CONC-'.$serial,
        'name' => 'Fasilitas konkurensi '.$serial,
        'capacity' => 100,
        'status' => 'available',
        'allow_external' => true,
        'requires_payment' => $graha,
        'opening_time' => '07:00',
        'closing_time' => '17:00',
        'maintenance_duration_minutes' => 60,
    ]);
};
$graha = $facility();
$rate = FacilityDailyRate::create([
    'facility_id' => $graha->id, 'daily_amount' => 125000,
    'effective_date' => now()->subDay()->toDateString(), 'status' => 'approved',
    'proposed_by' => $approver->id, 'approved_by' => $approver->id, 'approved_at' => now(),
]);
$fixture = static function (string $state) use ($graha, $rate, $approver, &$serial): array {
    $serial++;
    $code = 'PG-CONC-'.$serial;
    $start = now()->addDays(14 + $serial)->setTime(9, 0);
    $booking = Booking::create([
        'booking_code' => $code, 'user_id' => null, 'facility_id' => $graha->id,
        'applicant_type' => 'external', 'event_name' => 'Uji konkurensi '.$serial,
        'purpose' => 'Pengujian terisolasi', 'participant_count' => 25,
        'start_at' => $start, 'end_at' => $start->copy()->addHours(2),
        'status' => $state === 'invoice' ? 'under_review' : ($state === 'paid' ? 'approved' : 'awaiting_payment'),
        'submitted_at' => now(), 'payment_due_at' => now()->addDay(),
        'price_amount' => 125000,
    ]);
    GuestApplicant::create([
        'booking_id' => $booking->id, 'name' => 'Tamu Uji Konkurensi',
        'email' => 'concurrency'.$serial.'@example.test', 'phone' => '081234567890',
        'identity_type' => 'ktp', 'identity_number' => '1234567890123456',
        'institution_name' => 'Lembaga Uji', 'tracking_token_hash' => hash('sha256', $code),
        'submission_key' => (string) Str::uuid(),
        'email_verified_at' => now(),
    ]);
    BookingApproval::create([
        'booking_id' => $booking->id, 'step_order' => 1, 'role_name' => 'bau',
        'step_name' => 'BAU', 'status' => 'approved', 'approver_id' => $approver->id,
        'decided_at' => now(),
    ]);
    $leadership = BookingApproval::create([
        'booking_id' => $booking->id, 'step_order' => 2, 'role_name' => 'leadership',
        'step_name' => 'Wadir II', 'status' => 'approved', 'approver_id' => $approver->id,
        'decided_at' => now(),
    ]);
    if ($state === 'invoice') {
        return compact('booking', 'leadership');
    }
    $payment = Payment::create([
        'id' => (string) Str::uuid(), 'booking_id' => $booking->id,
        'order_id' => 'PAY-'.$code, 'payment_phase' => 'rental',
        'amount' => 125000, 'currency' => 'IDR', 'gateway' => 'midtrans',
        'status' => $state === 'paid' ? 'paid' : 'pending',
        'expires_at' => now()->addDay(), 'paid_at' => $state === 'paid' ? now() : null,
    ]);
    $invoice = RentalInvoice::create([
        'invoice_number' => 'INV-CONC-'.$code, 'booking_id' => $booking->id,
        'approval_id' => $leadership->id, 'facility_daily_rate_id' => $rate->id,
        'payment_id' => $payment->id, 'revision' => 1, 'daily_rate' => 125000,
        'billable_days' => 1, 'subtotal' => 125000, 'total' => 125000,
        'status' => $state === 'paid' ? 'paid' : 'issued',
        'issued_at' => now(), 'due_at' => now()->addDay(),
        'paid_at' => $state === 'paid' ? now() : null,
        'issued_by' => $approver->id,
    ]);
    return compact('booking', 'payment', 'invoice');
};

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$runPair = static function (string $name, array $first, array $second) use ($output, $assert): array {
    $signal = $output.'/signal-'.Str::random(16);
    $startWorker = static function (array $spec, string $signal, int $delay): array {
        $command = [PHP_BINARY, __DIR__.'/pg_worker.php', $spec[0], (string) $spec[1], $signal,
            (string) $delay, json_encode($spec[2] ?? [], JSON_THROW_ON_ERROR)];
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('Worker gagal dimulai.');
        }
        fclose($pipes[0]);
        return [$process, $pipes];
    };
    [$processA, $pipesA] = $startWorker($first, $signal, 650);
    $deadline = microtime(true) + 15;
    while (! is_file($signal) && microtime(true) < $deadline) {
        usleep(20000);
    }
    $assert(is_file($signal), $name.': worker pertama tidak memperoleh lock.');
    [$processB, $pipesB] = $startWorker($second, '-', 0);
    $assert(proc_get_status($processA)['running'], $name.': tidak ada overlap proses.');
    $collect = static function ($process, array $pipes): array {
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        if ($exit !== 0) {
            throw new RuntimeException('Worker gagal: '.substr($err, 0, 500));
        }
        return json_decode($out, true, 512, JSON_THROW_ON_ERROR);
    };
    $a = $collect($processA, $pipesA);
    $b = $collect($processB, $pipesB);
    return [$a, $b];
};
$results = [];

$slotFacility = $facility(false);
$start = now()->addDays(50)->setTime(9, 0);
$slotOptions = ['start' => $start->toDateTimeString(), 'end' => $start->copy()->addHours(2)->toDateTimeString()];
[$a, $b] = $runPair('slot', ['slot', $slotFacility->id, $slotOptions], ['slot', $slotFacility->id, $slotOptions]);
$assert(collect([$a, $b])->pluck('outcome')->sort()->values()->all() === ['ok', 'rejected'], 'Bentrok slot tidak ditolak tepat satu kali.');
$assert(Booking::where('facility_id', $slotFacility->id)->count() === 1, 'Booking bentrok ganda.');
$results['overlapping_booking'] = 'passed';

$data = $fixture('pending');
[$a, $b] = $runPair('webhook', ['webhook', $data['payment']->id], ['webhook', $data['payment']->id]);
$assert($a['result']['status'] === 200 && $b['result']['status'] === 200,
    'Webhook gagal: status '.($a['result']['status'] ?? 'none').' / '.($b['result']['status'] ?? 'none').'.');
$assert($data['payment']->fresh()->status === 'paid', 'Settlement gagal.');
$assert(DB::table('payment_webhook_events')->where('payment_id', $data['payment']->id)->count() === 1, 'Event settlement ganda.');
$assert($data['booking']->fresh()->status === 'approved', 'Booking belum disetujui sesudah settlement.');
$assert(DB::table('booking_status_histories')->where('booking_id', $data['booking']->id)->where('new_status', 'approved')->count() === 1, 'Riwayat settlement ganda.');
$assert(RentalInvoice::where('booking_id', $data['booking']->id)->count() === 1, 'Webhook membuat invoice ganda.');
$results['duplicate_webhook'] = 'passed';

$data = $fixture('pending');
[$a, $b] = $runPair('reconcile', ['reconcile', $data['payment']->id], ['reconcile', $data['payment']->id]);
$assert($a['result']['status'] === 200 && $b['result']['status'] === 200, 'Rekonsiliasi gagal.');
$assert($data['payment']->fresh()->status === 'paid', 'Rekonsiliasi belum melunasi.');
$assert(DB::table('payment_webhook_events')->where('payment_id', $data['payment']->id)->count() === 1, 'Event rekonsiliasi ganda.');
$assert(DB::table('booking_status_histories')->where('booking_id', $data['booking']->id)->where('new_status', 'approved')->count() === 1, 'Riwayat rekonsiliasi ganda.');
$results['duplicate_reconciliation'] = 'passed';

$data = $fixture('paid');
[$a, $b] = $runPair('permit', ['permit', $data['booking']->id], ['permit', $data['booking']->id]);
$assert($a['outcome'] === 'ok' && $b['outcome'] === 'ok', 'Penerbitan izin gagal.');
$assert(GeneratedDocument::where('booking_id', $data['booking']->id)->count() === 1, 'Surat Izin ganda.');
$assert($a['result']['document_number'] === $b['result']['document_number'], 'Nomor Surat Izin berbeda.');
$assert(DB::table('booking_documents')->where('booking_id', $data['booking']->id)->where('document_type', 'surat_izin')->count() === 1, 'Catatan unduhan Surat Izin ganda.');
$results['duplicate_permit'] = 'passed';

$document = GeneratedDocument::where('booking_id', $data['booking']->id)->sole();
Storage::disk('local')->delete($document->file_path);
[$a, $b] = $runPair('restore', ['permit', $data['booking']->id], ['permit', $data['booking']->id]);
$assert($a['outcome'] === 'ok' && $b['outcome'] === 'ok', 'Pemulihan izin gagal.');
$assert(GeneratedDocument::where('booking_id', $data['booking']->id)->count() === 1, 'Pemulihan membuat dokumen ganda.');
$assert($a['result']['document_number'] === $document->document_number && $b['result']['document_number'] === $document->document_number, 'Nomor izin berubah pada pemulihan.');
$assert(Storage::disk('local')->exists($document->file_path), 'File PDF tidak pulih.');
$results['duplicate_pdf_restore'] = 'passed';

$data = $fixture('paid');
file_put_contents($output.'/not-a-directory', 'isolated test sentinel');
[$a, $b] = $runPair('pdf failure', ['fail_permit', $data['booking']->id], ['permit', $data['booking']->id]);
$assert($a['outcome'] === 'failed_expected' && $b['outcome'] === 'ok', 'Kegagalan PDF tidak terisolasi.');
$assert(GeneratedDocument::where('booking_id', $data['booking']->id)->count() === 1, 'Gagal PDF menghasilkan dokumen ganda.');
$results['pdf_failure_race'] = 'passed';

$data = $fixture('pending');
[$a, $b] = $runPair('status race', ['webhook', $data['payment']->id], ['pending', $data['payment']->id]);
$assert($a['result']['status'] === 200 && $b['result']['status'] === 200, 'Event status gagal.');
$assert($data['payment']->fresh()->status === 'paid' && $data['invoice']->fresh()->status === 'paid', 'Status paid mundur.');
$assert($data['booking']->fresh()->status === 'approved', 'Status booking mundur.');
$assert(DB::table('booking_status_histories')->where('booking_id', $data['booking']->id)->where('new_status', 'approved')->count() === 1, 'Riwayat status paid ganda.');
$results['pending_after_settlement'] = 'passed';

$data = $fixture('invoice');
$approvalId = $data['leadership']->id;
[$a, $b] = $runPair('invoice', ['invoice', $data['booking']->id, ['approval_id' => $approvalId]], ['invoice', $data['booking']->id, ['approval_id' => $approvalId]]);
$assert($a['outcome'] === 'ok' && $b['outcome'] === 'ok', 'Invoice gagal.');
$assert(RentalInvoice::where('booking_id', $data['booking']->id)->count() === 1, 'Invoice ganda.');
$assert(Payment::where('booking_id', $data['booking']->id)->count() === 1, 'Payment ganda.');
$results['duplicate_invoice'] = 'passed';

echo json_encode(['database' => DB::connection()->getDatabaseName(), 'cases' => $results], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
