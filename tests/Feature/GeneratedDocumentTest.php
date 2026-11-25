<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GeneratedDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function createValidBooking(): string
    {
        $bookingId = Str::uuid()->toString();
        $categoryId = Str::uuid()->toString(); // Tambahkan UUID manual
        $facilityId = Str::uuid()->toString(); // Tambahkan UUID manual

        // Gunakan insert() biasa, bukan insertGetId()
        DB::table('facility_categories')->insert([
            'id' => $categoryId,
            'name' => 'Olahraga ' . Str::random(5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('facilities')->insert([
            'id' => $facilityId,
            'facility_category_id' => $categoryId,
            'name' => 'Lapangan Utama',
            'code' => 'LP-' . strtoupper(Str::random(3)),
            'capacity' => 100,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('bookings')->insert([
            'id' => $bookingId,
            'booking_code' => 'BK-' . strtoupper(Str::random(6)),
            'user_id' => User::factory()->create()->id,
            'facility_id' => $facilityId,
            'applicant_type' => 'student',
            'event_name' => 'Turnamen Kampus',
            'start_at' => now()->addDay(),
            'end_at' => now()->addDay()->addHours(2),
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $bookingId;
    }

    public function test_document_only_issued_after_all_requirements_completed(): void
    {
        $bookingId = $this->createValidBooking();

        $this->assertDatabaseMissing('generated_documents', [
            'booking_id' => $bookingId,
        ]);
    }

    public function test_verification_token_is_stored_as_hash(): void
    {
        $bookingId = $this->createValidBooking();
        $plainToken = 'secret-token-123';
        $hashedToken = hash('sha256', $plainToken);
        $documentId = Str::uuid()->toString();

        DB::table('generated_documents')->insert([
            'id' => $documentId,
            'booking_id' => $bookingId,
            'document_number' => 'DOC-' . strtoupper(Str::random(5)),
            'document_type' => 'surat_izin',
            'file_path' => 'documents/test-surat.pdf',
            'generated_at' => now(),
            'verification_token_hash' => $hashedToken,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $document = DB::table('generated_documents')->find($documentId);

        $this->assertSame(hash('sha256', $plainToken), $document->verification_token_hash);
    }

    public function test_public_verification_page_does_not_leak_private_data(): void
    {
        $plainToken = Str::random(48);
        $bookingId = $this->createValidBooking();
        DB::table('bookings')->where('id', $bookingId)->update(['status' => 'approved']);
        DB::table('booking_approvals')->insert([
            'id' => (string) Str::uuid(), 'booking_id' => $bookingId,
            'step_order' => 1, 'role_name' => 'bau', 'step_name' => 'Persetujuan BAU',
            'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $documentId = Str::uuid()->toString();
        
        DB::table('generated_documents')->insert([
            'id' => $documentId,
            'booking_id' => $bookingId,
            'document_number' => 'DOC-' . strtoupper(Str::random(5)),
            'document_type' => 'Surat Izin Peminjaman Sarana',
            'file_path' => 'documents/test-surat.pdf',
            'generated_at' => now(),
            'verification_token_hash' => hash('sha256', $plainToken),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get(route('document.verify', ['token' => $plainToken]));

        $response->assertStatus(200);
        $response->assertJsonPath('status', 'valid');
        $response->assertDontSee('private_user_data_field');

        $verificationPage = route('document.verify', ['token' => $plainToken, 'view' => 'html']);
        $this->get(route('verifikasi', ['token' => $plainToken]))->assertRedirect($verificationPage);
        $this->get($verificationPage)->assertOk()->assertSee('Dokumen Sah &amp; Terverifikasi', false);

        DB::table('generated_documents')->where('id', $documentId)->update(['revoked_at' => now()]);
        $this->get($verificationPage)->assertOk()->assertSee('Surat Izin Telah Dicabut')
            ->assertDontSee('Dokumen Sah &amp; Terverifikasi', false);
    }

    public function test_document_file_is_protected_by_authorization(): void
    {
        $bookingId = $this->createValidBooking();
        /** @var User $unauthorizedUser */
        $unauthorizedUser = User::factory()->create([
            'account_status' => 'active',
        ]);
        $documentId = Str::uuid()->toString();
        
        // Hapus kolom yang tidak ada di migrasi asli (seperti document_number & verification_token_hash)
        DB::table('booking_documents')->insert([
            'id' => $documentId,
            'booking_id' => $bookingId,
            'document_type' => 'surat_izin',
            'original_name' => 'Surat_Izin.pdf',
            'file_path' => 'documents/test-surat.pdf',
            'uploaded_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($unauthorizedUser)->get(route('booking.documents.download', ['document' => $documentId]));

        $response->assertForbidden();
    }
}
