<?php

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = Illuminate\Support\Facades\DB::connection();
$configuredHost = (string) config('database.connections.pgsql.host');
$configuredDatabase = (string) config('database.connections.pgsql.database');
$url = config('database.connections.pgsql.url');
$server = $connection->selectOne('select current_database() as db, host(inet_server_addr()) as address, inet_server_port() as port');

$safe = app()->environment('local')
    && config('database.default') === 'pgsql'
    && $connection->getDriverName() === 'pgsql'
    && $configuredHost === '127.0.0.1'
    && $configuredDatabase === 'sifora_dev'
    && blank($url)
    && $server->db === 'sifora_dev'
    && $server->address === '127.0.0.1';

echo json_encode([
    'safe_local_target' => $safe,
    'app_env' => app()->environment(),
    'driver' => $connection->getDriverName(),
    'configured_host' => $configuredHost,
    'configured_database' => $configuredDatabase,
    'db_url_configured' => filled($url),
    'server_address' => $server->address,
    'server_port' => $server->port,
    'server_database' => $server->db,
    'existing_rows' => collect(['organizations', 'organization_members', 'bookings', 'booking_approvals'])
        ->mapWithKeys(fn ($table) => [$table => $connection->table($table)->count()])->all(),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;

exit($safe ? 0 : 1);
