<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\FacilityBlock;
use App\Models\FacilityCategory;
use App\Models\FacilityImage;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('internal')]
class FacilityCatalogAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $bau;
    private FacilityCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('student', 'web');
        $this->bau = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $this->bau->assignRole('bau');
        $this->category = FacilityCategory::create(['name' => 'Aula']);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'facility_category_id' => $this->category->id,
            'code' => 'AULA-101',
            'name' => 'Aula Uji Kampus',
            'description' => 'Aula untuk acara kampus.',
            'location' => 'Gedung A',
            'capacity' => 150,
            'status' => 'available',
            'opening_time' => '08:00',
            'closing_time' => '20:00',
            'allow_external' => '1',
            'requires_payment' => '1',
            'rental_price' => 250000,
            'terms' => 'Jaga kebersihan.',
        ], $override);
    }

    public function test_bau_can_create_edit_filter_and_export_real_facilities(): void
    {
        $this->actingAs($this->bau)->get(route('admin.fasilitas'))
            ->assertOk()->assertSee('Total Fasilitas')->assertSee('>0</p>', false)
            ->assertSee(route('admin.fasilitas.store'));
        $this->get(route('admin.fasilitas', ['form' => 'create']))
            ->assertOk()->assertSee('Simpan Fasilitas');
        $this->get(route('admin.fasilitas', ['form' => 'category']))
            ->assertOk()->assertSee('Simpan Kategori');

        $this->post(route('admin.fasilitas.store'), $this->payload(['code' => 'aula-101']))
            ->assertRedirect(route('admin.fasilitas', ['edit' => 'AULA-101']));
        $facility = Facility::where('code', 'AULA-101')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->bau->id, 'action' => 'facility.created', 'subject_id' => $facility->id,
        ]);
        $this->assertSame('Aula Uji Kampus', $facility->name);
        $this->assertSame(150, $facility->capacity);
        $this->get(route('admin.fasilitas', ['edit' => $facility->code]))
            ->assertOk()->assertSee('Simpan Perubahan')->assertSee('Unggah Gambar')->assertSee('Kunci Slot');

        $this->get(route('admin.fasilitas', ['q' => 'aula-101', 'category' => $this->category->id,
            'status' => 'available', 'external' => '1', 'min_capacity' => 100, 'view' => 'grid']))
            ->assertOk()->assertSee('Aula Uji Kampus')->assertSee('Edit / Blokir');
        $this->get(route('admin.fasilitas', ['q' => 'tidak-ada']))
            ->assertOk()->assertDontSee('Aula Uji Kampus');

        $this->patch(route('admin.fasilitas.update', $facility), $this->payload([
            'name' => 'Aula Diperbarui', 'capacity' => 200, 'status' => 'inactive',
            'allow_external' => '0', 'requires_payment' => '0', 'rental_price' => '',
        ]))->assertRedirect();
        $this->assertSame('Aula Diperbarui', $facility->fresh()->name);
        $this->assertSame('inactive', $facility->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->bau->id, 'action' => 'facility.updated', 'subject_id' => $facility->id,
            'description' => 'Fasilitas AULA-101. Status: available → inactive.',
        ]);
        $this->assertSame('0.00', $facility->fresh()->rental_price);

        $csv = $this->get(route('admin.fasilitas.export'))->assertOk();
        $csv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Aula Diperbarui', $csv->streamedContent());
    }

    public function test_bau_can_add_category_image_and_manual_block_then_release_it(): void
    {
        Storage::fake('public');
        $this->actingAs($this->bau)
            ->post(route('admin.fasilitas.categories.store'), ['name' => 'Laboratorium'])
            ->assertRedirect(route('admin.fasilitas'));
        $this->assertDatabaseHas('facility_categories', ['name' => 'Laboratorium']);

        $facility = Facility::create($this->payload());
        $this->post(route('admin.fasilitas.images.store', $facility), [
            'image' => UploadedFile::fake()->image('aula.jpg'),
        ])->assertRedirect();
        $image = FacilityImage::where('facility_id', $facility->id)->firstOrFail();
        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->image_path);
        $this->post(route('admin.fasilitas.images.store', $facility), [
            'image' => UploadedFile::fake()->image('aula-baru.png'), 'is_primary' => '1',
        ])->assertRedirect();
        $this->assertSame(1, FacilityImage::where('facility_id', $facility->id)->where('is_primary', true)->count());

        $this->post(route('admin.fasilitas.blocks.store', $facility), [
            'start_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'end_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'reason' => 'Pemeriksaan listrik',
        ])->assertRedirect();
        $block = FacilityBlock::where('facility_id', $facility->id)->firstOrFail();
        $this->assertSame('manual', $block->block_type);
        $this->assertTrue($block->is_active);
        $this->get(route('admin.fasilitas', ['edit' => $facility->code]))
            ->assertOk()->assertSee('Pemeriksaan listrik')->assertSee('Lepas');

        $this->post(route('admin.fasilitas.blocks.release', [$facility, $block]))->assertRedirect();
        $this->assertFalse($block->fresh()->is_active);
        $this->assertNotNull($block->fresh()->released_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'facility_block.released', 'subject_id' => $block->id]);
    }

    public function test_catalog_mutations_require_bau_and_reject_invalid_facility_data(): void
    {
        $student = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $student->assignRole('student');
        $this->actingAs($student)->post(route('admin.fasilitas.store'), $this->payload())->assertForbidden();
        $this->assertSame(0, Facility::count());

        $this->actingAs($this->bau)->post(route('admin.fasilitas.store'), $this->payload([
            'requires_payment' => '1', 'rental_price' => 0,
        ]))->assertSessionHasErrors('rental_price');
        $this->assertSame(0, Facility::count());
    }

    public function test_rental_price_accepts_plain_and_indonesian_grouped_rupiah_without_zero_default(): void
    {
        $this->actingAs($this->bau)
            ->get(route('admin.fasilitas', ['form' => 'create']))
            ->assertOk()
            ->assertSee('name="rental_price" value=""', false)
            ->assertDontSee('name="rental_price" value="0.00"', false);

        $this->post(route('admin.fasilitas.store'), $this->payload([
            'rental_price' => '1000000', 'requires_payment' => null,
        ]))->assertRedirect();
        $facility = Facility::where('code', 'AULA-101')->firstOrFail();
        $this->assertSame('1000000.00', $facility->rental_price);
        $this->assertTrue($facility->requires_payment);
        $this->get(route('admin.fasilitas', ['edit' => $facility->code]))
            ->assertOk()->assertSee('name="rental_price" value="1.000.000"', false);

        $this->patch(route('admin.fasilitas.update', $facility), $this->payload([
            'rental_price' => '2.500.000',
        ]))->assertRedirect();
        $this->assertSame('2500000.00', $facility->fresh()->rental_price);

        $this->patch(route('admin.fasilitas.update', $facility), $this->payload([
            'rental_price' => '1.2.3',
        ]))->assertSessionHasErrors('rental_price');
        $this->assertSame('2500000.00', $facility->fresh()->rental_price);
    }

    public function test_edit_page_only_shows_facility_settings_without_catalog_summary_or_list(): void
    {
        $facility = Facility::create($this->payload());
        $this->actingAs($this->bau)
            ->get(route('admin.fasilitas', ['edit' => $facility->code]))
            ->assertOk()
            ->assertSee('Simpan Perubahan')
            ->assertSee('Kembali ke katalog')
            ->assertSee('Hapus fasilitas ini')
            ->assertDontSee('Total Fasilitas')
            ->assertDontSee('Ekspor Inventaris CSV')
            ->assertDontSee('Tambah Kategori')
            ->assertDontSee('Tambah Fasilitas Baru')
            ->assertDontSee('Menampilkan 1')
            ->assertDontSee('Cari / Filter');
    }

    public function test_bau_can_delete_unused_facility_and_image_but_not_facility_with_booking_history(): void
    {
        Storage::fake('public');
        $facility = Facility::create($this->payload());
        $this->actingAs($this->bau)->get(route('admin.fasilitas'))
            ->assertOk()->assertSee('Hapus')->assertSee(route('admin.fasilitas.destroy', $facility));
        $this->post(route('admin.fasilitas.images.store', $facility), [
            'image' => UploadedFile::fake()->image('hapus.png'),
        ])->assertRedirect();
        $path = $facility->images()->firstOrFail()->image_path;
        $this->delete(route('admin.fasilitas.destroy', $facility))->assertRedirect(route('admin.fasilitas'));
        $this->assertDatabaseMissing('facilities', ['id' => $facility->id]);
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('activity_logs', ['action' => 'facility.deleted', 'subject_id' => $facility->id]);

        $used = Facility::create($this->payload(['code' => 'AULA-USED']));
        Booking::create([
            'booking_code' => 'REQ-USED-1', 'user_id' => $this->bau->id,
            'facility_id' => $used->id, 'applicant_type' => 'student',
            'event_name' => 'Kegiatan kampus', 'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHours(2), 'status' => 'submitted',
        ]);
        $this->delete(route('admin.fasilitas.destroy', $used))->assertSessionHasErrors('facility');
        $this->assertDatabaseHas('facilities', ['id' => $used->id]);
    }

    public function test_non_bau_cannot_delete_facility(): void
    {
        $facility = Facility::create($this->payload());
        $student = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $student->assignRole('student');
        $this->actingAs($student)->delete(route('admin.fasilitas.destroy', $facility))->assertForbidden();
        $this->assertDatabaseHas('facilities', ['id' => $facility->id]);
    }
}
