<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\GuestApplicant;
use App\Notifications\GuestTrackingLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuestPublicStage4Test extends TestCase
{
    use RefreshDatabase;

    private Facility $graha;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        Role::findOrCreate('bau', 'web');
        config(['sifora.staging_demo.enabled' => false, 'sifora.graha_facility_code' => 'STAGE4-GRAHA']);
        $category = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $category, 'name' => 'Gedung']);
        $this->graha = Facility::create([
            'facility_category_id' => $category, 'code' => 'STAGE4-GRAHA', 'name' => 'Graha Uji',
            'capacity' => 100, 'status' => Facility::STATUS_ACTIVE, 'allow_external' => true,
            'requires_payment' => true, 'rental_price' => 100000,
            'opening_time' => '07:00', 'closing_time' => '17:00',
        ]);
    }

    private function payload(array $changes = []): array
    {
        $this->get(route('guest.booking.create'))->assertOk();

        return array_replace([
            'submission_key' => session('guest_submission_key'),
            'name' => 'Pemohon Rahasia', 'email' => 'pic@example.test', 'phone' => '08123456789',
            'identity_type' => 'ktp', 'identity_number' => '3579123456789012',
            'institution_name' => 'Instansi Uji', 'facility_id' => $this->graha->id,
            'event_name' => 'Seminar Tamu', 'purpose' => 'Kegiatan kerja sama kampus',
            'participant_count' => 30, 'booking_date' => now()->addDays(9)->toDateString(),
            'start_time' => '09:00', 'end_time' => '11:00', 'terms_accepted' => '1',
        ], $changes);
    }

    public function test_public_submission_accepts_private_supporting_document_and_rejects_double_submit(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('guest.booking.create'), false);
        $payload = $this->payload(['supporting_document' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')]);
        $response = $this->post(route('guest.booking.store'), $payload)->assertRedirect();
        $booking = Booking::where('event_name', 'Seminar Tamu')->sole();
        $this->assertMatchesRegularExpression('/^EXT-\d{8}-[A-Z0-9]{6}$/', $booking->booking_code);
        $this->assertSame('submitted', $booking->status);
        $this->assertNull($booking->user_id);
        $this->assertStringContainsString('/lacak/', $response->headers->get('Location'));
        $this->assertNull($booking->guestApplicant->email_verified_at);
        $this->assertNotNull($booking->guestApplicant->email_verification_token_hash);
        $document = $booking->documents()->where('document_type', 'supporting_document')->sole();
        $this->assertStringStartsWith('private/booking_documents/', $document->file_path);
        Storage::disk('local')->assertExists($document->file_path);
        Notification::assertSentOnDemand(GuestTrackingLink::class);
        $this->post(route('guest.booking.store'), $payload)->assertStatus(419);
        $this->assertDatabaseCount('bookings', 1);
        $this->get(route('booking.documents.download', $document))->assertRedirect(route('login'));
    }

    public function test_invalid_input_upload_and_non_graha_facility_are_rejected(): void
    {
        $payload = $this->payload();
        $this->post(route('guest.booking.store'), array_replace($payload, ['name' => '', 'email' => 'invalid']))
            ->assertSessionHasErrors(['name', 'email']);
        $this->post(route('guest.booking.store'), array_replace($payload, [
            'supporting_document' => UploadedFile::fake()->create('program.exe', 10, 'application/octet-stream'),
        ]))->assertSessionHasErrors('supporting_document');
        $this->post(route('guest.booking.store'), array_replace($payload, [
            'supporting_document' => UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'),
        ]))->assertSessionHasErrors('supporting_document');

        $other = $this->graha->replicate();
        $other->code = 'STAGE4-OTHER';
        $other->save();
        $this->post(route('guest.booking.store'), array_replace($payload, ['facility_id' => $other->id]))
            ->assertSessionHasErrors('facility_id');
        $this->graha->update(['status' => 'inactive']);
        $this->post(route('guest.booking.store'), $payload)->assertSessionHasErrors('facility_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_public_code_reveals_only_status_and_private_token_is_booking_scoped(): void
    {
        $first = $this->post(route('guest.booking.store'), $this->payload())->assertRedirect();
        $firstBooking = Booking::firstOrFail();
        $second = $this->post(route('guest.booking.store'), $this->payload(['event_name' => 'Acara Kedua', 'email' => 'other@example.test']))->assertRedirect();
        $secondBooking = Booking::where('event_name', 'Acara Kedua')->sole();
        $this->assertNotSame($firstBooking->booking_code, $secondBooking->booking_code);
        $this->get('/lacak')->assertOk()->assertDontSee($firstBooking->booking_code)->assertSee('name="kode"', false);
        $this->get(route('guest.track.index', ['kode' => $firstBooking->booking_code]))->assertOk()
            ->assertSee('Menunggu Review BAU')->assertDontSee('Pemohon Rahasia')
            ->assertDontSee('pic@example.test')->assertDontSee('Seminar Tamu')
            ->assertDontSee($firstBooking->start_at->format('d M Y H:i'));
        $this->get(route('guest.track.index', ['kode' => 'EXT-20261122-ZZZZZZ']))->assertOk()
            ->assertSee('Kode pengajuan tidak ditemukan')->assertDontSee('Pemohon Rahasia');

        $firstToken = basename(parse_url($first->headers->get('Location'), PHP_URL_PATH));
        $secondDocument = $secondBooking->documents()->where('document_type', 'application_form')->firstOrFail();
        $this->get(route('guest.document.download', ['token' => $firstToken, 'document' => $secondDocument]))->assertNotFound();
        $this->get($second->headers->get('Location'))->assertOk()->assertSee('Acara Kedua');
    }

    public function test_email_verification_is_scoped_expires_and_can_only_be_used_once(): void
    {
        $first = $this->post(route('guest.booking.store'), $this->payload())->assertRedirect();
        $firstBooking = Booking::firstOrFail();
        $this->post(route('guest.booking.store'), $this->payload(['event_name' => 'Acara Kedua']))->assertRedirect();
        $secondGuest = Booking::where('event_name', 'Acara Kedua')->firstOrFail()->guestApplicant;
        $verifyUrl = null;
        Notification::assertSentOnDemand(GuestTrackingLink::class, function ($notification) use (&$verifyUrl) {
            $verifyUrl ??= collect($notification->toMail(new \stdClass)->viewData['actions'])
                ->firstWhere('label', 'Verifikasi Email')['url'] ?? null;

            return true;
        });
        $this->assertNotNull($verifyUrl);
        $this->get(route('guest.email.verify', Str::random(48)))->assertNotFound();
        $firstGuest = $firstBooking->guestApplicant;
        $firstGuest->update(['email_verification_expires_at' => now()->subSecond()]);
        $this->get($verifyUrl)->assertGone();
        $this->assertNull($firstGuest->fresh()->email_verified_at);
        $this->assertNull($secondGuest->fresh()->email_verified_at);
        $firstGuest->update(['email_verification_expires_at' => now()->addDay()]);
        $this->get($verifyUrl)->assertRedirect();
        $this->assertNotNull($firstGuest->fresh()->email_verified_at);
        $this->assertNull($secondGuest->fresh()->email_verified_at);
        $this->get($verifyUrl)->assertNotFound();
        $this->assertNotNull($first->headers->get('Location'));
    }

    public function test_email_delivery_failure_keeps_unverified_submission(): void
    {
        $payload = $this->payload();
        Notification::swap(new class {
            public function route(string $channel, string $address): never
            {
                throw new \RuntimeException('SMTP unavailable');
            }
        });
        $this->post(route('guest.booking.store'), $payload)->assertRedirect();
        $guest = GuestApplicant::firstOrFail();
        $this->assertNull($guest->email_verified_at);
        $this->assertNotNull($guest->email_verification_token_hash);
        $this->assertSame('submitted', $guest->booking->status);
    }

    public function test_public_submission_is_rate_limited(): void
    {
        $payload = $this->payload(['name' => '']);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('guest.booking.store'), $payload)->assertSessionHasErrors('name');
        }
        $this->post(route('guest.booking.store'), $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('bookings', 0);
    }
}
