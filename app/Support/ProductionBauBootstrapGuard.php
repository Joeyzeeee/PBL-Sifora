<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Guards first-time production BAU bootstrap against non-production or non-target databases. */
class ProductionBauBootstrapGuard
{
    public const METADATA_QUERY =
        "select current_database() as database_name, current_setting('TIMEZONE') as db_timezone";

    private const BLOCKED_DATABASES = [
        ':memory:',
        'sifora_staging',
        'sifora_stage6b2p',
        'sifora_dev',
        'postgres',
        'template0',
        'template1',
    ];

    public function failureReason(): ?string
    {
        $connectionName = (string) config('database.default');
        $configuration = config("database.connections.{$connectionName}", []);
        $environment = app()->environment();
        $debug = (bool) config('app.debug', false);
        $driver = is_array($configuration) ? (string) ($configuration['driver'] ?? '') : '';
        $url = is_array($configuration) ? (string) ($configuration['url'] ?? '') : '';
        $database = is_array($configuration) ? (string) ($configuration['database'] ?? '') : '';
        $appTimezone = (string) config('app.timezone', '');
        $dbConfigTimezone = is_array($configuration) ? (string) ($configuration['timezone'] ?? '') : '';

        if ($reason = $this->validateConfiguration(
            $environment,
            $debug,
            $driver,
            $url,
            $database,
            $appTimezone,
            $dbConfigTimezone,
        )) {
            return $reason;
        }

        try {
            $connection = DB::connection();
            $metadata = $connection->selectOne(self::METADATA_QUERY);

            if ($reason = $this->validateMetadata(
                $environment,
                $debug,
                $connection->getDriverName(),
                $url,
                $connection->getDatabaseName(),
                $this->readColumn($metadata, 'database_name'),
                $appTimezone,
                $dbConfigTimezone,
                $this->readColumn($metadata, 'db_timezone'),
            )) {
                return $reason;
            }

            if (! Schema::hasTable('migrations') || ! Schema::hasTable('users') || ! Schema::hasTable('roles')) {
                return 'Skema PostgreSQL sifora_production belum dimigrasi.';
            }

            return null;
        } catch (Throwable) {
            return 'Koneksi PostgreSQL production tidak dapat diverifikasi dengan aman.';
        }
    }

    public function validateConfiguration(
        string $environment,
        bool $debug,
        string $driver,
        string $url,
        string $configuredDatabase,
        string $appTimezone,
        string $dbConfigTimezone,
    ): ?string {
        if ($environment !== 'production') {
            return 'APP_ENV harus production.';
        }

        if ($debug) {
            return 'APP_DEBUG harus false pada environment production.';
        }

        if ($driver !== 'pgsql') {
            return 'Driver database harus PostgreSQL (pgsql).';
        }

        if (trim($url) !== '') {
            return 'DB_URL harus kosong agar target database eksplisit tidak tertimpa.';
        }

        if ($this->isDisallowedDatabase($configuredDatabase) || $configuredDatabase !== 'sifora_production') {
            return 'Database terkonfigurasi harus tepat sifora_production.';
        }

        if ($appTimezone !== 'Asia/Jakarta' || $dbConfigTimezone !== 'Asia/Jakarta') {
            return 'Timezone aplikasi dan koneksi PostgreSQL harus Asia/Jakarta.';
        }

        return null;
    }

    public function validateMetadata(
        string $environment,
        bool $debug,
        string $driver,
        string $url,
        string $configuredDatabase,
        ?string $actualDatabase,
        string $appTimezone,
        string $dbConfigTimezone,
        ?string $actualDbTimezone,
    ): ?string {
        if ($reason = $this->validateConfiguration(
            $environment,
            $debug,
            $driver,
            $url,
            $configuredDatabase,
            $appTimezone,
            $dbConfigTimezone,
        )) {
            return $reason;
        }

        if ($this->isDisallowedDatabase((string) $actualDatabase) || $actualDatabase !== 'sifora_production') {
            return 'Database PostgreSQL aktual bukan sifora_production.';
        }

        if ($actualDbTimezone !== 'Asia/Jakarta') {
            return 'Timezone sesi PostgreSQL aktual harus Asia/Jakarta.';
        }

        return null;
    }

    private function isDisallowedDatabase(string $database): bool
    {
        if (in_array($database, self::BLOCKED_DATABASES, true)) {
            return true;
        }

        return str_starts_with($database, 'sifora_stage6b1_')
            || str_starts_with($database, 'sifora_test_');
    }

    private function readColumn(object|array|null $row, string $column): ?string
    {
        $value = is_array($row) ? ($row[$column] ?? null) : ($row?->{$column} ?? null);

        return is_string($value) ? $value : null;
    }
}
