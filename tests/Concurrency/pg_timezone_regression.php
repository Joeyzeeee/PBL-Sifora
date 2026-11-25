<?php

declare(strict_types=1);

/**
 * Repeatable isolated PostgreSQL timezone regression runner.
 * Refuses to run against sifora_stage6b2p or any non-test database.
 */

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\GuestApplicant;
use App\Models\MaintenanceTask;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Services\Booking\BookingPaymentExpiryService;
use App\Services\Booking\MidtransReconciliationService;
use App\Services\Booking\PermitService;
use App\Services\Maintenance\MaintenanceSchedulingService;
use App\Support\StagingDemoMode;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

$targetDb = getenv('SIFORA_TZ_TEST_DB') ?: 'sifora_test_tz_reg';
if ($targetDb === 'sifora_stage6b2p' || ! str_starts_with($targetDb, 'sifora_test_tz_')) {
    fwrite(STDERR, "ABORT: Database '{$targetDb}' tidak diizinkan untuk uji regresi terisolasi.\n");
    exit(1);
}

$app->detectEnvironment(fn () => 'staging');
Config::set([
    'database.default' => 'pgsql',
    'database.connections.pgsql.host' => getenv('SIFORA_TZ_TEST_HOST') ?: '127.0.0.1',
    'database.connections.pgsql.port' => getenv('SIFORA_TZ_TEST_PORT') ?: '15433',
    'database.connections.pgsql.database' => $targetDb,
    'database.connections.pgsql.username' => getenv('SIFORA_TZ_TEST_USER') ?: 'sifora_stage6b2p_app',
    'database.connections.pgsql.password' => getenv('SIFORA_TZ_TEST_PASSWORD') ?: '',
    'database.connections.pgsql.url' => '',
    'mail.default' => 'array',
    'queue.default' => 'sync',
    'services.midtrans.production' => false,
    'services.midtrans.server_key' => 'SB-Mid-server-test-key',
    'services.midtrans.signature_secret_key' => 'SB-Mid-server-test-key',
    'services.midtrans.legacy_server_key_signature' => false,
    'sifora.staging_demo.enabled' => true,
    'sifora.graha_facility_code' => 'TEST-GRAHA',
    'sifora.documents.officially_approved' => false,
]);
DB::purge('pgsql');

$actualDb = DB::connection('pgsql')->selectOne('SELECT current_database() AS db')->db;
if ($actualDb !== $targetDb || $actualDb === 'sifora_stage6b2p') {
    fwrite(STDERR, "ABORT: Koneksi aktual '{$actualDb}' tidak sesuai.\n");
    exit(1);
}

