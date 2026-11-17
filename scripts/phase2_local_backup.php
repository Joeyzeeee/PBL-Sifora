<?php

require dirname(__DIR__).'/vendor/autoload.php';

$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = Illuminate\Support\Facades\DB::connection();
$server = $connection->selectOne('select current_database() as db, host(inet_server_addr()) as address, inet_server_port() as port');
$config = config('database.connections.pgsql');
if (! app()->environment('local') || config('database.default') !== 'pgsql'
    || $connection->getDriverName() !== 'pgsql' || $config['host'] !== '127.0.0.1'
    || $config['database'] !== 'sifora_dev' || filled($config['url'] ?? null)
    || $server->db !== 'sifora_dev' || $server->address !== '127.0.0.1') {
    fwrite(STDERR, "Backup ditolak: target bukan PostgreSQL lokal sifora_dev.\n");
    exit(1);
}

$bin = 'C:\Program Files\PostgreSQL\18\bin';
$dump = $bin.'\pg_dump.exe';
$restore = $bin.'\pg_restore.exe';
if (! is_file($dump) || ! is_file($restore)) {
    fwrite(STDERR, "Utilitas backup PostgreSQL 18 tidak tersedia.\n");
    exit(1);
}

$directory = storage_path('app/private/backups');
if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
    fwrite(STDERR, "Direktori backup tidak dapat dibuat.\n");
    exit(1);
}
$path = $directory.'/sifora_dev_before_phase2_'.date('Ymd_His').'.dump';
$password = (string) ($config['password'] ?? '');
putenv('PGPASSWORD='.$password);

$run = static function (array $command): array {
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (! is_resource($process)) {
        return [1, 'Tidak dapat menjalankan utilitas PostgreSQL.'];
    }
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [proc_close($process), trim($stdout."\n".$stderr)];
};

try {
    [$status, $message] = $run([$dump, '--format=custom', '--no-owner', '--no-privileges',
        '--host=127.0.0.1', '--port='.(string) $server->port,
        '--username='.(string) $config['username'], '--dbname=sifora_dev', '--file='.$path]);
    if ($status !== 0 || ! is_file($path) || filesize($path) < 1024) {
        fwrite(STDERR, "Backup gagal: ".$message.PHP_EOL);
        exit(1);
    }
    [$verifyStatus, $listing] = $run([$restore, '--list', $path]);
    if ($verifyStatus !== 0 || ! str_contains($listing, 'TABLE DATA')) {
        fwrite(STDERR, "Arsip backup gagal diverifikasi.\n");
        exit(1);
    }
    echo json_encode(['backup' => $path, 'bytes' => filesize($path),
        'sha256' => hash_file('sha256', $path), 'archive_listing_verified' => true], JSON_PRETTY_PRINT).PHP_EOL;
} finally {
    putenv('PGPASSWORD');
}
