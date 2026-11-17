<?php

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = Illuminate\Support\Facades\DB::connection();
$server = $connection->selectOne('select current_database() as db, host(inet_server_addr()) as address');
if (! app()->environment('local') || config('database.default') !== 'pgsql'
    || $connection->getDriverName() !== 'pgsql'
    || config('database.connections.pgsql.host') !== '127.0.0.1'
    || config('database.connections.pgsql.database') !== 'sifora_dev'
    || filled(config('database.connections.pgsql.url'))
    || $server->db !== 'sifora_dev' || $server->address !== '127.0.0.1') {
    fwrite(STDERR, "Audit ditolak: target bukan PostgreSQL lokal 127.0.0.1/sifora_dev.\n");
    exit(1);
}

$workflow = app(App\Services\Booking\OrganizationApprovalService::class);
$bookings = App\Models\Booking::where('applicant_type', 'organization')->orderBy('booking_code')->get();
$result = $bookings->map(fn ($booking) => [
    'booking_code' => $booking->booking_code,
    'status' => $booking->status,
    'document_version' => $booking->document_version,
    'approval_rows' => $booking->approvals()->count(),
    'canonical_current_version' => $workflow->isCanonical($booking),
    'complete_current_version' => $workflow->isComplete($booking),
])->all();

echo json_encode(['target' => '127.0.0.1/sifora_dev', 'organization_bookings' => $result],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
