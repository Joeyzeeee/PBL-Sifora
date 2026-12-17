<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Facility;
use App\Models\FacilityCategory;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationPosition;
use App\Models\OrganizationTerm;
use App\Models\User;
use App\Services\Booking\OrganizationApprovalService;
use App\Services\Booking\OrganizationAuthorityLock;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$nonce = (string) getenv('SIFORA_PG16_TEST_NONCE');
$target = 'sifora_regression_'.$nonce;
$config = config('database.connections.pgsql');
$assert = static function (bool $ok, string $message): void {
    if (! $ok) throw new RuntimeException($message);
};
$assert(preg_match('/^[a-f0-9]{32}$/D', $nonce) === 1
    && $app->environment('testing') && getenv('SIFORA_PG_TESTING') === '1'
    && DB::connection()->getDriverName() === 'pgsql'
    && config('database.default') === 'pgsql'
    && ($config['host'] ?? null) === '127.0.0.1'
    && (int) ($config['port'] ?? 0) >= 20000
    && ($config['database'] ?? null) === $target
    && ($config['username'] ?? null) === $target
    && empty($config['url']), 'Unsafe PostgreSQL audit target.');
$identity = DB::selectOne("select current_database() db, current_user login,
    current_setting('cluster_name') cluster, current_setting('server_version_num')::int version");
$assert($identity->db === $target && $identity->login === $target && $identity->cluster === $target
    && intdiv($identity->version, 10000) === 16, 'Unexpected PostgreSQL cluster.');

config(['queue.default' => 'database', 'mail.default' => 'array', 'cache.default' => 'database']);
$makeUser = static function (string $role): User {
    $user = User::create(['name' => 'Akun audit P142', 'login_id' => 'P142-'.Str::upper(Str::random(12)),
        'password' => 'synthetic-password-only', 'account_status' => 'active',
        'must_change_password' => false, 'email_verified_at' => now()]);
    $user->assignRole($role);
    return $user;
};
$mode = $argv[1] ?? 'audit';
if ($mode !== 'audit') {
    [$bookingId, $reviewerId, $organizationId, $positionId, $termId] = array_slice($argv, 2, 5);
    if ($mode === 'decide') {
        $approval = Booking::findOrFail($bookingId)->approvals()->orderBy('step_order')->firstOrFail();
        try {
            app(OrganizationApprovalService::class)->process($approval, User::findOrFail($reviewerId), 'approved', null);
            echo "accepted\n";
        } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception) {
            echo 'rejected:'.$exception->getStatusCode()."\n";
        }
    } else {
        DB::transaction(function () use ($mode, $reviewerId, $organizationId, $positionId, $termId, $makeUser): void {
            app(OrganizationAuthorityLock::class)->acquire($mode === 'close_term' ? [] : [$reviewerId], [$organizationId]);
            if ($mode === 'deactivate') {
                OrganizationMember::where('organization_id', $organizationId)->where('user_id', $reviewerId)
                    ->where('is_active', true)->update(['is_active' => false, 'ended_at' => now()]);
            } elseif ($mode === 'revoke') {
                OrganizationPosition::whereKey($positionId)->update(['revoked_at' => now()]);
            } elseif ($mode === 'close_term') {
                OrganizationTerm::whereKey($termId)->update(['is_active' => false]);
            } elseif ($mode === 'replace') {
                $position = OrganizationPosition::findOrFail($positionId);
                $position->update(['revoked_at' => now()]);
                $successor = $makeUser('student');
                OrganizationMember::create(['organization_id' => $organizationId, 'user_id' => $successor->id,
                    'position' => 'ketua', 'is_active' => true]);
                OrganizationPosition::create(['organization_id' => $organizationId, 'user_id' => $successor->id,
                    'position' => 'chair', 'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(),
                    'recorded_by' => $reviewerId]);
            } else {
                throw new RuntimeException('Unknown audit mutation.');
            }
        });
        echo "mutated:$mode\n";
    }
    exit(0);
}

Role::findOrCreate('student', 'web');
Role::findOrCreate('bau', 'web');
$bau = $makeUser('bau');
$category = FacilityCategory::create(['name' => 'P142 sintetik '.Str::random(8)]);
$facility = Facility::create(['facility_category_id' => $category->id,
    'code' => 'P142-'.Str::upper(Str::random(10)), 'name' => 'Ruang audit sintetik',
    'capacity' => 10, 'status' => Facility::STATUS_ACTIVE,
    'allow_external' => false, 'requires_payment' => false]);

