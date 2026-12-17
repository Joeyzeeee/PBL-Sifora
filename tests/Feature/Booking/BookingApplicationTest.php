<?php

namespace Tests\Feature\Booking;

use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingDocument;
use App\Models\BookingStatusHistory;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FacilityBlock;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Services\Booking\BookingDocumentService;
use App\Services\Booking\BookingValidationService;
use App\Services\Booking\BookingWorkflowService;
use App\Support\FacilityAvailability;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use App\Livewire\Bookings\BookingCreate;
use App\Livewire\Bookings\BookingTracker;

class BookingApplicationTest extends BookingTestCase
{
    protected Facility $auditorium;
    protected Facility $internalOnlyLab;
    protected User $studentLeader;
    protected User $studentRegular;
    protected User $externalUser;
    protected Organization $hmti;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat Fasilitas Uji
        $categoryId = FacilityCategory::firstOrCreate(['name' => 'Kategori Uji Peminjaman'])->id;
        $this->auditorium = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $categoryId,
            'code' => 'AUD-01',
            'name' => 'Auditorium Polinema',
            'capacity' => 500,
            'rental_price' => 2000000,
            'allow_external' => true,
            'requires_payment' => true,
            'status' => 'available',
            'opening_time' => '07:00:00',
            'closing_time' => '22:00:00',
        ]);

        $this->internalOnlyLab = Facility::create([
            'id' => (string) Str::uuid(),
            'facility_category_id' => $categoryId,
            'code' => 'LAB-IT-01',
            'name' => 'Laboratorium Komputasi Awan',
            'capacity' => 40,
            'rental_price' => 0,
            'allow_external' => false,
            'requires_payment' => false,
            'status' => 'available',
            'opening_time' => '08:00:00',
            'closing_time' => '17:00:00',
        ]);

        // Buat Akun Pengguna Uji
        $this->studentLeader = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Adit Ketua HMTI',
            'login_id' => '2341720010',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $this->studentLeader->assignRole('student');

        $this->studentRegular = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Rian Anggota Biasa',
            'login_id' => '2341720020',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $this->studentRegular->assignRole('student');

        $this->externalUser = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'PT Mitra Solusi',
            'email' => 'contact@mitrasolusi.id',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $this->externalUser->assignRole('external');

        // Buat Organisasi Uji (HMTI)
        $this->hmti = Organization::create([
            'id' => (string) Str::uuid(),
            'name' => 'Himpunan Mahasiswa Teknologi Informasi',
            'abbreviation' => 'HMTI',
            'type' => 'student_organization',
            'is_active' => true,
        ]);

        // Tetapkan Keanggotaan: Adit sebagai Ketua, Rian sebagai Anggota
        OrganizationMember::create([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->hmti->id,
            'user_id' => $this->studentLeader->id,
            'position' => 'Ketua',
            'is_active' => true,
        ]);

        OrganizationMember::create([
            'id' => (string) Str::uuid(),
            'organization_id' => $this->hmti->id,
            'user_id' => $this->studentRegular->id,
            'position' => 'Anggota Divisi Humas',
            'is_active' => true,
        ]);
    }

    /**
     * 1. Mahasiswa dapat membuat booking untuk dirinya sendiri.
     */
    public function test_student_can_create_personal_booking(): void
    {
        $this->actingAs($this->studentLeader);
        $this->internalOnlyLab->update(['requires_payment' => true, 'rental_price' => 1000000]);

        $date = Carbon::tomorrow()->format('Y-m-d');

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->internalOnlyLab->id)
            ->set('applicant_type', 'student')
            ->set('event_name', 'Bimbingan Tugas Akhir Kelompok 5')
            ->set('purpose', 'Sesi presentasi prototype aplikasi sarana kampus')
            ->set('booking_date', $date)
            ->set('start_time', '09:00')
            ->set('end_time', '11:00')
            ->set('participant_count', 15)
            ->set('activity_context', 'academic')
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('peminjaman.track'));

        $this->assertDatabaseHas('bookings', [
            'user_id' => $this->studentLeader->id,
            'facility_id' => $this->internalOnlyLab->id,
            'applicant_type' => 'student',
            'organization_id' => null,
            'status' => 'submitted',
            'price_amount' => 0,
        ]);
    }

    /**
     * 2. Form lama tidak boleh melewati verifikasi mandat organisasi.
     */
    public function test_student_with_leadership_position_can_apply_for_organization(): void
    {
        $this->actingAs($this->studentLeader);

        $date = Carbon::tomorrow()->format('Y-m-d');

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('applicant_type', 'organization')
            ->set('organization_id', $this->hmti->id)
            ->set('event_name', 'Seminar Nasional Teknologi 2026')
            ->set('purpose', 'Peningkatan literasi cloud computing')
            ->set('booking_date', $date)
            ->set('start_time', '08:00')
            ->set('end_time', '16:00')
            ->set('participant_count', 300)
            ->set('activity_context', 'organization')
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['organization_id']);

        $this->assertDatabaseCount('bookings', 0);

        Livewire::test(BookingCreate::class)
            ->set('applicant_type', 'external')
            ->call('submit')
            ->assertHasErrors(['applicant_type']);
        $this->assertDatabaseCount('bookings', 0);
    }

    /**
     * 3. Anggota tanpa hak jabatan ketua/PJ tidak dapat mewakili organisasi.
     */
    public function test_member_without_leadership_position_cannot_apply_for_organization(): void
    {
        $this->actingAs($this->studentRegular);

        $date = Carbon::tomorrow()->format('Y-m-d');

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('applicant_type', 'organization')
            ->set('organization_id', $this->hmti->id)
            ->set('event_name', 'Malam Keakraban Tanpa Izin')
            ->set('purpose', 'Acara internal')
            ->set('booking_date', $date)
            ->set('start_time', '13:00')
            ->set('end_time', '16:00')
            ->set('participant_count', 100)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['organization_id']);

        $this->assertDatabaseMissing('bookings', [
            'user_id' => $this->studentRegular->id,
            'organization_id' => $this->hmti->id,
        ]);
    }

    /**
     * 4. Pengguna tidak dapat membuka booking milik orang atau organisasi lain.
     */
    public function test_user_cannot_view_other_users_or_organizations_booking(): void
    {
        $date = Carbon::tomorrow();

        $bookingOther = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-RAHASIA-001',
            'user_id' => $this->studentLeader->id,
            'facility_id' => $this->auditorium->id,
            'applicant_type' => 'student',
            'event_name' => 'Kegiatan Pribadi Adit',
            'start_at' => $date->copy()->setTime(9, 0),
            'end_at' => $date->copy()->setTime(12, 0),
            'status' => 'submitted',
        ]);

        // Cek via Gate Policy: studentRegular tidak boleh view bookingOther
        $this->actingAs($this->studentRegular);
        $this->assertFalse(Gate::allows('view', $bookingOther));

        // Akses via Livewire Tracker harus memblokir dan memberi pesan error
        Livewire::test(BookingTracker::class, ['kode' => 'BK-RAHASIA-001'])
            ->assertSet('selectedCode', '')
            ->assertSee('Anda tidak memiliki hak akses');
        Livewire::test(BookingTracker::class)
            ->set('selectedCode', 'BK-RAHASIA-001')
            ->assertDontSee('Kegiatan Pribadi Adit');
    }

    /**
     * 5. Pengguna eksternal hanya dapat memilih fasilitas allow_external.
     */
    public function test_external_user_can_only_choose_allow_external_facilities(): void
    {
        $this->actingAs($this->externalUser);

        $date = Carbon::tomorrow()->format('Y-m-d');

        // Mencoba memilih fasilitas internal (allow_external = false)
        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->internalOnlyLab->id)
            ->set('event_name', 'Training Korporat Vendor Luar')
            ->set('purpose', 'Pelatihan')
            ->set('booking_date', $date)
            ->set('start_time', '09:00')
            ->set('end_time', '12:00')
            ->set('participant_count', 20)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['facility_id']);

        $this->assertDatabaseMissing('bookings', [
            'user_id' => $this->externalUser->id,
            'facility_id' => $this->internalOnlyLab->id,
        ]);
    }

    public function test_external_submission_generates_application_pdf_and_starts_bau_approval(): void
    {
        Storage::fake('local');
        $this->actingAs($this->externalUser);

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->call('nextStep')->assertSet('step', 2)
            ->set('event_name', 'Seminar Mitra Eksternal')
            ->set('purpose', 'Kolaborasi pendidikan dan industri')
            ->set('booking_date', Carbon::tomorrow()->format('Y-m-d'))
            ->set('start_time', '09:00')
            ->set('end_time', '12:00')
            ->set('participant_count', 100)
            ->call('nextStep')->assertSet('step', 3)
            ->set('applicant_type', 'student') // Manipulasi Livewire harus diabaikan oleh backend.
            ->set('terms_accepted', true)
            ->call('submit')->assertHasNoErrors();

        $booking = Booking::where('event_name', 'Seminar Mitra Eksternal')->firstOrFail();
        $this->assertSame('external', $booking->applicant_type);
        $this->assertGreaterThan(0, (float) $booking->price_amount);

        $form = $booking->documents()->where('document_type', 'application_form')->firstOrFail();
        Storage::disk('local')->assertExists($form->file_path);
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('local')->get($form->file_path));

        $approvals = $booking->approvals()->orderBy('step_order')->get();
        $this->assertSame(['bau', 'leadership'], $approvals->pluck('role_name')->all());
        $this->assertSame(['pending', 'waiting'], $approvals->pluck('status')->all());

        // Jalur akun eksternal lama belum memiliki invoice Graha; keputusan akhir
        // tidak boleh berubah menjadi izin gratis atau commit approval parsial.
        $bau = User::create(['name' => 'BAU Uji', 'login_id' => 'BAU-EXT-LEGACY',
            'password' => 'test-password', 'account_status' => 'active']);
        $bau->assignRole('bau');
        $leader = User::create(['name' => 'Pimpinan Uji', 'login_id' => 'LEAD-EXT-LEGACY',
            'password' => 'test-password', 'account_status' => 'active']);
        $leader->assignRole('leadership');
        $this->actingAs($bau)->postJson(route('approval.process', $approvals[0]), ['status' => 'approved'])->assertOk();
        $this->actingAs($leader)->postJson(route('approval.process', $approvals[1]), ['status' => 'approved'])->assertForbidden();

        // This legacy test builds its own isolated schema, so add only the
        // appointment columns required to exercise the second business guard.
        if (! Schema::hasTable('organization_terms')) {
            Schema::create('organization_terms', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->boolean('is_active')->default(true);
                $table->date('starts_on');
                $table->date('ends_on');
            });
        }
        if (! Schema::hasTable('organization_positions')) {
            Schema::create('organization_positions', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('organization_id')->nullable();
                $table->uuid('organization_term_id')->nullable();
                $table->uuid('user_id');
                $table->string('position', 40);
                $table->date('starts_on');
                $table->date('ends_on');
                $table->timestamp('revoked_at')->nullable();
                $table->uuid('recorded_by');
                $table->timestamps();
            });
        }
        \App\Models\OrganizationPosition::create([
            'user_id' => $leader->id, 'position' => 'wadir_ii',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addYear(),
            'recorded_by' => $bau->id,
        ]);
        $this->actingAs($leader)->postJson(route('approval.process', $approvals[1]), ['status' => 'approved'])->assertStatus(409);
        $this->assertSame('pending', $approvals[1]->fresh()->status);
        $this->assertSame('under_review', $booking->fresh()->status);
    }

    public function test_external_partner_adds_advisor_after_bau(): void
    {
        Storage::fake('local');
        $advisor = User::factory()->create();
        $advisor->assignRole('advisor');
        $this->hmti->update(['advisor_user_id' => $advisor->id]);
        $this->actingAs($this->externalUser);

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('partner_organization_id', $this->hmti->id)
            ->set('event_name', 'Lokakarya Bersama HMTI')
            ->set('purpose', 'Kolaborasi kampus dan industri')
            ->set('booking_date', Carbon::tomorrow()->format('Y-m-d'))
            ->set('start_time', '13:00')
            ->set('end_time', '15:00')
            ->set('participant_count', 80)
            ->set('terms_accepted', true)
            ->call('submit')->assertHasNoErrors();

        $booking = Booking::where('event_name', 'Lokakarya Bersama HMTI')->firstOrFail();
        $this->assertNull($booking->organization_id);
        $this->assertSame($this->hmti->id, $booking->partner_organization_id);
        $this->assertSame(['bau', 'advisor', 'leadership'], $booking->approvals()->orderBy('step_order')->pluck('role_name')->all());
        $this->assertTrue(Gate::forUser($advisor)->allows('view', $booking));
        $this->assertFalse(Gate::forUser($this->studentLeader)->allows('view', $booking));
    }

    public function test_public_hourly_slots_mark_existing_bookings_red(): void
    {
        DB::table('bookings')->insert([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-SLOT-TEST',
            'user_id' => $this->studentLeader->id,
            'facility_id' => $this->auditorium->id,
            'applicant_type' => 'student',
            'event_name' => 'Jadwal Terisi',
            'start_at' => Carbon::tomorrow()->setTime(10, 0)->toIso8601String(),
            'end_at' => Carbon::tomorrow()->setTime(12, 0)->toIso8601String(),
            'status' => 'approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $slots = collect(FacilityAvailability::dailySlots($this->auditorium, Carbon::tomorrow()))->keyBy('start');
        $this->assertSame('available', $slots['09:00']['status']);
        $this->assertSame('booked', $slots['10:00']['status']);
        $this->assertSame('booked', $slots['11:00']['status']);
        $this->assertSame('available', $slots['12:00']['status']);
    }

    /**
     * 6. Kapasitas dan jam operasional divalidasi dengan tepat.
     */
    public function test_capacity_and_operating_hours_are_validated(): void
    {
        $this->actingAs($this->studentLeader);

        $date = Carbon::tomorrow()->format('Y-m-d');

        // A. Melebihi kapasitas (kapasitas lab hanya 40)
        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->internalOnlyLab->id)
            ->set('event_name', 'Kuliah Tamu Akbar')
            ->set('purpose', 'Kuliah')
            ->set('booking_date', $date)
            ->set('start_time', '09:00')
            ->set('end_time', '11:00')
            ->set('participant_count', 80) // 80 > 40
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['participant_count']);

        // B. Di luar jam operasional (lab tutup jam 17:00, dipesan hingga 20:00)
        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->internalOnlyLab->id)
            ->set('event_name', 'Lembur Riset Malam')
            ->set('purpose', 'Riset')
            ->set('booking_date', $date)
            ->set('start_time', '18:00')
            ->set('end_time', '20:00')
            ->set('participant_count', 10)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['schedule']);
    }

    /**
     * 7. Facility block menolak pengajuan booking.
     */
    public function test_facility_block_rejects_booking(): void
    {
        $this->actingAs($this->studentLeader);

        $date = Carbon::tomorrow();

        // Buat pemblokiran fasilitas untuk renovasi
        FacilityBlock::create([
            'id' => (string) Str::uuid(),
            'facility_id' => $this->auditorium->id,
            'start_at' => $date->copy()->setTime(8, 0),
            'end_at' => $date->copy()->setTime(17, 0),
            'reason' => 'Perbaikan Akustik dan AC Sentral',
        ]);

        // Coba ajukan di jam yang bertabrakan dengan block
        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('event_name', 'Konser Musik Kampus')
            ->set('purpose', 'Pentas seni')
            ->set('booking_date', $date->format('Y-m-d'))
            ->set('start_time', '10:00')
            ->set('end_time', '14:00')
            ->set('participant_count', 200)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['schedule']);
    }

    /**
     * 8. Booking yang bertabrakan / menahan slot ditolak.
     */
    public function test_conflicting_booking_is_rejected(): void
    {
        $this->actingAs($this->studentLeader);

        $date = Carbon::tomorrow();

        // Booking 1 sudah ada dan berstatus 'submitted' (menahan slot)
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'BK-EXIST-01',
            'user_id' => $this->studentRegular->id,
            'facility_id' => $this->auditorium->id,
            'applicant_type' => 'student',
            'event_name' => 'Acara Komunitas Game',
            'start_at' => $date->copy()->setTime(13, 0),
            'end_at' => $date->copy()->setTime(17, 0),
            'status' => 'submitted',
        ]);

        // Booking 2 mencoba menabrak slot pukul 15:00 - 18:00
        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('event_name', 'Workshop Robotika')
            ->set('purpose', 'Praktikum')
            ->set('booking_date', $date->format('Y-m-d'))
            ->set('start_time', '15:00')
            ->set('end_time', '18:00')
            ->set('participant_count', 50)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasErrors(['schedule']);
    }

    /**
     * 9. Booking dan approval awal dibuat secara konsisten dan lengkap.
     */
    public function test_initial_booking_and_approvals_created_consistently(): void
    {
        $this->actingAs($this->studentLeader);

        $date = Carbon::tomorrow()->format('Y-m-d');

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('applicant_type', 'student')
            ->set('event_name', 'Dies Natalis HMTI Polinema')
            ->set('purpose', 'Perayaan tahunan')
            ->set('booking_date', $date)
            ->set('start_time', '08:00')
            ->set('end_time', '12:00')
            ->set('participant_count', 250)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasNoErrors();

        $booking = Booking::where('event_name', 'Dies Natalis HMTI Polinema')->first();
        $this->assertNotNull($booking);

        // Jalur pribadi tetap membuat approval BAU lalu pimpinan.
        $approvals = BookingApproval::where('booking_id', $booking->id)->orderBy('step_order')->get();
        $this->assertCount(2, $approvals);
        $this->assertEquals('bau', $approvals[0]->role_name);
        $this->assertEquals('pending', $approvals[0]->status);
        $this->assertNotNull($approvals[0]->assigned_at);

        // Verifikasi riwayat status tercatat
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id,
            'new_status' => 'submitted',
            'changed_by' => $this->studentLeader->id,
        ]);

        // Verifikasi activity log tercatat
        $this->assertDatabaseHas('activity_logs', [
            'subject_id' => $booking->id,
            'user_id' => $this->studentLeader->id,
            'action' => 'booking.submitted',
        ]);
    }

    /**
     * 10. Upload dokumen divalidasi dan diunduh secara terotorisasi.
     */
    public function test_document_upload_is_validated_and_access_is_protected(): void
    {
        Storage::fake('local');
        $this->actingAs($this->studentLeader);

        $date = Carbon::tomorrow()->format('Y-m-d');
        $fakeProposal = UploadedFile::fake()->create('proposal_kegiatan.pdf', 1024, 'application/pdf');

        Livewire::test(BookingCreate::class)
            ->set('facility_id', $this->auditorium->id)
            ->set('applicant_type', 'student')
            ->set('event_name', 'Lomba UI/UX Design')
            ->set('purpose', 'Kompetisi mahasiswa')
            ->set('booking_date', $date)
            ->set('start_time', '09:00')
            ->set('end_time', '15:00')
            ->set('participant_count', 80)
            ->set('proposal_file', $fakeProposal)
            ->set('terms_accepted', true)
            ->call('submit')
            ->assertHasNoErrors();

        $booking = Booking::where('event_name', 'Lomba UI/UX Design')->first();
        $this->assertNotNull($booking);

        $document = BookingDocument::where('booking_id', $booking->id)->first();
        $this->assertNotNull($document);
        $this->assertEquals('proposal_kegiatan.pdf', $document->original_name);
        Storage::disk('local')->assertExists($document->file_path);

        // Uji proteksi unduh:
        // 1. Pemohon berhak mengunduh dokumen
        $response = $this->get(route('booking.documents.download', $document));
        $response->assertStatus(200);

        // 2. Pengguna lain yang tidak berhak dilarang (HTTP 403)
        $this->actingAs($this->studentRegular);
        $forbiddenResponse = $this->get(route('booking.documents.download', $document));
        $forbiddenResponse->assertStatus(403);
    }
}