$assert = static function (bool $cond, string $msg): void {
    if (! $cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
    echo "PASS: {$msg}\n";
};

Artisan::call('migrate:fresh', ['--force' => true]);
Storage::fake('local');
Mail::fake();
Http::preventStrayRequests();

$frozen = Carbon::create(2026, 11, 25, 10, 0, 0, 'Asia/Jakarta');
Carbon::setTestNow($frozen);
CarbonImmutable::setTestNow($frozen->toImmutable());

// Step 1: Verify default patched session is Asia/Jakarta
$assert(config('database.connections.pgsql.timezone') === 'Asia/Jakarta', 'Config pgsql.timezone === Asia/Jakarta');
$assert(DB::selectOne('SHOW timezone')->TimeZone === 'Asia/Jakarta', 'PostgreSQL SHOW timezone === Asia/Jakarta');

$catId = (string) Str::uuid();
DB::table('facility_categories')->insert(['id' => $catId, 'name' => 'PG Reg Cat']);
$facility = Facility::create([
    'facility_category_id' => $catId, 'code' => 'TEST-GRAHA', 'name' => 'Graha PG Reg',
    'capacity' => 500, 'status' => Facility::STATUS_ACTIVE, 'allow_external' => true,
    'requires_payment' => true, 'rental_price' => 10000, 'opening_time' => '07:00',
    'closing_time' => '21:00', 'handover_minutes' => 30, 'maintenance_duration_minutes' => 60,
]);
$bau = User::factory()->create(['account_status' => 'active']);
$leader = User::factory()->create(['account_status' => 'active']);
$rate = FacilityDailyRate::create([
    'facility_id' => $facility->id, 'daily_amount' => 10000, 'effective_date' => now()->subDay()->toDateString(),
    'status' => 'approved', 'note' => StagingDemoMode::LABEL, 'proposed_by' => $bau->id,
    'approved_by' => $leader->id, 'approved_at' => now(),
]);

$makeFixture = static function (string $code, string $status, Carbon $dueAt, string $payStatus = 'pending', int $dayOffset = 10) use ($facility, $bau, $leader, $rate): array {
    $start = now()->addDays($dayOffset)->setTime(9, 0);
    $booking = Booking::create([
        'booking_code' => $code, 'user_id' => null, 'facility_id' => $facility->id,
        'applicant_type' => 'external', 'event_name' => "Event {$code}", 'purpose' => 'PG Reg Test',
        'participant_count' => 10, 'start_at' => $start, 'end_at' => $start->copy()->addHours(2),
        'status' => $status, 'submitted_at' => now()->subHours(25), 'payment_due_at' => $dueAt,
        'approved_at' => $status === 'approved' ? now()->subHour() : null, 'price_amount' => 10000,
        'pricing_snapshot' => ['staging_demo' => true, 'environment_label' => StagingDemoMode::LABEL],
    ]);
    GuestApplicant::create([
        'booking_id' => $booking->id, 'name' => "Guest {$code}", 'email' => strtolower($code).'@example.invalid',
        'phone' => '08123456789', 'identity_type' => 'ktp', 'identity_number' => '1234567890123456',
        'institution_name' => 'Org', 'tracking_token_hash' => hash('sha256', $code),
        'submission_key' => (string) Str::uuid(), 'email_verified_at' => now(),
    ]);
    BookingApproval::create([
        'booking_id' => $booking->id, 'step_order' => 1, 'role_name' => 'bau',
        'step_name' => 'BAU', 'status' => 'approved', 'approver_id' => $bau->id, 'decided_at' => now()->subHours(24),
    ]);
    $a2 = BookingApproval::create([
        'booking_id' => $booking->id, 'step_order' => 2, 'role_name' => 'leadership',
        'step_name' => 'Wadir II', 'status' => 'approved', 'approver_id' => $leader->id, 'decided_at' => now()->subHours(24),
    ]);
    $payment = Payment::create([
        'id' => (string) Str::uuid(), 'booking_id' => $booking->id, 'order_id' => 'PAY-'.$code,
        'payment_phase' => 'rental', 'amount' => 10000, 'currency' => 'IDR', 'gateway' => 'midtrans',
        'status' => $payStatus, 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/'.$code,
        'expires_at' => $dueAt, 'paid_at' => $payStatus === 'paid' ? now()->subHour() : null,
    ]);
    $invoice = RentalInvoice::create([
        'invoice_number' => 'INV-'.$code, 'booking_id' => $booking->id, 'approval_id' => $a2->id,
        'facility_daily_rate_id' => $rate->id, 'payment_id' => $payment->id, 'revision' => 1,
        'daily_rate' => 10000, 'billable_days' => 1, 'subtotal' => 10000, 'total' => 10000,
        'currency' => 'IDR', 'status' => $payStatus === 'paid' ? 'paid' : 'issued',
        'issued_at' => now()->subHours(24), 'due_at' => $dueAt,
        'paid_at' => $payStatus === 'paid' ? now()->subHour() : null, 'issued_by' => $leader->id,
    ]);

    return compact('booking', 'payment', 'invoice');
};

// Step 2: Demonstrate failure under old Etc/UTC session
DB::statement("SET TIME ZONE 'Etc/UTC'");
$due10m = now()->subMinutes(10);
$oldFail = $makeFixture('OLD-10M', 'awaiting_payment', $due10m, 'pending', 8);
$oldEpoch = (int) DB::selectOne('SELECT EXTRACT(EPOCH FROM payment_due_at)::bigint AS ep FROM bookings WHERE id = ?', [$oldFail['booking']->id])->ep;
$assert(($oldEpoch - $due10m->getTimestamp()) === 25200, 'Old Etc/UTC config shifts timestamptz by +25200s (+7h)');
$assert(app(BookingPaymentExpiryService::class)->expireDue() === 0, 'Old Etc/UTC config fails to expire 10m overdue booking (returns 0)');
$assert($oldFail['booking']->fresh()->status === 'awaiting_payment', 'Old Etc/UTC leaves overdue booking awaiting_payment');

DB::table('rental_invoices')->where('booking_id', $oldFail['booking']->id)->delete();
DB::table('payments')->where('booking_id', $oldFail['booking']->id)->delete();
DB::table('booking_approvals')->where('booking_id', $oldFail['booking']->id)->delete();
DB::table('guest_applicants')->where('booking_id', $oldFail['booking']->id)->delete();
DB::table('bookings')->where('id', $oldFail['booking']->id)->delete();

// Step 3: Demonstrate pass under new Asia/Jakarta session
DB::statement("SET TIME ZONE 'Asia/Jakarta'");
$b10m = $makeFixture('NEW-10M', 'awaiting_payment', $due10m, 'pending', 10);
$bNow = $makeFixture('NEW-NOW', 'awaiting_payment', now()->copy(), 'pending', 11);
$bM1s = $makeFixture('NEW-M1S', 'awaiting_payment', now()->copy()->subSecond(), 'pending', 12);
$bP1s = $makeFixture('NEW-P1S', 'awaiting_payment', now()->copy()->addSecond(), 'pending', 13);
$bPaid = $makeFixture('NEW-PAID', 'approved', now()->subDay(), 'paid', 14);

app(MaintenanceSchedulingService::class)->scheduleForBooking($bPaid['booking']->fresh());
$paidDoc = app(PermitService::class)->issueIfReady($bPaid['booking']->fresh());

$newEpoch = (int) DB::selectOne('SELECT EXTRACT(EPOCH FROM payment_due_at)::bigint AS ep FROM bookings WHERE id = ?', [$b10m['booking']->id])->ep;
$assert($newEpoch === $due10m->getTimestamp(), 'New Asia/Jakarta config preserves exact Unix epoch in timestamptz');
$assert($b10m['booking']->fresh()->payment_due_at->getTimestamp() === $due10m->getTimestamp(), 'Eloquent hydration preserves exact Unix epoch');
$assert(app(BookingPaymentExpiryService::class)->expireDue() === 3, 'expireDue() expires exact 3 overdue/boundary bookings');
$assert($b10m['booking']->fresh()->status === 'payment_expired', 'Due 10m ago -> payment_expired');
$assert($bNow['booking']->fresh()->status === 'payment_expired', 'Due exact now -> payment_expired');
$assert($bM1s['booking']->fresh()->status === 'payment_expired', 'Due 1s ago -> payment_expired');
$assert($bP1s['booking']->fresh()->status === 'awaiting_payment', 'Due 1s future -> still awaiting_payment');
$assert($bPaid['booking']->fresh()->status === 'approved' && $bPaid['payment']->fresh()->status === 'paid', 'Paid payment & approved booking untouched');

$bOk = $makeFixture('SETTLE-OK', 'awaiting_payment', now()->copy()->addSecond(), 'pending', 15);
$bLate = $makeFixture('SETTLE-LATE', 'awaiting_payment', now()->copy()->subSecond(), 'pending', 16);
$signed = static function (Payment $p): array {
    $amt = number_format((float) $p->amount, 2, '.', '');
    return [
        'order_id' => $p->order_id, 'status_code' => '200', 'gross_amount' => $amt, 'currency' => 'IDR',
        'signature_key' => hash('sha512', $p->order_id.'200'.$amt.'SB-Mid-server-test-key'),
        'transaction_status' => 'settlement', 'transaction_id' => 'TX-'.$p->order_id,
        'payment_type' => 'qris', 'fraud_status' => 'accept',
        'settlement_time' => now()->copy()->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
    ];
};
Http::fake([
    'api.sandbox.midtrans.com/v2/'.rawurlencode($bOk['payment']->order_id).'/status' => Http::response($signed($bOk['payment']), 200),
    'api.sandbox.midtrans.com/v2/'.rawurlencode($bLate['payment']->order_id).'/status' => Http::response($signed($bLate['payment']), 200),
]);

$assert(app(MidtransReconciliationService::class)->reconcile($bOk['payment']->fresh())['status'] === 200 && $bOk['payment']->fresh()->status === 'paid' && $bOk['booking']->fresh()->status === 'approved', 'Settlement 1s before due -> paid & approved');
$assert(app(MidtransReconciliationService::class)->reconcile($bLate['payment']->fresh())['status'] === 200 && $bLate['payment']->fresh()->status === 'paid_late' && $bLate['booking']->fresh()->status === 'awaiting_payment', 'Settlement 1s after due -> paid_late (not approved)');

$task = MaintenanceTask::where('booking_id', $bPaid['booking']->id)->sole();
$assert($task->scheduled_start_at->getTimestamp() === $bPaid['booking']->fresh()->end_at->copy()->addMinutes(30)->getTimestamp(), 'Maintenance schedule aligns with booking end + 30m handover');
$assert($paidDoc->fresh()->generated_at->getTimestamp() === $frozen->getTimestamp(), 'Document generated_at preserves exact Unix epoch');

echo "ALL POSTGRESQL TIMEZONE REGRESSION ASSERTIONS PASSED!\n";
