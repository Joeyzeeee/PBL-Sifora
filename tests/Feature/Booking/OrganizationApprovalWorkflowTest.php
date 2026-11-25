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
use App\Services\Booking\OrganizationApprovalService;
use App\Services\Booking\BookingWorkflowService;
use App\Services\Booking\PermitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            'status' => 'submitted', 'submitted_at' => now(), 'document_version' => 1]);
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
}


