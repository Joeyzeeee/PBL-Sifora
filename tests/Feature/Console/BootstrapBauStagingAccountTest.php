<?php

namespace Tests\Feature\Console;

use App\Console\Commands\BootstrapBauStagingAccount;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\GeneratedDocument;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\RentalInvoice;
use App\Models\User;
use App\Support\StagingBauBootstrapGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

class BootstrapBauStagingAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_guard_rejects_testing_environment_and_sqlite_database(): void
    {
        $this->artisan('sifora:bootstrap-bau-staging')
            ->expectsOutputToContain('Bootstrap BAU staging ditolak')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
    }

    public function test_guard_rejects_every_unsafe_environment_or_database_metadata(): void
    {
        $guard = new StagingBauBootstrapGuard;
        $safe = ['staging', 'pgsql', '127.0.0.1', 'sifora_staging', 'sifora_staging', '127.0.0.1'];

        $this->assertNull($guard->validateMetadata(...$safe));

        foreach ([
            ['production', 'pgsql', '127.0.0.1', 'sifora_staging', 'sifora_staging', '127.0.0.1'],
            ['staging', 'sqlite', '127.0.0.1', 'sifora_staging', 'sifora_staging', '127.0.0.1'],
            ['staging', 'pgsql', 'localhost', 'sifora_staging', 'sifora_staging', '127.0.0.1'],
            ['staging', 'pgsql', '127.0.0.1', 'sifora_dev', 'sifora_staging', '127.0.0.1'],
            ['staging', 'pgsql', '127.0.0.1', 'sifora_staging', 'postgres', '127.0.0.1'],
            ['staging', 'pgsql', '127.0.0.1', 'sifora_staging', 'sifora_staging', '127.0.0.1/32'],
            ['staging', 'pgsql', '127.0.0.1', 'sifora_staging', 'sifora_staging', '::1'],
            ['staging', 'pgsql', '127.0.0.1', 'sifora_staging', 'sifora_staging', '10.10.0.12'],
        ] as $unsafe) {
            $this->assertNotNull($guard->validateMetadata(...$unsafe));
        }
    }

    public function test_guard_queries_postgresql_host_without_cidr_prefix(): void
    {
        $this->assertSame(
            'select current_database() as database_name, host(inet_server_addr()) as server_address',
            StagingBauBootstrapGuard::SERVER_METADATA_QUERY,
        );
    }

    public function test_command_refuses_non_interactive_execution(): void
    {
        $this->allowIsolatedTestDatabase();

        $command = $this->app->make(BootstrapBauStagingAccount::class);
        $command->setLaravel($this->app);
        $tester = new CommandTester($command);

        $this->assertSame(1, $tester->execute([], ['interactive' => false]));
        $this->assertStringContainsString('wajib dijalankan secara interaktif', $tester->getDisplay());
        $this->assertSame(0, User::count());
    }

    public function test_command_creates_only_one_active_bau_with_hashed_password_and_web_role(): void
    {
        $this->allowIsolatedTestDatabase();
        $password = 'StageBAU!2026Strong';

        $this->artisan('sifora:bootstrap-bau-staging')
            ->expectsConfirmation('Lanjutkan membuat akun BAU pengujian pertama di VPS staging?', 'yes')
            ->expectsQuestion('Nama petugas BAU pengujian', 'Petugas BAU Staging')
            ->expectsQuestion('ID login', 'BAU-STAGING-001')
            ->expectsQuestion('Email', 'BAU.STAGING@EXAMPLE.TEST')
            ->expectsQuestion('Kata sandi awal (min. 12 karakter, huruf besar/kecil, angka, dan simbol)', $password)
            ->expectsQuestion('Ulangi kata sandi awal', $password)
            ->expectsOutputToContain('Akun BAU pengujian staging berhasil dibuat')
            ->assertExitCode(0);

        $user = User::query()->where('login_id', 'BAU-STAGING-001')->firstOrFail();
        $this->assertSame('bau.staging@example.test', $user->email);
        $this->assertSame('active', $user->account_status);
        $this->assertTrue($user->must_change_password);
        $this->assertNotSame($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertTrue($user->hasRole('bau', 'web'));
        $this->assertSame('web', Role::findByName('bau', 'web')->guard_name);
        $this->assertSame(0, Permission::count());

        $this->assertSame(0, Facility::count());
        $this->assertSame(0, Organization::count());
        $this->assertSame(0, Booking::count());
        $this->assertSame(0, BookingApproval::count());
        $this->assertSame(0, RentalInvoice::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, GeneratedDocument::count());
    }

    public function test_duplicate_bau_is_rejected_without_creating_another_user(): void
    {
        $this->allowIsolatedTestDatabase();
        $existing = User::factory()->create(['account_status' => 'active']);
        $existing->assignRole(Role::findOrCreate('bau', 'web'));

        $this->artisan('sifora:bootstrap-bau-staging')
            ->expectsOutputToContain('Akun BAU sudah ada')
            ->assertExitCode(1);

        $this->assertSame(1, User::count());
        $this->assertSame(1, User::role('bau')->count());
    }

    public function test_legacy_bau_marker_is_also_treated_as_an_existing_account(): void
    {
        $this->allowIsolatedTestDatabase();
        $rolesBefore = Role::count();
        User::factory()->create(['role' => 'bau', 'account_status' => 'active']);

        $this->artisan('sifora:bootstrap-bau-staging')
            ->expectsOutputToContain('Akun BAU sudah ada')
            ->assertExitCode(1);

        $this->assertSame(1, User::count());
        $this->assertSame($rolesBefore, Role::count());
    }

    public function test_weak_password_is_rejected_without_persisting_user_or_role(): void
    {
        $this->allowIsolatedTestDatabase();
        $rolesBefore = Role::count();

        $this->artisan('sifora:bootstrap-bau-staging')
            ->expectsConfirmation('Lanjutkan membuat akun BAU pengujian pertama di VPS staging?', 'yes')
            ->expectsQuestion('Nama petugas BAU pengujian', 'Petugas BAU Staging')
            ->expectsQuestion('ID login', 'BAU-STAGING-001')
            ->expectsQuestion('Email', 'bau.staging@example.test')
            ->expectsQuestion('Kata sandi awal (min. 12 karakter, huruf besar/kecil, angka, dan simbol)', 'password1234')
            ->expectsQuestion('Ulangi kata sandi awal', 'password1234')
            ->assertExitCode(1);

        $this->assertSame(0, User::count());
        $this->assertSame($rolesBefore, Role::count());
    }

    private function allowIsolatedTestDatabase(): void
    {
        $this->mock(StagingBauBootstrapGuard::class, function (MockInterface $mock): void {
            $mock->shouldReceive('failureReason')->once()->andReturnNull();
        });
    }
}
