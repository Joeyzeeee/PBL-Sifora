<?php

namespace Tests\Feature\Catalog;

use App\Models\Facility;

class LandingPageTest extends CatalogTestCase
{
    public function test_landing_page_is_accessible_without_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Lihat fasilitas')
            ->assertSee('Masuk');
    }

    public function test_landing_shows_active_facilities_only(): void
    {
        Facility::factory()->create(['name' => 'Aula Aktif Uji']);
        Facility::factory()->inactive()->create(['name' => 'Aula Nonaktif Uji']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Aula Aktif Uji')
            ->assertDontSee('Aula Nonaktif Uji');
    }

    public function test_landing_shows_empty_state_without_facilities(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belum ada fasilitas yang ditampilkan');
    }

    public function test_landing_has_login_and_external_registration_calls_to_action(): void
    {
        $this->get('/')
            ->assertSee('Masuk (NIM / NIP)')
            ->assertSee('Daftar sebagai pihak eksternal');
    }

    public function test_private_data_is_not_exposed_on_public_pages(): void
    {
        $facility = Facility::factory()->external()->create(['name' => 'Gedung Privasi Uji']);
        $this->makeBooking($facility, 'approved', $this->at(9), $this->at(11));
        $this->makeBlock($facility, $this->at(13), $this->at(15));

        foreach (['/', '/fasilitas', '/fasilitas/'.$facility->code, '/fasilitas/'.$facility->code.'?tanggal='.$this->testDate().'&mulai=09:00&selesai=11:00'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('Kegiatan Pribadi Rahasia')
                ->assertDontSee('Alasan Pemblokiran Internal')
                ->assertDontSee('BK-');
        }
    }
}