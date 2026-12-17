<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingDocument;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\GeneratedDocument;
use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Jobs\SendApprovalReminderJob;
use App\Notifications\ApprovalReminder;
use App\Services\Booking\OrganizationApprovalService;
use App\Services\Booking\OfficialDocumentDataFactory;
use App\Services\Booking\ApprovalRecipientResolver;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\PermitService;
use App\Support\OfficialPdf;
use App\Livewire\Bookings\BookingTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('internal')]
class OrganizationApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;
    private User $admin;
    private User $applicant;
    private Organization $organization;
    private Facility $facility;
    private OrganizationApprovalService $workflow;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'advisor', 'leadership', 'bau'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        Notification::fake();
        Storage::fake('local');
        $this->admin = $this->user('bau');
        $this->applicant = $this->user('student');
        $this->organization = Organization::create(['name' => 'Organisasi Pengujian', 'is_active' => true]);
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $this->applicant->id,
            'position' => 'Anggota', 'is_active' => true]);
        $category = FacilityCategory::create(['name' => 'Kategori Pengujian']);
        $this->facility = Facility::create(['facility_category_id' => $category->id, 'code' => 'ORG-TEST-ROOM',
            'name' => 'Ruang Organisasi', 'capacity' => 100, 'status' => Facility::STATUS_ACTIVE,
            'allow_external' => false, 'requires_payment' => false, 'maintenance_duration_minutes' => 60]);
        $this->workflow = app(OrganizationApprovalService::class);
    }

    private function user(string $role): User
    {
        $this->sequence++;
        $user = User::create(['name' => 'Akun Uji '.$this->sequence, 'login_id' => 'ORG-APPROVAL-'.$this->sequence,
            'password' => 'test-password', 'account_status' => 'active', 'must_change_password' => false,
            'email_verified_at' => now()]);
        $user->assignRole($role);
        return $user;
    }

    private function position(User $user, string $name, ?Organization $organization = null): OrganizationPosition
    {
        if ($organization && in_array($name, ['chair', 'vice_chair'], true)) {
            OrganizationMember::firstOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $user->id],
                ['position' => $name === 'chair' ? 'ketua' : 'wakil ketua', 'is_active' => true]
            );
        }
        return OrganizationPosition::create(['user_id' => $user->id, 'organization_id' => $organization?->id,
            'position' => $name, 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $this->admin->id]);
    }

    private function booking(bool $initialize = true): Booking
    {
        $this->sequence++;
        $booking = Booking::create(['booking_code' => 'ORG-APP-'.$this->sequence,
            'user_id' => $this->applicant->id, 'organization_id' => $this->organization->id,
            'facility_id' => $this->facility->id, 'applicant_type' => 'organization',
            'event_name' => 'Seminar Organisasi', 'purpose' => 'Kegiatan mahasiswa',
            'start_at' => now()->addWeeks(2), 'end_at' => now()->addWeeks(2)->addHours(2),
            'status' => 'submitted', 'submitted_at' => now(), 'document_version' => 1,
            'organization_snapshot' => [
                'applicant_chair_at_submission' => app(\App\Services\Booking\OrganizationAuthorityService::class)
                    ->hasPosition($this->applicant, 'chair', $this->organization->id, now()),
                'applicant_bem_president_at_submission' => app(\App\Services\Booking\OrganizationAuthorityService::class)
                    ->hasPosition($this->applicant, 'bem_president', null, now()),
            ]]);
        if ($initialize) {
            $this->workflow->initialize($booking);
        }
        return $booking;
    }

    private function approverMap(): array
    {
        $chair = $this->user('student');
        $this->position($chair, 'chair', $this->organization);
        $advisor = $this->user('advisor');
        $this->position($advisor, 'advisor', $this->organization);
        $bem = $this->user('student');
        $this->position($bem, 'bem_president');
        $wadiv = $this->user('leadership');
        $this->position($wadiv, 'wadir_iii');
        return [OrganizationApprovalService::CHAIR => $chair, OrganizationApprovalService::ADVISOR => $advisor,
            OrganizationApprovalService::BEM => $bem, OrganizationApprovalService::WADIR_III => $wadiv,
            OrganizationApprovalService::BAU => $this->admin];
    }

    public function test_ambiguous_legacy_chair_stage_rejects_primary_vice_and_bau(): void
    {
        $booking = $this->booking();
        $booking->update(['submitted_at' => null, 'organization_snapshot' => ['approval_roles' => $this->workflow->requiredRoles($booking)]]);
        $chair = $this->user('student');
        $vice = $this->user('student');
        $this->position($chair, 'chair', $this->organization);
        $this->position($vice, 'vice_chair', $this->organization);
        $approval = $booking->approvals()->orderBy('step_order')->firstOrFail();

        $this->assertSame('unresolved', $this->workflow->chairReviewerRequirement($booking->fresh()));
        $this->assertFalse($this->workflow->hasEligibleOfficer($approval));
        $this->assertCount(0, app(ApprovalRecipientResolver::class)->recipients($approval));
        $this->position($this->applicant, 'chair', $this->organization);
        $this->assertSame('unresolved', $this->workflow->chairReviewerRequirement($booking->fresh()));
        $this->assertCount(0, app(ApprovalRecipientResolver::class)->recipients($approval->fresh()));
        app(\App\Services\Booking\ApprovalNotificationService::class)->notifyActive($approval->id);
        Notification::assertNothingSent();
        $approval->update(['deadline_at' => now()->subMinute()]);
        $this->artisan('sarana:maintenance')->assertSuccessful();
        $this->assertSame(0, $approval->fresh()->reminder_count);
        Notification::assertNothingSent();
        foreach ([$chair, $vice, $this->admin] as $actor) {
            $this->actingAs($actor)->postJson(route('approval.process', $approval), ['status' => 'approved'])
                ->assertStatus(409);
        }
        $this->assertSame('pending', $approval->fresh()->status);
        $this->assertNull($approval->fresh()->approver_id);
    }

    public function test_ambiguous_legacy_bem_stage_rejects_president_and_vice_president(): void
    {
        $booking = $this->booking();
        $booking->update(['submitted_at' => now()->subHour()]);
        $snapshot = $booking->organization_snapshot;
        unset($snapshot['applicant_bem_president_at_submission']);
        $booking->update(['organization_snapshot' => $snapshot]);
        $president = $this->user('student');
        $vice = $this->user('student');
        $this->position($president, 'bem_president');
        $this->position($vice, 'bem_vice_president');
        $rows = $booking->approvals()->orderBy('step_order')->get();
        foreach ($rows->take(2) as $row) {
            $row->update(['status' => 'approved', 'approver_id' => $this->admin->id,
                'decided_at' => now(), 'position_snapshot' => 'historical']);
        }
        $approval = $rows[2];
        $approval->update(['status' => 'pending', 'assigned_at' => now()]);

        $this->assertSame('unresolved', $this->workflow->bemReviewerRequirement($booking->fresh()));
        $this->assertCount(0, app(ApprovalRecipientResolver::class)->recipients($approval->fresh()));
        foreach ([$president, $vice, $this->admin] as $actor) {
            $this->actingAs($actor)->postJson(route('approval.process', $approval), ['status' => 'approved'])
                ->assertStatus(409);
        }
        $this->assertSame('pending', $approval->fresh()->status);
        // Even a preexisting ambiguous decision cannot complete an unfinished booking.
        $booking->approvals()->update(['status' => 'approved', 'approver_id' => $this->admin->id,
            'decided_at' => now(), 'position_snapshot' => 'historical']);
        $this->assertFalse($this->workflow->isComplete($booking->fresh()));
        $this->assertNull(app(PermitService::class)->issueIfReady($booking->fresh()));
        $bau = $rows[4];
        $bau->update(['status' => 'pending', 'assigned_at' => now()]);
        $this->assertCount(0, app(ApprovalRecipientResolver::class)->recipients($bau->fresh()));
        $this->actingAs($this->admin)->postJson(route('approval.process', $bau), ['status' => 'approved'])
            ->assertStatus(409);
        $this->assertSame('pending', $bau->fresh()->status);
    }

    public function test_recorded_pre_submission_appointment_proves_vice_review_but_late_backfill_does_not(): void
    {
        $appointment = $this->position($this->applicant, 'chair', $this->organization);
        $booking = $this->booking();
        $booking->update(['submitted_at' => now()->subHour()]);
        $snapshot = $booking->organization_snapshot;
        unset($snapshot['applicant_chair_at_submission']);
        $booking->update(['organization_snapshot' => $snapshot]);
        $appointment->forceFill(['created_at' => $booking->submitted_at->copy()->subDay()])->save();
        $appointment->update(['revoked_at' => now(), 'revoked_by' => $this->admin->id]);
        $vice = $this->user('student');
        $this->position($vice, 'vice_chair', $this->organization);
        $approval = $booking->approvals()->firstOrFail();

        $this->assertSame('vice', $this->workflow->chairReviewerRequirement($booking->fresh()));
        $this->assertSame('vice_chair', $this->workflow->actingPosition($approval->fresh(), $vice));

        $appointment->forceFill(['created_at' => $booking->submitted_at->copy()->addDay()])->save();
        $this->assertSame('unresolved', $this->workflow->chairReviewerRequirement($booking->fresh()));
        $this->assertNull($this->workflow->actingPosition($approval->fresh(), $vice));
    }

    public function test_full_sequence_requires_scoped_appointments_and_prevents_duplicate_decisions(): void
    {
        $actors = $this->approverMap();
        $booking = $this->booking();
        $rows = $booking->approvals()->get();
        $this->assertSame(array_keys($actors), $rows->pluck('role_name')->all());
        $this->actingAs($actors[OrganizationApprovalService::CHAIR])->get(route('approval.review', $rows[0]))
            ->assertOk()->assertSee('Keputusan Anda');
        $this->actingAs($actors[OrganizationApprovalService::ADVISOR])
            ->postJson(route('approval.process', $rows[1]), ['status' => 'approved'])->assertStatus(409);

        foreach ($rows as $index => $approval) {
            $actor = $actors[$approval->role_name];
            $this->actingAs($actor)->postJson(route('approval.process', $approval),
                ['status' => 'approved', 'notes' => 'Terverifikasi tahap '.($index + 1)])->assertOk();
            $this->assertDatabaseHas('booking_approvals', ['id' => $approval->id, 'status' => 'approved',
                'approver_id' => $actor->id, 'document_version' => 1]);
            $this->assertNotNull($approval->fresh()->position_snapshot);
            $this->actingAs($actor)->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertStatus(409);
            if ($index < 4) {
                $this->assertNotSame('approved', $booking->fresh()->status);
                $this->assertNull(app(PermitService::class)->issueIfReady($booking));
            }
        }
        $this->assertTrue($this->workflow->isComplete($booking->fresh()));
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertDatabaseCount('generated_documents', 1);
    }

    public function test_missing_expired_or_revoked_officer_cannot_decide(): void
    {
        $booking = $this->booking();
        $first = $booking->approvals()->firstOrFail();
        $chair = $this->user('student');
        $this->actingAs($chair)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        $position = $this->position($chair, 'chair', $this->organization);
        $position->update(['ends_on' => now()->subDay()]);
        $this->actingAs($chair)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        $position->update(['ends_on' => now()->addMonth(), 'revoked_at' => now(), 'revoked_by' => $this->admin->id]);
        $this->actingAs($chair)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        $this->assertFalse($this->workflow->hasEligibleOfficer($first->fresh()));
        $this->actingAs($this->admin)->get(route('organization.approvals.index'))
            ->assertOk()->assertSee('Menunggu penetapan pejabat oleh admin');
    }

    public function test_inactive_chair_membership_blocks_every_action_path_without_revoking_record(): void
    {
        $chair = $this->user('student');
        $chair->forceFill(['email' => 'membership.chair@example.test'])->save();
        $position = $this->position($chair, 'chair', $this->organization);
        $booking = $this->booking();
        $approval = $booking->approvals()->firstOrFail();
        $approval->update(['deadline_at' => now()->subHour()]);
        $member = OrganizationMember::where('organization_id', $this->organization->id)
            ->where('user_id', $chair->id)->sole();
        $authority = app(\App\Services\Booking\OrganizationAuthorityService::class);
        $resolver = app(ApprovalRecipientResolver::class);
        $this->assertSame('active', $authority->positionStatus($position, now()));
        $this->assertSame([$chair->id], $resolver->recipients($approval->fresh())->pluck('id')->all());

        $member->update(['is_active' => false, 'ended_at' => now()]);
        $this->assertSame('membership_inactive', $authority->positionStatus($position->fresh(), now()));
        $this->assertFalse($authority->hasPosition($chair, 'chair', $this->organization->id, now()));
        $this->assertFalse($this->workflow->hasEligibleOfficer($approval->fresh()));
        $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
        $this->actingAs($chair)->get(route('approval.review', $approval))->assertForbidden();
        $this->actingAs($chair)->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($chair)->get(route('organization.approvals.index'))
            ->assertOk()->assertDontSee($booking->booking_code);
        app(\App\Services\Booking\ApprovalNotificationService::class)->notifyActive($approval->id);
        (new SendApprovalReminderJob($approval->id))->handle($resolver);
        Notification::assertNothingSent();
        $this->assertNull($position->fresh()->revoked_at);
        $this->assertSame('pending', $approval->fresh()->status);

        // The existing appointment becomes effective again on membership reactivation.
        $member->update(['is_active' => true, 'ended_at' => null]);
        $this->assertSame('active', $authority->positionStatus($position->fresh(), now()));
        $this->assertSame([$chair->id], $resolver->recipients($approval->fresh())->pluck('id')->all());
        $this->actingAs($chair)->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertOk();
        $this->assertSame($chair->id, $approval->fresh()->approver_id);
    }

    public function test_inactive_vice_membership_cannot_review_chair_applicant(): void
    {
        $this->position($this->applicant, 'chair', $this->organization);
        $booking = $this->booking();
        $approval = $booking->approvals()->firstOrFail();
        $vice = $this->user('student');
        $position = $this->position($vice, 'vice_chair', $this->organization);
        $member = OrganizationMember::where('organization_id', $this->organization->id)
            ->where('user_id', $vice->id)->sole();
        $member->update(['is_active' => false]);
        $this->assertSame('membership_inactive', app(\App\Services\Booking\OrganizationAuthorityService::class)
            ->positionStatus($position, now()));
        $this->assertNull($this->workflow->actingPosition($approval, $vice));
        $this->actingAs($vice)->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->applicant)->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertForbidden();
        $this->assertFalse($this->workflow->hasEligibleOfficer($approval->fresh()));
    }

    public function test_later_applicant_appointment_keeps_independent_reviewer_after_revocation(): void
    {
        $booking = $this->booking();
        $booking->update(['submitted_at' => now()->subHour()]);
        $booking->update(['organization_snapshot' => array_merge($booking->organization_snapshot ?? [], [
            'applicant_chair_at_submission' => false,
            'applicant_bem_president_at_submission' => false,
        ])]);
        $chair = $this->position($this->applicant, 'chair', $this->organization);
        $bem = $this->position($this->applicant, 'bem_president');
        $chair->update(['revoked_at' => now(), 'revoked_by' => $this->admin->id]);
        $bem->update(['revoked_at' => now(), 'revoked_by' => $this->admin->id]);
        $this->assertTrue($this->workflow->applicantNeedsViceChair($booking->fresh()));
        $this->assertTrue($this->workflow->applicantNeedsBemVicePresident($booking->fresh()));
        $otherChair = $this->user('student');
        $this->position($otherChair, 'chair', $this->organization);
        $vice = $this->user('student');
        $this->position($vice, 'vice_chair', $this->organization);
        $first = $booking->approvals()->firstOrFail();
        $this->assertNull($this->workflow->actingPosition($first, $otherChair));
        $this->assertSame('vice_chair', $this->workflow->actingPosition($first, $vice));
    }

    public function test_applicant_chair_or_bem_president_requires_verified_vice(): void
    {
        $this->position($this->applicant, 'chair', $this->organization);
        $this->position($this->applicant, 'bem_president');
        $otherChair = $this->user('student');
        $this->position($otherChair, 'chair', $this->organization);
        $booking = $this->booking();
        $chairApproval = $booking->approvals()->firstOrFail();
        $this->actingAs($this->applicant)->postJson(route('approval.process', $chairApproval), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($otherChair)->postJson(route('approval.process', $chairApproval), ['status' => 'approved'])->assertForbidden();
        $vice = $this->user('student');
        $this->position($vice, 'vice_chair', $this->organization);
        $this->actingAs($vice)->postJson(route('approval.process', $chairApproval), ['status' => 'approved'])->assertOk();
        $advisor = $this->user('advisor');
        $this->position($advisor, 'advisor', $this->organization);
        $this->actingAs($advisor)->postJson(route('approval.process', $booking->approvals()->where('step_order', 2)->firstOrFail()), ['status' => 'approved'])->assertOk();
        $bem = $booking->approvals()->where('step_order', 3)->firstOrFail();
        $otherPresident = $this->user('student');
        $this->position($otherPresident, 'bem_president');
        $this->actingAs($otherPresident)->postJson(route('approval.process', $bem), ['status' => 'approved'])->assertForbidden();
        $bemVice = $this->user('student');
        $this->position($bemVice, 'bem_vice_president');
        $this->actingAs($bemVice)->postJson(route('approval.process', $bem), ['status' => 'approved'])->assertOk();
        $this->assertSame('bem_vice_president', $bem->fresh()->position_snapshot);
    }

    public function test_chair_applicant_needs_an_active_scoped_vice_and_sees_the_correct_review_state(): void
    {
        $this->position($this->applicant, 'chair', $this->organization);
        $booking = $this->booking();
        $first = $booking->approvals()->firstOrFail();
        $vice = $this->user('student');
        $vice->forceFill(['email' => 'p142-vice@example.test'])->save();
        $otherOrganization = Organization::create(['name' => 'Organisasi Lain Sintetis', 'is_active' => true]);
        $wrongScope = $this->position($vice, 'vice_chair', $otherOrganization);

        $this->assertFalse($this->workflow->hasEligibleOfficer($first->fresh()));
        $this->actingAs($vice)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($this->applicant)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        Livewire::test(BookingTracker::class, ['kode' => $booking->booking_code])
            ->assertSee('Peninjau belum tersedia')->assertSee('Menunggu giliran');

        $wrongScope->update(['organization_id' => $this->organization->id]);
        OrganizationMember::create(['organization_id' => $this->organization->id,
            'user_id' => $vice->id, 'position' => 'wakil ketua', 'is_active' => true]);
        $this->assertSame('vice_chair', $this->workflow->actingPosition($first->fresh(), $vice));
        $this->actingAs($vice)->get(route('mahasiswa.dashboard'))->assertOk()->assertSee('Persetujuan Organisasi');
        $this->actingAs($this->applicant);
        Livewire::test(BookingTracker::class, ['kode' => $booking->booking_code])
            ->assertSee('Wakil Ketua Organisasi')->assertSee('Sedang menunggu keputusan');

        $wrongScope->update(['ends_on' => now()->subDay()]);
        $this->assertFalse($this->workflow->hasEligibleOfficer($first->fresh()));
        $wrongScope->update(['ends_on' => now()->addMonth(), 'revoked_at' => now()]);
        $this->assertFalse($this->workflow->hasEligibleOfficer($first->fresh()));
        $this->assertSame('pending', $first->fresh()->status);
        $this->assertSame('waiting', $booking->approvals()->where('step_order', 2)->firstOrFail()->status);
    }

    public function test_missing_student_role_does_not_break_reviewer_readiness_or_grant_authority(): void
    {
        $booking = $this->booking();
        $first = $booking->approvals()->firstOrFail();
        $chair = $this->user('student');
        $this->position($chair, 'chair', $this->organization);
        Role::findByName('student', 'web')->delete();

        $this->assertFalse($this->workflow->hasEligibleOfficer($first->fresh()));
        $this->assertTrue(app(ApprovalRecipientResolver::class)->recipients($first->fresh())->isEmpty());
        $this->assertSame('pending', $first->fresh()->status);
    }

    public function test_substitute_requirement_survives_applicant_appointment_expiry_and_revocation(): void
    {
        $chairAppointment = $this->position($this->applicant, 'chair', $this->organization);
        $bemAppointment = $this->position($this->applicant, 'bem_president');
        $booking = $this->booking();
        $booking->update(['organization_snapshot' => array_merge($booking->organization_snapshot ?? [], [
            'applicant_chair_at_submission' => true,
            'applicant_bem_president_at_submission' => true,
        ])]);
        $chairAppointment->update(['ends_on' => now()->subDay()]);
        $bemAppointment->update(['revoked_at' => now(), 'revoked_by' => $this->admin->id]);

        $otherChair = $this->user('student');
        $this->position($otherChair, 'chair', $this->organization);
        $viceChair = $this->user('student');
        $this->position($viceChair, 'vice_chair', $this->organization);
        $first = $booking->approvals()->firstOrFail();
        $this->assertNull($this->workflow->actingPosition($first->fresh(), $otherChair));
        $this->assertSame('vice_chair', $this->workflow->actingPosition($first->fresh(), $viceChair));
        $this->assertSame('Wakil Ketua Organisasi', app(OfficialDocumentDataFactory::class)
            ->applicationForm($booking->fresh())['chair_title']);
        $this->actingAs($otherChair)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($viceChair)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertOk();

        $advisor = $this->user('advisor');
        $this->position($advisor, 'advisor', $this->organization);
        $this->actingAs($advisor)->postJson(route('approval.process', $booking->approvals()->where('step_order', 2)->firstOrFail()),
            ['status' => 'approved'])->assertOk();
        $bem = $booking->approvals()->where('step_order', 3)->firstOrFail();
        $otherPresident = $this->user('student');
        $this->position($otherPresident, 'bem_president');
        $bemVice = $this->user('student');
        $this->position($bemVice, 'bem_vice_president');
        $this->assertNull($this->workflow->actingPosition($bem->fresh(), $otherPresident));
        $this->assertSame('bem_vice_president', $this->workflow->actingPosition($bem->fresh(), $bemVice));
        $this->actingAs($otherPresident)->postJson(route('approval.process', $bem), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($bemVice)->postJson(route('approval.process', $bem), ['status' => 'approved'])->assertOk();
        $this->assertSame('bem_vice_president', $bem->fresh()->position_snapshot);
    }

    public function test_legacy_booking_without_applicant_authority_snapshot_fails_closed_after_chair_revocation(): void
    {
        $chairAppointment = $this->position($this->applicant, 'chair', $this->organization);
        $booking = $this->booking();
        $booking->update(['submitted_at' => now()->subHour()]);
        $chairAppointment->update(['revoked_at' => now(), 'revoked_by' => $this->admin->id]);
        $otherChair = $this->user('student');
        $this->position($otherChair, 'chair', $this->organization);
        $vice = $this->user('student');
        $this->position($vice, 'vice_chair', $this->organization);
        $approval = $booking->approvals()->firstOrFail();

        $this->assertTrue($this->workflow->applicantNeedsViceChair($booking->fresh()));
        $this->assertNull($this->workflow->actingPosition($approval->fresh(), $otherChair));
        $this->assertSame('vice_chair', $this->workflow->actingPosition($approval->fresh(), $vice));
    }

    public function test_verified_mandate_does_not_grant_approval_without_an_appointment(): void
    {
        $reviewer = $this->user('student');
        OrganizationMember::create(['organization_id' => $this->organization->id,
            'user_id' => $reviewer->id, 'position' => 'Anggota', 'is_active' => true]);
        OrganizationMandate::create(['organization_id' => $this->organization->id,
            'recipient_id' => $reviewer->id, 'kind' => 'period', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $this->admin->id, 'verified_at' => now()]);
        $booking = $this->booking();
        $first = $booking->approvals()->firstOrFail();

        $this->actingAs($reviewer)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $first->fresh()->status);
        $this->assertSame('waiting', $booking->approvals()->where('step_order', 2)->firstOrFail()->status);
    }

    public function test_document_reviewer_label_uses_decision_snapshot_and_never_claims_self_approval(): void
    {
        $this->position($this->applicant, 'chair', $this->organization);
        $booking = $this->booking();
        $first = $booking->approvals()->firstOrFail();
        $factory = app(OfficialDocumentDataFactory::class);
        $pending = $factory->applicationForm($booking->fresh());
        $this->assertSame('Wakil Ketua Organisasi', $pending['chair_title']);
        $this->assertNull($pending['chair_name']);
        $this->assertSame('pending', $pending['chair_status']);
        $this->assertStringContainsString('Peninjau belum ditetapkan', OfficialPdf::applicationForm($pending));

        $historical = BookingDocument::create(['booking_id' => $booking->id,
            'document_type' => 'application_form', 'original_name' => 'historis.pdf',
            'file_path' => 'private/historis.pdf', 'uploaded_by' => $this->admin->id]);
        Storage::disk('local')->put($historical->file_path, '%PDF-1.4 historical fixture');
        $originalHash = hash('sha256', Storage::disk('local')->get($historical->file_path));

        $vice = $this->user('student');
        $this->position($vice, 'vice_chair', $this->organization);
        $originalName = $vice->name;
        $this->actingAs($vice)->postJson(route('approval.process', $first), ['status' => 'approved'])->assertOk();
        $vice->update(['name' => 'Nama Baru Setelah Keputusan']);
        $approved = $factory->applicationForm($booking->fresh());
        $this->assertSame($originalName, $approved['chair_name']);
        $this->assertSame('Wakil Ketua Organisasi', $approved['chair_title']);
        $this->assertSame('approved', $approved['chair_status']);
        $this->assertSame($originalHash, hash('sha256', Storage::disk('local')->get($historical->file_path)));

        $first->update(['approver_id' => $this->applicant->id, 'position_snapshot' => 'chair']);
        $unsafe = $factory->applicationForm($booking->fresh());
        $this->assertNull($unsafe['chair_name']);
        $this->assertNotSame('approved', $unsafe['chair_status']);
        $this->assertStringNotContainsString('DISETUJUI DIGITAL', OfficialPdf::applicationForm($unsafe));
    }

    public function test_rejection_and_revision_keep_previous_decisions_and_restart_at_new_version(): void
    {
        $actors = $this->approverMap();
        OrganizationMandate::create(['organization_id' => $this->organization->id,
            'recipient_id' => $this->applicant->id, 'kind' => 'period', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $this->admin->id, 'verified_at' => now()]);
        $booking = $this->booking();
        $first = $booking->approvals()->firstOrFail();
        $this->actingAs($actors[OrganizationApprovalService::CHAIR])->postJson(route('approval.process', $first),
            ['status' => 'revision', 'notes' => 'Ubah tujuan kegiatan'])->assertOk();
        $this->assertSame('revision_required', $booking->fresh()->status);
        $this->assertSame('revision', $first->fresh()->status);
        $this->workflow->restartAfterRevision($booking, $this->applicant,
            ['event_name' => 'Seminar Organisasi Revisi', 'purpose' => 'Kegiatan mahasiswa', 'event_description' => 'Uraian baru']);
        $this->assertSame(2, $booking->fresh()->document_version);
        $this->assertSame(10, $booking->approvals()->count());
        $this->assertSame('revision', $first->fresh()->status);
        $this->assertFalse($this->workflow->isComplete($booking->fresh()));
        $this->actingAs($actors[OrganizationApprovalService::CHAIR])
            ->postJson(route('approval.process', $first), ['status' => 'approved'])->assertStatus(409);
        $current = $booking->approvals()->where('document_version', 2)->firstOrFail();
        $this->actingAs($actors[OrganizationApprovalService::CHAIR])->postJson(route('approval.process', $current),
            ['status' => 'rejected', 'notes' => 'Tidak layak'])->assertOk();
        $this->assertSame('rejected', $booking->fresh()->status);
        $this->assertNull(app(PermitService::class)->issueIfReady($booking));
    }

    public function test_legacy_approvals_cannot_issue_permit_and_reconciliation_needs_verified_mandate(): void
    {
        $booking = $this->booking(false);
        BookingApproval::create(['booking_id' => $booking->id, 'role_name' => 'advisor',
            'step_name' => 'Persetujuan Pembina Lama', 'step_order' => 1, 'status' => 'approved',
            'approver_id' => $this->admin->id, 'decided_at' => now()]);
        $this->assertFalse($this->workflow->isCanonical($booking));
        $booking->update(['status' => 'approved', 'approved_at' => now()]);
        $this->assertNull(app(PermitService::class)->issueIfReady($booking));
        $oldPermit = BookingDocument::create(['booking_id' => $booking->id, 'document_type' => 'surat_izin',
            'original_name' => 'izin-lama.pdf', 'file_path' => 'private/izin-lama.pdf', 'uploaded_by' => $this->admin->id]);
        Storage::disk('local')->put($oldPermit->file_path, '%PDF-1.4 obsolete');
        $this->actingAs($this->admin)->get(route('booking.documents.download', $oldPermit))->assertForbidden();
        $booking->update(['status' => 'submitted', 'approved_at' => null]);
        $this->actingAs($this->admin)->post(route('organization.approvals.reconcile', $booking))
            ->assertSessionHasErrors('mandate');
        OrganizationMandate::create(['organization_id' => $this->organization->id,
            'recipient_id' => $this->applicant->id, 'kind' => 'period', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $this->admin->id, 'verified_at' => now()]);
        $this->actingAs($this->admin)->post(route('organization.approvals.reconcile', $booking))->assertRedirect();
        $this->assertSame(2, $booking->fresh()->document_version);
        $this->assertTrue($this->workflow->isCanonical($booking->fresh()));
        $this->assertSame(6, $booking->approvals()->count());
        $this->assertSame('approved', $booking->approvals()->whereNull('document_version')->firstOrFail()->status);
    }

    public function test_facility_configuration_adds_wadir_ii_as_last_required_stage(): void
    {
        $this->facility->update(['requires_payment' => true, 'rental_price' => 1000000]);
        config()->set('sifora.organization_wadir_ii_facility_codes', [$this->facility->code]);
        $actors = $this->approverMap();
        $wadir = $this->user('leadership');
        $this->position($wadir, 'wadir_ii');
        $booking = $this->booking();
        $booking->update(['price_amount' => 1000000]);
        $this->assertSame(6, $booking->approvals()->count());
        config()->set('sifora.organization_wadir_ii_facility_codes', []);
        $this->assertTrue($this->workflow->isCanonical($booking->fresh()));
        foreach ($booking->approvals()->where('step_order', '<=', 5)->get() as $approval) {
            if ($approval->role_name === OrganizationApprovalService::WADIR_III) {
                $this->actingAs($wadir)->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertForbidden();
            }
            $this->actingAs($actors[$approval->role_name])->postJson(route('approval.process', $approval), ['status' => 'approved'])->assertOk();
        }
        $this->assertSame('under_review', $booking->fresh()->status);
        $this->assertNull(app(PermitService::class)->issueIfReady($booking));
        $last = $booking->approvals()->where('step_order', 6)->firstOrFail();
        $this->actingAs($actors[OrganizationApprovalService::WADIR_III])
            ->postJson(route('approval.process', $last), ['status' => 'approved'])->assertForbidden();
        $this->actingAs($wadir)->postJson(route('approval.process', $last), ['status' => 'approved'])->assertOk();
        $this->assertTrue($this->workflow->isComplete($booking->fresh()));
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame('0.00', $booking->fresh()->price_amount);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('rental_invoices', 0);
        $this->assertNotNull(app(PermitService::class)->issueIfReady($booking));
    }

    public function test_wadir_appointments_expire_or_revoke_without_cross_stage_authority(): void
    {
        config()->set('sifora.organization_wadir_ii_facility_codes', [$this->facility->code]);
        $booking = $this->booking();
        $wadiv = $this->user('leadership');
        $wadir = $this->user('leadership');
        $thirdPosition = $this->position($wadiv, 'wadir_iii');
        $secondPosition = $this->position($wadir, 'wadir_ii');
        $third = $booking->approvals()->where('role_name', OrganizationApprovalService::WADIR_III)->firstOrFail();
        $second = $booking->approvals()->where('role_name', OrganizationApprovalService::WADIR_II)->firstOrFail();

        $this->assertSame('wadir_iii', $this->workflow->actingPosition($third, $wadiv));
        $this->assertSame('wadir_ii', $this->workflow->actingPosition($second, $wadir));
        $this->assertNull($this->workflow->actingPosition($second, $wadiv));
        $this->assertNull($this->workflow->actingPosition($third, $wadir));

        $thirdPosition->update(['ends_on' => now()->subDay()]);
        $this->assertNull($this->workflow->actingPosition($third, $wadiv));
        $secondPosition->update(['revoked_at' => now(), 'revoked_by' => $this->admin->id]);
        $this->assertNull($this->workflow->actingPosition($second, $wadir));
    }

    public function test_priced_facility_is_free_for_organization_after_all_approvals(): void
    {
        $this->facility->update(['requires_payment' => true, 'rental_price' => 1000000]);
        $actors = $this->approverMap();
        $booking = $this->booking();
        $booking->update(['price_amount' => 1000000]);
        foreach ($booking->approvals()->orderBy('step_order')->get() as $approval) {
            $this->actingAs($actors[$approval->role_name])->postJson(route('approval.process', $approval),
                ['status' => 'approved'])->assertOk();
        }
        $this->assertSame('approved', $booking->fresh()->status);
        $this->assertSame('0.00', $booking->fresh()->price_amount);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('rental_invoices', 0);
        $this->assertNotNull(app(PermitService::class)->issueIfReady($booking));
    }

    public function test_public_verification_rejects_incomplete_organization_and_hides_private_identity(): void
    {
        $booking = $this->booking();
        $token = Str::random(32);
        GeneratedDocument::create(['booking_id' => $booking->id, 'document_number' => 'TEST/'.$booking->booking_code,
            'document_type' => 'Surat Izin Peminjaman Sarana', 'file_path' => 'private/test.pdf',
            'verification_token_hash' => hash('sha256', $token), 'generated_at' => now()]);
        $this->getJson(route('document.verify', Str::random(32)))->assertNotFound();
        $this->getJson(route('document.verify', $token))->assertStatus(409)->assertJsonPath('status', 'invalid')
            ->assertDontSee($this->applicant->name)->assertDontSee($this->applicant->login_id);
    }

    public function test_internal_booking_cannot_enter_payment_status_or_change_applicant_identity(): void
    {
        $booking = $this->booking();
        try {
            app(BookingWorkflowService::class)->changeStatus($booking, 'awaiting_payment');
            $this->fail('Tahap pembayaran mahasiswa harus ditolak.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $this->assertSame('submitted', $booking->fresh()->status);
        $this->expectException(\LogicException::class);
        $booking->update(['applicant_type' => 'external']);
    }

    public function test_reminder_recipients_follow_scoped_organization_authority_without_stage_roles(): void
    {
        $booking = $this->booking();
        $approval = $booking->approvals()->orderBy('step_order')->firstOrFail();
        $approval->update(['deadline_at' => now()->subHour()]);
        $chair = $this->user('student');
        $chair->forceFill(['email' => 'chair@example.test'])->save();
        $this->position($chair, 'chair', $this->organization);
        $unrelated = $this->user('student');
        OrganizationMember::create(['organization_id' => $this->organization->id,
            'user_id' => $unrelated->id, 'position' => 'Anggota', 'is_active' => true]);
        $this->assertFalse(Role::where('name', 'organization_chair')->exists());
        $this->assertTrue($this->workflow->isCanonical($booking->fresh()));
        $this->assertNotNull($this->workflow->actingPosition($approval->fresh(), $chair->fresh()));
        $this->assertSame('chair@example.test', $chair->fresh()->email);
        $resolver = app(ApprovalRecipientResolver::class);
        $this->assertSame([$chair->id], $resolver->recipients($approval->fresh())->pluck('id')->all());

        $chairPosition = OrganizationPosition::where('user_id', $chair->id)->firstOrFail();
        $chairPosition->update(['revoked_at' => now()]);
        $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
        $chairPosition->update(['revoked_at' => null, 'ends_on' => now()->subDay()]);
        $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
        $chairPosition->update(['ends_on' => now()->addMonth()]);

        $chair->update(['account_status' => 'inactive']);
        $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
        $chair->update(['account_status' => 'active']);

        $booking->update(['document_version' => 2]);
        $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
        $booking->update(['document_version' => 1, 'status' => 'cancelled']);
        $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
    }

    public function test_reminder_recipients_skip_future_steps_and_unknown_stages(): void
    {
        $booking = $this->booking();
        $chairApproval = $booking->approvals()->orderBy('step_order')->firstOrFail();
        $bemApproval = $booking->approvals()->where('role_name', OrganizationApprovalService::BEM)->firstOrFail();
        $bem = $this->user('student');
        $bem->forceFill(['email' => 'bem@example.test'])->save();
        $this->position($bem, 'bem_president');
        $resolver = app(ApprovalRecipientResolver::class);

        $this->assertTrue($resolver->recipients($bemApproval)->isEmpty());
        $chairApproval->update(['status' => 'approved', 'approver_id' => $this->admin->id, 'decided_at' => now()]);
        $advisorApproval = $booking->approvals()->where('role_name', OrganizationApprovalService::ADVISOR)->firstOrFail();
        $advisorApproval->update(['status' => 'approved', 'approver_id' => $this->admin->id, 'decided_at' => now()]);
        $bemApproval->update(['status' => 'pending', 'assigned_at' => now(), 'deadline_at' => now()->subHour()]);
        $this->assertSame([$bem->id], $resolver->recipients($bemApproval->fresh())->pluck('id')->all());
        $bemApproval->update(['status' => 'approved']);
        $this->assertTrue($resolver->recipients($bemApproval->fresh())->isEmpty());
        $bemApproval->update(['status' => 'pending', 'role_name' => 'unknown_stage']);
        $this->assertTrue($resolver->recipients($bemApproval->fresh())->isEmpty());
    }

    public function test_chair_reminder_respects_allowlist_and_repeated_job_execution(): void
    {
        $booking = $this->booking();
        $approval = $booking->approvals()->orderBy('step_order')->firstOrFail();
        $approval->update(['deadline_at' => now()->subHour(), 'reminder_count' => 1]);
        $chair = $this->user('student');
        $chair->forceFill(['email' => 'chair.reminder@example.test'])->save();
        $this->position($chair, 'chair', $this->organization);
        $unrelated = $this->user('student');
        $unrelated->forceFill(['email' => 'unrelated@example.test'])->save();

        config(['sifora.email_recipient_mode' => 'allowlist', 'sifora.email_allowlist_enforced' => true,
            'sifora.email_allowlist' => []]);
        $job = new SendApprovalReminderJob($approval->id);
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertNothingSent();

        config(['sifora.email_recipient_mode' => 'dynamic']);
        $job->handle(app(ApprovalRecipientResolver::class));
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($chair, ApprovalReminder::class, 1);
        Notification::assertNotSentTo($unrelated, ApprovalReminder::class);
        $this->assertFalse(Role::where('name', 'organization_chair')->exists());

        $booking->update(['status' => 'cancelled']);
        $approval->update(['reminder_count' => 2]);
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($chair, ApprovalReminder::class, 1);

        $booking->update(['status' => 'under_review']);
        $chairPosition = OrganizationPosition::where('user_id', $chair->id)->firstOrFail();
        $chairPosition->update(['revoked_at' => now()]);
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($chair, ApprovalReminder::class, 1);

        $chairPosition->update(['revoked_at' => null]);
        $approval->update(['status' => 'approved']);
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($chair, ApprovalReminder::class, 1);

        $approval->update(['status' => 'pending']);
        $booking->update(['document_version' => 2]);
        $job->handle(app(ApprovalRecipientResolver::class));
        Notification::assertSentTo($chair, ApprovalReminder::class, 1);
    }

    public function test_maintenance_schedules_actionable_reminder_only_once_during_cooldown(): void
    {
        $booking = $this->booking();
        $approval = $booking->approvals()->orderBy('step_order')->firstOrFail();
        $approval->update(['deadline_at' => now()->subHours(25)]);
        $chair = $this->user('student');
        $chair->forceFill(['email' => 'chair.schedule@example.test'])->save();
        $this->position($chair, 'chair', $this->organization);

        $this->artisan('sarana:maintenance')->assertExitCode(0);
        $this->assertSame(1, $approval->fresh()->reminder_count);
        $this->assertNotNull($approval->fresh()->last_reminded_at);
        $this->assertNotNull($approval->fresh()->escalated_at);
        $this->assertDatabaseHas('activity_logs', ['subject_id' => $booking->id,
            'action' => 'approval.reminder_scheduled']);

        $this->artisan('sarana:maintenance')->assertExitCode(0);
        $this->assertSame(1, $approval->fresh()->reminder_count);

        $booking->update(['status' => 'cancelled']);
        $approval->update(['last_reminded_at' => now()->subDays(2)]);
        $this->artisan('sarana:maintenance')->assertExitCode(0);
        $this->assertSame(1, $approval->fresh()->reminder_count);
    }

    public function test_reminder_recipients_require_scoped_advisor_and_wadir_appointments(): void
    {
        config()->set('sifora.organization_wadir_ii_facility_codes', [$this->facility->code]);
        $actors = $this->approverMap();
        $wadirII = $this->user('leadership');
        $this->position($wadirII, 'wadir_ii');
        foreach ($actors as $actor) {
            $actor->forceFill(['email' => $actor->login_id.'@example.test'])->save();
        }
        $wadirII->forceFill(['email' => 'wadir.ii@example.test'])->save();
        $otherOrganization = Organization::create(['name' => 'Organisasi Lain', 'is_active' => true]);
        $otherAdvisor = $this->user('advisor');
        $otherAdvisor->forceFill(['email' => 'advisor.other@example.test'])->save();
        $this->position($otherAdvisor, 'advisor', $otherOrganization);

        $booking = $this->booking();
        $resolver = app(ApprovalRecipientResolver::class);
        $rows = $booking->approvals()->orderBy('step_order')->get();
        $expected = [
            OrganizationApprovalService::CHAIR => $actors[OrganizationApprovalService::CHAIR]->id,
            OrganizationApprovalService::ADVISOR => $actors[OrganizationApprovalService::ADVISOR]->id,
            OrganizationApprovalService::BEM => $actors[OrganizationApprovalService::BEM]->id,
            OrganizationApprovalService::WADIR_III => $actors[OrganizationApprovalService::WADIR_III]->id,
            OrganizationApprovalService::BAU => $actors[OrganizationApprovalService::BAU]->id,
            OrganizationApprovalService::WADIR_II => $wadirII->id,
        ];
        foreach ($rows as $approval) {
            $approval->update(['status' => 'pending', 'assigned_at' => now(), 'deadline_at' => now()->subHour()]);
            $this->assertSame([$expected[$approval->role_name]],
                $resolver->recipients($approval->fresh())->pluck('id')->all(), $approval->role_name);
            if ($approval->role_name === OrganizationApprovalService::ADVISOR) {
                $appointment = OrganizationPosition::where('user_id', $expected[$approval->role_name])->firstOrFail();
                $appointment->update(['revoked_at' => now()]);
                $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
                $appointment->update(['revoked_at' => null]);
            }
            if ($approval->role_name === OrganizationApprovalService::WADIR_III) {
                $appointment = OrganizationPosition::where('user_id', $expected[$approval->role_name])->firstOrFail();
                $appointment->update(['ends_on' => now()->subDay()]);
                $this->assertTrue($resolver->recipients($approval->fresh())->isEmpty());
                $appointment->update(['ends_on' => now()->addMonth()]);
            }
            $approval->update(['status' => 'approved', 'decided_at' => now(),
                'approver_id' => $expected[$approval->role_name]]);
        }
    }
}


