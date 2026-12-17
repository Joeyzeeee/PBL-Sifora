<?php

declare(strict_types=1);

use App\Jobs\SendApprovalReminderJob;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\Facility;
use App\Models\User;
use App\Notifications\ApprovalReminder;
use App\Services\Booking\ApprovalRecipientResolver;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$check = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$nonce = (string) getenv('SIFORA_PG16_TEST_NONCE');
$target = 'sifora_regression_'.$nonce;
$dbConfig = config('database.connections.pgsql');
$check(preg_match('/^[a-f0-9]{32}$/D', $nonce) === 1
    && $app->environment('testing')
    && getenv('SIFORA_PG_TESTING') === '1'
    && DB::connection()->getDriverName() === 'pgsql'
    && config('database.default') === 'pgsql'
    && ($dbConfig['host'] ?? null) === '127.0.0.1'
    && (int) ($dbConfig['port'] ?? 0) >= 20000
    && ($dbConfig['database'] ?? null) === $target
    && ($dbConfig['username'] ?? null) === $target
    && empty($dbConfig['url'])
    && config('queue.default') === 'database'
    && config('cache.default') === 'database'
    && config('mail.default') === 'array', 'Unsafe PostgreSQL concurrency test configuration.');
$identity = DB::selectOne("select current_database() as db, current_user as login,
    current_setting('cluster_name') as cluster, current_setting('server_version_num')::int as version");
$check($identity->db === $target && $identity->login === $target
    && $identity->cluster === $target && intdiv($identity->version, 10000) === 16,
    'PostgreSQL server identity does not match the temporary test cluster.');

if (($argv[1] ?? null) === 'delivery-worker') {
    $approvalId = (string) ($argv[2] ?? '');
    $check(preg_match('/^[a-f0-9-]{36}$/D', $approvalId) === 1,
        'Invalid approval identifier for the isolated delivery worker.');
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp']);
    app()->forgetInstance(\Illuminate\Notifications\Channels\MailChannel::class);
    $transport = new class($approvalId) implements \Symfony\Component\Mailer\Transport\TransportInterface
    {
        public function __construct(private string $approvalId) {}

        public function send(
            \Symfony\Component\Mime\RawMessage $message,
            ?\Symfony\Component\Mailer\Envelope $envelope = null
        ): ?\Symfony\Component\Mailer\SentMessage {
            $env = $envelope ?? \Symfony\Component\Mailer\Envelope::create($message);
            usleep(750000);
            foreach ($env->getRecipients() as $recipient) {
                DB::table('activity_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'action' => 'approval.test_transport_accept',
                    'subject_type' => BookingApproval::class,
                    'subject_id' => $this->approvalId,
                    'description' => $recipient->getAddress(),
                    'created_at' => now(),
                ]);
            }

            return new \Symfony\Component\Mailer\SentMessage($message, $env);
        }

        public function __toString(): string
        {
            return 'smtp://synthetic.local';
        }
    };
    \Illuminate\Support\Facades\Mail::mailer('smtp')->setSymfonyTransport($transport);
    (new SendApprovalReminderJob($approvalId))->handle(app(ApprovalRecipientResolver::class));
    exit(0);
}

$start = static function (array $args) use ($root): array {
    $pipes = [];
    $command = $args[0] === 'tests/Concurrency/p141_reminder_pg_audit.php'
        ? [PHP_BINARY, $root.'/'.$args[0], ...array_slice($args, 1)]
        : [PHP_BINARY, $root.'/artisan', ...$args];
    $process = proc_open($command, [
        0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
    ], $pipes, $root, null, ['bypass_shell' => true]);
    if (! is_resource($process)) {
        throw new RuntimeException('Could not start isolated Artisan process.');
    }
    fclose($pipes[0]);

    return [$process, $pipes];
};
$finish = static function (array $child) use ($check): void {
    [$process, $pipes] = $child;
    $deadline = microtime(true) + 45;
    do {
        $status = proc_get_status($process);
        if (! $status['running']) {
            break;
        }
        usleep(100000);
    } while (microtime(true) < $deadline);
    $check(! $status['running'], 'Isolated Artisan process timed out.');
    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($process);
    $check($status['exitcode'] === 0,
        'Isolated Artisan command failed with exit code '.$status['exitcode'].'.');
};
$run = static function (array $args) use ($start, $finish): void {
    $finish($start($args));
};

$bauA = User::factory()->create([
    'name' => 'A P14 Reminder Auditor', 'email' => 'p141-a@example.test', 'account_status' => 'active',
]);
$bauA->assignRole('bau');
$bauB = User::factory()->create([
    'name' => 'B P14 Reminder Auditor', 'email' => 'p141-b@example.test', 'account_status' => 'active',
]);
$bauB->assignRole('bau');
$facility = Facility::factory()->create(['allow_external' => true, 'requires_payment' => false]);
$booking = Booking::create([
    'facility_id' => $facility->id, 'applicant_type' => 'external', 'user_id' => null,
    'booking_code' => 'P141-'.Str::upper(Str::random(12)),
    'event_name' => 'Audit Pengingat Sintetis', 'purpose' => 'Uji konkurensi PostgreSQL 16',
    'participant_count' => 10, 'start_at' => now()->addDays(14),
    'end_at' => now()->addDays(14)->addHours(2), 'status' => 'under_review',
]);
$approval = BookingApproval::create([
    'booking_id' => $booking->id, 'role_name' => 'bau', 'step_order' => 1,
    'step_name' => 'Verifikasi BAU', 'status' => 'pending',
    'assigned_at' => now()->subDays(2), 'deadline_at' => now()->subHours(25),
]);

