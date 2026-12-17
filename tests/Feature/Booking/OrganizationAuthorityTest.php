<?php

namespace Tests\Feature\Booking;

use App\Models\Organization;
use App\Models\OrganizationMandate;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\OrganizationTerm;
use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Support\FacilityAvailability;
use App\Policies\BookingPolicy;
use App\Models\User;
use App\Services\Booking\OrganizationAuthorityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('internal')]
class OrganizationAuthorityTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_mandate_requires_active_term_membership_and_no_revocation(): void
    {
        Role::findOrCreate('student', 'web');
        $student = User::create(['name' => 'Mahasiswa Uji', 'login_id' => 'TEST-NIM-1', 'password' => 'test-password', 'account_status' => 'active']);
        $student->assignRole('student');
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-1', 'password' => 'test-password', 'account_status' => 'active']);
        $organization = Organization::create(['name' => 'Organisasi Uji', 'type' => 'student_organization', 'is_active' => true]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $student->id, 'position' => 'Anggota', 'is_active' => true]);
        $term = OrganizationTerm::create(['organization_id' => $organization->id, 'label' => 'Periode Uji', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(), 'is_active' => true]);
        $mandate = OrganizationMandate::create([
            'organization_id' => $organization->id, 'organization_term_id' => $term->id,
            'recipient_id' => $student->id, 'kind' => 'period', 'status' => 'verified',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'verified_by' => $admin->id, 'verified_at' => now(),
        ]);

        $service = app(OrganizationAuthorityService::class);
        $this->assertSame($mandate->id, $service->validMandate($student, $organization->id, null, now())?->id);
        $mandate->update(['revoked_at' => now(), 'revoked_by' => $admin->id]);
        $this->assertNull($service->validMandate($student, $organization->id, null, now()));
    }

    public function test_position_scope_and_dates_are_enforced(): void
    {
        $student = User::create(['name' => 'Ketua Uji', 'login_id' => 'TEST-KETUA-1', 'password' => 'test-password', 'account_status' => 'active']);
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-2', 'password' => 'test-password', 'account_status' => 'active']);
        $first = Organization::create(['name' => 'Organisasi A', 'is_active' => true]);
        $second = Organization::create(['name' => 'Organisasi B', 'is_active' => true]);
        Role::findOrCreate('student', 'web');
        $student->assignRole('student');
        OrganizationMember::create(['organization_id' => $first->id, 'user_id' => $student->id,
            'position' => 'ketua', 'is_active' => true]);
        OrganizationPosition::create([
            'organization_id' => $first->id, 'user_id' => $student->id,
            'position' => 'chair', 'starts_on' => now()->subDay(), 'ends_on' => now()->addDay(),
            'recorded_by' => $admin->id,
        ]);

        $service = app(OrganizationAuthorityService::class);
        $this->assertTrue($service->hasPosition($student, 'chair', $first->id, now()));
        $this->assertFalse($service->hasPosition($student, 'chair', $second->id, now()));
        $this->assertFalse($service->hasPosition($student, 'chair', $first->id, now()->addDays(2)));
    }

    public function test_only_bau_can_record_a_term_and_the_change_is_audited(): void
    {
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('bau', 'web');
        Role::findOrCreate('advisor', 'web');
        Role::findOrCreate('leadership', 'web');
        $student = User::create(['name' => 'Mahasiswa Uji', 'login_id' => 'TEST-NIM-2', 'password' => 'test-password', 'account_status' => 'active', 'email_verified_at' => now(), 'must_change_password' => false]);
        $student->assignRole('student');
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-3', 'password' => 'test-password', 'account_status' => 'active', 'email_verified_at' => now(), 'must_change_password' => false]);
        $admin->assignRole('bau');
        $organization = Organization::create(['name' => 'Organisasi Uji', 'is_active' => true]);
        $payload = ['organization_id' => $organization->id, 'label' => '2026/2027', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addYear()->toDateString()];

        $this->actingAs($student)->post(route('admin.organizations.authorities.terms.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('organization_terms', 0);
        $this->actingAs($admin)->post(route('admin.organizations.authorities.terms.store'), $payload)->assertRedirect();
        $this->assertDatabaseHas('organization_terms', ['organization_id' => $organization->id, 'label' => '2026/2027']);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'action' => 'organization.term.created']);
        $term = OrganizationTerm::where('organization_id', $organization->id)->sole();
        $this->post(route('admin.organizations.authorities.terms.store'), array_replace($payload, ['label' => 'Tumpang tindih']))->assertSessionHasErrors('starts_on');
        $this->post(route('admin.organizations.authorities.terms.close', $term))->assertRedirect();
        $this->assertDatabaseHas('organization_terms', ['id' => $term->id, 'is_active' => false]);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $admin->id, 'action' => 'organization.term.closed']);
        $this->get(route('admin.organizations.authorities.index'))->assertOk()->assertSee('Kewenangan Organisasi');
    }

    public function test_member_draft_does_not_hold_a_facility_slot(): void
    {
        Role::findOrCreate('student', 'web');
        $student = User::create(['name' => 'Mahasiswa Uji', 'login_id' => 'TEST-NIM-3', 'password' => 'test-password', 'account_status' => 'active', 'email_verified_at' => now(), 'must_change_password' => false]);
        $student->assignRole('student');
        $organization = Organization::create(['name' => 'Organisasi Uji', 'is_active' => true]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $student->id, 'position' => 'Anggota', 'is_active' => true]);
        $this->actingAs($student)->get(route('student.organization-drafts.index'))->assertOk()->assertSee('Draf Pengajuan Organisasi');
        $category = FacilityCategory::create(['name' => 'Kategori Draf']);
        $facility = Facility::create(['facility_category_id' => $category->id, 'code' => 'TEST-DRAFT', 'name' => 'Ruang Uji Draf', 'status' => Facility::STATUS_ACTIVE, 'capacity' => 100, 'allow_external' => false, 'requires_payment' => false]);
        $date = now()->addDays(10)->toDateString();
        $payload = ['organization_id' => $organization->id, 'facility_id' => $facility->id,
            'event_name' => 'Kegiatan Organisasi', 'purpose' => 'Rapat persiapan organisasi',
            'participant_count' => 20, 'booking_date' => $date, 'start_time' => '09:00', 'end_time' => '11:00'];

        $this->actingAs($student)->post(route('student.organization-drafts.store'), $payload)->assertRedirect();
        $draft = Booking::where('user_id', $student->id)->sole();
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->submitted_at);
        $this->assertCount(0, $draft->approvals);
        $this->assertNull(FacilityAvailability::reason($facility, $draft->start_at, $draft->end_at));
        $other = User::create(['name' => 'Ketua Lain', 'login_id' => 'TEST-NIM-6', 'password' => 'test-password', 'account_status' => 'active']);
        $other->assignRole('student');
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $other->id, 'position' => 'ketua', 'is_active' => true]);
        $this->assertFalse(app(BookingPolicy::class)->view($other, $draft));
    }

    public function test_bau_can_verify_event_mandate_only_for_matching_draft(): void
    {
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('bau', 'web');
        $student = User::create(['name' => 'Mahasiswa Uji', 'login_id' => 'TEST-NIM-4', 'password' => 'test-password', 'account_status' => 'active', 'email_verified_at' => now(), 'must_change_password' => false]);
        $student->assignRole('student');
        $other = User::create(['name' => 'Mahasiswa Lain', 'login_id' => 'TEST-NIM-5', 'password' => 'test-password', 'account_status' => 'active', 'email_verified_at' => now(), 'must_change_password' => false]);
        $other->assignRole('student');
        $admin = User::create(['name' => 'Admin Uji', 'login_id' => 'TEST-BAU-4', 'password' => 'test-password', 'account_status' => 'active', 'email_verified_at' => now(), 'must_change_password' => false]);
        $admin->assignRole('bau');
        $organization = Organization::create(['name' => 'Organisasi Uji', 'is_active' => true]);
        foreach ([$student, $other] as $person) {
            OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $person->id, 'position' => 'Anggota', 'is_active' => true]);
        }
        $category = FacilityCategory::create(['name' => 'Kategori Mandat']);
        $facility = Facility::create(['facility_category_id' => $category->id, 'code' => 'TEST-MANDATE', 'name' => 'Ruang Uji Mandat', 'status' => Facility::STATUS_ACTIVE, 'capacity' => 100, 'allow_external' => false, 'requires_payment' => false]);
        $draft = Booking::create(['booking_code' => 'DRF-TEST-MANDATE', 'user_id' => $student->id, 'organization_id' => $organization->id,
            'facility_id' => $facility->id, 'applicant_type' => 'organization', 'event_name' => 'Rapat Mandat',
            'start_at' => now()->addDays(10), 'end_at' => now()->addDays(10)->addHours(2), 'status' => 'draft']);
        $payload = ['organization_id' => $organization->id, 'recipient_id' => $other->id, 'booking_id' => $draft->id,
            'kind' => 'event', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(), 'basis' => 'Konfirmasi pengurus organisasi'];

        $this->actingAs($admin)->post(route('admin.organizations.authorities.mandates.store'), $payload)->assertSessionHasErrors('booking_id');
        $this->assertDatabaseCount('organization_mandates', 0);
        $this->post(route('admin.organizations.authorities.mandates.store'), array_replace($payload, ['recipient_id' => $student->id]))->assertRedirect();
        $this->assertDatabaseHas('organization_mandates', ['booking_id' => $draft->id, 'recipient_id' => $student->id, 'status' => 'verified']);
    }
}
