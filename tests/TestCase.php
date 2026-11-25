<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Database\Connection;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app['db']->connection();

        $sqliteTesting = $database->getDriverName() === 'sqlite'
            && $database->getDatabaseName() === ':memory:';
        if (! $app->environment('testing')
            || (! $sqliteTesting && ! $this->isIsolatedPostgresTesting($app, $database))) {
            throw new RuntimeException('Automated test SIFORA memerlukan SQLite in-memory atau PostgreSQL testing sementara yang terverifikasi.');
        }

        $app['config']->set([
            'mail.default' => 'array',
            'queue.default' => 'sync',
            'sifora.staging_demo.enabled' => false,
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => null,
            'services.midtrans.signature_secret_key' => null,
            // Historical fixtures explicitly exercise the pre-2026 merchant mode.
            'services.midtrans.legacy_server_key_signature' => true,
            'services.midtrans.client_key' => null,
            'services.midtrans.finish_url' => null,
            'services.midtrans.staging_override_enabled' => false,
            'services.midtrans.staging_override_url' => null,
            'services.midtrans.staging_override_host' => null,
            'services.midtrans.staging_override_path' => null,
            'services.midtrans.staging_finish_host' => null,
            'services.midtrans.staging_finish_path' => null,
        ]);
        Http::preventStrayRequests();

        return $app;
    }

    private function isIsolatedPostgresTesting(Application $app, Connection $database): bool
    {
        if ($database->getDriverName() !== 'pgsql'
            || ($_ENV['SIFORA_PG_TESTING'] ?? null) !== '1') {
            return false;
        }

        $config = $app['config']->get('database.connections.pgsql');
        // An independent, short-lived PG16 container uses a randomly named regression
        // database and login. The cluster nonce is checked on the server before tests migrate.
        $nonce = $_ENV['SIFORA_PG16_TEST_NONCE'] ?? '';
        if ($nonce !== '') {
            $target = 'sifora_regression_'.$nonce;
            if (! preg_match('/^[a-f0-9]{32}$/D', $nonce) || ($config['url'] ?? null)
                || isset($config['read']) || isset($config['write'])
                || $config['host'] !== '127.0.0.1' || (int) $config['port'] < 20000
                || $config['username'] !== $target || $config['database'] !== $target) {
                return false;
            }
            $identity = $database->selectOne("select current_database() as db, current_user as login,
                current_setting('cluster_name') as cluster, current_setting('server_version_num')::int as version");
            return $identity->db === $target && $identity->login === $target && $identity->cluster === $target
                && intdiv($identity->version, 10000) === 16;
        }
        $expectedDirectory = (string) ($_ENV['SIFORA_PG_TEST_DATA_DIRECTORY'] ?? '');
        $normalize = static fn (string $path): string => strtolower(rtrim(str_replace('\\', '/', $path), '/'));
        if (($config['url'] ?? null)
            || ($config['host'] ?? null) !== '127.0.0.1'
            || (int) ($config['port'] ?? 0) < 20000
            || ! str_starts_with((string) ($config['database'] ?? ''), 'sifora_stage6b1_')
            || ! str_starts_with((string) ($config['username'] ?? ''), 'sifora_stage6b1_')
            || ! str_starts_with($normalize($expectedDirectory), $normalize(sys_get_temp_dir()).'/sifora-stage6b1-')
            || ! str_ends_with($normalize($expectedDirectory), '/cluster')) {
            return false;
        }

        $identity = $database->selectOne("select current_database() as db_name, current_user as db_user, host(inet_server_addr()) as db_host, inet_server_port() as db_port, current_setting('data_directory') as data_directory");

        return $identity->db_name === $config['database']
            && $identity->db_user === $config['username']
            && $identity->db_host === '127.0.0.1'
            && (int) $identity->db_port === (int) $config['port']
            && $normalize($identity->data_directory) === $normalize($expectedDirectory);
    }
}
