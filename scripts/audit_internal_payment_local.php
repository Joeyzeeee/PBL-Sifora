<?php

// Read-only audit. Run only against the explicitly verified local PostgreSQL database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! app()->environment('local') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.host') !== '127.0.0.1'
    || config('database.connections.pgsql.database') !== 'sifora_dev'
    || filled(config('database.connections.pgsql.url'))) {
    fwrite(STDERR, "Audit dibatalkan: target bukan PostgreSQL lokal sifora_dev.\n");
    exit(1);
}

$db = Illuminate\Support\Facades\DB::connection();
$server = $db->selectOne('select current_database() as db, host(inet_server_addr()) as address');
if ($server->db !== 'sifora_dev' || $server->address !== '127.0.0.1') {
    fwrite(STDERR, "Audit dibatalkan: server PostgreSQL tidak cocok.\n");
    exit(1);
}

$rows = $db->table('bookings')->whereIn('applicant_type', ['student', 'organization'])
    ->whereIn('status', ['awaiting_payment', 'waiting_payment'])
    ->select('booking_code', 'applicant_type', 'status', 'price_amount', 'payment_due_at')
    ->orderBy('created_at')->get();
$details = $rows->map(fn ($row) => [
    'booking_code' => $row->booking_code,
    'type' => $row->applicant_type,
    'status' => $row->status,
    'price_amount' => $row->price_amount,
    'payment_due_at' => $row->payment_due_at,
]);

echo json_encode(['database' => '127.0.0.1/sifora_dev', 'stuck_internal_count' => $rows->count(),
    'stuck_internal' => $details], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
