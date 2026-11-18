<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FacilityImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FacilityImageManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $bau;
    private User $student;
    private FacilityCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('student', 'web');

        $this->bau = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $this->bau->assignRole('bau');

        $this->student = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $this->student->assignRole('student');

        $this->category = FacilityCategory::create(['name' => 'Auditorium']);
    }

    private function facilityPayload(array $override = []): array
    {
        return array_merge([
            'facility_category_id' => $this->category->id,
            'code' => 'AUD-TEST-01',
            'name' => 'Auditorium Utama',
            'description' => 'Fasilitas aula serbaguna kampus.',
            'location' => 'Gedung Kuliah Bersama Lt. 3',
            'capacity' => 500,
            'status' => 'available',
            'opening_time' => '07:00',
            'closing_time' => '21:00',
            'allow_external' => '1',
            'requires_payment' => '1',
            'rental_price' => 1500000,
            'buffer_minutes' => 30,
            'turnaround_minutes' => 15,
            'terms' => 'Wajib menjaga kebersihan dan ketertiban.',
        ], $override);
    }

    public function test_bau_can_create_facility_with_single_image(): void
    {
        $imageFile = UploadedFile::fake()->image('auditorium.jpg', 800, 600);

        $response = $this->actingAs($this->bau)->post(
            route('admin.fasilitas.store'),
            $this->facilityPayload(['image' => $imageFile])
        );

        $response->assertRedirect(route('admin.fasilitas', ['edit' => 'AUD-TEST-01']));

        $facility = Facility::where('code', 'AUD-TEST-01')->firstOrFail();
        $this->assertCount(1, $facility->images);

        $image = $facility->images->first();
        $this->assertTrue($image->is_primary);
        Storage::disk('public')->assertExists($image->image_path);
        $this->assertNotNull($facility->primaryImageUrl());
    }

    public function test_bau_can_create_facility_with_multiple_images_of_various_formats(): void
    {
        $jpgFile = UploadedFile::fake()->image('depan.jpg', 640, 480);
        $pngFile = UploadedFile::fake()->image('dalam.png', 640, 480);
        $webpFile = UploadedFile::fake()->image('panggung.webp', 640, 480);
        $svgFile = UploadedFile::fake()->create('denah.svg', 10, 'image/svg+xml');

        $response = $this->actingAs($this->bau)->post(
            route('admin.fasilitas.store'),
            $this->facilityPayload([
                'code' => 'AUD-MULTI-01',
                'name' => 'Auditorium Multi Gambar',
                'images' => [$jpgFile, $pngFile, $webpFile, $svgFile],
            ])
        );

        $response->assertRedirect(route('admin.fasilitas', ['edit' => 'AUD-MULTI-01']));

        $facility = Facility::where('code', 'AUD-MULTI-01')->firstOrFail();
        $this->assertCount(4, $facility->images);

        // The first image is automatically designated as primary
        $primaryImage = $facility->images()->where('is_primary', true)->first();
        $this->assertNotNull($primaryImage);
        $this->assertSame($facility->images->first()->id, $primaryImage->id);

        foreach ($facility->images as $img) {
            Storage::disk('public')->assertExists($img->image_path);
        }
    }

    public function test_facility_creation_rejects_invalid_file_types(): void
    {
        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $response = $this->actingAs($this->bau)->post(
            route('admin.fasilitas.store'),
            $this->facilityPayload(['image' => $invalidFile])
        );

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('facilities', ['code' => 'AUD-TEST-01']);
    }

    public function test_bau_can_update_facility_and_add_new_images(): void
    {
        $facility = Facility::create([
            'facility_category_id' => $this->category->id,
            'code' => 'AUD-UPD-01',
            'name' => 'Auditorium Awal',
            'description' => 'Fasilitas awal.',
            'location' => 'Gedung A',
            'capacity' => 100,
            'status' => 'available',
            'opening_time' => '08:00',
            'closing_time' => '17:00',
            'allow_external' => false,
            'requires_payment' => false,
            'rental_price' => 0,
            'buffer_minutes' => 15,
            'turnaround_minutes' => 0,
        ]);

        $newImage = UploadedFile::fake()->image('tambahan.png', 400, 300);

        $response = $this->actingAs($this->bau)->patch(
            route('admin.fasilitas.update', $facility),
            $this->facilityPayload([
                'code' => 'AUD-UPD-01',
                'name' => 'Auditorium Diperbarui',
                'images' => [$newImage],
            ])
        );

        $response->assertRedirect();
        $facility->refresh();
        $this->assertSame('Auditorium Diperbarui', $facility->name);
        $this->assertCount(1, $facility->images);
        $this->assertTrue($facility->images->first()->is_primary);
    }

    public function test_bau_can_set_an_image_as_primary(): void
    {
        $facility = Facility::create([
            'facility_category_id' => $this->category->id,
            'code' => 'AUD-PRIMARY-01',
            'name' => 'Auditorium Primary',
            'description' => 'Desc',
            'location' => 'Gedung B',
            'capacity' => 200,
            'status' => 'available',
            'opening_time' => '08:00',
            'closing_time' => '17:00',
            'allow_external' => false,
            'requires_payment' => false,
            'rental_price' => 0,
            'buffer_minutes' => 15,
            'turnaround_minutes' => 0,
        ]);

        $img1 = FacilityImage::create([
            'facility_id' => $facility->id,
            'image_path' => 'facilities/img1.jpg',
            'is_primary' => true,
        ]);

        $img2 = FacilityImage::create([
            'facility_id' => $facility->id,
            'image_path' => 'facilities/img2.jpg',
            'is_primary' => false,
        ]);

        $response = $this->actingAs($this->bau)->post(
            route('admin.fasilitas.images.primary', [$facility, $img2])
        );

        $response->assertRedirect();
        $this->assertFalse($img1->fresh()->is_primary);
        $this->assertTrue($img2->fresh()->is_primary);
    }

    public function test_bau_can_delete_image_and_automatic_primary_fallback(): void
    {
        $facility = Facility::create([
            'facility_category_id' => $this->category->id,
            'code' => 'AUD-DEL-01',
            'name' => 'Auditorium Delete Test',
            'description' => 'Desc',
            'location' => 'Gedung C',
            'capacity' => 200,
            'status' => 'available',
            'opening_time' => '08:00',
            'closing_time' => '17:00',
            'allow_external' => false,
            'requires_payment' => false,
            'rental_price' => 0,
            'buffer_minutes' => 15,
            'turnaround_minutes' => 0,
        ]);

        Storage::disk('public')->put('facilities/del1.jpg', 'fake-image-1');
        Storage::disk('public')->put('facilities/del2.jpg', 'fake-image-2');

        $img1 = FacilityImage::create([
            'facility_id' => $facility->id,
            'image_path' => 'facilities/del1.jpg',
            'is_primary' => true,
        ]);

        $img2 = FacilityImage::create([
            'facility_id' => $facility->id,
            'image_path' => 'facilities/del2.jpg',
            'is_primary' => false,
        ]);

        $response = $this->actingAs($this->bau)->delete(
            route('admin.fasilitas.images.destroy', [$facility, $img1])
        );

        $response->assertRedirect();
        $this->assertDatabaseMissing('facility_images', ['id' => $img1->id]);
        Storage::disk('public')->assertMissing('facilities/del1.jpg');

        // Image 2 should have been promoted to primary automatically
        $this->assertTrue($img2->fresh()->is_primary);
    }

    public function test_facility_images_are_displayed_in_public_and_student_views(): void
    {
        $facility = Facility::create([
            'facility_category_id' => $this->category->id,
            'code' => 'AUD-VIEW-01',
            'name' => 'Auditorium Tampil',
            'description' => 'Auditorium untuk dipamerkan.',
            'location' => 'Gedung D Lt. 1',
            'capacity' => 300,
            'status' => 'available',
            'opening_time' => '08:00',
            'closing_time' => '20:00',
            'allow_external' => true,
            'requires_payment' => false,
            'rental_price' => 0,
            'buffer_minutes' => 15,
            'turnaround_minutes' => 0,
        ]);

        $imagePath = 'facilities/auditorium-view.jpg';
        Storage::disk('public')->put($imagePath, 'image-content');

        FacilityImage::create([
            'facility_id' => $facility->id,
            'image_path' => $imagePath,
            'is_primary' => true,
        ]);

        // Public index / catalog
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($facility->name)
            ->assertSee($imagePath);

        // Public detail
        $this->get(route('fasilitas.show', ['facility' => $facility->code]))
            ->assertOk()
            ->assertSee($facility->name)
            ->assertSee($imagePath);

        // Student facility detail
        $this->actingAs($this->student)
            ->get(route('fasilitas.show', ['facility' => $facility->code]))
            ->assertOk()
            ->assertSee($facility->name)
            ->assertSee($imagePath);

        // Student dashboard shortcuts
        $this->actingAs($this->student)
            ->get(route('mahasiswa.dashboard'))
            ->assertOk()
            ->assertSee($facility->name)
            ->assertSee($imagePath);
    }

    public function test_storage_fallback_route_serves_image_correctly(): void
    {
        $testContent = 'mock-binary-image-data';
        Storage::disk('public')->put('facilities/sample.png', $testContent);

        $response = $this->get('/storage/facilities/sample.png');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertSame($testContent, $response->streamedContent());

        // Missing file returns 404
        $this->get('/storage/facilities/nonexistent.jpg')
            ->assertNotFound();
    }
}
