<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app['db']->connection();

        if (! $app->environment('testing')
            || $database->getDriverName() !== 'sqlite'
            || $database->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Automated test SIFORA hanya boleh memakai SQLite in-memory pada APP_ENV=testing.');
        }

        $app['config']->set([
            'mail.default' => 'array',
            'queue.default' => 'sync',
            'sifora.staging_demo.enabled' => false,
            'services.midtrans.production' => false,
            'services.midtrans.server_key' => null,
            'services.midtrans.signature_secret_key' => null,
            'services.midtrans.client_key' => null,
        ]);
        Http::preventStrayRequests();

        return $app;
    }
}
