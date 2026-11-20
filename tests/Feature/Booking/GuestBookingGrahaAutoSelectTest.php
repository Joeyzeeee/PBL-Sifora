<?php

namespace Tests\Feature\Booking;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FacilityDailyRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\ViewErrorBag;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class GuestBookingGrahaAutoSelectTest extends TestCase
{
    use RefreshDatabase;

    private Facility $graha;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
        Mail::fake();

        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('leadership', 'web');

        config(['sifora.graha_facility_code' => 'GRH-01']);

        $category = FacilityCategory::create([
            'id' => (string) Str::uuid(),
            'name' => 'Gedung Serbaguna',
        ]);

        $this->graha = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $category->id,
            'code' => 'GRH-01',
            'name' => 'Graha Polinema',
            'description' => 'Gedung utama Polinema untuk acara akbar.',
            'capacity' => 3500,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 15000000,
            'location' => 'Kampus Pusat Polinema',
            'opening_time' => '07:00',
            'closing_time' => '22:00',
            'maintenance_duration_minutes' => 60,
        ]);

        $bau = User::factory()->create(['account_status' => 'active']);
        $leader = User::factory()->create(['account_status' => 'active']);

        FacilityDailyRate::create([
            'facility_id' => $this->graha->id,
            'daily_amount' => 15000000,
            'effective_date' => now()->subDay()->toDateString(),
            'status' => 'approved',
            'proposed_by' => $bau->id,
            'approved_by' => $leader->id,
            'approved_at' => now(),
        ]);
    }

    public function test_guest_booking_page_auto_selects_graha_without_dropdown(): void
    {
        $response = $this->get(route('guest.booking.create'));

        $response->assertOk();

        // Must NOT have a select dropdown for facility
        $response->assertDontSee('<select name="facility_id"', false);
        $response->assertDontSee('Pilih fasilitas');

        // Must display Graha details and auto-selected indicators
        $response->assertSee('Graha Polinema');
        $response->assertSee('Terpilih Otomatis');
        $response->assertSee('Rp 15.000.000');
        $response->assertSee('Kapasitas 3.500 orang');

        // Must have hidden input with Graha's ID
        $response->assertSee('type="hidden" name="facility_id"', false);
        $response->assertSee($this->graha->id);

        // Must not display the unavailable alert
        $response->assertDontSee('Graha saat ini belum dibuka untuk pengajuan eksternal');
    }

    public function test_guest_can_submit_booking_with_auto_selected_graha(): void
    {
        $this->get(route('guest.booking.create'))->assertOk();
        $submissionKey = session('guest_submission_key');

        $bookingDate = now()->addDays(10)->format('Y-m-d');

        $payload = [
            'submission_key' => $submissionKey,
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@perusahaan.co.id',
            'phone' => '081234567890',
            'identity_type' => 'ktp',
            'identity_number' => '3579012345670001',
            'institution_name' => 'PT Mitra Sejahtera',
            'address' => 'Jl. Soekarno Hatta No. 9, Malang',
            'facility_id' => $this->graha->id,
            'event_name' => 'Konferensi Tahunan Nasional 2026',
            'purpose' => 'Seminar dan expo teknologi nasional',
            'participant_count' => 1200,
            'booking_date' => $bookingDate,
            'end_date' => $bookingDate,
            'start_time' => '08:00',
            'end_time' => '17:00',
            'terms_accepted' => '1',
        ];

        $response = $this->post(route('guest.booking.store'), $payload);

        $response->assertRedirect();
        $this->assertStringContainsString('/lacak/', $response->headers->get('Location'));

        $this->assertDatabaseHas('bookings', [
            'facility_id' => $this->graha->id,
            'event_name' => 'Konferensi Tahunan Nasional 2026',
            'applicant_type' => 'external',
        ]);
    }

    public function test_guest_can_submit_even_if_facility_id_is_auto_filled_by_controller(): void
    {
        $this->get(route('guest.booking.create'))->assertOk();
        $submissionKey = session('guest_submission_key');

        $bookingDate = now()->addDays(12)->format('Y-m-d');

        // facility_id omitted from POST request to simulate client relying fully on auto-select
        $payload = [
            'submission_key' => $submissionKey,
            'name' => 'Siti Rahma',
            'email' => 'siti@yayasan.org',
            'phone' => '08987654321',
            'identity_type' => 'sim',
            'identity_number' => 'SIM-987654',
            'institution_name' => 'Yayasan Bangun Bangsa',
            'event_name' => 'Wisuda Akbar Yayasan',
            'purpose' => 'Wisuda siswa tahun ajaran 2026',
            'participant_count' => 800,
            'booking_date' => $bookingDate,
            'end_date' => $bookingDate,
            'start_time' => '09:00',
            'end_time' => '15:00',
            'terms_accepted' => '1',
        ];

        $response = $this->post(route('guest.booking.store'), $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'facility_id' => $this->graha->id,
            'event_name' => 'Wisuda Akbar Yayasan',
        ]);
    }

    public function test_availability_check_auto_resolves_graha_and_rejects_non_graha(): void
    {
        $bookingDate = now()->addDays(14)->format('Y-m-d');

        // Check availability without facility_id in query string -> auto-uses Graha
        $response = $this->json('GET', route('guest.booking.availability'), [
            'booking_date' => $bookingDate,
            'end_date' => $bookingDate,
            'start_time' => '09:00',
            'end_time' => '16:00',
        ]);

        $response->assertOk();
        $response->assertJson(['status' => 'available']);

        // Check availability with a non-Graha facility
        $cat = FacilityCategory::first();
        $lab = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $cat->id,
            'code' => 'LAB-KOM-01',
            'name' => 'Lab Komputer 1',
            'capacity' => 40,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'rental_price' => 500000,
            'opening_time' => '08:00',
            'closing_time' => '17:00',
        ]);

        $rejectResponse = $this->json('GET', route('guest.booking.availability'), [
            'facility_id' => $lab->id,
            'booking_date' => $bookingDate,
            'end_date' => $bookingDate,
            'start_time' => '09:00',
            'end_time' => '16:00',
        ]);

        $rejectResponse->assertStatus(422);
    }

    public function test_facility_with_graha_name_and_external_flag_cannot_impersonate_configured_graha(): void
    {
        $category = FacilityCategory::firstOrFail();
        $impostor = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $category->id,
            'code' => 'GEDUNG-LAIN',
            'name' => 'Graha Tiruan',
            'capacity' => 500,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 500000,
            'opening_time' => '08:00',
            'closing_time' => '17:00',
            'maintenance_duration_minutes' => 60,
        ]);

        $this->assertFalse($impostor->isGraha());

        $date = now()->addDays(14)->toDateString();
        $this->getJson(route('guest.booking.availability', [
            'facility_id' => $impostor->id,
            'booking_date' => $date,
            'end_date' => $date,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]))->assertStatus(422);

        $this->get(route('guest.booking.create'));
        $this->post(route('guest.booking.store'), [
            'submission_key' => session('guest_submission_key'),
            'name' => 'Penguji Eksternal',
            'email' => 'penguji@example.test',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '3573000000000001',
            'institution_name' => 'Mitra Penguji',
            'facility_id' => $impostor->id,
            'event_name' => 'Acara di Gedung Lain',
            'purpose' => 'Memastikan isolasi fasilitas eksternal',
            'participant_count' => 100,
            'booking_date' => $date,
            'end_date' => $date,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'terms_accepted' => '1',
        ])->assertSessionHasErrors('facility_id');

        $this->assertDatabaseMissing('bookings', ['facility_id' => $impostor->id]);

        $this->graha->update(['code' => 'GRH-ARCHIVED']);
        $this->get(route('guest.booking.create'))
            ->assertOk()
            ->assertSee('Gedung Graha Belum Tersedia')
            ->assertDontSee('Graha Tiruan');
    }

    public function test_page_displays_alert_when_graha_is_not_available(): void
    {
        // Deactivate Graha
        $this->graha->update(['status' => 'maintenance']);

        $response = $this->get(route('guest.booking.create'));

        $response->assertOk();
        $response->assertSee('Gedung Graha saat ini belum dibuka untuk pengajuan eksternal');
        $response->assertSee('Gedung Graha Belum Tersedia');
    }

    public function test_form_validation_returns_human_readable_indonesian_errors_for_min_rule(): void
    {
        $this->get(route('guest.booking.create'))->assertOk();
        $submissionKey = session('guest_submission_key');

        $response = $this->from(route('guest.booking.create'))->post(route('guest.booking.store'), [
            'submission_key' => $submissionKey,
            'name' => 'AB', // < 3 chars
            'email' => 'tamu@example.com',
            'phone' => '08123456789',
            'identity_type' => 'ktp',
            'identity_number' => '12', // < 3 chars
            'institution_name' => 'Instansi',
            'facility_id' => $this->graha->id,
            'event_name' => 'Ev', // < 3 chars
            'purpose' => 'Test', // < 5 chars
            'participant_count' => 10,
            'booking_date' => now()->addDays(8)->format('Y-m-d'),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect(route('guest.booking.create'));
        $response->assertSessionHasErrors([
            'name' => 'Nama lengkap / PIC minimal 3 karakter.',
            'identity_number' => 'Nomor identitas minimal 3 karakter.',
            'event_name' => 'Nama kegiatan minimal 3 karakter.',
            'purpose' => 'Tujuan penggunaan minimal 5 karakter.',
        ]);

        $errors = session('errors');
        $this->assertInstanceOf(ViewErrorBag::class, $errors);
        $this->assertSame('Nama lengkap / PIC minimal 3 karakter.', $errors->first('name'));
        $this->assertSame('Tujuan penggunaan minimal 5 karakter.', $errors->first('purpose'));
    }
}
