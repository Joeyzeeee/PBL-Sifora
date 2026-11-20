<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Models\Facility;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('internal')]
class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $bau;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['bau', 'advisor', 'student', 'leadership'] as $role) Role::findOrCreate($role, 'web');
        $this->bau = User::factory()->create(['login_id' => 'BAU-1001', 'account_status' => 'active', 'must_change_password' => false]);
        $this->bau->assignRole('bau');
    }

    public function test_bau_can_create_accounts_organizations_and_members_without_seeded_data(): void
    {
        $this->actingAs($this->bau)->get(route('admin.accounts.index'))->assertOk()->assertSee('Akun Pengguna Internal');
        $this->get(route('admin.laporan'))->assertOk()->assertSee('Belum ada pengajuan peminjaman.');
        $this->post(route('admin.accounts.store'), [
            'name' => 'Pembina Resmi', 'login_id' => 'DOS-1001', 'email' => 'pembina@example.test',
            'role' => 'advisor', 'password' => 'VeryLongSecret123', 'password_confirmation' => 'VeryLongSecret123',
        ])->assertSessionHasNoErrors();
        $advisor = User::where('login_id', 'DOS-1001')->firstOrFail();
        $this->assertTrue($advisor->hasRole('advisor'));
        $this->assertTrue($advisor->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->bau->id, 'action' => 'account.created',
            'subject_id' => $advisor->id, 'description' => 'Role: advisor. Status: aktif.']);
        $this->patch(route('admin.accounts.update', $advisor), [
            'name' => $advisor->name, 'login_id' => $advisor->login_id,
            'email' => $advisor->email, 'role' => 'advisor', 'account_status' => 'active',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->bau->id, 'action' => 'account.updated', 'subject_id' => $advisor->id]);

        $this->post(route('admin.accounts.store'), [
            'name' => 'Mahasiswa Uji', 'login_id' => 'MHS-1001', 'role' => 'student',
            'password' => 'AnotherSecret123', 'password_confirmation' => 'AnotherSecret123',
        ])->assertSessionHasNoErrors();
        $student = User::where('login_id', 'MHS-1001')->firstOrFail();

        $this->get(route('admin.organizations.index'))->assertOk()->assertSee('Belum ada organisasi');
        $this->post(route('admin.organizations.store'), [
            'name' => 'Himpunan Informatika', 'abbreviation' => 'HMI',
            'type' => 'student_organization', 'advisor_user_id' => $advisor->id, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $org = Organization::where('name', 'Himpunan Informatika')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->bau->id, 'action' => 'organization.created', 'subject_id' => $org->id]);
        $this->patch(route('admin.organizations.update', $org), [
            'name' => $org->name, 'abbreviation' => 'HMI',
            'type' => 'student_organization', 'advisor_user_id' => $advisor->id, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->bau->id, 'action' => 'organization.updated', 'subject_id' => $org->id]);
        $this->post(route('admin.organizations.members.store', $org), [
            'user_id' => $student->id, 'position' => 'ketua',
        ])->assertSessionHasNoErrors();
        $this->assertSame($advisor->id, $org->advisor_user_id);
        $this->assertSame(1, OrganizationMember::where('organization_id', $org->id)->where('is_active', true)->count());
        $this->post(route('admin.organizations.members.store', $org), [
            'user_id' => $student->id, 'position' => 'wakil ketua',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('organization_members', ['organization_id' => $org->id, 'user_id' => $student->id, 'position' => 'ketua', 'is_active' => false]);
        $this->assertDatabaseHas('organization_members', ['organization_id' => $org->id, 'user_id' => $student->id, 'position' => 'wakil ketua', 'is_active' => true]);
        $this->assertNotNull(OrganizationMember::where('position', 'ketua')->firstOrFail()->ended_at);
        $this->get(route('admin.organizations.index'))->assertOk()->assertSee('Himpunan Informatika')->assertSee('Mahasiswa Uji');
    }

    public function test_non_bau_cannot_manage_accounts_or_organizations_and_bau_cannot_disable_self(): void
    {
        $student = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $student->assignRole('student');
        $this->actingAs($student)->get(route('admin.accounts.index'))->assertForbidden();
        $this->post(route('admin.organizations.store'), ['name' => 'Tidak Sah'])->assertForbidden();

        $this->actingAs($this->bau)->patch(route('admin.accounts.update', $this->bau), [
            'name' => $this->bau->name, 'login_id' => $this->bau->login_id,
            'role' => 'student', 'account_status' => 'inactive',
        ])->assertSessionHasErrors('role');
        $this->assertTrue($this->bau->fresh()->hasRole('bau'));
    }

    public function test_default_seeder_does_not_create_operational_demo_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(1, User::count());
        $this->assertSame(0, Organization::count());
        $this->assertSame(0, Facility::count());
    }

    public function test_bootstrap_command_refuses_testing_database(): void
    {
        $this->artisan('sifora:bootstrap-bau')->assertExitCode(1);
        $this->assertSame(1, User::count());
    }
}
