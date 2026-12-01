<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicCalendarTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    private Facility $otherFacility;

    private User $applicant;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'external', 'guard_name' => 'web']);

        $category = FacilityCategory::create([
            'name' => 'Aula & Gedung',
            'description' => 'Fasilitas acara kampus',
        ]);

        $this->facility = Facility::create([
            'code' => 'AULA-01',
            'name' => 'Aula Pertamina',
            'facility_category_id' => $category->id,
            'capacity' => 500,
            'location' => 'Gedung Utama',
            'opening_time' => '07:00:00',
            'closing_time' => '21:00:00',
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
        ]);

        $this->otherFacility = Facility::create([
            'code' => 'LAB-01',
            'name' => 'Lab Multimedia',
            'facility_category_id' => $category->id,
            'capacity' => 60,
            'location' => 'Gedung Sipil',
            'opening_time' => '07:00:00',
            'closing_time' => '21:00:00',
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => false,
        ]);

        $this->applicant = User::factory()->create([
            'email' => 'rahasia.pemohon@polinema.example',
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $this->applicant->assignRole('student');
    }

    public function test_public_navbar_and_external_sidebar_include_calendar_link(): void
    {
        $publicResponse = $this->get(route('home'))->assertOk();
        $publicResponse->assertSee('href="'.route('kalender').'"', false)
            ->assertSee('>Kalender</a>', false);

        $externalUser = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $externalUser->assignRole('external');

        $mitraResponse = $this->actingAs($externalUser)->get(route('mitra.home'))->assertOk();
        $mitraResponse->assertSee('href="'.route('kalender').'"', false)
            ->assertSee('Kalender Fasilitas');
    }

    public function test_public_calendar_only_shows_approved_bookings_and_is_read_only(): void
    {
        $month = now()->format('Y-m');
        $day = now()->startOfMonth()->addDays(6)->setTime(9, 0);

        Booking::create([
            'booking_code' => 'REQ-APP-001',
            'user_id' => $this->applicant->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Seminar Nasional Disetujui',
            'start_at' => $day,
            'end_at' => $day->copy()->addHours(3),
            'status' => 'approved',
        ]);

        Booking::create([
            'booking_code' => 'REQ-SUB-002',
            'user_id' => $this->applicant->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Acara Masih Diajukan',
            'start_at' => $day->copy()->addDay(),
            'end_at' => $day->copy()->addDay()->addHours(2),
            'status' => 'submitted',
        ]);

        Booking::create([
            'booking_code' => 'REQ-PAY-003',
            'user_id' => $this->applicant->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'external',
            'event_name' => 'Acara Menunggu Pembayaran',
            'start_at' => $day->copy()->addDays(2),
            'end_at' => $day->copy()->addDays(2)->addHours(2),
            'status' => 'awaiting_payment',
            'payment_due_at' => now()->addDay(),
        ]);

        Booking::create([
            'booking_code' => 'REQ-REJ-004',
            'user_id' => $this->applicant->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Acara Ditolak',
            'start_at' => $day->copy()->addDays(3),
            'end_at' => $day->copy()->addDays(3)->addHours(2),
            'status' => 'rejected',
        ]);

        $response = $this->get(route('kalender', ['month' => $month]))->assertOk();

        $response->assertSee('Seminar Nasional Disetujui')
            ->assertDontSee('Acara Masih Diajukan')
            ->assertDontSee('Acara Menunggu Pembayaran')
            ->assertDontSee('Acara Ditolak');

        // Read-only & privasi: tidak ada tombol edit/blokir, URL admin, atau PII pemohon
        $response->assertDontSee('Tambah Blokir')
            ->assertDontSee('Lepas Blokir')
            ->assertDontSee('Tinjau Lengkap')
            ->assertDontSee('REQ-APP-001')
            ->assertDontSee('rahasia.pemohon@polinema.example');
    }

    public function test_public_calendar_supports_facility_filter_and_view_modes(): void
    {
        $month = now()->format('Y-m');
        $day = now()->startOfMonth()->addDays(4)->setTime(10, 0);

        Booking::create([
            'booking_code' => 'REQ-AULA-1',
            'user_id' => $this->applicant->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Agenda Aula Utama',
            'start_at' => $day,
            'end_at' => $day->copy()->addHours(2),
            'status' => 'approved',
        ]);

        Booking::create([
            'booking_code' => 'REQ-LAB-1',
            'user_id' => $this->applicant->id,
            'facility_id' => $this->otherFacility->id,
            'applicant_type' => 'student',
            'event_name' => 'Workshop Lab Multimedia',
            'start_at' => $day->copy()->addDay(),
            'end_at' => $day->copy()->addDay()->addHours(2),
            'status' => 'completed',
        ]);

        $filtered = $this->get(route('kalender', [
            'month' => $month,
            'view' => 'list',
            'facility' => $this->facility->id,
        ]))->assertOk();

        $filtered->assertSee('Agenda Aula Utama')
            ->assertDontSee('Workshop Lab Multimedia');

        $this->get(route('kalender', [
            'view' => 'week',
            'ref_date' => $day->toDateString(),
        ]))->assertOk()->assertSee('Agenda Aula Utama');
    }

    public function test_floating_borrow_button_renders_on_external_pages_except_borrow_and_track(): void
    {
        foreach (['home', 'fasilitas.index', 'kalender', 'panduan'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('class="sf-fab-borrow"', false)
                ->assertSee('Pinjam Fasilitas');
        }

        $this->get(route('guest.booking.create'))
            ->assertOk()
            ->assertDontSee('class="sf-fab-borrow"', false);

        $this->get(route('guest.track.index'))
            ->assertOk()
            ->assertDontSee('class="sf-fab-borrow"', false);

        $externalUser = User::factory()->create([
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $externalUser->assignRole('external');

        $this->actingAs($externalUser)
            ->get(route('mitra.home'))
            ->assertOk()
            ->assertSee('class="sf-fab-borrow"', false);

        $this->actingAs($externalUser)
            ->get(route('mitra.track'))
            ->assertOk()
            ->assertDontSee('class="sf-fab-borrow"', false);
    }
}
