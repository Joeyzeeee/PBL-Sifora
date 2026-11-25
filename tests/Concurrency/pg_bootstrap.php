<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$connection = DB::connection();
$config = config('database.connections.pgsql');
$directory = (string) getenv('SIFORA_PG_TEST_DATA_DIRECTORY');
$normalize = static fn (string $path): string => strtolower(rtrim(str_replace('\\', '/', $path), '/'));
if (! $app->environment('testing')
    || getenv('SIFORA_PG_TESTING') !== '1'
    || $connection->getDriverName() !== 'pgsql'
    || ($config['url'] ?? null)
    || ($config['host'] ?? null) !== '127.0.0.1'
    || (int) ($config['port'] ?? 0) < 20000
    || ! str_starts_with((string) ($config['database'] ?? ''), 'sifora_stage6b1_')
    || ! str_starts_with((string) ($config['username'] ?? ''), 'sifora_stage6b1_')
    || ! str_starts_with($normalize($directory), $normalize(sys_get_temp_dir()).'/sifora-stage6b1-')
    || ! str_ends_with($normalize($directory), '/cluster')) {
    throw new RuntimeException('Concurrency test ditolak: konfigurasi PostgreSQL testing tidak aman.');
}
$identity = $connection->selectOne("select current_database() as db_name, current_user as db_user, host(inet_server_addr()) as db_host, inet_server_port() as db_port, current_setting('data_directory') as data_directory");
if ($identity->db_name !== $config['database']
    || $identity->db_user !== $config['username']
    || $identity->db_host !== '127.0.0.1'
    || (int) $identity->db_port !== (int) $config['port']
    || $normalize($identity->data_directory) !== $normalize($directory)) {
    throw new RuntimeException('Concurrency test ditolak: identitas instance PostgreSQL berbeda.');
}

config([
    'mail.default' => 'array',
    'queue.default' => 'sync',
    'services.midtrans.production' => false,
    'services.midtrans.server_key' => 'test_server_key',
    'services.midtrans.signature_secret_key' => 'test_server_key',
    'sifora.graha_facility_code' => 'GRH-01',
    'filesystems.disks.local.root' => $root.'/output/stage6b1/concurrency-private',
]);
Http::preventStrayRequests();

return $app;
