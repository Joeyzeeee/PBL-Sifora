<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityDailyRate;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Notifications\GuestBookingStatusUpdated;
use App\Notifications\GuestPaymentConfirmed;
use App\Notifications\GuestTrackingLink;
use App\Services\Booking\GuestPaymentNoticeService;
use App\Services\Booking\MidtransSnapService;
use App\Services\Booking\PermitService;
use App\Support\FacilityAvailability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuestBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $trackingUrl;

    private function appointWadirII(User $leader): void
    {
        OrganizationPosition::create([
            'user_id' => $leader->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addYear(),
            'recorded_by' => User::factory()->create(['account_status' => 'active'])->id,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        Mail::fake();
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('leadership', 'web');
        config(['sifora.graha_facility_code' => 'GUEST-HALL']);
        config([
            'services.midtrans.server_key' => 'test_server_key',
            'services.midtrans.signature_secret_key' => null,
        ]);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'snap-test', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test',
        ])]);
    }

    private function facility(): Facility
    {
        $category = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $category, 'name' => 'Gedung']);

        $facility = Facility::create([
            'facility_category_id' => $category,
            'code' => 'GUEST-HALL', 'name' => 'Guest Hall', 'capacity' => 100,
            'status' => Facility::STATUS_ACTIVE, 'allow_external' => true,
            'requires_payment' => true, 'rental_price' => 125000,
            'opening_time' => '07:00', 'closing_time' => '17:00',
            'maintenance_duration_minutes' => 60,
        ]);
        $bau = User::factory()->create(['account_status' => 'active']);
        $leader = User::factory()->create(['account_status' => 'active']);
        FacilityDailyRate::create([
            'facility_id' => $facility->id, 'daily_amount' => 125000,
            'effective_date' => now()->subDay()->toDateString(), 'status' => 'approved',
            'proposed_by' => $bau->id, 'approved_by' => $leader->id, 'approved_at' => now(),
        ]);

        return $facility;
    }

    private function submit(Facility $facility, string $event = 'Seminar Tamu', int $daysAhead = 8): Booking
    {
        $this->get(route('guest.booking.create'))->assertOk()
            ->assertSee('Langkah 1 dari 4')
            ->assertSee('Periksa dan kirim')
            ->assertSee('name="supporting_document"', false);
        $key = session('guest_submission_key');
        $date = now()->addDays($daysAhead)->format('Y-m-d');
        $response = $this->post(route('guest.booking.store'), [
            'submission_key' => $key,
            'name' => 'Tamu Pengaju', 'email' => 'tamu@example.test',
            'phone' => '08123456789', 'identity_type' => 'ktp',
            'identity_number' => '1234567890', 'institution_name' => 'Mitra Kampus',
            'facility_id' => $facility->id, 'event_name' => $event,
            'purpose' => 'Kegiatan akademik bersama', 'participant_count' => 40,
            'booking_date' => $date, 'start_time' => '09:00', 'end_time' => '11:00',
            'terms_accepted' => '1',
        ]);
        $response->assertRedirect();
        $this->assertStringContainsString('/lacak/', $response->headers->get('Location'));
        $this->trackingUrl = $response->headers->get('Location');

        return Booking::where('event_name', $event)->firstOrFail();
    }

    public function test_pending_guest_requests_can_overlap_and_pdf_is_private(): void
    {
        $facility = $this->facility();
        $first = $this->submit($facility, 'Seminar Pertama');
        $firstTrackingUrl = $this->trackingUrl;
        $second = $this->submit($facility, 'Seminar Kedua');

        $this->assertNull($first->user_id);
        Notification::assertSentOnDemand(GuestTrackingLink::class);
        $this->assertSame('submitted', $second->status);
        $this->assertSame(2, $first->approvals()->count());
        $this->assertSame('bau', $first->approvals()->first()->role_name);
        $this->assertDatabaseHas('booking_approvals', ['booking_id' => $first->id, 'role_name' => 'leadership', 'status' => 'waiting']);
        $this->assertSame(FacilityAvailability::REASON_PENDING,
            FacilityAvailability::reason($facility, $first->start_at, $first->end_at));
        $pdf = $first->documents()->where('document_type', 'application_form')->firstOrFail();
        $this->assertSame(1, $first->documents()->count());
        Storage::disk('local')->assertExists($pdf->file_path);
        $pdfContent = Storage::disk('local')->get($pdf->file_path);
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertStringContainsString('Tamu Pengaju', $pdfContent);
        $this->assertStringContainsString('Seminar Pertama', $pdfContent);
        $this->assertStringNotContainsString('LAMPIRAN', $pdfContent);
        $this->get($firstTrackingUrl)->assertOk()->assertSee('Seminar Pertama')->assertSee('Unduh PDF Form Permohonan');
        $this->get(route('guest.track.index'))->assertOk()->assertSee('name="kode"', false);
        $this->get(route('guest.track.index', ['kode' => strtolower($first->booking_code)]))
            ->assertOk()->assertSee('Menunggu Review BAU')
            ->assertDontSee('Seminar Pertama')->assertDontSee('tamu@example.test')
            ->assertDontSee('Unduh PDF Form Permohonan');
        $this->get(route('guest.track.index', ['kode' => 'EXT-20261108-AAAAAA']))
            ->assertOk()->assertSee('Kode pengajuan tidak ditemukan');
        $this->get(route('guest.track.index', ['kode' => 'tidak-valid']))
            ->assertOk()->assertSee('Format kode belum sesuai');
        $this->get(parse_url($firstTrackingUrl, PHP_URL_PATH).'/dokumen/'.$pdf->id)->assertOk();
        $this->get('/lacak/'.Str::random(48))->assertNotFound();
        $this->get('/lacak/'.Str::random(48).'/dokumen/'.$pdf->id)->assertNotFound();
    }

    public function test_external_submission_requires_at_least_seven_calendar_days_notice(): void
    {
        $facility = $this->facility();
        $tooSoon = now(config('app.timezone'))->addDays(6)->toDateString();
        $this->get(route('guest.booking.create'))->assertOk()
            ->assertSee('minimal H-7')
            ->assertSee('min="'.now(config('app.timezone'))->addDays(7)->toDateString().'"', false);
        $key = session('guest_submission_key');

        $this->getJson(route('guest.booking.availability', [
            'facility_id' => $facility->id, 'booking_date' => $tooSoon,
            'start_time' => '09:00', 'end_time' => '11:00',
        ]))->assertStatus(422)->assertJsonPath('status', 'invalid');
        $this->post(route('guest.booking.store'), [
            'submission_key' => $key, 'name' => 'Tamu Pengaju', 'email' => 'tamu@example.test',
            'phone' => '08123456789', 'identity_type' => 'ktp', 'identity_number' => '1234567890',
            'institution_name' => 'Mitra Kampus', 'facility_id' => $facility->id,
            'event_name' => 'Acara Terlalu Cepat', 'purpose' => 'Kegiatan akademik bersama',
            'participant_count' => 40, 'booking_date' => $tooSoon,
            'start_time' => '09:00', 'end_time' => '11:00', 'terms_accepted' => '1',
        ])->assertSessionHasErrors('booking_date');
        $this->assertSame(0, Booking::count());

        $accepted = $this->submit($facility, 'Acara Tepat H-7', 7);
        $this->assertSame(now(config('app.timezone'))->addDays(7)->toDateString(), $accepted->start_at->toDateString());
    }

    public function test_bau_hold_blocks_second_approval_and_webhook_issues_permit(): void
    {
        $facility = $this->facility();
        $first = $this->submit($facility, 'Seminar Pertama');
        $firstTrackingUrl = $this->trackingUrl;
        $second = $this->submit($facility, 'Seminar Kedua');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $this->actingAs($bau);
        $this->get(route('admin.pengajuan.show', $first))->assertOk()->assertSee('Seminar Pertama');
        $this->get(route('approval.review', $first->approvals()->first()))->assertOk();

        $this->postJson('/approvals/'.$first->approvals()->first()->id.'/process', ['status' => 'approved'])
            ->assertOk();
        $first->refresh();
        $this->assertSame('under_review', $first->status);
        $this->assertSame(0, $first->payments()->count());
        Notification::assertSentOnDemandTimes(GuestBookingStatusUpdated::class, 0);
        $this->get(route('guest.track.index', ['kode' => $first->booking_code]))
            ->assertOk()->assertSee('Menunggu Wadir II')->assertDontSee('Bayar melalui Midtrans');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($leader)->postJson('/approvals/'.$first->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $this->assertSame('awaiting_payment', $first->fresh()->status);
        $this->assertSame(1, $first->invoices()->count());
        $this->assertNull(app(PermitService::class)->issueIfReady($first));
        $this->assertDatabaseMissing('generated_documents', ['booking_id' => $first->id]);
        $prematureUrl = URL::temporarySignedRoute(
            'guest.public.permit.download', now()->addHour(),
            ['booking' => $first->id, 'document' => $first->documents()->firstOrFail()->id]
        );
        $this->get($prematureUrl)->assertNotFound();
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 0);
        $this->assertSame(FacilityAvailability::REASON_HELD,
            FacilityAvailability::reason($facility, $first->start_at, $first->end_at));
        $this->actingAs($bau)->postJson('/approvals/'.$second->approvals()->first()->id.'/process', ['status' => 'approved'])
            ->assertStatus(409);
        $this->assertSame('submitted', $second->fresh()->status);

        $payment = $first->payments()->firstOrFail();
        $amount = '125000.00';
        $payload = [
            'order_id' => $payment->order_id, 'status_code' => '200',
            'gross_amount' => $amount, 'currency' => 'IDR', 'transaction_status' => 'settlement',
            'transaction_id' => 'guest-transaction-1',
        ];
        $payload['signature_key'] = hash('sha512', $payment->order_id.'200'.$amount.'test_server_key');
        $first->guestApplicant->update(['email_verified_at' => now()]);
        $this->postJson('/midtrans/webhook', array_replace($payload, ['gross_amount' => '1.00']))->assertStatus(403);
        $wrongAmount = array_replace($payload, ['gross_amount' => '1.00']);
        $wrongAmount['signature_key'] = hash('sha512', $payment->order_id.'200'.'1.00'.'test_server_key');
        $this->postJson('/midtrans/webhook', $wrongAmount)->assertStatus(422);
        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $this->assertSame('approved', $first->fresh()->status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $first->invoices()->firstOrFail()->fresh()->status);
        $this->assertDatabaseHas('booking_documents', ['booking_id' => $first->id, 'document_type' => 'surat_izin']);
        $permitUrl = null;
        $emailTrackUrl = null;
        Notification::assertSentOnDemand(GuestPaymentConfirmed::class, function ($notification) use (&$permitUrl, &$emailTrackUrl) {
            $mail = $notification->toMail(new \stdClass);
            $actions = $mail->viewData['actions'];
            $permitUrl = $actions[0]['url'];
            $emailTrackUrl = $actions[1]['url'];
            $html = view('emails.notification', $mail->viewData)->render();
            $plain = view('emails.notification-text', $mail->viewData)->render();
            $this->assertStringContainsString('Unduh Surat Izin (PDF)', $html);
            $this->assertStringContainsString('Lacak Pengajuan', $html);
            $this->assertStringContainsString('SIFORA', $plain);
            $this->assertStringNotContainsString('Regards, Laravel', $html);
            $this->assertStringNotContainsString('Hello!', $html);

            return true;
        });
        $this->assertNotSame($permitUrl, $emailTrackUrl);
        $pdfResponse = $this->get($permitUrl)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', $pdfResponse->headers->get('content-disposition'));
        $this->get($emailTrackUrl)->assertOk()->assertSee('Seminar Pertama');
        $this->get(str_replace($first->id, $second->id, $permitUrl))->assertForbidden();
        $this->get(str_replace($first->id, $second->id, $emailTrackUrl))->assertForbidden();
        $this->travel(8)->days();
        $this->get($permitUrl)->assertRedirect(route('guest.track.index'));
        $this->get($emailTrackUrl)->assertRedirect(route('guest.track.index'));
        $this->travelBack();
        $this->get(route('guest.track.index', ['kode' => $first->booking_code]))
            ->assertOk()->assertSee('Disetujui')->assertDontSee('Minta tautan dokumen')
            ->assertDontSee('Unduh Surat Izin PDF');
        $this->get($firstTrackingUrl)->assertOk()->assertSee('Unduh Surat Izin PDF');
        $trackingToken = basename(parse_url($firstTrackingUrl, PHP_URL_PATH));
        $this->get(route('guest.document.download', [
            'token' => $trackingToken,
            'document' => $first->documents()->where('document_type', 'surat_izin')->firstOrFail(),
        ]))->assertOk();
        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $this->assertSame(1, $first->documents()->where('document_type', 'surat_izin')->count());
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 1);
        $this->assertNotNull($payment->fresh()->last_notified_at);
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 0],
            app(GuestPaymentNoticeService::class)->retryPending());
    }

    public function test_payment_email_retries_after_pdf_failure_and_is_not_sent_twice(): void
    {
        $booking = $this->submit($this->facility(), 'Retry Surat Izin');
        $booking->guestApplicant->update(['email_verified_at' => now()]);
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $this->actingAs($leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $payment = $booking->payments()->firstOrFail();
        $payload = [
            'order_id' => $payment->order_id, 'status_code' => '200',
            'gross_amount' => '125000.00', 'currency' => 'IDR', 'transaction_status' => 'settlement',
            'transaction_id' => 'retry-test-settlement',
            'signature_key' => hash('sha512', $payment->order_id.'200'.'125000.00'.'test_server_key'),
        ];

        $permit = \Mockery::mock(PermitService::class);
        $permit->shouldReceive('issueIfReady')->andThrow(new \RuntimeException('PDF storage unavailable'));
        app()->instance(PermitService::class, $permit);
        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        app()->forgetInstance(PermitService::class);

        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertNull($payment->fresh()->last_notified_at);
        $this->assertDatabaseMissing('generated_documents', ['booking_id' => $booking->id]);
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 0);

        $this->artisan('sifora:retry-payment-emails')->assertExitCode(0);
        $this->assertDatabaseHas('booking_documents', ['booking_id' => $booking->id, 'document_type' => 'surat_izin']);
        $this->assertNotNull($payment->fresh()->last_notified_at);
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 1);
        $this->artisan('sifora:retry-payment-emails')->assertExitCode(0);
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 1);

        $payment->fresh()->update(['last_notified_at' => null]);
        Notification::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->assertSame(['sent' => 0, 'waiting' => 0, 'failed' => 1],
            app(GuestPaymentNoticeService::class)->retryPending());
        $this->assertNull($payment->fresh()->last_notified_at);
        Notification::fake();
        $this->assertSame(['sent' => 1, 'waiting' => 0, 'failed' => 0],
            app(GuestPaymentNoticeService::class)->retryPending());
        Notification::assertSentOnDemandTimes(GuestPaymentConfirmed::class, 1);
    }

    public function test_snap_uses_server_price_and_payment_deadline(): void
    {
        $facility = $this->facility();
        $booking = $this->submit($facility);
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->first()->id.'/process', ['status' => 'approved'])->assertOk();
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $payment = $booking->payments()->firstOrFail();
        $payment->update(['redirect_url' => null]);
        app(MidtransSnapService::class)->initiate($payment);
        Http::assertSent(function ($request) use ($payment) {
            $finishUrl = $request['callbacks']['finish'];

            return $request['transaction_details']['gross_amount'] === 125000
                && str_contains($finishUrl, '/lacak/pembayaran/'.$payment->invoice->id.'/kembali')
                && str_contains($finishUrl, 'expires=')
                && str_contains($finishUrl, 'signature=')
                && ! str_contains($finishUrl, 'example.com');
        });
        $this->assertNotNull($payment->fresh()->redirect_url);
    }

    public function test_get_status_reconciles_existing_payment_idempotently(): void
    {
        $booking = $this->submit($this->facility(), 'Rekonsiliasi Get Status');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();
        $this->actingAs($leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();

        $payment = $booking->payments()->firstOrFail();
        $amount = '125000.00';
        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'get-status-transaction',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'test_server_key'),
        ];
        Http::fake([
            'api.sandbox.midtrans.com/*' => Http::response($payload, 200),
            'app.sandbox.midtrans.com/*' => Http::response([
                'token' => 'snap-test',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-test',
            ]),
        ]);

        $this->artisan('midtrans:reconcile', ['order_id' => $payment->order_id])->assertExitCode(0);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $booking->invoices()->firstOrFail()->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'surat_izin',
        ]);
        $this->assertDatabaseCount('payment_webhook_events', 1);

        $this->artisan('midtrans:reconcile', ['order_id' => $payment->order_id])->assertExitCode(0);
        $this->assertDatabaseCount('payment_webhook_events', 1);
        $this->assertSame(1, $booking->documents()->where('document_type', 'surat_izin')->count());
    }

    public function test_settlement_before_deadline_recovers_automatic_expiry_without_conflict(): void
    {
        $booking = $this->submit($this->facility(), 'Settlement Sebelum Tenggat');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();
        $this->actingAs($leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();

        $deadline = now()->subMinute()->startOfSecond();
        $booking->update(['payment_due_at' => $deadline]);
        $this->artisan('sarana:expire-payments')->assertExitCode(0);
        $payment = $booking->payments()->firstOrFail();
        $amount = '125000.00';
        $settledAt = $deadline->copy()->subMinute();
        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'on-time-before-expiry-job',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'accept',
            'settlement_time' => $settledAt->format('Y-m-d H:i:s'),
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'test_server_key'),
        ];

        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $booking->invoices()->firstOrFail()->fresh()->status);
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->cancelled_at);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'surat_izin',
        ]);
    }

    public function test_reconciliation_never_revives_explicitly_cancelled_booking(): void
    {
        $booking = $this->submit($this->facility(), 'Booking Dibatalkan');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();
        $this->actingAs($leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();

        $payment = $booking->payments()->firstOrFail();
        $invoice = $booking->invoices()->firstOrFail();
        $booking->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $payment->update(['status' => 'cancelled']);
        $invoice->update(['status' => 'void', 'void_reason' => 'Pembatalan eksplisit untuk pengujian kebijakan.']);
        $amount = '125000.00';
        $payload = [
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => $amount,
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'cancelled-booking-transaction',
            'fraud_status' => 'accept',
            'settlement_time' => now()->format('Y-m-d H:i:s'),
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'test_server_key'),
        ];

        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('void', $invoice->fresh()->status);
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertDatabaseMissing('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'surat_izin',
        ]);
    }

    public function test_wadir_cannot_review_before_bau_and_rejection_never_creates_invoice(): void
    {
        $booking = $this->submit($this->facility());
        $bauApproval = $booking->approvals()->where('role_name', 'bau')->firstOrFail();
        $wadApproval = $booking->approvals()->where('role_name', 'leadership')->firstOrFail();
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->actingAs($leader)->get(route('leadership.dashboard'))->assertOk()->assertDontSee($booking->booking_code);
        $this->actingAs($leader)->get(route('approval.review', $wadApproval))->assertForbidden();
        $this->postJson('/approvals/'.$wadApproval->id.'/process', ['status' => 'approved'])->assertForbidden();
        $this->assertSame(0, $booking->payments()->count());

        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $this->actingAs($bau)->postJson('/approvals/'.$bauApproval->id.'/process', ['status' => 'approved', 'notes' => 'Berkas lengkap.'])->assertOk();
        $this->assertSame('under_review', $booking->fresh()->status);
        $this->assertSame(0, $booking->payments()->count());
        $this->assertDatabaseHas('booking_approvals', ['id' => $wadApproval->id, 'status' => 'pending']);

        // An active review stage alone does not grant an unappointed leadership account access.
        $this->actingAs($leader)->get(route('leadership.dashboard'))->assertOk()->assertDontSee($booking->booking_code);
        $this->get(route('facility.approvals.index'))->assertOk()->assertDontSee($booking->booking_code);
        $this->get(route('approval.review', $wadApproval))->assertForbidden();
        $this->postJson('/approvals/'.$wadApproval->id.'/process', ['status' => 'approved'])->assertForbidden();

        OrganizationPosition::create([
            'user_id' => $leader->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addYear(),
            'recorded_by' => $bau->id,
        ]);

        $this->actingAs($leader)->get(route('leadership.dashboard'))->assertOk()->assertSee($booking->booking_code);
        $this->actingAs($leader)->get(route('approval.review', $wadApproval))->assertOk()->assertSee('Berkas lengkap.');
        $this->postJson('/approvals/'.$wadApproval->id.'/process', ['status' => 'rejected', 'notes' => 'Jadwal belum sesuai.'])->assertOk();
        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertSame(0, $booking->payments()->count());
        $this->assertDatabaseHas('booking_approvals', ['id' => $wadApproval->id, 'approver_id' => $leader->id, 'status' => 'rejected']);
        $this->actingAs($leader)->get(route('leadership.dashboard'))->assertOk()->assertSee($booking->booking_code);
    }

    public function test_old_pending_guest_with_only_bau_step_is_forwarded_to_wadir(): void
    {
        $booking = $this->submit($this->facility());
        $booking->approvals()->where('role_name', 'leadership')->delete();
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $this->assertSame('under_review', $booking->fresh()->status);
        $this->assertSame(0, $booking->payments()->count());
        $this->assertDatabaseHas('booking_approvals', ['booking_id' => $booking->id, 'role_name' => 'leadership', 'status' => 'pending']);
    }

    public function test_expired_hold_releases_slot_for_next_pending_guest(): void
    {
        $facility = $this->facility();
        $first = $this->submit($facility, 'Seminar Pertama');
        $second = $this->submit($facility, 'Seminar Kedua');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $this->actingAs($bau);
        $this->postJson('/approvals/'.$first->approvals()->first()->id.'/process', ['status' => 'approved'])->assertOk();
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($leader)->postJson('/approvals/'.$first->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $first->update(['payment_due_at' => now()->subMinute()]);
        $this->artisan('sarana:maintenance')->assertExitCode(0);
        $this->assertSame('payment_expired', $first->fresh()->status);
        $this->assertNotNull($first->fresh()->cancelled_at);
        $this->assertSame('expired', $first->payments()->firstOrFail()->status);
        $this->assertSame('expired', $first->invoices()->firstOrFail()->status);
        $this->artisan('sarana:expire-payments')->assertExitCode(0);
        $this->assertSame(1, $first->statusHistories()->where('new_status', 'payment_expired')->count());
        $this->assertSame(FacilityAvailability::REASON_PENDING,
            FacilityAvailability::reason($facility, $second->start_at, $second->end_at));
        $this->actingAs($bau)->postJson('/approvals/'.$second->approvals()->first()->id.'/process', ['status' => 'approved'])->assertOk();
        $this->actingAs($leader)->postJson('/approvals/'.$second->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', ['status' => 'approved'])->assertOk();
        $this->assertSame('awaiting_payment', $second->fresh()->status);

        $payment = $first->payments()->firstOrFail();
        $amount = '125000.00';
        $payload = [
            'order_id' => $payment->order_id, 'status_code' => '200',
            'gross_amount' => $amount, 'currency' => 'IDR', 'transaction_status' => 'settlement',
            'transaction_id' => 'late-guest-transaction',
            'signature_key' => hash('sha512', $payment->order_id.'200'.$amount.'test_server_key'),
        ];
        $this->postJson('/midtrans/webhook', $payload)->assertOk();
        $this->assertSame('paid_late', $payment->fresh()->status);
        $this->assertSame('payment_expired', $first->fresh()->status);
        $this->assertSame('awaiting_payment', $second->fresh()->status);
    }

    public function test_expiry_does_not_cancel_booking_when_payment_is_already_recorded_as_paid(): void
    {
        $booking = $this->submit($this->facility(), 'Pembayaran Sudah Dicatat');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->appointWadirII($leader);
        $this->actingAs($bau)->postJson('/approvals/'.$booking->approvals()->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();
        $this->actingAs($leader)->postJson('/approvals/'.$booking->approvals()->where('role_name', 'leadership')->firstOrFail()->id.'/process', [
            'status' => 'approved',
        ])->assertOk();
        $booking->payments()->firstOrFail()->update(['status' => 'paid', 'paid_at' => now()]);
        $booking->update(['payment_due_at' => now()->subMinute()]);

        $this->artisan('sarana:expire-payments')->assertExitCode(0);
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertNull($booking->fresh()->cancelled_at);
        $this->assertSame('paid', $booking->payments()->firstOrFail()->status);
    }

    public function test_maintenance_block_prevents_guest_submission(): void
    {
        $facility = $this->facility();
        $date = now()->addDays(8)->format('Y-m-d');
        DB::table('facility_blocks')->insert([
            'id' => (string) Str::uuid(), 'facility_id' => $facility->id,
            'start_at' => $date.' 08:00:00', 'end_at' => $date.' 12:00:00',
            'reason' => 'Perawatan',
        ]);
        $this->get(route('guest.booking.create'))->assertOk();
        $this->getJson(route('guest.booking.availability', [
            'facility_id' => $facility->id, 'booking_date' => $date,
            'start_time' => '09:00', 'end_time' => '11:00',
        ]))->assertOk()->assertJsonPath('status', 'blocked');
    }
}
