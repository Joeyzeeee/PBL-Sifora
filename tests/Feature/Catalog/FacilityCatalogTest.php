<?php

namespace Tests\Feature\Catalog;

use App\Livewire\Facilities\FacilityCatalog;
use App\Models\Facility;
use App\Models\FacilityCategory;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

class FacilityCatalogTest extends CatalogTestCase
{
    public function test_catalog_is_public_and_lists_active_facilities_only(): void
    {
        Facility::factory()->create(['name' => 'Auditorium Aktif']);
        Facility::factory()->inactive()->create(['name' => 'Auditorium Nonaktif']);

        $this->get('/fasilitas')
            ->assertOk()
            ->assertSee('Auditorium Aktif')
            ->assertDontSee('Auditorium Nonaktif');
    }

    public function test_search_filters_by_name(): void
    {
        Facility::factory()->create(['name' => 'Graha Utama']);
        Facility::factory()->create(['name' => 'Lapangan Futsal']);

        Livewire::test(FacilityCatalog::class)
            ->set('search', 'graha')
            ->assertSee('Graha Utama')
            ->assertDontSee('Lapangan Futsal');
    }

    public function test_search_treats_wildcards_literally(): void
    {
        Facility::factory()->create(['name' => 'Graha Utama']);

        Livewire::test(FacilityCatalog::class)
            ->set('search', '%')
            ->assertDontSee('Graha Utama');
    }

    public function test_category_filter(): void
    {
        $gedung = FacilityCategory::factory()->create(['name' => 'Gedung']);
        $olahraga = FacilityCategory::factory()->create(['name' => 'Olahraga']);
        Facility::factory()->create(['name' => 'Ruang Gedung A', 'facility_category_id' => $gedung->id]);
        Facility::factory()->create(['name' => 'Lapangan B', 'facility_category_id' => $olahraga->id]);

        $this->get('/fasilitas?kategori='.$gedung->id)
            ->assertOk()
            ->assertSee('Ruang Gedung A')
            ->assertDontSee('Lapangan B');
    }

    public function test_invalid_category_value_does_not_break_the_page(): void
    {
        Facility::factory()->create(['name' => 'Tetap Tampil']);

        $this->get('/fasilitas?kategori=bukan-uuid')
            ->assertOk()
            ->assertSee('Tetap Tampil');
    }

    public function test_minimum_capacity_filter(): void
    {
        Facility::factory()->create(['name' => 'Ruang Kecil', 'capacity' => 30]);
        Facility::factory()->create(['name' => 'Aula Besar', 'capacity' => 800]);

        $this->get('/fasilitas?kapasitas=500')
            ->assertOk()
            ->assertSee('Aula Besar')
            ->assertDontSee('Ruang Kecil');
    }

    public function test_external_context_only_offers_allow_external_facilities(): void
    {
        Facility::factory()->external()->create(['name' => 'Aula Terbuka']);
        Facility::factory()->create(['name' => 'Ruang Internal']);

        $this->get('/fasilitas?eksternal=1')
            ->assertOk()
            ->assertSee('Aula Terbuka')
            ->assertDontSee('Ruang Internal');

        $this->get('/fasilitas')
            ->assertSee('Aula Terbuka')
            ->assertSee('Ruang Internal');
    }

    public function test_time_filter_excludes_blocked_facilities(): void
    {
        $blocked = Facility::factory()->create(['name' => 'Ruang Diblokir']);
        Facility::factory()->create(['name' => 'Ruang Bebas']);
        $this->makeBlock($blocked, $this->at(8), $this->at(12));

        $this->get('/fasilitas?tanggal='.$this->testDate().'&mulai=09:00&selesai=11:00')
            ->assertOk()
            ->assertSee('Ruang Bebas')
            ->assertDontSee('Ruang Diblokir');
    }

