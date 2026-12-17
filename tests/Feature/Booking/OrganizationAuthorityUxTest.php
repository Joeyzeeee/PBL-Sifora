<?php

namespace Tests\Feature\Booking;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\OrganizationTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrganizationAuthorityUxTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['bau', 'student', 'advisor', 'leadership'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->admin = User::factory()->create(['account_status' => 'active']);
        $this->admin->assignRole('bau');
        $this->organization = Organization::create(['name' => 'Organisasi UX Sintetis', 'is_active' => true]);
    }

    public function test_tabs_show_scoped_summary_and_do_not_expose_admin_page_to_students(): void
    {
        $student = User::factory()->create(['account_status' => 'active']);
        $student->assignRole('student');
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $student->id,
            'position' => 'ketua', 'is_active' => true]);
        $this->actingAs($student)->get(route('admin.organizations.authorities.index'))->assertForbidden();

        OrganizationTerm::create(['organization_id' => $this->organization->id, 'label' => 'Periode UX',
            'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(), 'is_active' => true]);
        OrganizationPosition::create(['organization_id' => $this->organization->id, 'user_id' => $student->id,
            'position' => 'chair', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
            'recorded_by' => $this->admin->id]);

        $url = route('admin.organizations.authorities.index', ['organization_id' => $this->organization->id]);
        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertSee('Bagian kewenangan organisasi')->assertSee('Ringkasan')
            ->assertSee('Periode Kepengurusan')->assertSee('Penugasan Jabatan')
            ->assertSee('Mandat Mahasiswa')->assertSee('Periode UX')
            ->assertSee('Ketua Umum organisasi')->assertSee('Wakil Ketua Umum (pengganti saat Ketua mengajukan)')
            ->assertSee('Siap — Ketua Umum organisasi')->assertSee('Belum siap — Wakil Ketua Umum')
            ->assertDontSee('chair ·');
        $this->get(route('admin.organizations.authorities.index', ['tab' => 'positions',
            'organization_id' => $this->organization->id]))->assertOk()
            ->assertSee('Penugasan aktif menentukan kewenangan persetujuan')
            ->assertDontSee('Catat periode');
    }

    public function test_invalid_event_mandate_keeps_tab_old_values_and_draft_requirement(): void
    {
        $student = User::factory()->create(['account_status' => 'active']);
        $student->assignRole('student');
        OrganizationMember::create(['organization_id' => $this->organization->id, 'user_id' => $student->id,
            'position' => 'Anggota', 'is_active' => true]);
        $url = route('admin.organizations.authorities.index', ['tab' => 'mandates',
            'organization_id' => $this->organization->id]);
        $this->actingAs($this->admin)->from($url)
            ->post(route('admin.organizations.authorities.mandates.store'), [
                'authority_tab' => 'mandates', 'organization_id' => $this->organization->id,
                'recipient_id' => $student->id, 'kind' => 'event', 'booking_id' => null,
                'starts_on' => now()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(),
                'basis' => 'Persetujuan organisasi sintetis',
            ])->assertRedirect($url)->assertSessionHasErrors('booking_id');
        $this->get($url)->assertOk()->assertSee('id="mandate-draft"', false)
            ->assertSee('Draf pengajuan (wajib untuk kegiatan khusus)')
            ->assertSee('Persetujuan organisasi sintetis');
    }

    public function test_successful_period_submission_returns_to_period_tab(): void
    {
        $url = route('admin.organizations.authorities.index', ['tab' => 'terms',
            'organization_id' => $this->organization->id]);
        $this->actingAs($this->admin)->from($url)
            ->post(route('admin.organizations.authorities.terms.store'), [
                'authority_tab' => 'terms', 'organization_id' => $this->organization->id,
                'label' => 'Periode Baru Sintetis', 'starts_on' => now()->toDateString(),
                'ends_on' => now()->addYear()->toDateString(),
            ])->assertRedirect($url)->assertSessionHas('status');
        $this->get($url)->assertOk()->assertSee('Periode Baru Sintetis')
            ->assertSee('Catat periode')->assertDontSee('Catat jabatan');
    }

    public function test_readiness_and_position_label_follow_effective_membership_authority(): void
    {
        $chair = User::factory()->create(['account_status' => 'active']);
        $chair->assignRole('student');
        $membership = OrganizationMember::create(['organization_id' => $this->organization->id,
            'user_id' => $chair->id, 'position' => 'ketua', 'is_active' => true]);
        $position = OrganizationPosition::create(['organization_id' => $this->organization->id,
            'user_id' => $chair->id, 'position' => 'chair', 'starts_on' => now()->subDay(),
            'ends_on' => now()->addMonth(), 'recorded_by' => $this->admin->id]);
        $url = route('admin.organizations.authorities.index', ['organization_id' => $this->organization->id]);
        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertSee('Siap — Ketua Umum organisasi');
        $membership->update(['is_active' => false]);
        $this->get($url)->assertOk()->assertSee('Belum siap — Ketua Umum organisasi');
        $this->get(route('admin.organizations.authorities.index', ['tab' => 'positions',
            'organization_id' => $this->organization->id]))->assertOk()
            ->assertSee('Keanggotaan tidak aktif — kewenangan tidak tersedia')
            ->assertSee('Penugasan tetap tercatat');
        $this->assertNull($position->fresh()->revoked_at);
        $chair->update(['account_status' => 'inactive']);
        $this->get(route('admin.organizations.authorities.index', ['tab' => 'positions']))->assertOk()
            ->assertSee('Akun tidak aktif');
    }
}
