<?php

declare(strict_types=1);

$required = [
    'APP_ENV' => 'staging',
    'APP_DEBUG' => 'false',
    'DB_CONNECTION' => 'pgsql',
    'DB_HOST' => 'postgres',
    'DB_PORT' => '5432',
    'DB_DATABASE' => 'sifora_stage6b2p',
    'DB_USERNAME' => 'sifora_stage6b2p_app',
    'CACHE_STORE' => 'database',
    'SESSION_DRIVER' => 'database',
    'QUEUE_CONNECTION' => 'database',
    'MAIL_MAILER' => 'smtp',
    'MAIL_HOST' => 'mailpit',
    'FILESYSTEM_DISK' => 'local',
    'MIDTRANS_PRODUCTION' => 'false',
    'SIFORA_DOCUMENTS_OFFICIALLY_APPROVED' => 'false',
];

foreach ($required as $name => $expected) {
    if (getenv($name) !== $expected) {
        fwrite(STDERR, "Staging guard ditolak: {$name} tidak sesuai.\n");
        exit(1);
    }
}

if (getenv('DB_URL') !== '' || ! getenv('APP_KEY') || ! getenv('DB_PASSWORD')) {
    fwrite(STDERR, "Staging guard ditolak: DB_URL atau kredensial lokal tidak aman.\n");
    exit(1);
}

$appHost = parse_url((string) getenv('APP_URL'), PHP_URL_HOST);
if (! in_array($appHost, ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Staging guard ditolak: APP_URL bukan localhost khusus testing.\n");
    exit(1);
}

$finishUrl = (string) getenv('MIDTRANS_FINISH_URL');
if ($finishUrl !== '' && parse_url($finishUrl, PHP_URL_HOST) === 'sifora.web.id') {
    fwrite(STDERR, "Staging guard ditolak: finish URL mengarah ke layanan aktif.\n");
    exit(1);
}

$serverKey = (string) getenv('MIDTRANS_SERVER_KEY');
if ($serverKey !== '' && str_starts_with($serverKey, 'Mid-server-')) {
    fwrite(STDERR, "Staging guard ditolak: mode Midtrans tidak sesuai Sandbox.\n");
    exit(1);
}

if (($serverKey === '') !== (getenv('MIDTRANS_SIGNATURE_SECRET_KEY') === '')) {
    fwrite(STDERR, "Staging guard ditolak: pasangan kunci Midtrans Sandbox tidak lengkap.\n");
    exit(1);
}

if (filter_var(getenv('MIDTRANS_LEGACY_SERVER_KEY_SIGNATURE'), FILTER_VALIDATE_BOOL)) {
    fwrite(STDERR, "Staging guard ditolak: fallback signature legacy tidak boleh aktif.\n");
    exit(1);
}

if (getenv('SIFORA_STAGING_DEMO_ENABLED') === 'true' && $serverKey === '') {
    fwrite(STDERR, "Staging guard ditolak: mode demo memerlukan kredensial Sandbox.\n");
    exit(1);
}

try {
    $pdo = new PDO(
        'pgsql:host=postgres;port=5432;dbname=sifora_stage6b2p',
        'sifora_stage6b2p_app',
        (string) getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5],
    );
    $identity = $pdo->query('select current_database() as database_name, current_user as user_name, inet_server_port() as server_port')->fetch(PDO::FETCH_ASSOC);
    if (($identity['database_name'] ?? null) !== 'sifora_stage6b2p'
        || ($identity['user_name'] ?? null) !== 'sifora_stage6b2p_app'
        || (int) ($identity['server_port'] ?? 0) !== 5432) {
        throw new RuntimeException('Identitas database tidak sesuai.');
    }
} catch (Throwable) {
    fwrite(STDERR, "Staging guard ditolak: identitas PostgreSQL tidak dapat diverifikasi.\n");
    exit(1);
}

if (! is_dir('/srv/sifora/storage') || ! is_writable('/srv/sifora/storage')) {
    fwrite(STDERR, "Staging guard ditolak: storage terpisah tidak tersedia.\n");
    exit(1);
}

echo "Staging guard lulus: lingkungan lokal dan PostgreSQL khusus terverifikasi.\n";
