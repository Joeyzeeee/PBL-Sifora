<?php

namespace Tests\Feature;

use App\Models\BookingApproval;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Notifications\ApprovalActionRequired;
use App\Services\Booking\ApprovalNotificationService;
use App\Services\Booking\PermitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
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
    private function createDummyData($roleName = 'advisor', $status = 'pending', $applicantType = 'organization')
    {
        // 1. Buat User Dosen Pembina
        $dosenPembina = User::factory()->create(['account_status' => 'active']);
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
            'rental_price' => 0,
            'maintenance_duration_minutes' => 60,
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
            'status' => 'submitted',
            'applicant_type' => $applicantType,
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
            'status' => $status,
            'assigned_at' => $status === 'pending' ? now() : null,
        ]);

        return [
            'dosenPembina' => $dosenPembina,
            'approvalId' => $approvalId
        ];
    }

    public function test_dosen_hanya_dapat_memproses_organisasi_binaannya()
    {
        $data = $this->createDummyData('advisor', 'pending');
        
        $dosenLain = User::factory()->create(['account_status' => 'active']);
        $dosenLain->assignRole('advisor');

        // Ambil ke variabel lokal biar linter nggak protes
        $approvalId = $data['approvalId'];
        $dosenPembina = $data['dosenPembina'];

        // Baris organisasi lama tidak dapat diproses, termasuk oleh pembina terkait.
        /** @var \App\Models\User $dosenLain */
        $this->actingAs($dosenLain)->postJson('/approvals/' . $approvalId . '/process', [
            'status' => 'approved'
        ])->assertStatus(409);

        // Tidak ada persetujuan otomatis atau kelanjutan dari workflow lama.
        $this->actingAs($dosenPembina)->postJson('/approvals/' . $approvalId . '/process', [
            'status' => 'approved'
        ])->assertStatus(409);
    }

    public function test_keputusan_ganda_ditolak_dan_harus_tahap_aktif()
    {
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');

        $data = $this->createDummyData('bau', 'approved', 'student');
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
        $bau = User::factory()->create(['account_status' => 'active']);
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

    public function test_only_active_stage_moves_to_the_next_reviewer(): void
    {
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        OrganizationPosition::create([
            'user_id' => $leader->id, 'position' => 'wadir_ii',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addYear(),
            'recorded_by' => $bau->id,
        ]);
        $data = $this->createDummyData('bau', 'pending', 'student');
        $bookingId = DB::table('booking_approvals')->where('id', $data['approvalId'])->value('booking_id');
        $nextId = (string) Str::uuid();
        DB::table('bookings')->where('id', $bookingId)->update(['price_amount' => 100000]);

        DB::table('booking_approvals')->insert([
            'id' => $nextId,
            'booking_id' => $bookingId,
            'role_name' => 'leadership',
            'step_name' => 'Persetujuan Wadir',
            'step_order' => 2,
            'deadline_hours' => 72,
            'status' => 'waiting',
        ]);

        $this->actingAs($leader)->postJson("/approvals/{$nextId}/process", ['status' => 'approved'])->assertForbidden();

        $this->actingAs($bau)->postJson("/approvals/{$data['approvalId']}/process", [
            'status' => 'approved', 'notes' => 'Berkas lengkap.',
        ])->assertOk();

        $this->assertDatabaseHas('booking_approvals', [
            'id' => $data['approvalId'], 'status' => 'approved', 'note' => 'Berkas lengkap.', 'approver_id' => $bau->id,
        ]);
        $this->assertDatabaseHas('booking_approvals', ['id' => $nextId, 'status' => 'pending']);
        $this->assertDatabaseHas('bookings', ['id' => $bookingId, 'status' => 'under_review']);

        $this->actingAs($leader)->postJson("/approvals/{$nextId}/process", ['status' => 'approved'])->assertOk();
        $this->assertDatabaseHas('bookings', ['id' => $bookingId, 'status' => 'approved', 'price_amount' => 0]);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_email_goes_only_to_the_active_reviewer_role(): void
    {
        Notification::fake();
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::factory()->create(['account_status' => 'active']);
        $leader->assignRole('leadership');
        $data = $this->createDummyData('bau', 'pending', 'external');
        $approval = BookingApproval::findOrFail($data['approvalId']);

        app(ApprovalNotificationService::class)->notifyActive($approval->id);
        Notification::assertSentTo($bau, ApprovalActionRequired::class);
        Notification::assertNotSentTo($leader, ApprovalActionRequired::class);

        $approval->update(['status' => 'waiting', 'assigned_at' => null]);
        app(ApprovalNotificationService::class)->notifyActive($approval->id);
        Notification::assertCount(1);
    }

    public function test_advisor_email_is_scoped_to_the_partner_advisor(): void
    {
        Notification::fake();
        $data = $this->createDummyData('advisor', 'pending', 'external');
        $advisor = $data['dosenPembina'];
        $advisor->update(['account_status' => 'active']);
        $other = User::factory()->create(['account_status' => 'active']);
        $other->assignRole('advisor');

        app(ApprovalNotificationService::class)->notifyActive($data['approvalId']);

        Notification::assertSentTo($advisor, ApprovalActionRequired::class);
        Notification::assertNotSentTo($other, ApprovalActionRequired::class);
    }

    public function test_wadir_email_reaches_all_active_leadership_accounts(): void
    {
        Notification::fake();
        $first = User::factory()->create(['account_status' => 'active']);
        $second = User::factory()->create(['account_status' => 'active']);
        $inactive = User::factory()->create(['account_status' => 'blocked']);
        foreach ([$first, $second, $inactive] as $user) {
            $user->assignRole('leadership');
        }
        $data = $this->createDummyData('leadership', 'pending', 'external');

        app(ApprovalNotificationService::class)->notifyActive($data['approvalId']);

        Notification::assertSentTo($first, ApprovalActionRequired::class);
        Notification::assertSentTo($second, ApprovalActionRequired::class);
        Notification::assertNotSentTo($inactive, ApprovalActionRequired::class);
        Notification::assertCount(2);
    }

    public function test_cancelled_booking_cannot_be_approved(): void
    {
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $data = $this->createDummyData('bau', 'pending', 'student');
        $bookingId = DB::table('booking_approvals')->where('id', $data['approvalId'])->value('booking_id');
        DB::table('bookings')->where('id', $bookingId)->update(['status' => 'cancelled']);

        $this->actingAs($bau)->postJson("/approvals/{$data['approvalId']}/process", ['status' => 'approved'])
            ->assertForbidden();
    }

    public function test_permit_is_generated_once_after_final_approval_and_can_be_downloaded(): void
    {
        Storage::fake('local');
        $data = $this->createDummyData('bau', 'pending', 'student');
        $bau = User::factory()->create(['account_status' => 'active']);
        $bau->assignRole('bau');
        $bookingId = DB::table('booking_approvals')->where('id', $data['approvalId'])->value('booking_id');
        $booking = \App\Models\Booking::findOrFail($bookingId);
        $this->assertNull(app(PermitService::class)->issueIfReady($booking));

        DB::table('booking_approvals')->where('id', $data['approvalId'])->update([
            'status' => 'approved', 'approver_id' => $bau->id,
        ]);
        $booking->update(['status' => 'approved']);
        $issued = app(PermitService::class)->issueIfReady($booking);

        $this->assertNotNull($issued);
        $this->assertSame($issued->id, app(PermitService::class)->issueIfReady($booking)->id);
        $this->assertDatabaseCount('generated_documents', 1);
        $document = \App\Models\BookingDocument::where('booking_id', $bookingId)
            ->where('document_type', 'surat_izin')->firstOrFail();
        Storage::disk('local')->assertExists($document->file_path);
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('local')->get($document->file_path));
        $this->actingAs($bau)->get(route('booking.documents.download', $document))->assertOk();
    }

    public function test_legacy_organization_cannot_issue_permit_without_canonical_approvals(): void
    {
        Storage::fake('local');
        $data = $this->createDummyData('advisor');
        $bookingId = DB::table('booking_approvals')->where('id', $data['approvalId'])->value('booking_id');
        DB::table('booking_approvals')->where('id', $data['approvalId'])->update(['status' => 'approved']);
        $booking = \App\Models\Booking::findOrFail($bookingId);
        $booking->update(['status' => 'approved', 'price_amount' => 100000]);

        $this->assertNull(app(PermitService::class)->issueIfReady($booking));
        $this->assertDatabaseCount('generated_documents', 0);
    }
}
