<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use RefreshDatabase;

    // Tambahkan method setUp ini untuk membuat role secara otomatis sebelum test berjalan
    protected function setUp(): void
    {
        parent::setUp();

        // Buat role Spatie yang dibutuhkan oleh test
        app(\Spatie\Permission\Contracts\Role::class)->findOrCreate('advisor', 'web');
        app(\Spatie\Permission\Contracts\Role::class)->findOrCreate('bau', 'web');
        app(\Spatie\Permission\Contracts\Role::class)->findOrCreate('leadership', 'web');
    }
    
    /**
     * @return array{dosenPembina: \App\Models\User, approvalId: string}
     */
    private function createDummyData($roleName = 'advisor', $status = 'pending')
    {
        // 1. Buat User Dosen Pembina
        $dosenPembina = User::factory()->create();
        $dosenPembina->assignRole('advisor');

        // 2. Insert Kategori & Fasilitas
        $catId = (string) Str::uuid();
        DB::table('facility_categories')->insert(['id' => $catId, 'name' => 'Cat-Test']);

        $facId = (string) Str::uuid();
        DB::table('facilities')->insert([
            'id' => $facId, 
            'facility_category_id' => $catId, 
            'code' => 'FAC-' . strtoupper(Str::random(5)), 
            'name' => 'Fac-Test',
            'capacity' => 10, 
            'rental_price' => 0
        ]);

        // 3. Insert Organisasi
        $orgId = (string) Str::uuid();
        DB::table('organizations')->insert([
            'id' => $orgId, 
            'name' => 'Org-Test', 
            'advisor_user_id' => $dosenPembina->id
        ]);

        // 4. Insert Booking (Menambahkan 'start_at' dan 'end_at' sesuai constraint database)
        $bookingId = (string) Str::uuid();
        DB::table('bookings')->insert([
            'id' => $bookingId, 
            'user_id' => $dosenPembina->id, 
            'facility_id' => $facId,
            'organization_id' => $orgId, 
            'booking_code' => 'BK-TEST', 
            'status' => 'pending',
            'applicant_type' => 'organization',
            'event_name' => 'Seminar Test',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHours(2)
        ]);

        // 5. Insert Approval Tahap
        $approvalId = (string) Str::uuid();
        DB::table('booking_approvals')->insert([
            'id' => $approvalId, 
            'booking_id' => $bookingId, 
            'role_name' => $roleName,
            'step_name' => 'Tahap 1', 
            'step_order' => 1, 
            'status' => $status
        ]);

        return [
            'dosenPembina' => $dosenPembina,
            'approvalId' => $approvalId
        ];
    }

    public function test_dosen_hanya_dapat_memproses_organisasi_binaannya()
    {
        $data = $this->createDummyData('advisor', 'pending');
        
        $dosenLain = User::factory()->create();
        $dosenLain->assignRole('advisor');

        // Ambil ke variabel lokal biar linter nggak protes
        $approvalId = $data['approvalId'];
        $dosenPembina = $data['dosenPembina'];

        // Dosen lain mencoba memproses (Harus gagal / 403)
        /** @var \App\Models\User $dosenLain */
        $this->actingAs($dosenLain)->postJson('/approvals/' . $approvalId . '/process', [
            'status' => 'approved'
        ])->assertStatus(403);

        // Dosen pembina asli memproses (Harus berhasil / 200)
        $this->actingAs($dosenPembina)->postJson('/approvals/' . $approvalId . '/process', [
            'status' => 'approved'
        ])->assertStatus(200);
    }

    public function test_keputusan_ganda_ditolak_dan_harus_tahap_aktif()
    {
        $bau = User::factory()->create();
        $bau->assignRole('bau');

        $data = $this->createDummyData('bau', 'approved'); 
        $approvalId = $data['approvalId']; // Ambil ke variabel lokal

        // Harus gagal karena tahap sudah diproses sebelumnya
        /** @var \App\Models\User $bau */
        $this->actingAs($bau)->postJson('/approvals/' . $approvalId . '/process', [
            'status' => 'approved'
        ])->assertStatus(403)
        ->assertJsonFragment(['message' => 'Tahap ini sudah diproses atau tidak aktif.']);
    }

    public function test_revisi_atau_tolak_wajib_menyertakan_catatan()
    {
        $bau = User::factory()->create();
        $bau->assignRole('bau');

        $data = $this->createDummyData('bau', 'pending');

        // Mencoba menolak tanpa catatan (Harus gagal validasi 422)
        /** @var \App\Models\User $bau */
        $this->actingAs($bau)->postJson("/approvals/{$data['approvalId']}/process", [
            'status' => 'rejected',
            'notes' => '' 
        ])->assertStatus(422)
          ->assertJsonValidationErrors(['notes']);
    }
}