    public function test_time_filter_excludes_conflicting_bookings_but_not_adjacent_ones(): void
    {
        $busy = Facility::factory()->create(['name' => 'Ruang Bentrok']);
        $adjacent = Facility::factory()->create(['name' => 'Ruang Bersebelahan']);
        $this->makeBooking($busy, 'approved', $this->at(10), $this->at(12));
        $this->makeBooking($adjacent, 'approved', $this->at(8), $this->at(9));

        $this->get('/fasilitas?tanggal='.$this->testDate().'&mulai=09:00&selesai=11:00')
            ->assertOk()
            ->assertSee('Ruang Bersebelahan')
            ->assertDontSee('Ruang Bentrok');
    }

    public function test_awaiting_payment_holds_slot_only_until_payment_due_at(): void
    {
        $holding = Facility::factory()->create(['name' => 'Ruang Menunggu Bayar']);
        $lapsed = Facility::factory()->create(['name' => 'Ruang Bayar Lewat']);
        $this->makeBooking($holding, 'awaiting_payment', $this->at(9), $this->at(11), ['payment_due_at' => now()->addHours(2)->toIso8601String()]);
        $this->makeBooking($lapsed, 'awaiting_payment', $this->at(9), $this->at(11), ['payment_due_at' => now()->subHour()->toIso8601String()]);

        $this->get('/fasilitas?tanggal='.$this->testDate().'&mulai=09:00&selesai=11:00')
            ->assertOk()
            ->assertSee('Ruang Bayar Lewat')
            ->assertDontSee('Ruang Menunggu Bayar');
    }

    public function test_released_booking_statuses_do_not_hold_slots(): void
    {
        foreach (['draft', 'rejected', 'cancelled', 'expired'] as $i => $status) {
            $facility = Facility::factory()->create(['name' => 'Ruang Status '.$status]);
            $this->makeBooking($facility, $status, $this->at(9), $this->at(11));
        }

        $response = $this->get('/fasilitas?tanggal='.$this->testDate().'&mulai=09:00&selesai=11:00')->assertOk();
        foreach (['draft', 'rejected', 'cancelled', 'expired'] as $status) {
            $response->assertSee('Ruang Status '.$status);
        }
    }

    public function test_time_filter_excludes_facilities_closed_at_that_time(): void
    {
        Facility::factory()->create(['name' => 'Ruang Tutup Malam', 'opening_time' => '07:00:00', 'closing_time' => '16:00:00']);
        Facility::factory()->create(['name' => 'Ruang Buka Malam', 'opening_time' => '07:00:00', 'closing_time' => '22:00:00']);

        $this->get('/fasilitas?tanggal='.$this->testDate().'&mulai=18:00&selesai=20:00')
            ->assertOk()
            ->assertSee('Ruang Buka Malam')
            ->assertDontSee('Ruang Tutup Malam');
    }

    public function test_invalid_time_window_shows_validation_message_without_filtering(): void
    {
        Facility::factory()->create(['name' => 'Ruang Tetap']);

        Livewire::test(FacilityCatalog::class)
            ->set('date', $this->testDate())
            ->set('startTime', '11:00')
            ->set('endTime', '09:00')
            ->assertSee('Jam selesai harus setelah jam mulai.')
            ->assertSee('Ruang Tetap');
    }

    public function test_past_date_is_rejected(): void
    {
        Livewire::test(FacilityCatalog::class)
            ->set('date', now()->subDay()->format('Y-m-d'))
            ->set('startTime', '09:00')
            ->set('endTime', '10:00')
            ->assertSee('Waktu yang dipilih sudah lewat.');
    }

    public function test_empty_state_and_reset(): void
    {
        Facility::factory()->create(['name' => 'Ruang Ada']);

        Livewire::test(FacilityCatalog::class)
            ->set('search', 'tidak-ada-yang-cocok')
            ->assertSee('Tidak ada fasilitas yang cocok')
            ->call('resetFilters')
            ->assertSee('Ruang Ada')
            ->assertSet('search', '');
    }

    public function test_catalog_avoids_n_plus_one_queries(): void
    {
        Facility::factory()->count(9)->create();

        DB::enableQueryLog();
        $this->get('/fasilitas')->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(20, $queries, 'Jumlah query katalog terlalu banyak: '.$queries);
    }
}