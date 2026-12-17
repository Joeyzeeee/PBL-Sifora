<?php

declare(strict_types=1);

// Run only by piping this file to `docker compose ... exec -T app php` after
// verifying the isolated Compose project and PostgreSQL volume externally.
require '/srv/sifora/vendor/autoload.php';
$app = require '/srv/sifora/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\FacilityDailyRate;
use App\Models\OrganizationPosition;
use App\Models\User;
use App\Services\Booking\OrganizationApprovalService;
use App\Support\SimplePdf;
use App\Support\StagingDemoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

function fixtureGuard(): void
{
    $connection = config('database.connections.pgsql');
    if (! app()->environment('staging') || config('app.debug')
        || config('database.default') !== 'pgsql'
        || ($connection['host'] ?? null) !== 'postgres'
        || (int) ($connection['port'] ?? 0) !== 5432
        || ($connection['database'] ?? null) !== 'sifora_stage6b2p'
        || ($connection['username'] ?? null) !== 'sifora_stage6b2p_app'
        || ! empty($connection['url'])
        || config('filesystems.default') !== 'local'
        || config('mail.default') !== 'smtp'
        || config('mail.mailers.smtp.host') !== 'mailpit'
        || config('queue.default') !== 'database'
        || config('sifora.graha_facility_code') !== 'STAGE6B2P-GRAHA'
        || config('sifora.staging_demo.enabled')
        || config('sifora.documents.officially_approved')
        || config('services.midtrans.production')
        || trim((string) config('services.midtrans.server_key')) !== ''
        || trim((string) config('services.midtrans.signature_secret_key')) !== ''
        || parse_url((string) config('app.url'), PHP_URL_HOST) !== '127.0.0.1') {
        throw new RuntimeException('Guard fixture staging menolak konfigurasi lingkungan.');
    }

    $identity = DB::selectOne("select current_database() db, current_user db_user, inet_server_port() db_port,
        (select rolsuper from pg_roles where rolname=current_user) is_superuser,
        (select count(*) from migrations) migration_count,
        (select count(*) from pg_tables where schemaname='public') table_count");
    if ($identity->db !== 'sifora_stage6b2p'
        || $identity->db_user !== 'sifora_stage6b2p_app'
        || (int) $identity->db_port !== 5432
        || (bool) $identity->is_superuser
        || (int) $identity->migration_count !== 33
        || (int) $identity->table_count !== 49) {
        throw new RuntimeException('Guard fixture staging menolak identitas atau schema PostgreSQL.');
    }

    $root = realpath(storage_path('app/private'));
    if ($root !== '/srv/sifora/storage/app/private'
        || is_link($root)
        || is_link(public_path('storage'))) {
        throw new RuntimeException('Guard fixture staging menolak storage yang tidak privat.');
    }
}

function fixturePasswords(): array
{
    $directory = storage_path('app/private/stage6b2p');
    if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
        throw new RuntimeException('Direktori kredensial fixture tidak dapat dibuat.');
    }
    $path = $directory.'/credentials.json';
    if (is_link($path)) {
        throw new RuntimeException('Berkas kredensial fixture tidak boleh berupa symlink.');
    }
    if (! is_file($path)) {
        $passwords = [
            'bau' => 'Sifora-Stage6b2p!'.bin2hex(random_bytes(20)),
            'wadir_ii' => 'Sifora-Stage6b2p!'.bin2hex(random_bytes(20)),
        ];
        $handle = fopen($path, 'x');
        if ($handle === false) {
            throw new RuntimeException('Berkas kredensial fixture tidak dapat dibuat.');
        }
        try {
            chmod($path, 0600);
            if (fwrite($handle, json_encode($passwords, JSON_THROW_ON_ERROR)) === false) {
                throw new RuntimeException('Berkas kredensial fixture tidak dapat ditulis.');
            }
        } finally {
            fclose($handle);
        }
    }
    $passwords = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    if (! is_array($passwords)
        || ! is_string($passwords['bau'] ?? null) || strlen($passwords['bau']) < 30
        || ! is_string($passwords['wadir_ii'] ?? null) || strlen($passwords['wadir_ii']) < 30) {
        throw new RuntimeException('Berkas kredensial fixture tidak valid.');
    }

    return $passwords;
}

