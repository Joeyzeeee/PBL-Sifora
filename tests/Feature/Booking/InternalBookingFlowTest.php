<?php

namespace Tests\Feature\Booking;

use App\Livewire\Bookings\BookingCreate;
use App\Livewire\Bookings\StudentBookingWizard;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Notifications\ApprovalActionRequired;
use App\Services\Booking\PermitService;
use Database\Seeders\InternalTestingRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;
use Spatie\Permission\Models\Role;

#[Group('internal')]
class InternalBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareRoles();
        Http::fake();
        Mail::fake();
        Notification::fake();
        Storage::fake('local');
    }

    private function prepareRoles(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->seed(InternalTestingRoleSeeder::class);

            return;
        }

        foreach (['student', 'advisor', 'bau', 'leadership'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    private function account(string $role): User
    {
        $user = User::factory()->create([
            'login_id' => fake()->unique()->numerify('UJI-########'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    public static function internalRoles(): array
    {
        return [
            'mahasiswa' => ['student', 'mahasiswa.dashboard'],
            'dosen' => ['advisor', 'advisor.dashboard'],
            'BAU' => ['bau', 'admin.dashboard'],
            'pimpinan' => ['leadership', 'leadership.dashboard'],
        ];
    }

    #[DataProvider('internalRoles')]
    public function test_internal_account_can_log_in_and_only_open_its_own_dashboard(string $role, string $dashboard): void
    {
        $this->prepareRoles();
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('permissions', 0);
        $user = $this->account($role);

        $this->post(route('login'), ['identifier' => $user->login_id, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route($dashboard));
        $this->get(route($dashboard))->assertOk();
        foreach (self::internalRoles() as [$otherRole, $otherDashboard]) {
            if ($role !== $otherRole) {
                $this->get(route($otherDashboard))->assertForbidden();
            }
        }
    }

    public function test_personal_booking_reaches_wadir_ii_and_issues_a_private_permit_without_payment(): void
    {
        $student = $this->account('student');
        $bau = $this->account('bau');
        $wadirII = $this->account('leadership');
        $wadirIII = $this->account('leadership');
        $unassigned = $this->account('leadership');
        foreach ([[$wadirII, 'wadir_ii'], [$wadirIII, 'wadir_iii']] as [$officer, $position]) {
            OrganizationPosition::create([
                'user_id' => $officer->id, 'position' => $position, 'recorded_by' => $bau->id,
                'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            ]);
        }
        $facility = Facility::factory()->paid(1000000)->create(['maintenance_duration_minutes' => 60]);

        $this->actingAs($student)->get(route('peminjaman.create'))->assertOk();
        $this->filledForm(StudentBookingWizard::class, $facility)->call('submit')->assertHasNoErrors();
        $booking = Booking::sole();
        [$bauStep, $wadirStep] = $booking->approvals()->reorder('step_order')->get()->all();

        $this->actingAs($wadirII)->get(route('facility.approvals.index'))->assertOk()->assertDontSee($booking->booking_code);
        $this->postJson(route('approval.process', $wadirStep), ['status' => 'approved'])->assertForbidden();
        $wadirStep->update(['status' => 'pending', 'assigned_at' => now()]);
        $this->postJson(route('approval.process', $wadirStep), ['status' => 'approved'])->assertForbidden()
            ->assertJsonPath('message', 'Tahap persetujuan sebelumnya belum selesai.');
        $wadirStep->update(['status' => 'waiting', 'assigned_at' => null]);
        $this->assertNull(app(PermitService::class)->issueIfReady($booking));

        $this->actingAs($bau)->postJson(route('approval.process', $bauStep), ['status' => 'approved'])->assertOk();
        $this->assertSame('under_review', $booking->fresh()->status);
        Notification::assertSentTo($wadirII, ApprovalActionRequired::class);
        Notification::assertNotSentTo($wadirIII, ApprovalActionRequired::class);
        Notification::assertNotSentTo($unassigned, ApprovalActionRequired::class);
        foreach ([$wadirIII, $unassigned, $bau] as $unauthorized) {
            $this->actingAs($unauthorized)->postJson(route('approval.process', $wadirStep), ['status' => 'approved'])
                ->assertForbidden();
        }

        $this->actingAs($wadirII)->get(route('leadership.dashboard'))
            ->assertOk()->assertViewHas('wadirIIPendingCount', 1);
        $this->get(route('facility.approvals.index'))->assertOk()
            ->assertSee($booking->booking_code)->assertSee(route('approval.review', $wadirStep));
        $this->get(route('approval.review', $wadirStep))->assertOk();
        $this->app->detectEnvironment(fn () => 'production');
        config(['sifora.documents.officially_approved' => false]);
        $this->withSession(['_token' => 'csrf-fixture'])->postJson(route('approval.process', $wadirStep),
            ['status' => 'approved', '_token' => 'csrf-fixture'])->assertOk();

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame('0.00', $booking->fresh()->price_amount);
        $this->assertDatabaseCount('rental_invoices', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $wadirII->id, 'action' => 'booking_approval_approved', 'subject_id' => $booking->id,
        ]);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking->id, 'new_status' => 'approved', 'changed_by' => $wadirII->id,
        ]);
        $this->assertDatabaseHas('maintenance_tasks', ['booking_id' => $booking->id]);
        $this->authorizeAndIssuePermit($booking);
        $permit = $booking->documents()->where('document_type', 'surat_izin')->sole();
        $this->actingAs($student)->get(route('booking.documents.download', $permit))->assertOk();
        $this->actingAs($this->account('student'))->get(route('booking.documents.download', $permit))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_advisor_can_submit_existing_personal_flow_but_cannot_change_applicant_type(): void
    {
        $advisor = $this->account('advisor');
        $facility = Facility::factory()->paid(1000000)->create();
        $this->actingAs($advisor)->get(route('peminjaman.create'))->assertOk()->assertSee('Peminjaman pribadi');

        Livewire::test(BookingCreate::class)->set('applicant_type', 'external')->call('submit')->assertHasErrors('applicant_type');
        Livewire::test(BookingCreate::class)->set('applicant_type', 'organization')->call('submit')->assertHasErrors('organization_id');
        $this->assertDatabaseCount('bookings', 0);

        $this->filledForm(BookingCreate::class, $facility)->call('submit')->assertHasNoErrors();
        $booking = Booking::sole();
        $this->assertSame($advisor->id, $booking->user_id);
        $this->assertSame('student', $booking->applicant_type);
        $this->assertNull($booking->organization_id);
        $this->assertSame('0.00', $booking->price_amount);
        $this->assertSame(['bau', 'leadership'], $booking->approvals()->reorder('step_order')->pluck('role_name')->all());
        Http::assertNothingSent();
    }

    public function test_mandated_organization_reaches_every_required_approval_and_receives_permit_without_payment(): void
    {
        $student = $this->account('student');
        $bau = $this->account('bau');
        $chair = $this->account('student');
        $advisor = $this->account('advisor');
        $bem = $this->account('student');
        $wadirIII = $this->account('leadership');
        $wadirII = $this->account('leadership');
        $otherAdvisor = $this->account('advisor');
        $facility = Facility::factory()->paid()->create(['maintenance_duration_minutes' => 60]);
        config(['sifora.organization_wadir_ii_facility_codes' => [$facility->code]]);

        $organization = Organization::create(['name' => 'Ormawa Pengujian', 'is_active' => true]);
        OrganizationMember::create([
            'organization_id' => $organization->id, 'user_id' => $student->id,
            'position' => 'Anggota', 'is_active' => true,
        ]);
        OrganizationMember::create([
            'organization_id' => $organization->id, 'user_id' => $chair->id,
            'position' => 'ketua', 'is_active' => true,
        ]);
        foreach ([
            [$chair, 'chair', $organization->id],
            [$advisor, 'advisor', $organization->id],
            [$bem, 'bem_president', null],
            [$wadirIII, 'wadir_iii', null],
            [$wadirII, 'wadir_ii', null],
        ] as [$officer, $position, $organizationId]) {
            OrganizationPosition::create([
                'user_id' => $officer->id, 'position' => $position, 'recorded_by' => $bau->id,
                'organization_id' => $organizationId, 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            ]);
        }

        $this->actingAs($student);
        $form = $this->filledForm(StudentBookingWizard::class, $facility)
            ->set('applicant_type', 'organization')
            ->set('organization_id', $organization->id)
            ->set('committee_role', 'Ketua pelaksana')
            ->set('is_commercial', true)
            ->set('has_external_partner', true)
            ->set('proposal_file', UploadedFile::fake()->create('proposal-uji.pdf', 10, 'application/pdf'));
        $form->call('submit')->assertHasErrors('organization_id');
        $this->assertDatabaseCount('bookings', 0);

        OrganizationMandate::create([
            'organization_id' => $organization->id, 'recipient_id' => $student->id,
            'kind' => 'period', 'status' => 'verified', 'verified_by' => $bau->id, 'verified_at' => now(),
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
        ]);
        $form->call('submit')->assertHasNoErrors();

        $booking = Booking::sole();
        $steps = $booking->approvals()->get();
        $this->assertSame(['organization_chair', 'organization_advisor', 'bem_president', 'wadir_iii', 'bau', 'wadir_ii'], $steps->pluck('role_name')->all());
        $this->actingAs($bau)->postJson(route('approval.process', $steps[4]), ['status' => 'approved'])->assertConflict();

        foreach ([$chair, $advisor, $bem, $wadirIII, $bau, $wadirII] as $index => $officer) {
            if ($officer->is($advisor)) {
                $this->actingAs($otherAdvisor)->postJson(route('approval.process', $steps[$index]), ['status' => 'approved'])->assertForbidden();
            }

            $this->assertNull(app(PermitService::class)->issueIfReady($booking));
            if ($officer->is($wadirII)) {
                $this->app->detectEnvironment(fn () => 'production');
                config(['sifora.documents.officially_approved' => false]);
            }
            $this->actingAs($officer)->withSession(['_token' => 'csrf-fixture'])
                ->postJson(route('approval.process', $steps[$index]), ['status' => 'approved', '_token' => 'csrf-fixture'])->assertOk();
            $this->assertDatabaseHas('activity_logs', [
                'user_id' => $officer->id, 'action' => 'organization.approval.approved', 'subject_id' => $booking->id,
            ]);
        }

        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame('0.00', $booking->fresh()->price_amount);
        $this->assertDatabaseCount('rental_invoices', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->authorizeAndIssuePermit($booking);
        $permit = $booking->documents()->where('document_type', 'surat_izin')->sole();
        $this->actingAs($student)->get(route('booking.documents.download', $permit))->assertOk();
        $this->actingAs($otherAdvisor)->get(route('booking.documents.download', $permit))->assertForbidden();
        Http::assertNothingSent();
    }

    private function authorizeAndIssuePermit(Booking $booking): void
    {
        $this->assertDatabaseCount('generated_documents', 0);
        $this->assertDatabaseMissing('booking_documents', ['booking_id' => $booking->id, 'document_type' => 'surat_izin']);
        Storage::disk('local')->assertMissing("private/booking_documents/{$booking->id}/surat-izin.pdf");
        config([
            'sifora.documents.officially_approved' => true,
            'sifora.documents.public_base_url' => 'https://sifora.example.test',
            'sifora.documents.signatory_name' => 'Test Signatory',
            'sifora.documents.signatory_nip' => 'TEST-001',
        ]);
        $issuer = app(PermitService::class);
        $document = $issuer->issueIfReady($booking);
        $this->assertNotNull($document);
        $this->assertSame($document->id, $issuer->issueIfReady($booking)->id);
        $this->assertDatabaseCount('generated_documents', 1);
    }

    private function filledForm(string $component, Facility $facility): \Livewire\Features\SupportTesting\Testable
    {
        return Livewire::test($component)
            ->set('facility_id', $facility->id)
            ->set('event_name', 'Peminjaman pribadi untuk pengujian')
            ->set('purpose', 'Memeriksa alur internal kampus')
            ->set('participant_count', 2)
            ->set('booking_date', now()->addDays(14)->toDateString())
            ->set('start_time', '09:00')
            ->set('end_time', '11:00')
            ->set('terms_accepted', true);
    }
}
