<?php

namespace Tests\Feature\Booking;

use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\OrganizationApprovalService;
use App\Services\Booking\PermitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 4 supplementary tests covering spec §11 scenarios not addressed by
 * OrganizationApprovalWorkflowTest or OrganizationAuthorityTest.
 *
 * Tests 1–9 of spec §11 are covered by the existing tests.
 * This file covers scenarios 10–13 (spec §11):
 *   10. Personal student booking uses normal workflow (not org canonical).
 *   11. External booking unaffected (personal/external workflow unchanged).
 *   12. Leadership dashboard shows wadir_iii/wadir_ii org queue items.
 *   13. BAU sidebar navigation includes "Persetujuan Organisasi" link.
 */
class Phase4OrganizationApprovalTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['student', 'advisor', 'leadership', 'bau', 'external'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        Notification::fake();
        Storage::fake('local');
    }

    private function user(string $role): \App\Models\User
    {
        $this->sequence++;
        $user = \App\Models\User::create([
            'name' => 'Akun Uji ' . $this->sequence,
            'login_id' => 'PHASE4-' . $this->sequence,
            'password' => 'test-password',
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);
        return $user;
    }

    private function facility(string $code = 'PHASE4-ROOM'): Facility
    {
        $category = FacilityCategory::firstOrCreate(['name' => 'Kategori Fase 4']);
        return Facility::firstOrCreate(['code' => $code], [
            'facility_category_id' => $category->id,
            'name' => 'Ruang ' . $code,
            'capacity' => 50,
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => false,
            'maintenance_duration_minutes' => 30,
        ]);
    }

    // ─── Scenario 10 ───────────────────────────────────────────────────────────
    // Personal student booking MUST NOT use OrganizationApprovalService::initialize.
    // It should go through the fallback (BAU → leadership) steps, NOT org canonical.

    public function test_personal_student_booking_uses_fallback_workflow_not_org_canonical(): void
    {
        $student = $this->user('student');
        $bau = $this->user('bau');
        $facility = $this->facility('PHASE4-PERSONAL');

        // Create a personal (non-organization) booking
        $booking = Booking::create([
            'booking_code' => 'PERSONAL-' . $this->sequence,
            'user_id' => $student->id,
            'organization_id' => null,
            'facility_id' => $facility->id,
            'applicant_type' => 'student',
            'event_name' => 'Acara Pribadi',
            'purpose' => 'Keperluan akademik pribadi',
            'start_at' => now()->addWeeks(3),
            'end_at' => now()->addWeeks(3)->addHours(2),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
        ]);

        // Initialize via BookingWorkflowService (as the wizard would call it)
        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $student);

        $approvals = $booking->approvals()->orderBy('step_order')->get();

        // Must NOT have org canonical roles
        $this->assertNotContains(OrganizationApprovalService::CHAIR, $approvals->pluck('role_name')->all());
        $this->assertNotContains(OrganizationApprovalService::BEM, $approvals->pluck('role_name')->all());
        $this->assertNotContains(OrganizationApprovalService::WADIR_III, $approvals->pluck('role_name')->all());

        // Must have standard personal fallback: bau → leadership
        $this->assertSame('bau', $approvals->first()->role_name);
        $this->assertSame('pending', $approvals->first()->status);

        // isCanonical must return false (not an org booking)
        $this->assertFalse(app(OrganizationApprovalService::class)->isCanonical($booking));

        // Permit should be blocked (not an org booking with complete org approval)
        $this->assertNull(app(PermitService::class)->issueIfReady($booking));
    }

    // ─── Scenario 11 ───────────────────────────────────────────────────────────
    // External booking unaffected: uses BAU → (optional advisor) → leadership.
    // OrganizationApprovalService is never involved.

    public function test_external_booking_uses_external_workflow_unaffected_by_org_canonical(): void
    {
        $externalUser = $this->user('external');
        $facility = $this->facility('PHASE4-EXT');

        $booking = Booking::create([
            'booking_code' => 'EXT-' . $this->sequence,
            'user_id' => $externalUser->id,
            'organization_id' => null,
            'partner_organization_id' => null,
            'facility_id' => $facility->id,
            'applicant_type' => 'external',
            'event_name' => 'Acara Eksternal',
            'purpose' => 'Kegiatan eksternal kampus',
            'start_at' => now()->addWeeks(4),
            'end_at' => now()->addWeeks(4)->addHours(3),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
        ]);

        app(BookingWorkflowService::class)->initializeBookingWorkflow($booking, $externalUser);

        $approvals = $booking->approvals()->orderBy('step_order')->get();

        // External without partner: BAU → leadership
        $roleNames = $approvals->pluck('role_name')->all();
        $this->assertSame('bau', $roleNames[0]);
        $this->assertSame('leadership', $roleNames[count($roleNames) - 1]);

        // No org canonical roles
        $this->assertNotContains(OrganizationApprovalService::CHAIR, $roleNames);
        $this->assertNotContains(OrganizationApprovalService::BEM, $roleNames);
        $this->assertNotContains(OrganizationApprovalService::WADIR_III, $roleNames);

        // isCanonical is not meaningful for external; just confirms no org canonical rows
        $this->assertFalse(app(OrganizationApprovalService::class)->isCanonical($booking));
    }

    // ─── Scenario 12 ───────────────────────────────────────────────────────────
    // Leadership dashboard shows wadir_iii pending org approvals.

    public function test_leadership_dashboard_shows_wadir_iii_pending_org_approval(): void
    {
        $admin = $this->user('bau');
        $applicant = $this->user('student');
        $organization = Organization::create(['name' => 'UKM Fase 4', 'is_active' => true]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $applicant->id,
            'position' => 'Anggota', 'is_active' => true]);
        $facility = $this->facility('PHASE4-LDR');

        // Set up all canonical approvers
        $chair = $this->user('student');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $chair->id,
            'position' => 'ketua', 'is_active' => true]);
        OrganizationPosition::create(['user_id' => $chair->id, 'organization_id' => $organization->id,
            'position' => 'chair', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $admin->id]);
        $advisor = $this->user('advisor');
        OrganizationPosition::create(['user_id' => $advisor->id, 'organization_id' => $organization->id,
            'position' => 'advisor', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $admin->id]);
        $bem = $this->user('student');
        OrganizationPosition::create(['user_id' => $bem->id, 'organization_id' => null,
            'position' => 'bem_president', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $admin->id]);
        $wadir = $this->user('leadership');
        OrganizationPosition::create(['user_id' => $wadir->id, 'organization_id' => null,
            'position' => 'wadir_iii', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $admin->id]);

        $booking = Booking::create([
            'booking_code' => 'LDR-QUEUE-' . $this->sequence,
            'user_id' => $applicant->id,
            'organization_id' => $organization->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Seminar Kepemimpinan',
            'purpose' => 'Kegiatan mahasiswa',
            'start_at' => now()->addWeeks(3),
            'end_at' => now()->addWeeks(3)->addHours(2),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
            'organization_snapshot' => ['applicant_chair_at_submission' => false,
                'applicant_bem_president_at_submission' => false],
        ]);
        app(OrganizationApprovalService::class)->initialize($booking);

        // Advance through steps 1 (chair), 2 (advisor), 3 (bem) → step 4 (wadir_iii) becomes pending
        $approvals = $booking->approvals()->orderBy('step_order')->get();
        $orgSvc = app(OrganizationApprovalService::class);
        $orgSvc->process($approvals[0], $chair, 'approved', null);
        $orgSvc->process($approvals[1], $advisor, 'approved', null);
        $orgSvc->process($approvals[2], $bem, 'approved', null);

        // Wadir III step is now pending
        $wadirApproval = $booking->approvals()->where('role_name', OrganizationApprovalService::WADIR_III)->first();
        $this->assertSame('pending', $wadirApproval->status);
        $this->assertTrue($orgSvc->canDecide($wadirApproval->fresh(), $wadir));

        // Leadership dashboard must show this approval (via route)
        $response = $this->actingAs($wadir)->get(route('leadership.dashboard'));
        $response->assertOk();
        // The approval queue must contain the pending wadir_iii item
        $this->assertGreaterThan(0, $response->viewData('pendingLeadershipCount'));
    }

    // ─── Scenario 13 ───────────────────────────────────────────────────────────
    // BAU sidebar navigation renders "Persetujuan Organisasi" link.

    public function test_bau_navigation_includes_persetujuan_organisasi_link(): void
    {
        $bau = $this->user('bau');
        $response = $this->actingAs($bau)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('Persetujuan Organisasi');
        $response->assertSee(route('organization.approvals.index'));
    }

    // ─── Scenario 14 (bonus): permit cannot be issued without complete org approval ──

    public function test_permit_blocked_without_complete_canonical_approval(): void
    {
        $admin = $this->user('bau');
        $applicant = $this->user('student');
        $organization = Organization::create(['name' => 'UKM Permit Block Test', 'is_active' => true]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $applicant->id,
            'position' => 'Anggota', 'is_active' => true]);
        $facility = $this->facility('PHASE4-PERMIT');

        $booking = Booking::create([
            'booking_code' => 'ORG-PERMIT-' . $this->sequence,
            'user_id' => $applicant->id,
            'organization_id' => $organization->id,
            'facility_id' => $facility->id,
            'applicant_type' => 'organization',
            'event_name' => 'Acara Izin Test',
            'purpose' => 'Test larangan izin sebelum approval lengkap',
            'start_at' => now()->addWeeks(2),
            'end_at' => now()->addWeeks(2)->addHours(2),
            'status' => 'submitted',
            'submitted_at' => now(),
            'document_version' => 1,
        ]);
        app(OrganizationApprovalService::class)->initialize($booking);

        // Manually mark booking as approved WITHOUT completing canonical steps
        $booking->update(['status' => 'approved', 'approved_at' => now()]);

        // PermitService must refuse to issue (org booking, not canonical-complete)
        $permitService = app(PermitService::class);
        $result = $permitService->issueIfReady($booking->fresh());
        $this->assertNull($result, 'Surat Izin TIDAK boleh terbit sebelum semua persetujuan organisasi selesai.');
        $this->assertDatabaseCount('generated_documents', 0);
    }
}
