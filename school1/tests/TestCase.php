<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['db']->connection();
        $database = $connection->getDatabaseName();
        $sqlite = $connection->getDriverName() === 'sqlite' && $database === ':memory:';
        $maria = $connection->getDriverName() === 'mysql'
            && $connection->getConfig('host') === '127.0.0.1'
            && (int) $connection->getConfig('port') === 33306
            && empty($connection->getConfig('url'))
            && empty($connection->getConfig('unix_socket'))
            && $database === getenv('MERIDIAN_TEST_SCHEMA')
            && preg_match('/^meridian_ci_[a-f0-9]{12}$/D', $database);
        if (! $app->environment('testing') || (! $sqlite && ! $maria)) {
            throw new RuntimeException('Tests require in-memory SQLite or a dedicated Meridian MariaDB test schema.');
        }

        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        return $app;
    }
}
