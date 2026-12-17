<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingDocument;
use App\Models\BookingSession;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\BookingDocumentService;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\OrganizationApprovalService;
use App\Services\Booking\PermitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('internal')]
class Phase5DocumentGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;
    private User $admin;
    private User $student;
    private Organization $organization;
    private Facility $facility;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'advisor', 'leadership', 'bau', 'external'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        Notification::fake();
        Storage::fake('local');

        $this->admin = $this->createUser('bau');
        $this->student = $this->createUser('student');
        $this->organization = Organization::create([
            'name' => 'UKM Robotika Polinema',
            'is_active' => true,
        ]);
        OrganizationMember::create([
            'organization_id' => $this->organization->id,
            'user_id' => $this->student->id,
            'position' => 'Anggota Inti',
            'is_active' => true,
        ]);

        $category = FacilityCategory::create(['name' => 'Laboratorium & Ruang']);
        $this->facility = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'LAB-ROBOTIK',
            'name' => 'Laboratorium Robotika & Otomasi',
            'capacity' => 40,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => false,
            'requires_payment' => false,
            'maintenance_duration_minutes' => 30,
        ]);
    }

    private function createUser(string $role): User
    {
        $this->sequence++;
        $user = User::create([
            'name' => 'Pengguna Uji '.$this->sequence,
            'login_id' => 'P5-USR-'.$this->sequence,
            'password' => 'test-password',
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);
        return $user;
    }

    public function test_organization_booking_automatically_generates_permohonan_and_pernyataan(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261116-P5ORG1',
            'user_id' => $this->student->id,
            'organization_id' => $this->organization->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Workshop Robotika Nasional',
            'purpose' => 'Pelatihan mikrokontroler dan robotika mahasiswa baru.',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addHours(4),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'participant_count' => 35,
            'organization_snapshot' => [
                'committee_role' => 'Ketua Pelaksana',
            ],
        ]);

        BookingSession::create([
            'booking_id' => $booking->id,
            'session_number' => 1,
            'start_at' => $booking->start_at,
            'end_at' => $booking->end_at,
            'status' => 'active',
        ]);

        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $this->student);
        $docs = app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking, $this->student);

        $this->assertCount(2, $docs);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'surat_permohonan',
            'original_name' => 'Surat-Permohonan-BK-20261116-P5ORG1-v1.pdf',
        ]);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'surat_pernyataan',
            'original_name' => 'Surat-Pernyataan-BK-20261116-P5ORG1-v1.pdf',
        ]);

        // Verifikasi file PDF benar tersimpan di storage privat
        $permDoc = BookingDocument::where('booking_id', $booking->id)->where('document_type', 'surat_permohonan')->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($permDoc->file_path));
        $content = Storage::disk('local')->get($permDoc->file_path);
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('SURAT PERMOHONAN PEMINJAMAN FASILITAS', $content);
        $this->assertStringContainsString('UKM Robotika Polinema', $content);
        $this->assertStringContainsString('Wakil Direktur II Politeknik Negeri Malang', $content);
        $this->assertSame('Wakil Direktur II Politeknik Negeri Malang',
            $booking->fresh()->organization_snapshot['document_policy']['organization_application_recipient']);
    }

    public function test_multi_session_booking_automatically_generates_schedule_attachment(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261116-P5MULTI',
            'user_id' => $this->student->id,
            'organization_id' => $this->organization->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Bootcamp Robotika Terpadu',
            'purpose' => 'Pelatihan berseri selama tiga pertemuan.',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addDays(2)->addHours(4),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'participant_count' => 30,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            BookingSession::create([
                'booking_id' => $booking->id,
                'session_number' => $i,
                'start_at' => now()->addWeeks(2)->addDays($i - 1)->setTime(9, 0),
                'end_at' => now()->addWeeks(2)->addDays($i - 1)->setTime(13, 0),
                'status' => 'active',
            ]);
        }

        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $this->student);
        $docs = app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking, $this->student);

        // Harus menghasilkan 3 dokumen: permohonan, pernyataan, dan lampiran jadwal
        $this->assertCount(3, $docs);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $booking->id,
            'document_type' => 'lampiran_jadwal',
            'original_name' => 'Lampiran-Jadwal-BK-20261116-P5MULTI-v1.pdf',
        ]);

        $schedDoc = BookingDocument::where('booking_id', $booking->id)->where('document_type', 'lampiran_jadwal')->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($schedDoc->file_path));
        $content = Storage::disk('local')->get($schedDoc->file_path);
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('LAMPIRAN RINCIAN JADWAL', $content);
    }

    public function test_surat_permohonan_updates_reflecting_approval_decisions(): void
    {
        $chair = $this->createUser('student');
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $chair->id,
            'position' => 'ketua', 'is_active' => true]);
        OrganizationPosition::create([
            'user_id' => $chair->id,
            'organization_id' => $this->organization->id,
            'position' => 'chair',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addMonth(),
            'recorded_by' => $this->admin->id,
        ]);

        $booking = Booking::create([
            'booking_code' => 'BK-20261116-P5APPR',
            'user_id' => $this->student->id,
            'organization_id' => $this->organization->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Seminar Robotika',
            'purpose' => 'Seminar mahasiswa',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addHours(3),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'participant_count' => 50,
            'organization_snapshot' => ['applicant_chair_at_submission' => false,
                'applicant_bem_president_at_submission' => false],
        ]);

        BookingSession::create([
            'booking_id' => $booking->id,
            'session_number' => 1,
            'start_at' => $booking->start_at,
            'end_at' => $booking->end_at,
            'status' => 'active',
        ]);

        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $this->student);
        app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking, $this->student);

        // Sebelum keputusan: Ketua Umum berstatus MENUNGGU PERSETUJUAN
        app(BookingDocumentService::class)->assertVersionContentUnchanged($booking->fresh());
        $doc = BookingDocument::where('booking_id', $booking->id)->where('document_type', 'surat_permohonan')->firstOrFail();
        $initialContent = Storage::disk('local')->get($doc->file_path);
        $this->assertStringContainsString('MENUNGGU PERSETUJUAN', $initialContent);

        // Ketua Umum menyetujui
        $firstApproval = $booking->approvals()->where('role_name', OrganizationApprovalService::CHAIR)->firstOrFail();
        $booking->update(['event_name' => 'Perubahan tanpa revisi']);
        $this->actingAs($chair)->postJson(route('approval.process', $firstApproval), ['status' => 'approved'])
            ->assertStatus(409);
        $booking->update(['event_name' => 'Seminar Robotika']);
        app(OrganizationApprovalService::class)->process($firstApproval, $chair, 'approved', 'Disetujui Ketua');

        // Keputusan menghasilkan snapshot baru; PDF yang ditinjau semula tetap utuh.
        $this->assertSame($initialContent, Storage::disk('local')->get($doc->file_path));
        $decisionDoc = BookingDocument::where('booking_id', $booking->id)
            ->where('original_name', 'Surat-Permohonan-BK-20261116-P5APPR-v1-t1.pdf')->firstOrFail();
        $updatedContent = Storage::disk('local')->get($decisionDoc->file_path);
        $this->assertStringContainsString('DISETUJUI DIGITAL', $updatedContent);
        $this->assertStringContainsString($chair->name, $updatedContent);
    }

    public function test_revision_creates_new_version_documents_and_preserves_old_version(): void
    {
        $chair = $this->createUser('student');
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $chair->id,
            'position' => 'ketua', 'is_active' => true]);
        OrganizationPosition::create([
            'user_id' => $chair->id,
            'organization_id' => $this->organization->id,
            'position' => 'chair',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addMonth(),
            'recorded_by' => $this->admin->id,
        ]);
        OrganizationMandate::create([
            'organization_id' => $this->organization->id,
            'recipient_id' => $this->student->id,
            'kind' => 'period',
            'status' => 'verified',
            'starts_on' => now()->subDay(),
            'ends_on' => now()->addMonth(),
            'verified_by' => $this->admin->id,
            'verified_at' => now(),
        ]);

        $booking = Booking::create([
            'booking_code' => 'BK-20261116-P5REV',
            'user_id' => $this->student->id,
            'organization_id' => $this->organization->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Seminar Robotika Awal',
            'purpose' => 'Seminar pendahuluan',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addHours(3),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'participant_count' => 40,
            'organization_snapshot' => ['applicant_chair_at_submission' => false,
                'applicant_bem_president_at_submission' => false],
        ]);

        BookingSession::create([
            'booking_id' => $booking->id,
            'session_number' => 1,
            'start_at' => $booking->start_at,
            'end_at' => $booking->end_at,
            'status' => 'active',
        ]);

        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $this->student);
        app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking, $this->student);

        // Minta revisi oleh Ketua
        $firstApproval = $booking->approvals()->where('role_name', OrganizationApprovalService::CHAIR)->firstOrFail();
        app(OrganizationApprovalService::class)->process($firstApproval, $chair, 'revision', 'Harap perbarui judul');

        // Mahasiswa kirim revisi (versi naik ke 2)
        app(OrganizationApprovalService::class)->restartAfterRevision($booking, $this->student, [
            'event_name' => 'Seminar Robotika Revisi Versi 2',
            'purpose' => 'Seminar pendahuluan yang telah disesuaikan',
            'event_description' => 'Uraian tambahan',
        ]);

        $this->assertSame(2, $booking->fresh()->document_version);

        // File versi 1 dan file versi 2 keduanya harus ada di database dan storage
        $v1Doc = BookingDocument::where('booking_id', $booking->id)->where('original_name', 'Surat-Permohonan-BK-20261116-P5REV-v1.pdf')->first();
        $v2Doc = BookingDocument::where('booking_id', $booking->id)->where('original_name', 'Surat-Permohonan-BK-20261116-P5REV-v2.pdf')->first();

        $this->assertNotNull($v1Doc);
        $this->assertNotNull($v2Doc);
        $this->assertTrue(Storage::disk('local')->exists($v1Doc->file_path));
        $this->assertTrue(Storage::disk('local')->exists($v2Doc->file_path));

        $v2Content = Storage::disk('local')->get($v2Doc->file_path);
        $this->assertStringContainsString('Seminar Robotika Revisi Versi 2', $v2Content);
        $this->assertStringContainsString('Versi 2', $v2Content);
    }

    public function test_document_download_and_inline_preview_authorization(): void
    {
        $booking = Booking::create([
            'booking_code' => 'BK-20261116-P5AUTH',
            'user_id' => $this->student->id,
            'organization_id' => $this->organization->id,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Uji Otorisasi Berkas',
            'purpose' => 'Uji coba proteksi berkas',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addHours(2),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'participant_count' => 20,
        ]);

        BookingSession::create([
            'booking_id' => $booking->id,
            'session_number' => 1,
            'start_at' => $booking->start_at,
            'end_at' => $booking->end_at,
            'status' => 'active',
        ]);

        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $this->student);
        app(BookingDocumentService::class)->syncStudentApplicationDocuments($booking, $this->student);

        $doc = BookingDocument::where('booking_id', $booking->id)->where('document_type', 'surat_permohonan')->firstOrFail();

        // 1. Pemilik (mahasiswa pengaju) dapat mengunduh
        $this->actingAs($this->student)->get(route('booking.documents.download', $doc))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename='.$doc->original_name);

        // 2. Pemilik dapat membuka inline preview dengan ?preview=1
        $this->actingAs($this->student)->get(route('booking.documents.download', ['document' => $doc, 'preview' => 1]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename="'.$doc->original_name.'"');

        // 3. Pengguna lain yang tidak berhak ditolak 403 Forbidden
        $otherStudent = $this->createUser('student');
        $this->actingAs($otherStudent)->get(route('booking.documents.download', $doc))
            ->assertForbidden();

        // 4. Admin BAU dapat mengunduh
        $this->actingAs($this->admin)->get(route('booking.documents.download', $doc))
            ->assertOk();
    }

    public function test_personal_student_booking_generates_automated_documents(): void
    {
        $personalBooking = Booking::create([
            'booking_code' => 'BK-20261116-P5PERS',
            'user_id' => $this->student->id,
            'organization_id' => null,
            'facility_id' => $this->facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Kegiatan Belajar Kelompok',
            'purpose' => 'Diskusi persiapan skripsi mahasiswa tingkat akhir.',
            'start_at' => now()->addWeeks(1),
            'end_at' => now()->addWeeks(1)->addHours(2),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'participant_count' => 10,
        ]);

        BookingSession::create([
            'booking_id' => $personalBooking->id,
            'session_number' => 1,
            'start_at' => $personalBooking->start_at,
            'end_at' => $personalBooking->end_at,
            'status' => 'active',
        ]);

        app(BookingWorkflowService::class)->initializeBookingWorkflow($personalBooking, $this->student);

        // Dokumen permohonan dan pernyataan otomatis terbuat
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $personalBooking->id,
            'document_type' => 'surat_permohonan',
        ]);
        $this->assertDatabaseHas('booking_documents', [
            'booking_id' => $personalBooking->id,
            'document_type' => 'surat_pernyataan',
        ]);
    }
}
