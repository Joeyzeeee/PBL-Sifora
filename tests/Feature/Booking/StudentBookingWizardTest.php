<?php

namespace Tests\Feature\Booking;

use App\Livewire\Bookings\StudentBookingWizard;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\BookingValidationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('internal')]
class StudentBookingWizardTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private Facility $facility;
    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'bau', 'advisor', 'leadership'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->student = User::create(['name' => 'Mahasiswa Uji', 'login_id' => 'TEST-NIM-WIZARD', 'password' => 'test-password', 'account_status' => 'active', 'must_change_password' => false, 'email_verified_at' => now()]);
        $this->student->assignRole('student');
        $category = FacilityCategory::create(['name' => 'Kategori Uji']);
        $this->facility = Facility::create(['facility_category_id' => $category->id, 'code' => 'WIZARD-ROOM', 'name' => 'Ruang Uji Wizard', 'capacity' => 100, 'status' => Facility::STATUS_ACTIVE, 'allow_external' => false, 'requires_payment' => false]);
        $this->organization = Organization::create(['name' => 'Organisasi Uji Wizard', 'is_active' => true]);
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $this->student->id, 'position' => 'Anggota', 'is_active' => true]);
        $this->actingAs($this->student);
        Storage::fake('local');
    }

    private function filled(string $type = 'student'): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test(StudentBookingWizard::class)
            ->set('applicant_type', $type)
            ->set('organization_id', $type === 'organization' ? $this->organization->id : null)
            ->set('committee_role', 'Ketua pelaksana')
            ->set('event_name', 'Seminar Teknologi Uji')
            ->set('purpose', 'Diskusi teknologi kampus')
            ->set('participant_count', 25)
            ->set('facility_id', $this->facility->id)
            ->set('booking_date', now()->addDays(14)->toDateString())
            ->set('start_time', '09:00')
            ->set('end_time', '11:00')
            ->set('terms_accepted', true);
    }

    public function test_personal_submission_and_five_step_preview(): void
    {
        $this->get(route('peminjaman.create'))->assertOk()->assertSee('Identitas Pengajuan');
        $form = $this->filled();
        $form->call('nextStep')->assertSee('Informasi Kegiatan')
            ->call('nextStep')->assertSee('Fasilitas dan Jadwal')
            ->call('nextStep')->assertSee('Persyaratan')
            ->call('nextStep')->assertSee('Pratinjau dan Kirim')->assertSee('Draf Surat Permohonan');
        $form->call('submit')->assertHasNoErrors();
        $booking = Booking::where('user_id', $this->student->id)->sole();
        $this->assertSame('student', $booking->applicant_type);
        $this->assertSame('submitted', $booking->status);
        $this->assertSame($this->student->login_id, $booking->organization_snapshot['nim']);
        $this->assertCount(1, $booking->sessions);
        $this->assertNotEmpty($booking->approvals);
    }

    public function test_internal_commercial_event_with_outside_participants_remains_free(): void
    {
        $this->facility->update(['requires_payment' => true, 'rental_price' => 1000000]);
        $this->filled()->set('has_external_partner', true)->set('is_commercial', true)
            ->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasNoErrors();
        $booking = Booking::sole();
        $this->assertTrue($booking->has_external_partner);
        $this->assertTrue($booking->is_commercial);
        $this->assertSame('0.00', $booking->price_amount);
        $this->assertNull($booking->payment_due_at);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('rental_invoices', 0);
        $this->assertSame('submitted', $booking->status);
    }

    public function test_organization_on_priced_facility_submits_without_payment(): void
    {
        $this->facility->update(['requires_payment' => true, 'rental_price' => 1000000]);
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-FREE',
            'password' => 'test-password', 'account_status' => 'active']);
        OrganizationMandate::create(['organization_id' => $this->organization->id,
            'recipient_id' => $this->student->id, 'kind' => 'period', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $admin->id, 'verified_at' => now()]);
        $this->filled('organization')->set('is_commercial', true)
            ->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame('0.00', $booking->price_amount);
        $this->assertSame('submitted', $booking->status);
        $this->assertCount(5, $booking->approvals);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('rental_invoices', 0);
    }

    public function test_chair_appointment_alone_cannot_submit_but_verified_mandate_allows_submission(): void
    {
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-CHAIR',
            'password' => 'test-password', 'account_status' => 'active']);
        OrganizationMember::where('organization_id', $this->organization->id)
            ->where('user_id', $this->student->id)->update(['position' => 'ketua']);
        OrganizationPosition::create(['organization_id' => $this->organization->id,
            'user_id' => $this->student->id, 'position' => 'chair',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $admin->id]);

        $this->filled('organization')->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasErrors('organization_id');
        $this->assertDatabaseCount('bookings', 0);

        OrganizationMandate::create(['organization_id' => $this->organization->id,
            'recipient_id' => $this->student->id, 'kind' => 'period', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $admin->id, 'verified_at' => now()]);
        $this->filled('organization')->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame('submitted', $booking->status);
        $this->assertSame($this->student->id, $booking->user_id);
        $this->assertTrue($booking->organization_snapshot['applicant_chair_at_submission']);
        $this->assertSame('organization_chair', $booking->approvals()->firstOrFail()->role_name);
    }

    public function test_organization_draft_needs_verified_mandate_then_submits_once(): void
    {
        $form = $this->filled('organization');
        $form->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('saveDraft')->assertHasNoErrors();
        $draft = Booking::where('user_id', $this->student->id)->sole();
        $this->assertSame('draft', $draft->status);
        $this->assertCount(1, $draft->documents);
        $this->assertCount(0, $draft->approvals);
        $this->assertSame([], app(BookingValidationService::class)->validateSchedule($this->facility, $draft->start_at, $draft->sessions->first()->end_at));

        $form->set('draft_id', $draft->id)->set('proposal_file', null)
            ->call('submit')->assertHasErrors('organization_id');
        $this->assertSame('draft', $draft->fresh()->status);

        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-WIZARD', 'password' => 'test-password', 'account_status' => 'active']);
        OrganizationMandate::create([
            'organization_id' => $this->organization->id, 'recipient_id' => $this->student->id,
            'booking_id' => $draft->id, 'kind' => 'event', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $admin->id, 'verified_at' => now(),
        ]);
        $form->call('submit')->assertHasNoErrors();
        $submitted = $draft->fresh();
        $this->assertSame('submitted', $submitted->status);
        $this->assertNotNull($submitted->submitted_at);
        $this->assertSame($draft->id, $submitted->id);
        $this->assertSame('event', $submitted->organization_snapshot['mandate_kind']);
        $this->assertCount(3, $submitted->documents);
        $this->assertTrue($submitted->documents->pluck('document_type')->contains('surat_permohonan'));
        $this->assertTrue($submitted->documents->pluck('document_type')->contains('surat_pernyataan'));
        $this->assertNotEmpty($submitted->approvals);
        $this->assertSame('organization_chair', $submitted->approvals->first()->role_name);
        $this->assertSame(5, $submitted->approvals->count());
        $form->call('submit')->assertHasErrors();
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_expired_or_revoked_mandate_are_rejected(): void
    {
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-EXP', 'password' => 'test-password', 'account_status' => 'active']);
        $mandate = OrganizationMandate::create([
            'organization_id' => $this->organization->id, 'recipient_id' => $this->student->id,
            'kind' => 'period', 'status' => 'verified', 'starts_on' => now()->subMonth(),
            'ends_on' => now()->subDay(), 'verified_by' => $admin->id, 'verified_at' => now()->subMonth(),
        ]);
        $this->filled('organization')->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasErrors('organization_id');
        $mandate->update(['ends_on' => now()->addMonth(), 'revoked_at' => now(), 'revoked_by' => $admin->id]);
        $this->filled('organization')->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasErrors('organization_id');
        $mandate->update(['revoked_at' => null, 'revoked_by' => null]);
        OrganizationMember::where('organization_id', $this->organization->id)->where('user_id', $this->student->id)->update(['is_active' => false]);
        $this->filled('organization')->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasErrors('organization_id');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_period_mandate_can_cover_several_bookings_but_event_mandate_cannot(): void
    {
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-PERIOD', 'password' => 'test-password', 'account_status' => 'active']);
        $period = OrganizationMandate::create([
            'organization_id' => $this->organization->id, 'recipient_id' => $this->student->id,
            'kind' => 'period', 'status' => 'verified', 'starts_on' => now()->subDay(),
            'ends_on' => now()->addMonth(), 'verified_by' => $admin->id, 'verified_at' => now(),
        ]);
        for ($i = 0; $i < 2; $i++) {
            $this->filled('organization')->set('booking_date', now()->addDays(14 + $i)->toDateString())
                ->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
                ->call('submit')->assertHasNoErrors();
        }
        $this->assertDatabaseCount('bookings', 2);
        foreach (Booking::all() as $booking) {
            $this->assertSame($period->id, $booking->organization_snapshot['mandate_id']);
        }

        $period->update(['revoked_at' => now(), 'revoked_by' => $admin->id]);
        $draft = Booking::create([
            'booking_code' => 'DRF-EVENT-SCOPE', 'user_id' => $this->student->id,
            'organization_id' => $this->organization->id, 'facility_id' => $this->facility->id,
            'applicant_type' => 'organization', 'event_name' => 'Seminar Teknologi Uji',
            'purpose' => 'Diskusi teknologi kampus', 'participant_count' => 25,
            'start_at' => now()->addDays(20)->setTime(9, 0), 'end_at' => now()->addDays(20)->setTime(11, 0), 'status' => 'draft',
        ]);
        OrganizationMandate::create([
            'organization_id' => $this->organization->id, 'recipient_id' => $this->student->id,
            'booking_id' => $draft->id, 'kind' => 'event', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $admin->id, 'verified_at' => now(),
        ]);
        $this->filled('organization')->set('booking_date', now()->addDays(21)->toDateString())
            ->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasErrors('organization_id');
        $this->filled('organization')->set('draft_id', $draft->id)->set('booking_date', now()->addDays(20)->toDateString())
            ->set('event_name', 'Acara Diganti')
            ->set('proposal_file', UploadedFile::fake()->create('proposal.pdf', 100, 'application/pdf'))
            ->call('submit')->assertHasErrors('general');
        $this->assertSame('draft', $draft->fresh()->status);
    }

    public function test_only_owner_can_resume_a_draft(): void
    {
        $this->filled('organization')->call('saveDraft')->assertHasNoErrors();
        $draft = Booking::sole();
        $this->get(route('peminjaman.create', ['draft' => $draft->id]))->assertOk()->assertSee($draft->event_name);
        $other = User::create(['name' => 'Mahasiswa Lain', 'login_id' => 'TEST-NIM-OTHER', 'password' => 'test-password', 'account_status' => 'active', 'must_change_password' => false, 'email_verified_at' => now()]);
        $other->assignRole('student');
        $this->actingAs($other)->get(route('peminjaman.create', ['draft' => $draft->id]))->assertNotFound();
    }

    public function test_multiple_dates_and_conflict_are_checked_at_submission(): void
    {
        $first = now()->addDays(14)->toDateString();
        $second = now()->addDays(15)->toDateString();
        $form = $this->filled()->set('booking_date', $first)->set('additional_dates_input', $second);
        $form->call('saveDraft')->assertHasNoErrors();
        $draft = Booking::sole();
        $this->assertCount(2, $draft->sessions);
        Booking::create(['booking_code' => 'BK-CONFLICT-WIZARD', 'user_id' => $this->student->id, 'facility_id' => $this->facility->id, 'applicant_type' => 'student', 'event_name' => 'Acara Lain', 'start_at' => $draft->sessions->last()->start_at, 'end_at' => $draft->sessions->last()->end_at, 'status' => 'submitted']);
        $form->set('draft_id', $draft->id)->call('submit')->assertHasErrors();
        $this->assertSame('draft', $draft->fresh()->status);
    }
}
