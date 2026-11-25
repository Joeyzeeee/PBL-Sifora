<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\GuestApplicant;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use App\Support\ProductionDemo;
use App\Support\SystemRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class P11RefinementRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function createBauUser(): User
    {
        Role::findOrCreate('bau', 'web');
        $bau = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Admin BAU P11',
            'login_id' => 'bau.p11',
            'email' => 'bau.p11@polinema.ac.id',
            'password' => Hash::make('Password!12345'),
            'account_status' => 'active',
            'must_change_password' => false,
            'email_verified_at' => now(),
        ]);
        $bau->assignRole('bau');

        return $bau;
    }

    public function test_clean_database_role_initialization_handles_organizations_without_student_or_advisor_accounts(): void
    {
        Role::whereIn('name', ['student', 'advisor', 'leadership', 'external'])->delete();
        $bau = $this->createBauUser();
        $usersBefore = User::count();
        $permissionsBefore = Permission::count();

        // Runtime read request tidak boleh menulis role baru dan tidak boleh melempar RoleDoesNotExist.
        $this->actingAs($bau)->get(route('admin.organizations.index'))->assertOk();
        $this->actingAs($bau)->get(route('admin.organizations.authorities.index'))->assertOk();
        $this->assertSame(1, Role::whereIn('name', SystemRoles::CORE)->count());

        // Migration / bootstrap initializer menginisialisasi empat role inti secara idempoten.
        SystemRoles::ensureCoreRoles();
        foreach (SystemRoles::CORE as $roleName) {
            $this->assertTrue(Role::where('name', $roleName)->where('guard_name', 'web')->exists());
        }

        // Pastikan inisialisasi role tidak membuat akun dummy atau permission tambahan.
        $this->assertSame($usersBefore, User::count());
        $this->assertSame($permissionsBefore, Permission::count());

        // Idempotent check.
        SystemRoles::ensureCoreRoles();
        $this->assertSame(count(SystemRoles::CORE), Role::whereIn('name', SystemRoles::CORE)->count());
    }

    public function test_graha_configuration_mismatch_maintenance_and_available_states(): void
    {
        config(['sifora.graha_facility_code' => 'GRH-01']);
        $bau = $this->createBauUser();
        $category = FacilityCategory::create(['name' => 'Gedung Pertemuan', 'slug' => 'gedung-pertemuan']);

        // 1. Fasilitas memakai kode GRH-UTM yang tidak cocok dengan config GRH-01.
        $mismatched = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'GRH-UTM',
            'name' => 'Graha Polinema Utama',
            'location' => 'Jl. Soekarno Hatta No. 9',
            'capacity' => 2500,
            'opening_time' => '07:00',
            'closing_time' => '21:00',
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 15000000,
        ]);

        $this->actingAs($bau)
            ->get(route('admin.fasilitas'))
            ->assertOk()
            ->assertSee('Konfigurasi Gedung Graha Eksternal')
            ->assertSee('GRH-01')
            ->assertSee('GRH-UTM');

        $this->get(route('guest.booking.create'))
            ->assertOk()
            ->assertSee('belum terkonfigurasi')
            ->assertSee('GRH-01');

        $this->getJson(route('guest.booking.availability', [
            'booking_date' => now()->addDays(10)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
        ]))->assertStatus(422)
            ->assertJsonPath('status', 'invalid')
            ->assertJsonFragment(['status' => 'invalid']);

        // 2. Fasilitas GRH-01 tersedia tetapi berstatus maintenance.
        $graha = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'GRH-01',
            'name' => 'Graha Polinema',
            'location' => 'Kampus Utama',
            'capacity' => 3000,
            'opening_time' => '07:00',
            'closing_time' => '21:00',
            'status' => Facility::STATUS_MAINTENANCE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 18000000,
        ]);

        $this->get(route('guest.booking.create'))
            ->assertOk()
            ->assertSee('sedang dalam pemeliharaan (maintenance)');

        $this->getJson(route('guest.booking.availability', [
            'facility_id' => $graha->id,
            'booking_date' => now()->addDays(10)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
        ]))->assertStatus(422)
            ->assertSee('pemeliharaan');

        // 3. Graha GRH-01 aktif dan mengizinkan eksternal.
        $graha->update(['status' => Facility::STATUS_ACTIVE]);

        $this->get(route('guest.booking.create'))
            ->assertOk()
            ->assertSee($graha->id)
            ->assertSee('Terpilih Otomatis');

        $this->assertNotNull($mismatched->fresh());
    }

    public function test_guest_booking_wizard_places_facility_in_step_one_and_routes_validation_errors(): void
    {
        config(['sifora.graha_facility_code' => 'GRH-01']);
        $category = FacilityCategory::create(['name' => 'Gedung', 'slug' => 'gedung']);
        $graha = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'GRH-01',
            'name' => 'Graha Polinema',
            'location' => 'Kampus Polinema',
            'capacity' => 2000,
            'opening_time' => '07:00',
            'closing_time' => '21:00',
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 15000000,
        ]);

        $html = $this->get(route('guest.booking.create'))->assertOk()->getContent();

        $step1Pos = strpos($html, 'data-step="1"');
        $step2Pos = strpos($html, 'data-step="2"');
        $facilityInputPos = strpos($html, 'id="guest-facility-id"');

        $this->assertNotFalse($step1Pos);
        $this->assertNotFalse($step2Pos);
        $this->assertNotFalse($facilityInputPos);
        $this->assertGreaterThan($step1Pos, $facilityInputPos);
        $this->assertLessThan($step2Pos, $facilityInputPos);
        $this->assertDoesNotMatchRegularExpression('/(?<![.\w])alert\s*\(/', $html);
        $this->assertStringContainsString('window.SiforaUI?.alert(', $html);
        $this->assertStringContainsString('id="sifora-modal-dialog"', $html);

        // Error validasi di Step 2 (event_name kosong) harus membuka langkah 2.
        $submissionKey = (string) Str::uuid();
        $response = $this->withSession(['guest_submission_key' => $submissionKey])
            ->from(route('guest.booking.create'))
            ->post(route('guest.booking.store'), [
                'submission_key' => $submissionKey,
            'name' => 'Budi Santoso',
            'email' => 'budi@instansi.test',
            'phone' => '08123456789',
            'institution_name' => 'PT Uji Coba',
            'identity_type' => 'ktp',
            'identity_number' => '3573010101010001',
            'facility_id' => $graha->id,
            'event_name' => '',
            'purpose' => 'Seminar Nasional Teknologi',
            'participant_count' => 100,
            'booking_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '15:00',
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect(route('guest.booking.create'));
        $this->followRedirects($response)->assertSee('show(2);', false);
    }

    public function test_production_demo_indicators_are_subtle_on_layout_and_clear_on_guest_pages(): void
    {
        $bau = $this->createBauUser();
        $this->app->detectEnvironment(fn () => 'production');
        config([
            'sifora.demo_mode' => true,
            'sifora.graha_facility_code' => 'GRH-01',
        ]);

        $homeHtml = $this->get(route('home'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<aside class="bg-amber-100', $homeHtml);
        $this->assertStringContainsString('Mode Demonstrasi', $homeHtml);

        $dashHtml = $this->actingAs($bau)->get(route('admin.dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<p class="rounded-lg bg-amber-100 p-3 font-semibold text-amber-950">', $dashHtml);
        $this->assertStringContainsString('Mode Demonstrasi', $dashHtml);

        $guestBookingHtml = $this->get(route('guest.booking.create'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Pengajuan pada mode ini hanya untuk demonstrasi Midtrans Sandbox', $guestBookingHtml);
        $this->assertStringNotContainsString(ProductionDemo::TRANSACTION_LABEL, Str::before($guestBookingHtml, '<footer'));
        $this->assertStringContainsString('Mode Demonstrasi · Midtrans Sandbox · Tanpa Transaksi Nyata', $guestBookingHtml);

        $category = FacilityCategory::create(['name' => 'Gedung Demo', 'slug' => 'gedung-demo']);
        $graha = Facility::create([
            'facility_category_id' => $category->id,
            'code' => 'GRH-01',
            'name' => 'Graha Polinema',
            'capacity' => 2000,
            'opening_time' => '07:00',
            'closing_time' => '21:00',
            'status' => Facility::STATUS_ACTIVE,
            'allow_external' => true,
            'requires_payment' => true,
            'rental_price' => 15000000,
        ]);
        $booking = Booking::create([
            'booking_code' => 'DEMO-EXT-P119-001',
            'applicant_type' => 'external',
            'facility_id' => $graha->id,
            'event_name' => 'Uji Pembayaran Demo',
            'purpose' => 'Verifikasi banner sebelum pembayaran',
            'participant_count' => 100,
            'start_at' => now()->addDays(10)->setTime(8, 0),
            'end_at' => now()->addDays(10)->setTime(12, 0),
            'status' => 'awaiting_payment',
            'submitted_at' => now(),
            'pricing_snapshot' => ['production_demo' => true],
        ]);
        $token = Str::random(48);
        GuestApplicant::create([
            'booking_id' => $booking->id,
            'submission_key' => (string) Str::uuid(),
            'name' => 'PIC Demo',
            'email' => 'pic.demo@example.test',
            'phone' => '081234567890',
            'identity_type' => 'ktp',
            'identity_number' => '3573010101010009',
            'institution_name' => 'PT Demo',
            'tracking_token_hash' => hash('sha256', $token),
            'tracking_expires_at' => now()->addDays(7),
            'email_verified_at' => now(),
        ]);

        $this->get(route('guest.track', $token))
            ->assertOk()
            ->assertSee(ProductionDemo::TRANSACTION_LABEL);
    }

    public function test_login_page_is_simplified_without_self_registration_or_activation_links(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Daftar Akun')
            ->assertDontSee('Panduan Aktivasi')
            ->assertDontSee(route('register'))
            ->assertSee('Bantuan Sandi?');
    }

    public function test_accounts_organizations_and_active_views_use_global_modals_and_consistent_layout(): void
    {
        $bau = $this->createBauUser();
        Role::findOrCreate('student', 'web');
        Role::findOrCreate('advisor', 'web');

        $student = User::create([
            'id' => (string) Str::uuid(),
            'name' => 'Mahasiswa Panjang Nama Uji Konsistensi Tata Letak',
            'login_id' => '2341720999',
            'password' => Hash::make('Password!12345'),
            'account_status' => 'active',
            'must_change_password' => false,
        ]);
        $student->assignRole('student');

        $org = Organization::create([
            'name' => 'Unit Kegiatan Mahasiswa Uji',
            'abbreviation' => 'UKMU',
            'type' => 'student_activity_unit',
            'is_active' => true,
        ]);
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $student->id,
            'position' => 'Ketua',
            'is_active' => true,
        ]);

        $accountsHtml = $this->actingAs($bau)->get(route('admin.accounts.index'))->assertOk()->getContent();
        $this->assertStringContainsString('w-full max-w-6xl mx-auto', $accountsHtml);
        $this->assertStringContainsString('id="sifora-modal-dialog"', $accountsHtml);
        $this->assertStringContainsString('id="sifora-toast-region"', $accountsHtml);

        $orgHtml = $this->actingAs($bau)->get(route('admin.organizations.index'))->assertOk()->getContent();
        $this->assertStringContainsString('border-outline-variant', $orgHtml);
        $this->assertStringContainsString('data-confirm="Nonaktifkan keanggotaan', $orgHtml);
        $this->assertStringNotContainsString('onsubmit="return confirm(', $orgHtml);

        $authHtml = $this->actingAs($bau)->get(route('admin.organizations.authorities.index'))->assertOk()->getContent();
        $this->assertStringContainsString('border-outline-variant', $authHtml);
        $this->assertStringNotContainsString('onsubmit="return confirm(', $authHtml);
    }
}
