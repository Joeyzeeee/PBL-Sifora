<?php

namespace Tests\Feature\Auth;

use App\Models\ExternalProfile;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthTest extends AuthTestCase
{
    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke Sistem Sarana Kampus');
        $response->assertSee('NIM / NIP / Email');
        $response->assertDontSee('Civitas Polinema');
        $response->assertDontSee('Mitra Eksternal');
        $response->assertDontSee('login_type');
    }

    public function test_internal_login_successful_with_login_id(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Bima Mahasiswa',
            'login_id' => '2341720002',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $user->assignRole('student');

        $response = $this->post('/login', [
            'identifier' => '2341720002',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_external_login_successful_with_email(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Mitra Mandiri',
            'email' => 'mitra@mandiri.co.id',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $user->assignRole('external');

        ExternalProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'identity_type' => 'ktp',
            'identity_number' => '3579012345670001',
            'institution_name' => 'PT Mandiri Sejahtera',
        ]);

        $response = $this->post('/login', [
            'identifier' => 'mitra@mandiri.co.id',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'User Test',
            'login_id' => '2341720099',
            'password' => Hash::make('correctpassword'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $user->assignRole('student');

        $response = $this->post('/login', [
            'identifier' => '2341720099',
            'password' => 'wrongpassword',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['identifier']);
    }

    public function test_inactive_or_blocked_account_is_rejected(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Citra Nonaktif',
            'login_id' => '2341720003',
            'password' => Hash::make('password123'),
            'account_status' => 'inactive',
            'must_change_password' => false,
        ]);
        $user->assignRole('student');

        $response = $this->post('/login', [
            'identifier' => '2341720003',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['identifier']);
    }

    public function test_unverified_external_email_redirected_to_verification_notice(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Mitra Baru',
            'email' => 'mitra.baru@example.com',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => null,
        ]);
        $user->assignRole('external');

        ExternalProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'identity_type' => 'ktp',
            'identity_number' => '3579012345670002',
        ]);

        $response = $this->post('/login', [
            'identifier' => 'mitra.baru@example.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('verification.notice'));

        // Middleware account.ready also protects dashboard
        $dashResponse = $this->actingAs($user)->get('/dashboard');
        $dashResponse->assertRedirect(route('verification.notice'));
    }

    public function test_must_change_password_redirects_to_password_change_page(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Mahasiswa Baru',
            'login_id' => '2341720004',
            'password' => Hash::make('temporarypass1'),
            'account_status' => 'active',
            'must_change_password' => true,
        ]);
        $user->assignRole('student');

        $response = $this->post('/login', [
            'identifier' => '2341720004',
            'password' => 'temporarypass1',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('password.change'));

        // Accessing dashboard redirects to password.change
        $dashResponse = $this->actingAs($user)->get('/dashboard');
        $dashResponse->assertRedirect(route('password.change'));
    }

    public function test_password_change_flow_and_nim_block(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Mahasiswa Sandi',
            'login_id' => '2341720005',
            'password' => Hash::make('temporarypass1'),
            'account_status' => 'active',
            'must_change_password' => true,
        ]);
        $user->assignRole('student');

        // Cannot use NIM as password
        $failResponse = $this->actingAs($user)->post('/password/change', [
            'current_password' => 'temporarypass1',
            'password' => '2341720005',
            'password_confirmation' => '2341720005',
        ]);
        $failResponse->assertSessionHasErrors(['password']);

        // Cannot use current password as new password
        $failResponse2 = $this->actingAs($user)->post('/password/change', [
            'current_password' => 'temporarypass1',
            'password' => 'temporarypass1',
            'password_confirmation' => 'temporarypass1',
        ]);
        $failResponse2->assertSessionHasErrors(['password']);

        // Success password change
        $successResponse = $this->actingAs($user)->post('/password/change', [
            'current_password' => 'temporarypass1',
            'password' => 'NewSecurePass2026',
            'password_confirmation' => 'NewSecurePass2026',
        ]);

        $successResponse->assertRedirect(route('dashboard'));
        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NewSecurePass2026', $user->password));
    }

    public function test_dashboard_redirects_based_on_spatie_role(): void
    {
        $roles = [
            'student' => route('mahasiswa.dashboard'),
            'advisor' => route('advisor.dashboard'),
            'bau' => route('admin.dashboard'),
            'leadership' => route('leadership.dashboard'),
            'external' => route('mitra.home'),
        ];

        foreach ($roles as $role => $expectedRoute) {
            $user = User::create([
                'id' => (string) Str::uuid(),
                'name' => 'User '.ucfirst($role),
                'login_id' => 'ID-'.$role,
                'email' => $role === 'external' ? 'ext-'.$role.'@example.com' : null,
                'password' => Hash::make('password123'),
                'account_status' => 'active',
                'must_change_password' => false,
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);

            $response = $this->actingAs($user)->get('/dashboard');
            $response->assertRedirect($expectedRoute);
        }
    }

    public function test_external_user_forbidden_from_internal_routes(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Mitra Eksternal',
            'email' => 'mitra.terlarang@example.com',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $user->assignRole('external');

        // External accessing Mahasiswa dashboard -> 403
        $respStudent = $this->actingAs($user)->get('/mahasiswa/dashboard');
        $respStudent->assertStatus(403);

        // External accessing Admin dashboard -> 403
        $respAdmin = $this->actingAs($user)->get('/admin/dashboard');
        $respAdmin->assertStatus(403);
    }

    public function test_student_forbidden_from_admin_route(): void
    {
        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Ahmad Mahasiswa',
            'login_id' => '2341720010',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $response = $this->actingAs($student)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    public function test_guest_redirected_to_login_on_protected_routes(): void
    {
        $protectedUrls = [
            '/dashboard',
            '/mahasiswa/dashboard',
            '/pembina/dashboard',
            '/admin/dashboard',
            '/pimpinan/dashboard',
            '/mitra',
        ];

        foreach ($protectedUrls as $url) {
            $response = $this->get($url);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_public_external_registration_is_disabled_by_default(): void
    {
        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Mitra Sukses Bersama',
            'email' => 'kontak@mitrasukses.com',
            'password' => 'Kemitraan2026',
            'password_confirmation' => 'Kemitraan2026',
            'phone' => '081299998888',
            'identity_type' => 'ktp',
            'identity_number' => '3579011122334455',
            'institution_name' => 'PT Mitra Sukses Bersama',
            'address' => 'Jl. Soekarno Hatta No. 9, Malang',
        ])->assertNotFound();

        $this->assertNull(User::where('email', 'kontak@mitrasukses.com')->first());
    }

    public function test_external_registration_works_only_when_explicitly_enabled(): void
    {
        config(['sifora.allow_external_registration' => true]);

        $response = $this->post('/register', [
            'name' => 'Mitra Sukses Bersama',
            'email' => 'kontak@mitrasukses.com',
            'password' => 'Kemitraan2026',
            'password_confirmation' => 'Kemitraan2026',
            'phone' => '081299998888',
            'identity_type' => 'ktp',
            'identity_number' => '3579011122334455',
            'institution_name' => 'PT Mitra Sukses Bersama',
            'address' => 'Jl. Soekarno Hatta No. 9, Malang',
        ]);

        $user = User::where('email', 'kontak@mitrasukses.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('external'));
        $this->assertEquals('active', $user->account_status);
        $this->assertFalse($user->must_change_password);

        $this->assertNotNull($user->externalProfile);
        $this->assertEquals('PT Mitra Sukses Bersama', $user->externalProfile->institution_name);
        $this->assertEquals('3579011122334455', $user->externalProfile->identity_number);

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_invalidates_session_and_redirects(): void
    {
        $user = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'User Logout',
            'login_id' => '2341720090',
            'password' => Hash::make('password123'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $user->assignRole('student');

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }
}
