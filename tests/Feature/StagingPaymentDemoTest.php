<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FacilityDailyRate;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Services\Booking\MidtransSnapService;
use App\Support\StagingDemoMode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StagingPaymentDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        Notification::fake();
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('leadership', 'web');
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('external', 'web');
        config(['sifora.graha_facility_code' => 'GRH-01']);
        Http::fake(['app.sandbox.midtrans.com/*' => Http::response([
            'token' => 'snap-staging-demo-test',
            'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-staging-demo-test',
        ], 201)]);
    }

    public function test_general_visitor_is_blocked_but_signed_tester_link_grants_temporary_session_access(): void
    {
        $this->enableSafeDemo();
        $this->createGrahaWithSimulationRate();

        $this->get(route('guest.booking.create'))->assertNotFound();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Pinjam Fasilitas')
            ->assertSee('Masuk akun internal')
            ->assertSee('Masuk untuk Mengajukan')
            ->assertSee('href="'.route('login').'"', false)
            ->assertDontSee('href="'.route('guest.booking.create'), false);
        $this->get(route('panduan'))
            ->assertOk()
            ->assertSee('Masuk untuk mengajukan')
            ->assertDontSee('href="'.route('guest.booking.create'), false);
        $this->get(route('guest.track.index'))
            ->assertOk()
            ->assertSee('Pengajuan tamu baru hanya tersedia melalui akses penguji yang diberikan BAU.')
            ->assertDontSee('href="'.route('guest.booking.create'), false);

        $link = URL::temporarySignedRoute('staging.demo.access', now()->addMinutes(30));
        $this->get($link)->assertRedirect(route('guest.booking.create'));
        $this->get(route('guest.booking.create'))
            ->assertOk()
            ->assertSee(StagingDemoMode::LABEL);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('guest.booking.create').'">Pinjam Fasilitas</a>', false)
            ->assertSee('Ajukan sebagai Tamu')
            ->assertDontSee('Masuk akun internal');
    }

    public function test_public_catalog_search_detail_and_availability_do_not_expose_demo_graha_or_rate(): void
    {
        $this->enableSafeDemo();
        $graha = $this->createGrahaWithSimulationRate();
        $publicCategory = FacilityCategory::create(['id' => (string) Str::uuid(), 'name' => 'Aula Umum']);
        Facility::create([
            'facility_category_id' => $publicCategory->id,
            'code' => 'AULA-PUBLIK',
            'name' => 'Aula Publik Lain',
            'capacity' => 200,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => false,
            'requires_payment' => false,
            'rental_price' => 0,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Aula Publik Lain')
            ->assertDontSee('Graha Polinema')
            ->assertDontSee('Rp 5.000.000');
        $this->get(route('fasilitas.index', ['q' => 'Graha']))
            ->assertOk()
            ->assertDontSee('Graha Polinema')
            ->assertDontSee('Gedung Serbaguna')
            ->assertDontSee('Rp 5.000.000');
        $this->get(route('fasilitas.show', ['facility' => 'GRH-01']))->assertNotFound();
        $this->getJson(route('guest.booking.availability', [
            'facility_id' => $graha->id,
            'booking_date' => now()->addDays(10)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]))->assertNotFound();
    }

    public function test_signed_demo_tester_can_view_graha_rate_detail_and_check_availability(): void
    {
        $this->enableSafeDemo();
        $graha = $this->createGrahaWithSimulationRate();

        $this->get(URL::temporarySignedRoute('staging.demo.access', now()->addMinutes(30)))
            ->assertRedirect(route('guest.booking.create'));
        $this->get(route('fasilitas.index', ['q' => 'Graha']))
            ->assertOk()
            ->assertSee('Graha Polinema')
            ->assertSee('Gedung Serbaguna')
            ->assertSee('Rp 5.000.000');
        $this->get(route('fasilitas.show', ['facility' => 'GRH-01']))
            ->assertOk()
            ->assertSee('Graha Polinema')
            ->assertSee('Rp 5.000.000');
        $this->getJson(route('guest.booking.availability', [
            'facility_id' => $graha->id,
            'booking_date' => now()->addDays(10)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]))->assertOk()->assertJson(['status' => 'available']);
    }

    public function test_internal_student_catalog_is_not_changed_by_staging_demo_isolation(): void
    {
        $this->enableSafeDemo();
        $this->createGrahaWithSimulationRate();
        $student = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $student->assignRole('student');

        $this->actingAs($student)->get(route('fasilitas.index'))
            ->assertOk()
            ->assertSee('Graha Polinema');
        $this->get(route('fasilitas.show', ['facility' => 'GRH-01']))
            ->assertOk()
            ->assertSee('Graha Polinema')
            ->assertSee('href="'.route('peminjaman.create', ['fasilitas' => 'GRH-01']).'"', false)
            ->assertDontSee('href="'.route('guest.booking.create'), false);
    }

    public function test_production_catalog_behavior_is_unchanged_even_if_demo_flag_is_misconfigured(): void
    {
        config(['sifora.staging_demo.enabled' => true]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->createGrahaWithSimulationRate();

        $this->get(route('fasilitas.index'))
            ->assertOk()
            ->assertSee('Graha Polinema')
            ->assertSee('Rp 5.000.000');
        $this->get(route('fasilitas.show', ['facility' => 'GRH-01']))
            ->assertOk()
            ->assertSee('Graha Polinema');
    }

    public function test_external_account_shortcuts_do_not_expose_demo_graha_rate(): void
    {
        $this->enableSafeDemo();
        $this->createGrahaWithSimulationRate();
        $external = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $external->assignRole('external');

        $this->actingAs($external)->get(route('mitra.home'))
            ->assertOk()
            ->assertDontSee('Graha Polinema')
            ->assertDontSee('Rp 5.000.000');
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Masuk akun internal')
            ->assertDontSee('href="'.route('guest.booking.create'), false);
    }

    public function test_authorized_guest_submission_is_snapshotted_and_pdf_data_is_clearly_labeled(): void
    {
        $this->enableSafeDemo();
        $graha = $this->createGrahaWithSimulationRate();
        $this->get(URL::temporarySignedRoute('staging.demo.access', now()->addMinutes(30)));
        $form = $this->get(route('guest.booking.create'))->assertOk();
        $submissionKey = $form->viewData('submissionKey');

        $date = now()->addDays(10)->format('Y-m-d');
        $csrf = 'staging-demo-test-csrf';
        $response = $this->withSession(['guest_submission_key' => $submissionKey, '_token' => $csrf])
            ->post(route('guest.booking.store'), [
                '_token' => $csrf,
                'submission_key' => $submissionKey,
                'name' => 'Penguji Staging',
                'email' => 'penguji@example.test',
                'phone' => '081234567890',
                'identity_type' => 'ktp',
                'identity_number' => 'SIMULASI-001',
                'institution_name' => 'Tim Pengujian Staging',
                'facility_id' => $graha->id,
                'event_name' => 'Simulasi Pembayaran Graha',
                'purpose' => 'Pengujian alur Midtrans Sandbox staging',
                'participant_count' => 20,
                'booking_date' => $date,
                'end_date' => $date,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'terms_accepted' => '1',
            ]);

        $response->assertRedirectContains('/lacak/');
        $booking = Booking::where('event_name', 'Simulasi Pembayaran Graha')->firstOrFail();
        $this->assertTrue($booking->pricing_snapshot['staging_demo']);
        $this->assertSame(StagingDemoMode::LABEL, $booking->pricing_snapshot['environment_label']);
        $this->assertSame(5000000, $booking->pricing_snapshot['estimated_daily_rate']);
        $this->assertSame(StagingDemoMode::LABEL, app(OfficialDocumentDataFactory::class)
            ->applicationForm($booking)['environment_label']);

        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        OrganizationPosition::create([
            'user_id' => $leader->id,
            'position' => 'wadir_ii',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addYear(),
            'recorded_by' => $bau->id,
        ]);

        $approvalCsrf = 'staging-demo-approval-csrf';
        $bauApproval = $booking->approvals()->where('role_name', 'bau')->firstOrFail();
        $this->actingAs($bau)->withSession(['_token' => $approvalCsrf])
            ->withHeader('X-CSRF-TOKEN', $approvalCsrf)
            ->postJson('/approvals/'.$bauApproval->id.'/process', ['status' => 'approved'])
            ->assertOk();
        $this->assertSame(StagingDemoMode::LABEL, $bauApproval->fresh()->note);

        $leaderApproval = $booking->approvals()->where('role_name', 'leadership')->firstOrFail();
        $this->actingAs($leader)->withSession(['_token' => $approvalCsrf])
            ->withHeader('X-CSRF-TOKEN', $approvalCsrf)
            ->postJson('/approvals/'.$leaderApproval->id.'/process', ['status' => 'approved'])
            ->assertOk();

        $invoice = $booking->invoices()->firstOrFail();
        $this->assertSame('awaiting_payment', $booking->fresh()->status);
        $this->assertSame(StagingDemoMode::LABEL, $leaderApproval->fresh()->note);
        $this->assertSame(StagingDemoMode::LABEL, app(OfficialDocumentDataFactory::class)
            ->invoice($invoice)['environment_label']);
        Storage::disk('local')->assertExists($invoice->pdf_path);
        $pdfLabel = str_replace('—', "\x97", StagingDemoMode::LABEL); // WinAnsi em dash used by the PDF font.
        $this->assertStringContainsString($pdfLabel, Storage::disk('local')->get($invoice->pdf_path));
        $this->assertStringContainsString('app.sandbox.midtrans.com', (string) $invoice->payment->fresh()->redirect_url);
        $this->assertSame('pending', $invoice->payment->fresh()->status);
        $this->assertSame('issued', $invoice->fresh()->status);
        Http::assertSent(function ($request) use ($booking, $invoice) {
            $finish = $request['callbacks']['finish'] ?? null;

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-testing-only:'))
                && $request->hasHeader('X-Override-Notification', 'https://stage.example.test/midtrans/webhook')
                && ! $request->hasHeader('X-Append-Notification')
                && $request['transaction_details']['order_id'] === $invoice->payment->order_id
                && $finish === 'https://stage.example.test/finish'
                && ! str_contains($finish, $booking->id)
                && ! str_contains($finish, 'penguji@example.test');
        });

        // A broken staging destination must stop a retry before another Snap request.
        $invoice->payment->update(['redirect_url' => null]);
        config(['services.midtrans.staging_override_url' => 'http://stage.example.test/midtrans/webhook']);
        try {
            app(MidtransSnapService::class)->initiate($invoice->payment->fresh());
            $this->fail('Checkout menerima webhook override HTTP.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('allowlist', $exception->getMessage());
        }
        Http::assertSentCount(1);

        config([
            'services.midtrans.signature_secret_key' => 'new-format-signature-secret',
            'services.midtrans.staging_override_enabled' => false,
        ]);
        try {
            app(MidtransSnapService::class)->initiate($invoice->payment->fresh());
            $this->fail('Checkout demo menerima konfigurasi tanpa override wajib.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('belum diizinkan', $exception->getMessage());
        }
        Http::assertSentCount(1);
        $this->assertSame('pending', $invoice->payment->fresh()->status);

        config([
            'services.midtrans.staging_override_enabled' => true,
            'services.midtrans.staging_override_url' => 'https://stage.example.test/midtrans/webhook',
            'services.midtrans.finish_url' => 'http://stage.example.test/finish',
        ]);
        try {
            app(MidtransSnapService::class)->initiate($invoice->payment->fresh());
            $this->fail('Checkout menerima finish URL HTTP.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('allowlist', $exception->getMessage());
        }
        Http::assertSentCount(1);

        config([
            'services.midtrans.finish_url' => 'https://stage.example.test/finish',
            'services.midtrans.signature_secret_key' => null,
        ]);
        try {
            app(MidtransSnapService::class)->initiate($invoice->payment->fresh());
            $this->fail('Checkout menerima staging tanpa Signature Secret Key.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Signature Secret Key', $exception->getMessage());
        }
        Http::assertSentCount(1);
    }

    public function test_demo_submission_rejects_rate_that_is_not_yet_effective(): void
    {
        $this->enableSafeDemo();
        $graha = $this->createGrahaWithSimulationRate(true, true);
        $this->get(URL::temporarySignedRoute('staging.demo.access', now()->addMinutes(30)));
        $form = $this->get(route('guest.booking.create'));
        $submissionKey = $form->viewData('submissionKey');
        $date = now()->addDays(10)->format('Y-m-d');

        $csrf = 'staging-demo-test-csrf';
        $this->withSession(['guest_submission_key' => $submissionKey, '_token' => $csrf])
            ->post(route('guest.booking.store'), [
                '_token' => $csrf,
                'submission_key' => $submissionKey,
                'name' => 'Penguji Staging', 'email' => 'penguji@example.test', 'phone' => '081234567890',
                'identity_type' => 'ktp', 'identity_number' => 'SIMULASI-002',
                'institution_name' => 'Tim Pengujian', 'facility_id' => $graha->id,
                'event_name' => 'Simulasi Ditolak', 'purpose' => 'Memastikan tarif tidak sah ditolak',
                'participant_count' => 20, 'booking_date' => $date, 'end_date' => $date,
                'start_time' => '09:00', 'end_time' => '11:00', 'terms_accepted' => '1',
            ])->assertSessionHasErrors('facility_id');

        $this->assertSame(0, Booking::count());
    }

    public function test_demo_cannot_activate_in_production_or_with_midtrans_production(): void
    {
        config(['sifora.staging_demo.enabled' => true]);
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectException(\RuntimeException::class);
        app(StagingDemoMode::class)->assertSafe();
    }

    public function test_demo_cannot_activate_with_midtrans_production_even_on_staging(): void
    {
        $this->enableSafeDemo();
        config(['services.midtrans.production' => true]);

        $this->expectException(\RuntimeException::class);
        app(StagingDemoMode::class)->assertSafe();
    }

    public function test_link_command_refuses_unsafe_environment(): void
    {
        config(['sifora.staging_demo.enabled' => true]);

        $this->artisan('sifora:staging-demo-link')
            ->expectsOutputToContain('Mode demo hanya boleh aktif')
            ->assertFailed();
    }

    public function test_webhook_route_is_not_hidden_by_guest_demo_access_middleware(): void
    {
        $this->enableSafeDemo();
        $this->postJson('/midtrans/webhook', [])->assertStatus(400);
    }

    private function enableSafeDemo(): void
    {
        $this->app->detectEnvironment(fn () => 'staging');
        config([
            'sifora.staging_demo.enabled' => true,
            'sifora.staging_demo.access_minutes' => 60,
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => 'SB-Mid-server-testing-only',
            'services.midtrans.signature_secret_key' => 'SB-Mid-server-signature-testing-only',
            'services.midtrans.staging_override_enabled' => true,
            'services.midtrans.staging_override_url' => 'https://stage.example.test/midtrans/webhook',
            'services.midtrans.staging_override_host' => 'stage.example.test',
            'services.midtrans.staging_override_path' => '/midtrans/webhook',
            'services.midtrans.finish_url' => 'https://stage.example.test/finish',
            'services.midtrans.staging_finish_host' => 'stage.example.test',
            'services.midtrans.staging_finish_path' => '/finish',
        ]);
    }

    private function createGrahaWithSimulationRate(bool $labeled = true, bool $future = false): Facility
    {
        $proposer = User::factory()->create();
        $approver = User::factory()->create();
        $category = FacilityCategory::create(['id' => (string) Str::uuid(), 'name' => 'Gedung Serbaguna']);
        $graha = Facility::create([
            'id' => (string) Str::uuid(), 'facility_category_id' => $category->id,
            'code' => 'GRH-01', 'name' => 'Graha Polinema', 'capacity' => 3500,
            'status' => Facility::STATUS_ACTIVE, 'allow_external' => true,
            'requires_payment' => true, 'rental_price' => 5000000,
            'opening_time' => '07:00', 'closing_time' => '22:00',
            'maintenance_duration_minutes' => 60,
        ]);
        FacilityDailyRate::create([
            'facility_id' => $graha->id, 'daily_amount' => 5000000,
            'effective_date' => $future ? now()->addMonth() : now()->subDay(),
            'status' => 'approved', 'proposed_by' => $proposer->id,
            'approved_by' => $approver->id, 'approved_at' => now(),
            'note' => $labeled ? StagingDemoMode::LABEL."\nPengujian Midtrans Sandbox" : 'Tarif tanpa label simulasi',
        ]);

        return $graha;
    }
}
