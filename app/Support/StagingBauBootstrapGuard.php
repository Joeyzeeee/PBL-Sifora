<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

class StagingBauBootstrapGuard
{
    public const SERVER_METADATA_QUERY =
        'select current_database() as database_name, host(inet_server_addr()) as server_address';

    public function failureReason(): ?string
    {
        $connectionName = (string) config('database.default');
        $configuration = config("database.connections.{$connectionName}", []);
        $environment = app()->environment();
        $driver = is_array($configuration) ? (string) ($configuration['driver'] ?? '') : '';
        $host = is_array($configuration) ? (string) ($configuration['host'] ?? '') : '';
        $database = is_array($configuration) ? (string) ($configuration['database'] ?? '') : '';

        if ($reason = $this->validateConfiguration($environment, $driver, $host, $database)) {
            return $reason;
        }

        try {
            $connection = DB::connection();
            $server = $connection->selectOne(self::SERVER_METADATA_QUERY);

            return $this->validateMetadata(
                $environment,
                $connection->getDriverName(),
                (string) $connection->getConfig('host'),
                $connection->getDatabaseName(),
                $this->readColumn($server, 'database_name'),
                $this->readColumn($server, 'server_address'),
            );
        } catch (Throwable) {
            return 'Koneksi database staging tidak dapat diverifikasi dengan aman.';
        }
    }

    public function validateMetadata(
        string $environment,
        string $driver,
        string $configuredHost,
        string $configuredDatabase,
        ?string $actualDatabase,
        ?string $serverAddress,
    ): ?string {
        if ($reason = $this->validateConfiguration(
            $environment,
            $driver,
            $configuredHost,
            $configuredDatabase,
        )) {
            return $reason;
        }

        if ($actualDatabase !== 'sifora_staging') {
            return 'Database PostgreSQL yang sedang terhubung bukan sifora_staging.';
        }

        if ($serverAddress !== '127.0.0.1') {
            return 'Server PostgreSQL yang terhubung tidak berada di 127.0.0.1.';
        }

        return null;
    }

    public function validateConfiguration(
        string $environment,
        string $driver,
        string $configuredHost,
        string $configuredDatabase,
    ): ?string {
        if ($environment !== 'staging') {
            return 'APP_ENV harus staging.';
        }

        if ($driver !== 'pgsql') {
            return 'Driver database harus PostgreSQL (pgsql).';
        }

        if ($configuredHost !== '127.0.0.1') {
            return 'Host database terkonfigurasi harus 127.0.0.1.';
        }

        if ($configuredDatabase !== 'sifora_staging') {
            return 'Database terkonfigurasi harus sifora_staging.';
        }

        return null;
    }

    private function readColumn(object|array|null $row, string $column): ?string
    {
        $value = is_array($row) ? ($row[$column] ?? null) : ($row?->{$column} ?? null);

        return is_string($value) ? $value : null;
    }
}
