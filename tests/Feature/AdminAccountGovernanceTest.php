<?php

namespace Tests\Feature;

use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\OrganizationApprovalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Group;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[Group('internal')]
class AdminAccountGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private User $bau;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['bau', 'student', 'advisor', 'leadership'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->bau = User::factory()->create(['account_status' => 'active', 'must_change_password' => false]);
        $this->bau->assignRole('bau');
    }

    private function account(string $id, string $role = 'student'): array
    {
        return [
            'name' => 'Akun Uji', 'login_id' => $id, 'email' => strtolower($id).'@example.test',
            'role' => $role, 'password' => 'TemporarySecret123',
            'password_confirmation' => 'TemporarySecret123',
        ];
    }

    public function test_case_insensitive_identity_and_invalid_login_ids_are_rejected(): void
    {
        $this->actingAs($this->bau)->post(route('admin.accounts.store'), $this->account('MHS-001'))
            ->assertSessionHasNoErrors();

        $this->post(route('admin.accounts.store'), array_replace($this->account('mhs-001'), ['email' => 'other@example.test']))
            ->assertSessionHasErrors('login_id');
        $this->post(route('admin.accounts.store'), array_replace($this->account('MHS-002'), ['email' => 'MHS-001@EXAMPLE.TEST']))
            ->assertSessionHasErrors('email');
        $this->post(route('admin.accounts.store'), $this->account('MHS 003'))
            ->assertSessionHasErrors('login_id');
        $this->post(route('admin.accounts.store'), $this->account('mhs@004'))
            ->assertSessionHasErrors('login_id');
        $this->assertSame(1, User::where('login_id', 'MHS-001')->count());

        $this->post(route('admin.accounts.store'), array_replace($this->account(' MHS-005 '), ['email' => '  MHS-005@EXAMPLE.TEST  ']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['login_id' => 'MHS-005', 'email' => 'mhs-005@example.test']);
        $second = User::where('login_id', 'MHS-005')->sole();
        $this->patch(route('admin.accounts.update', $second), [
            'name' => $second->name, 'login_id' => 'mhs-001',
            'email' => $second->email, 'role' => 'student', 'account_status' => 'active',
        ])->assertSessionHasErrors('login_id');
        $this->assertSame('MHS-005', $second->fresh()->login_id);
    }

    public function test_bau_creates_leader_and_records_scoped_appointments(): void
    {
        $this->actingAs($this->bau)->post(route('admin.accounts.store'), $this->account('WADIR-001', 'leadership'))
            ->assertSessionHasNoErrors();
        $leader = User::where('login_id', 'WADIR-001')->sole();
        $this->assertTrue($leader->hasRole('leadership'));
        $this->assertTrue($leader->must_change_password);
        $this->assertFalse(app(OrganizationApprovalService::class)->hasActiveAppointment($leader, ['wadir_ii']));

        $this->post(route('admin.organizations.authorities.positions.store'), [
            'user_id' => $leader->id, 'position' => 'wadir_ii',
            'starts_on' => now()->subDay()->toDateString(), 'ends_on' => now()->addMonth()->toDateString(),
        ])->assertSessionHasNoErrors();
        $position = OrganizationPosition::where('user_id', $leader->id)->sole();
        $this->assertTrue(app(OrganizationApprovalService::class)->hasActiveAppointment($leader, ['wadir_ii']));
        $this->assertFalse(app(OrganizationApprovalService::class)->hasActiveAppointment($leader, ['wadir_iii']));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->bau->id, 'action' => 'organization.position.created', 'subject_id' => $position->id]);

        $this->post(route('admin.organizations.authorities.positions.revoke', $position))->assertSessionHasNoErrors();
        $this->assertFalse(app(OrganizationApprovalService::class)->hasActiveAppointment($leader, ['wadir_ii']));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $this->bau->id, 'action' => 'organization.position.revoked', 'subject_id' => $position->id]);
    }

    public function test_password_reset_is_hashed_audited_and_history_is_bau_only(): void
    {
        $this->actingAs($this->bau)->post(route('admin.accounts.store'), $this->account('MHS-010'))
            ->assertSessionHasNoErrors();
        $student = User::where('login_id', 'MHS-010')->sole();
        $this->patch(route('admin.accounts.update', $student), [
            'name' => $student->name, 'login_id' => $student->login_id,
            'email' => $student->email, 'role' => 'student', 'account_status' => 'active',
            'password' => 'AnotherSecret456', 'password_confirmation' => 'AnotherSecret456',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('AnotherSecret456', $student->fresh()->password));
        $this->assertTrue($student->fresh()->must_change_password);
        $this->get(route('admin.accounts.history', $student))->assertOk()
            ->assertSee('account.created')->assertSee('account.updated')
            ->assertDontSee('AnotherSecret456')->assertDontSee('TemporarySecret123');
        $this->assertDatabaseMissing('activity_logs', ['description' => 'AnotherSecret456']);

        $this->actingAs($student)->get(route('admin.accounts.history', $student))
            ->assertRedirect(route('password.change'));
        $student->update(['must_change_password' => false]);
        $this->actingAs($student)->get(route('admin.accounts.history', $student))->assertForbidden();
    }

    public function test_non_bau_cannot_change_roles_and_inactive_session_cannot_change_password(): void
    {
        $student = User::factory()->create(['login_id' => 'MHS-020', 'account_status' => 'active', 'must_change_password' => false]);
        $student->assignRole('student');
        $this->actingAs($student)->post(route('admin.accounts.store'), $this->account('MHS-021', 'bau'))->assertForbidden();
        $this->patch(route('admin.accounts.update', $student), [
            'name' => $student->name, 'login_id' => $student->login_id,
            'role' => 'bau', 'account_status' => 'active',
        ])->assertForbidden();
        $this->assertTrue($student->fresh()->hasRole('student'));

        $originalHash = $student->password;
        $student->update(['account_status' => 'inactive']);
        $this->post(route('password.update'), [
            'current_password' => 'password', 'password' => 'NewSecretPassword123',
            'password_confirmation' => 'NewSecretPassword123',
        ])->assertRedirect(route('login'));
        $this->assertSame($originalHash, $student->fresh()->password);
        $this->assertGuest();
    }
}
