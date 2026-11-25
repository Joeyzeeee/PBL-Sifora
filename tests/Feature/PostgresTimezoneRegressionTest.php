<?php

namespace Tests\Feature;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostgresTimezoneRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_pgsql_connection_timezone_matches_app_timezone(): void
    {
        $this->assertSame(config('app.timezone'), config('database.connections.pgsql.timezone'));
        $this->assertSame('Asia/Jakarta', config('database.connections.pgsql.timezone'));
    }

    public function test_postgres_timestamptz_and_expiry_fail_on_utc_session_and_pass_on_aligned_session(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Regresi PostgreSQL membutuhkan koneksi pgsql testing terisolasi.');
        }
        $dbName = DB::connection()->selectOne('SELECT current_database() AS db')->db;
        $this->assertNotSame('sifora_stage6b2p', $dbName);

        $frozen = Carbon::create(2026, 11, 25, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($frozen);
        CarbonImmutable::setTestNow($frozen->toImmutable());

        $this->app->detectEnvironment(fn () => 'staging');
        Storage::fake('local');
        Mail::fake();
        Config::set([
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-test-key',
            'services.midtrans.signature_secret_key' => 'SB-Mid-server-test-key',
            'services.midtrans.legacy_server_key_signature' => false,
            'sifora.staging_demo.enabled' => true,
            'sifora.graha_facility_code' => 'TEST-GRAHA',
            'sifora.documents.officially_approved' => false,
        ]);

        // 1. Prove failure under old unaligned Etc/UTC PostgreSQL session
        DB::statement("SET TIME ZONE 'Etc/UTC'");
        $catId = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $catId, 'name' => 'PG TZ Category']);
        $facility = Facility::create([
            'facility_category_id' => $catId,
            'code' => 'TEST-GRAHA',
            'name' => 'Graha PG TZ',
            'capacity' => 500,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 10000,
            'opening_time' => '07:00',
            'closing_time' => '21:00',
            'handover_minutes' => 30,
            'maintenance_duration_minutes' => 60,
        ]);
        $bau = User::factory()->create(['account_status' => 'active']);
        $leader = User::factory()->create(['account_status' => 'active']);
        $rate = FacilityDailyRate::create([
            'facility_id' => $facility->id, 'daily_amount' => 10000,
            'effective_date' => now()->subDay()->toDateString(), 'status' => 'approved',
            'note' => StagingDemoMode::LABEL, 'proposed_by' => $bau->id,
            'approved_by' => $leader->id, 'approved_at' => now(),
        ]);

        $makeFixture = function (string $code, string $status, Carbon $dueAt, string $payStatus = 'pending', int $dayOffset = 10) use ($facility, $bau, $leader, $rate): array {
            $start = now()->addDays($dayOffset)->setTime(9, 0);
            $booking = Booking::create([
                'booking_code' => $code, 'user_id' => null, 'facility_id' => $facility->id,
                'applicant_type' => 'external', 'event_name' => "Event {$code}", 'purpose' => 'PG TZ Test',
                'participant_count' => 10, 'start_at' => $start, 'end_at' => $start->copy()->addHours(2),
                'status' => $status, 'submitted_at' => now()->subHours(25), 'payment_due_at' => $dueAt,
                'approved_at' => $status === 'approved' ? now()->subHour() : null,
                'price_amount' => 10000,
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

        $due10m = now()->subMinutes(10);
        $oldFail = $makeFixture('PG-OLD-10M', 'awaiting_payment', $due10m, 'pending', 8);
        $oldEpoch = (int) DB::selectOne('SELECT EXTRACT(EPOCH FROM payment_due_at)::bigint AS ep FROM bookings WHERE id = ?', [$oldFail['booking']->id])->ep;
        $this->assertSame(25200, $oldEpoch - $due10m->getTimestamp());
        $this->assertSame(0, app(BookingPaymentExpiryService::class)->expireDue());
        $this->assertSame('awaiting_payment', $oldFail['booking']->fresh()->status);

        // Clean up the intentionally broken old-session row before testing new config
        DB::table('rental_invoices')->where('booking_id', $oldFail['booking']->id)->delete();
        DB::table('payments')->where('booking_id', $oldFail['booking']->id)->delete();
        DB::table('booking_approvals')->where('booking_id', $oldFail['booking']->id)->delete();
        DB::table('guest_applicants')->where('booking_id', $oldFail['booking']->id)->delete();
        DB::table('bookings')->where('id', $oldFail['booking']->id)->delete();

        // 2. Prove passing behavior under new aligned config (Asia/Jakarta)
        $tz = config('database.connections.pgsql.timezone');
        $this->assertSame('Asia/Jakarta', $tz);
        DB::statement("SET TIME ZONE '{$tz}'");

        $b10m = $makeFixture('PG-NEW-10M', 'awaiting_payment', $due10m, 'pending', 10);
        $bNow = $makeFixture('PG-NEW-NOW', 'awaiting_payment', now()->copy(), 'pending', 11);
        $bM1s = $makeFixture('PG-NEW-M1S', 'awaiting_payment', now()->copy()->subSecond(), 'pending', 12);
        $bP1s = $makeFixture('PG-NEW-P1S', 'awaiting_payment', now()->copy()->addSecond(), 'pending', 13);
        $bPaid = $makeFixture('PG-NEW-PAID', 'approved', now()->subDay(), 'paid', 14);

        app(MaintenanceSchedulingService::class)->scheduleForBooking($bPaid['booking']->fresh());
        $paidDoc = app(PermitService::class)->issueIfReady($bPaid['booking']->fresh());

        $newEpoch = (int) DB::selectOne('SELECT EXTRACT(EPOCH FROM payment_due_at)::bigint AS ep FROM bookings WHERE id = ?', [$b10m['booking']->id])->ep;
        $this->assertSame($due10m->getTimestamp(), $newEpoch);
        $this->assertSame($due10m->getTimestamp(), $b10m['booking']->fresh()->payment_due_at->getTimestamp());

        $this->assertSame(3, app(BookingPaymentExpiryService::class)->expireDue());
        $this->assertSame('payment_expired', $b10m['booking']->fresh()->status);
        $this->assertSame('payment_expired', $bNow['booking']->fresh()->status);
        $this->assertSame('payment_expired', $bM1s['booking']->fresh()->status);
        $this->assertSame('awaiting_payment', $bP1s['booking']->fresh()->status);
        $this->assertSame('approved', $bPaid['booking']->fresh()->status);
        $this->assertSame('paid', $bPaid['payment']->fresh()->status);

        $bOk = $makeFixture('PG-SETTLE-OK', 'awaiting_payment', now()->copy()->addSecond(), 'pending', 15);
        $bLate = $makeFixture('PG-SETTLE-LATE', 'awaiting_payment', now()->copy()->subSecond(), 'pending', 16);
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
        $this->assertSame(200, app(MidtransReconciliationService::class)->reconcile($bOk['payment']->fresh())['status']);
        $this->assertSame('paid', $bOk['payment']->fresh()->status);
        $this->assertSame('approved', $bOk['booking']->fresh()->status);

        $this->assertSame(200, app(MidtransReconciliationService::class)->reconcile($bLate['payment']->fresh())['status']);
        $this->assertSame('paid_late', $bLate['payment']->fresh()->status);
        $this->assertSame('awaiting_payment', $bLate['booking']->fresh()->status);

        $task = MaintenanceTask::where('booking_id', $bPaid['booking']->id)->sole();
        $this->assertSame(
            $bPaid['booking']->fresh()->end_at->copy()->addMinutes(30)->getTimestamp(),
            $task->scheduled_start_at->getTimestamp()
        );
        $this->assertSame($frozen->getTimestamp(), $paidDoc->fresh()->generated_at->getTimestamp());

        Carbon::setTestNow();
        CarbonImmutable::setTestNow();
    }
}
