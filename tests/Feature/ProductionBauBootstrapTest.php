<?php

namespace Tests\Feature;

use App\Console\Commands\BootstrapBauProductionAccount;
use App\Models\User;
use App\Support\ProductionBauBootstrapGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductionBauBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_guard_rejects_non_production_wrong_database_and_unaligned_timezone(): void
    {
        $guard = new ProductionBauBootstrapGuard();

        $this->assertNotNull($guard->validateConfiguration('staging', false, 'pgsql', '', 'sifora_production', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('local', false, 'pgsql', '', 'sifora_production', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', true, 'pgsql', '', 'sifora_production', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', false, 'sqlite', '', ':memory:', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', false, 'pgsql', 'postgres://user:pass@localhost/sifora_production', 'sifora_production', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', false, 'pgsql', '', 'sifora_staging', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', false, 'pgsql', '', 'sifora_stage6b2p', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', false, 'pgsql', '', 'sifora_test_tz', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateConfiguration('production', false, 'pgsql', '', 'sifora_production', 'Asia/Jakarta', 'UTC'));

        $this->assertNotNull($guard->validateMetadata('production', false, 'pgsql', '', 'sifora_production', 'sifora_staging', 'Asia/Jakarta', 'Asia/Jakarta', 'Asia/Jakarta'));
        $this->assertNotNull($guard->validateMetadata('production', false, 'pgsql', '', 'sifora_production', 'sifora_production', 'Asia/Jakarta', 'Asia/Jakarta', 'Etc/UTC'));

        $this->assertNull($guard->validateMetadata('production', false, 'pgsql', '', 'sifora_production', 'sifora_production', 'Asia/Jakarta', 'Asia/Jakarta', 'Asia/Jakarta'));
    }

    public function test_command_exposes_no_cli_password_arguments_or_options_and_rejects_wrong_env(): void
    {
        $definition = (new BootstrapBauProductionAccount())->getDefinition();
        $this->assertSame([], array_keys($definition->getArguments()));
        $this->assertFalse($definition->hasOption('password'));

        $this->artisan('sifora:bootstrap-bau-production')
            ->assertExitCode(1);
    }

    public function test_bootstrap_creates_single_bau_account_rejects_second_and_enforces_password_change_on_first_login(): void
    {
        $guard = $this->createMock(ProductionBauBootstrapGuard::class);
        $guard->method('failureReason')->willReturn(null);
        $this->app->instance(ProductionBauBootstrapGuard::class, $guard);

        $secret = 'ProdBau#Initial2026!';
        $this->artisan('sifora:bootstrap-bau-production')
            ->expectsQuestion('Nama resmi administrator BAU', 'Administrator BAU Resmi')
            ->expectsQuestion('ID login resmi (NIP / ID Pegawai, tanpa spasi atau @)', 'BAU-PROD-001')
            ->expectsQuestion('Email resmi institusi/petugas', 'BAU.Resmi@example.test')
            ->expectsQuestion('Unit / dasar penugasan resmi administrator BAU', 'SK Kepala BAU Nomor 01/2026')
            ->expectsQuestion('Kata sandi awal (min. 12 karakter, huruf besar/kecil, angka, dan simbol)', $secret)
            ->expectsQuestion('Ulangi kata sandi awal', $secret)
            ->expectsConfirmation("Konfirmasi pembuatan administrator BAU pertama 'Administrator BAU Resmi' (BAU-PROD-001 / bau.resmi@example.test, dasar: 'SK Kepala BAU Nomor 01/2026') pada sifora_production?", 'yes')
            ->assertExitCode(0)
            ->doesntExpectOutputToContain($secret);

        $user = User::where('login_id', 'BAU-PROD-001')->sole();
        $this->assertSame('bau.resmi@example.test', $user->email);
        $this->assertSame('active', $user->account_status);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(Hash::check($secret, $user->password));
        $this->assertSame(['bau'], $user->roles->pluck('name')->all());
        $this->assertSame(1, User::count());

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'action' => 'production.bau_bootstrapped',
            'subject_id' => $user->id,
        ]);

        // Second execution MUST fail before asking questions or creating any account.
        $this->artisan('sifora:bootstrap-bau-production')
            ->assertExitCode(1);
        $this->assertSame(1, User::count());

        // First login MUST redirect to forced password change until updated.
        $this->post('/login', [
            'identifier' => 'bau-prod-001',
            'password' => $secret,
        ])->assertRedirect(route('password.change'));

        $this->get(route('admin.accounts.index'))
            ->assertRedirect(route('password.change'));

        $this->post(route('password.update'), [
            'current_password' => $secret,
            'password' => 'ProdBau#Rotated2026',
            'password_confirmation' => 'ProdBau#Rotated2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertFalse($user->fresh()->must_change_password);
        $this->get(route('admin.accounts.index'))->assertOk();
    }

    public function test_role_assignment_does_not_grant_other_roles(): void
    {
        Role::findOrCreate('bau', 'web');
        $guard = $this->createMock(ProductionBauBootstrapGuard::class);
        $guard->method('failureReason')->willReturn(null);
        $this->app->instance(ProductionBauBootstrapGuard::class, $guard);

        $secret = 'SecureBau#Pass9912!';
        $this->artisan('sifora:bootstrap-bau-production')
            ->expectsQuestion('Nama resmi administrator BAU', 'Admin Kedua')
            ->expectsQuestion('ID login resmi (NIP / ID Pegawai, tanpa spasi atau @)', 'NIP-19900101')
            ->expectsQuestion('Email resmi institusi/petugas', 'admin.bau@example.test')
            ->expectsQuestion('Unit / dasar penugasan resmi administrator BAU', 'Bagian Administrasi Umum')
            ->expectsQuestion('Kata sandi awal (min. 12 karakter, huruf besar/kecil, angka, dan simbol)', $secret)
            ->expectsQuestion('Ulangi kata sandi awal', $secret)
            ->expectsConfirmation("Konfirmasi pembuatan administrator BAU pertama 'Admin Kedua' (NIP-19900101 / admin.bau@example.test, dasar: 'Bagian Administrasi Umum') pada sifora_production?", 'yes')
            ->assertExitCode(0);

        $user = User::where('login_id', 'NIP-19900101')->sole();
        $this->assertTrue($user->hasRole('bau'));
        $this->assertFalse($user->hasAnyRole(['student', 'advisor', 'leadership', 'external', 'superadmin']));
    }
}
