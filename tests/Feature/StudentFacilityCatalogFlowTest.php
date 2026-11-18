<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Feature\Auth\AuthTestCase;

class StudentFacilityCatalogFlowTest extends AuthTestCase
{
    private Facility $facility;
    private Facility $grahaFacility;

    protected function setUp(): void
    {
        parent::setUp();

        $cat = FacilityCategory::create([
            'id' => (string) Str::uuid(),
            'name' => 'Gedung Serbaguna',
        ]);

        $this->facility = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $cat->id,
            'code' => 'AULA-PERTAMA',
            'name' => 'Aula Pertamina',
            'description' => 'Aula kapasitas besar untuk seminar dan kuliah umum.',
            'capacity' => 300,
            'rental_price' => 500000,
            'status' => 'available',
            'location' => 'Gedung Sipil',
            'allow_external' => false,
            'requires_payment' => true,
        ]);

        $grahaCode = config('sifora.graha_facility_code') ?: 'GRH-01';

        $this->grahaFacility = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $cat->id,
            'code' => $grahaCode,
            'name' => 'Graha Polinema',
            'description' => 'Gedung utama untuk wisuda dan kegiatan akbar kampus.',
            'capacity' => 4000,
            'rental_price' => 15000000,
            'status' => 'available',
            'location' => 'Kampus Pusat Polinema',
            'allow_external' => true,
            'requires_payment' => true,
        ]);
    }

    public function test_guest_visits_katalog_and_gets_public_layout(): void
    {
        $response = $this->get(route('fasilitas.index'));

        $response->assertStatus(200);
        $response->assertSee('sf-public-shell', false);
        $response->assertSee('sf-main-nav', false);
        $response->assertSee('Saya pemohon eksternal');
        $response->assertDontSee('app-sidebar');
    }

    public function test_guest_visits_facility_show_and_gets_public_layout(): void
    {
        $response = $this->get(route('fasilitas.show', ['facility' => $this->grahaFacility->code]));

        $response->assertStatus(200);
        $response->assertSee('sf-public-shell', false);
        $response->assertSee('sf-main-nav', false);
        $response->assertSee('Peminjaman eksternal tanpa akun');
        $response->assertSee(route('guest.booking.create', ['fasilitas' => $this->grahaFacility->code]));
        $response->assertDontSee('app-sidebar');
    }

    public function test_authenticated_student_visits_katalog_and_gets_dashboard_layout(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Ahmad Santoso',
            'login_id' => '2341720011',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $response = $this->actingAs($student)->get(route('fasilitas.index'));

        $response->assertStatus(200);
        // Uses dashboard layout with sidebar
        $response->assertSee('id="app-sidebar"', false);
        $response->assertDontSee('sf-public-shell');
        $response->assertDontSee('sf-main-nav');

        // Sidebar has active state on Katalog Fasilitas
        $response->assertSee('is-active');
        $response->assertSee('Katalog Fasilitas');

        // "Saya pemohon eksternal" checkbox is hidden for students
        $response->assertDontSee('Saya pemohon eksternal');

        // Pricing is free for students
        $response->assertSee('Bebas Biaya Mahasiswa');
        $response->assertSee('Gratis');
    }

    public function test_authenticated_student_visits_facility_show_and_gets_dashboard_layout(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Rina Amalia',
            'login_id' => '2341720022',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        // Test with Graha which has external rental price
        $response = $this->actingAs($student)->get(route('fasilitas.show', ['facility' => $this->grahaFacility->code]));

        $response->assertStatus(200);
        // Dashboard layout with sidebar
        $response->assertSee('id="app-sidebar"', false);
        $response->assertDontSee('sf-public-shell');

        // Sidebar active menu
        $response->assertSee('is-active');

        // Student free pricing banner & detail
        $response->assertSee('Fasilitas Bebas Biaya untuk Mahasiswa');
        $response->assertSee('Gratis (Bebas Biaya)');

        // Ajukan Peminjaman button links to student booking form, NOT guest booking
        $expectedApplyUrl = route('peminjaman.create', ['fasilitas' => $this->grahaFacility->code]);
        $response->assertSee($expectedApplyUrl);
        $response->assertDontSee(route('guest.booking.create', ['fasilitas' => $this->grahaFacility->code]));
        $response->assertDontSee('Pihak eksternal dapat mengajukan Graha tanpa akun');
    }

    public function test_student_flow_from_katalog_to_show_to_booking_wizard(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Dimas Pratama',
            'login_id' => '2341720033',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        // Step 1: Student visits catalog
        $step1 = $this->actingAs($student)->get(route('fasilitas.index'));
        $step1->assertStatus(200);
        $step1->assertSee($this->grahaFacility->name);

        // Step 2: Student visits facility detail with date and time queries
        $step2 = $this->actingAs($student)->get(route('fasilitas.show', [
            'facility' => $this->grahaFacility->code,
            'tanggal' => now()->addDays(10)->toDateString(),
            'mulai' => '08:00',
            'selesai' => '12:00',
        ]));
        $step2->assertStatus(200);
        $step2->assertSee('Ajukan Peminjaman');

        // Step 3: Student clicks Ajukan Peminjaman, opening wizard with prefilled facility
        $wizardUrl = route('peminjaman.create', [
            'fasilitas' => $this->grahaFacility->code,
            'tanggal' => now()->addDays(10)->toDateString(),
            'mulai' => '08:00',
            'selesai' => '12:00',
        ]);

        $step3 = $this->actingAs($student)->get($wizardUrl);
        $step3->assertStatus(200);
        $step3->assertSee('Form Peminjaman Fasilitas');
        $step3->assertSee('id="app-sidebar"', false);
    }
}
