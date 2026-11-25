<?php

namespace Tests\Feature\Catalog;

use App\Models\Facility;

class FacilityDetailTest extends CatalogTestCase
{
    public function test_detail_page_shows_public_facility_information(): void
    {
        $facility = Facility::factory()->external()->paid(2500000)->create([
            'code' => config('sifora.graha_facility_code'),
            'name' => 'Graha Uji', 'location' => 'Jl. Uji 1', 'terms' => 'Dilarang merokok di dalam gedung.',
        ]);

        $this->get('/fasilitas/'.$facility->code)
            ->assertOk()
            ->assertSee('Graha Uji')
            ->assertSee('Jl. Uji 1')
            ->assertSee('Dilarang merokok di dalam gedung.')
            ->assertSee('Rp 2.500.000')
            ->assertSee('Peminjaman eksternal tanpa akun');
    }

    public function test_inactive_or_unknown_facility_returns_404(): void
    {
        $inactive = Facility::factory()->inactive()->create();

        $this->get('/fasilitas/'.$inactive->code)->assertNotFound();
        $this->get('/fasilitas/TIDAK-ADA')->assertNotFound();
    }

    public function test_show_route_without_parameter_still_resolves_to_the_catalog(): void
    {
        // View lama memanggil route('fasilitas.show') tanpa argumen; harus tetap valid.
        $this->assertSame(route('fasilitas.index'), route('fasilitas.show'));
        $this->get(route('fasilitas.show'))->assertOk();
    }

    public function test_availability_result_for_free_and_busy_windows(): void
    {
        $facility = Facility::factory()->create();
        $this->makeBooking($facility, 'approved', $this->at(10), $this->at(12));

        $this->get('/fasilitas/'.$facility->code.'?tanggal='.$this->testDate().'&mulai=13:00&selesai=14:00')
            ->assertOk()
            ->assertSee('Tersedia pada');

        $this->get('/fasilitas/'.$facility->code.'?tanggal='.$this->testDate().'&mulai=11:00&selesai=13:00')
            ->assertOk()
            ->assertSee('Sudah ada peminjaman lain pada waktu tersebut.');
    }

    public function test_busy_hours_list_shows_only_times(): void
    {
        $facility = Facility::factory()->create();
        $this->makeBooking($facility, 'approved', $this->at(10), $this->at(12));
        $this->makeBlock($facility, $this->at(14), $this->at(15));

        $this->get('/fasilitas/'.$facility->code.'?tanggal='.$this->testDate())
            ->assertOk()
            ->assertSee('10.00–12.00')
            ->assertSee('14.00–15.00')
            ->assertDontSee('Kegiatan Pribadi Rahasia')
            ->assertDontSee('Alasan Pemblokiran Internal');
    }

    public function test_closed_hours_are_reported(): void
    {
        $facility = Facility::factory()->create(['opening_time' => '08:00:00', 'closing_time' => '16:00:00']);

        $this->get('/fasilitas/'.$facility->code.'?tanggal='.$this->testDate().'&mulai=18:00&selesai=19:00')
            ->assertOk()
            ->assertSee('Di luar jam operasional fasilitas.');
    }
}