function fixtureAccount(string $role, string $login, string $email, string $name, string $password): User
{
    $existing = User::where('login_id', $login)->first();
    if ($existing) {
        if ($existing->email !== $email || $existing->name !== $name
            || $existing->account_status !== 'active' || ! $existing->hasRole($role)) {
            throw new RuntimeException('Akun fixture yang sudah ada tidak sesuai identitas sintetis.');
        }

        return $existing;
    }
    if (User::where('email', $email)->exists()) {
        throw new RuntimeException('Email fixture sudah dipakai akun lain.');
    }
    $user = User::create([
        'name' => $name, 'login_id' => $login, 'email' => $email,
        'password' => $password, 'account_status' => 'active',
        'must_change_password' => true, 'email_verified_at' => now(),
    ]);
    $user->assignRole(Role::findOrCreate($role, 'web'));

    return $user;
}

try {
    fixtureGuard();
    $passwords = fixturePasswords();

    $summary = DB::transaction(function () use ($passwords): array {
        DB::selectOne("select pg_advisory_xact_lock(hashtext('sifora:stage6b2p:fixtures'))");

        $bau = fixtureAccount('bau', 'stage6b2p_bau', 'bau@stage6b2p.test',
            'SIFORA LAB TESTING - BAU', $passwords['bau']);
        $leader = fixtureAccount('leadership', 'stage6b2p_wadir2', 'wadir2@stage6b2p.test',
            'SIFORA LAB TESTING - WADIR II', $passwords['wadir_ii']);

        $position = OrganizationPosition::where('user_id', $leader->id)
            ->where('position', 'wadir_ii')->whereNull('organization_id')->first();
        if (! $position) {
            OrganizationPosition::create([
                'user_id' => $leader->id, 'position' => 'wadir_ii',
                'starts_on' => now()->subDay()->toDateString(),
                'ends_on' => now()->addYear()->toDateString(),
                'recorded_by' => $bau->id,
            ]);
        } elseif ($position->revoked_at || $position->starts_on->isFuture() || $position->ends_on->isPast()) {
            throw new RuntimeException('Penugasan Wadir II fixture yang ada tidak aktif.');
        }

        $category = FacilityCategory::firstOrCreate(
            ['name' => 'STAGE6B2P - KATEGORI SIMULASI'],
            ['description' => 'Kategori sintetis untuk staging lokal; bukan katalog resmi.'],
        );
        $facility = Facility::where('code', 'STAGE6B2P-GRAHA')->first();
        if (! $facility) {
            $facility = Facility::create([
                'facility_category_id' => $category->id,
                'code' => 'STAGE6B2P-GRAHA',
                'name' => 'Graha Simulasi SIFORA LAB TESTING',
                'description' => 'Fasilitas sintetis staging lokal; bukan fasilitas atau tarif resmi Polinema.',
                'location' => 'LOKASI UJI NONRESMI',
                'capacity' => 100, 'status' => Facility::STATUS_ACTIVE,
                'allow_external' => true, 'requires_payment' => true,
                'rental_price' => 10000,
                'opening_time' => '08:00', 'closing_time' => '18:00',
                'maintenance_duration_minutes' => 60,
                'terms' => 'SIMULASI: gunakan hanya data dan dokumen sintetis untuk pengujian.',
            ]);
        } elseif ($facility->facility_category_id !== $category->id
            || $facility->name !== 'Graha Simulasi SIFORA LAB TESTING'
            || ! $facility->allow_external || ! $facility->requires_payment
            || $facility->status !== Facility::STATUS_ACTIVE
            || (int) $facility->rental_price !== 10000
            || $facility->maintenance_duration_minutes !== 60) {
            throw new RuntimeException('Fasilitas fixture yang sudah ada tidak sesuai.');
        }

        $note = StagingDemoMode::LABEL."\nSTAGE6B2P FIXTURE ONLY - bukan tarif operasional";
        $rate = FacilityDailyRate::where('facility_id', $facility->id)->first();
        if (! $rate) {
            $rate = FacilityDailyRate::create([
                'facility_id' => $facility->id,
                'daily_amount' => 10000,
                'effective_date' => now()->subDay()->toDateString(),
                'status' => 'approved', 'proposed_by' => $bau->id,
                'approved_by' => $leader->id, 'approved_at' => now(),
                'note' => $note,
            ]);
        } elseif ($rate->note !== $note || $rate->status !== 'approved'
            || $rate->proposed_by !== $bau->id || $rate->approved_by !== $leader->id
            || (int) $rate->daily_amount !== 10000
            || $rate->effective_date->isFuture()
            || FacilityDailyRate::where('facility_id', $facility->id)->count() !== 1) {
            throw new RuntimeException('Tarif simulasi fixture yang sudah ada tidak sesuai.');
        }

        return ['bau_id' => $bau->id, 'wadir_ii_id' => $leader->id,
            'facility_id' => $facility->id, 'rate_id' => $rate->id];
    });

    $leader = User::findOrFail($summary['wadir_ii_id']);
    if (! app(OrganizationApprovalService::class)->hasActiveAppointment($leader, ['wadir_ii'])) {
        throw new RuntimeException('Penugasan Wadir II fixture gagal diverifikasi.');
    }

    $disk = Storage::disk('local');
    $date = now(config('app.timezone'))->addDays(14)->toDateString();
    $manifestPath = 'stage6b2p/guest-input.json';
    if (! $disk->exists($manifestPath)) {
        $manifest = [
            'label' => 'STAGE6B2P SYNTHETIC INPUT - NOT OFFICIAL',
            'name' => 'Tamu Sintetis SIFORA',
            'email' => 'tamu@stage6b2p.test',
            'phone' => '081000000000',
            'identity_type' => 'lainnya',
            'identity_number' => 'TEST-STAGE6B2P-001',
            'institution_name' => 'SIFORA LAB TESTING',
            'facility_code' => 'STAGE6B2P-GRAHA',
            'event_name' => 'Simulasi Penggunaan Graha',
            'purpose' => 'Pengujian staging lokal tanpa transaksi pembayaran',
            'participant_count' => 20,
            'booking_date' => $date, 'end_date' => $date,
            'start_time' => '09:00', 'end_time' => '11:00',
        ];
        if (! $disk->put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
            throw new RuntimeException('Manifest tamu sintetis gagal disimpan.');
        }
    }
    $documentPath = 'stage6b2p/dokumen-persyaratan-sintetis.pdf';
    if (! $disk->exists($documentPath)) {
        $pdf = SimplePdf::render('SIMULASI - BUKAN DOKUMEN RESMI', [
            'SIFORA LAB TESTING / STAGE6B2P',
            'Berkas sintetis untuk uji unggah persyaratan tamu eksternal.',
            'Tidak memuat identitas, tanda tangan, atau persetujuan pejabat nyata.',
        ]);
        if (! $disk->put($documentPath, $pdf)) {
            throw new RuntimeException('Dokumen persyaratan sintetis gagal disimpan.');
        }
    }

    echo json_encode([
        'result' => 'STAGE6B2P_FIXTURE_READY',
        'accounts' => ['stage6b2p_bau', 'stage6b2p_wadir2'],
        'active_wadir_ii' => true,
        'facility_code' => 'STAGE6B2P-GRAHA',
        'simulation_rate' => 10000,
        'guest_template' => $manifestPath,
        'supporting_document' => $documentPath,
        'credential_file' => 'storage/app/private/stage6b2p/credentials.json',
        'bookings_created' => 0,
        'payments_created' => 0,
    ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $exception) {
    report($exception);
    fwrite(STDERR, "Fixture staging ditolak atau gagal. Periksa log internal tanpa mencetak kredensial.\n");
    exit(1);
}
