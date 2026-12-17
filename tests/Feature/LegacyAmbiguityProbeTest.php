<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\OrganizationApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LegacyAmbiguityProbeTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_legacy_evidence_blocks_primary_chair_decision(): void
    {
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('bau', 'web');
        Notification::fake();
        $admin = User::factory()->create(['account_status' => 'active']);
        $admin->assignRole('bau');
        $applicant = User::factory()->create(['account_status' => 'active']);
        $applicant->assignRole('student');
        $reviewer = User::factory()->create(['account_status' => 'active']);
        $reviewer->assignRole('student');
        $organization = Organization::create(['name' => 'Organisasi Legacy Sintetis', 'is_active' => true]);
        foreach ([$applicant, $reviewer] as $member) {
            OrganizationMember::create(['organization_id' => $organization->id,
                'user_id' => $member->id, 'position' => 'ketua', 'is_active' => true]);
        }
        OrganizationPosition::create(['organization_id' => $organization->id,
            'user_id' => $reviewer->id, 'position' => 'chair',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $admin->id]);
        $category = FacilityCategory::create(['name' => 'Kategori Legacy Sintetis']);
        $facility = Facility::create(['facility_category_id' => $category->id,
            'code' => 'LEGACY-PROBE', 'name' => 'Ruang Legacy Sintetis',
            'capacity' => 30, 'status' => Facility::STATUS_ACTIVE,
            'allow_external' => false, 'requires_payment' => false]);
        $booking = Booking::create(['booking_code' => 'LEGACY-AMBIGUOUS-PROBE',
            'user_id' => $applicant->id, 'organization_id' => $organization->id,
            'facility_id' => $facility->id, 'applicant_type' => 'organization',
            'event_name' => 'Rapat Sintetis', 'purpose' => 'Uji audit',
            'start_at' => now()->addWeek(), 'end_at' => now()->addWeek()->addHours(2),
            'status' => 'submitted', 'submitted_at' => null, 'document_version' => 1]);
        $workflow = app(OrganizationApprovalService::class);
        $workflow->initialize($booking);
        $approval = $booking->approvals()->orderBy('step_order')->firstOrFail();

        $this->assertArrayNotHasKey('applicant_chair_at_submission', $booking->fresh()->organization_snapshot);
        $this->assertNull($booking->fresh()->submitted_at);
        $this->assertSame('unresolved', $workflow->chairReviewerRequirement($booking->fresh()));
        $this->assertNull($workflow->actingPosition($approval->fresh(), $reviewer));
        $this->assertFalse($workflow->canDecide($approval->fresh(), $reviewer));
        $this->actingAs($reviewer)->postJson(route('approval.process', $approval),
            ['status' => 'approved'])->assertStatus(409);
        $this->assertSame('pending', $approval->fresh()->status);
    }
}