$makeFixture = static function () use ($bau, $facility, $makeUser): array {
    $applicant = $makeUser('student');
    $reviewer = $makeUser('student');
    $organization = Organization::create(['name' => 'P142 sintetik '.Str::random(8), 'is_active' => true]);
    $term = OrganizationTerm::create(['organization_id' => $organization->id,
        'label' => 'Periode audit', 'starts_on' => now()->subDay(),
        'ends_on' => now()->addMonth(), 'is_active' => true]);
    foreach ([$applicant, $reviewer] as $user) {
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $user->id,
            'position' => 'anggota', 'is_active' => true]);
    }
    $position = OrganizationPosition::create(['organization_id' => $organization->id,
        'organization_term_id' => $term->id, 'user_id' => $reviewer->id, 'position' => 'chair',
        'starts_on' => now()->subDay(), 'ends_on' => now()->addMonth(), 'recorded_by' => $bau->id]);
    $booking = Booking::create(['booking_code' => 'P142-'.Str::upper(Str::random(12)),
        'user_id' => $applicant->id, 'organization_id' => $organization->id,
        'facility_id' => $facility->id, 'applicant_type' => 'organization',
        'event_name' => 'Audit kewenangan sintetik', 'purpose' => 'Konkurensi PostgreSQL',
        'start_at' => now()->addWeeks(3), 'end_at' => now()->addWeeks(3)->addHours(2),
        'status' => 'submitted', 'submitted_at' => now(), 'document_version' => 1,
        'organization_snapshot' => ['applicant_chair_at_submission' => false,
            'applicant_bem_president_at_submission' => false]]);
    app(OrganizationApprovalService::class)->initialize($booking);
    return [$booking, $reviewer, $organization, $position, $term];
};

$start = static function (string $mode, array $ids) use ($root): array {
    $pipes = [];
    $child = proc_open([PHP_BINARY, __FILE__, $mode, ...$ids],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes, $root, null, ['bypass_shell' => true]);
    if (! is_resource($child)) throw new RuntimeException('Child process failed to start.');
    fclose($pipes[0]);
    return [$child, $pipes];
};
$finish = static function (array $worker): string {
    [$child, $pipes] = $worker;
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]); fclose($pipes[2]);
    $code = proc_close($child);
    if ($code !== 0) throw new RuntimeException('Child process failed: '.substr($stderr, 0, 300));
    return trim($stdout);
};

foreach ([
    ['deactivate', 'decide', 'rejected:403'],
    ['decide', 'deactivate', 'accepted'],
    ['revoke', 'decide', 'rejected:403'],
    ['replace', 'decide', 'rejected:403'],
    ['close_term', 'decide', 'rejected:403'],
    ['decide', 'close_term', 'accepted'],
] as [$firstMode, $secondMode, $expectedDecision]) {
    [$booking, $reviewer, $organization, $position, $term] = $makeFixture();
    $ids = [$booking->id, $reviewer->id, $organization->id, $position->id, $term->id];
    $locker = new PDO(sprintf('pgsql:host=127.0.0.1;port=%d;dbname=%s', $config['port'], $target),
        $target, (string) getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $locker->beginTransaction();
    if (in_array('close_term', [$firstMode, $secondMode], true)) {
        $statement = $locker->prepare('select id from organizations where id = ? for update');
        $statement->execute([$organization->id]);
    } else {
        $statement = $locker->prepare('select id from users where id = ? for update');
        $statement->execute([$reviewer->id]);
    }
    $waitFor = static function (int $count) use ($assert): void {
        $deadline = microtime(true) + 20;
        do {
            $waiting = (int) DB::selectOne("select count(*) n from pg_stat_activity
                where datname=current_database() and pid<>pg_backend_pid() and wait_event_type='Lock'")->n;
            if ($waiting >= $count) return;
            usleep(100000);
        } while (microtime(true) < $deadline);
        $assert(false, 'Independent workers did not contend on authority lock.');
    };
    try {
        $first = $start($firstMode, $ids);
        $waitFor(1);
        $second = $start($secondMode, $ids);
        $waitFor(2);
    } finally {
        $locker->commit();
    }
    $firstResult = $finish($first);
    $secondResult = $finish($second);
    $decisionResult = $firstMode === 'decide' ? $firstResult : $secondResult;
    $assert($decisionResult === $expectedDecision, 'Wrong serialized decision: '.$firstMode.' => '.$decisionResult);
    $approval = $booking->approvals()->orderBy('step_order')->firstOrFail()->fresh();
    $assert($approval->status === ($expectedDecision === 'accepted' ? 'approved' : 'pending'),
        'Unexpected persisted decision state.');
    if ($firstMode === 'deactivate' || $secondMode === 'deactivate') {
        $assert(! OrganizationMember::where('organization_id', $organization->id)
            ->where('user_id', $reviewer->id)->where('is_active', true)->exists(), 'Membership still active.');
    } elseif (in_array('close_term', [$firstMode, $secondMode], true)) {
        $assert(! OrganizationTerm::findOrFail($term->id)->is_active, 'Term still active.');
    } else {
        $assert(OrganizationPosition::findOrFail($position->id)->revoked_at !== null, 'Appointment still active.');
    }
    echo $firstMode.' -> '.$secondMode.': '.$firstResult.' / '.$secondResult
        .' / persisted='.$approval->status." / two lock waits\n";
}