$locker = new PDO(
    sprintf('pgsql:host=127.0.0.1;port=%d;dbname=%s', $dbConfig['port'], $target),
    $target,
    (string) getenv('DB_PASSWORD'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$locker->beginTransaction();
$lock = $locker->prepare('select id from booking_approvals where id = ? for update');
$lock->execute([$approval->id]);
$check($lock->fetchColumn() === $approval->id, 'Approval row lock was not acquired.');

$first = $start(['sarana:maintenance']);
$second = $start(['sarana:maintenance']);
$blocked = false;
$deadline = microtime(true) + 15;
do {
    $waiting = (int) DB::selectOne("select count(*) as n from pg_stat_activity
        where datname = current_database() and pid <> pg_backend_pid()
        and wait_event_type = 'Lock' and query like '%booking_approvals%'")->n;
    if ($waiting >= 2) {
        $blocked = true;
        break;
    }
    usleep(100000);
} while (microtime(true) < $deadline);
$locker->commit();
$finish($first);
$finish($second);
$check($blocked, 'Two independent scheduler processes did not contend on the approval row.');
$check((int) $approval->fresh()->reminder_count === 1,
    'Concurrent schedulers consumed more than one reminder attempt.');
$check(DB::table('activity_logs')->where('subject_id', $booking->id)
    ->where('action', 'approval.reminder_scheduled')->count() === 1,
    'Concurrent schedulers created duplicate scheduled audit events.');
$check(DB::table('jobs')->count() === 1, 'Concurrent schedulers queued duplicate reminder jobs.');
echo "scheduler concurrency: 2 independent processes, 2 row-lock waits, 1 attempt, 1 job\n";

$run(['sarana:maintenance']);
$check((int) $approval->fresh()->reminder_count === 1, '24-hour cooldown was not enforced.');
$run(['queue:work', 'database', '--once', '--no-interaction']);
$check(DB::table('jobs')->count() === 0, 'First reminder job was not processed.');
foreach ([2, 3] as $attempt) {
    $approval->fresh()->update(['last_reminded_at' => now()->subHours(25)]);
    $run(['sarana:maintenance']);
    $check((int) $approval->fresh()->reminder_count === $attempt,
        "Expected scheduled attempt {$attempt} after cooldown.");
    $check(DB::table('jobs')->count() === 1,
        "Legitimate reminder attempt {$attempt} was suppressed by queue uniqueness.");
    $run(['queue:work', 'database', '--once', '--no-interaction']);
}
$approval->fresh()->update(['last_reminded_at' => now()->subHours(25)]);
$run(['sarana:maintenance']);
$check((int) $approval->fresh()->reminder_count === 3,
    'Scheduler exceeded the three-attempt maximum.');
echo "cooldown/max: 24-hour hold, legitimate attempts 2-3, fourth refused\n";

config(['sifora.email_recipient_mode' => 'dynamic']);
Notification::fake();
$job = new SendApprovalReminderJob($approval->id);
$job->handle(app(ApprovalRecipientResolver::class));
$job->handle(app(ApprovalRecipientResolver::class));
$check(Notification::sent($bauA, ApprovalReminder::class)->count() === 1
    && Notification::sent($bauB, ApprovalReminder::class)->count() === 1,
    'Repeated job execution sent duplicate notifications to an attempt recipient.');
echo "job replay: 2 executions, 1 fake notification per authorized recipient\n";

$concurrentBooking = Booking::create([
    'facility_id' => $facility->id, 'applicant_type' => 'external', 'user_id' => null,
    'booking_code' => 'P141-'.Str::upper(Str::random(12)),
    'event_name' => 'Audit Job Paralel Sintetis', 'purpose' => 'Uji deduplikasi proses independen',
    'participant_count' => 10, 'start_at' => now()->addDays(15),
    'end_at' => now()->addDays(15)->addHours(2), 'status' => 'under_review',
]);
$concurrentApproval = BookingApproval::create([
    'booking_id' => $concurrentBooking->id, 'role_name' => 'bau', 'step_order' => 1,
    'step_name' => 'Verifikasi BAU', 'status' => 'pending', 'reminder_count' => 1,
    'assigned_at' => now()->subDays(2), 'deadline_at' => now()->subHour(),
]);
$jobA = $start(['tests/Concurrency/p141_reminder_pg_audit.php', 'delivery-worker', $concurrentApproval->id]);
$jobB = $start(['tests/Concurrency/p141_reminder_pg_audit.php', 'delivery-worker', $concurrentApproval->id]);
$finish($jobA);
$finish($jobB);
$accepted = DB::table('activity_logs')->where('action', 'approval.test_transport_accept')
    ->where('subject_id', $concurrentApproval->id)->count();
$check($accepted === 2,
    "Concurrent delivery workers accepted {$accepted} synthetic messages for two recipients.");
echo "concurrent job execution: 2 independent workers, 1 accepted message per recipient\n";
