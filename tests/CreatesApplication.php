<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        if (! $app->environment('testing')) {
            throw new RuntimeException(
                'テスト環境ではありません。'
            );
        }

        $connection = $app['db']->connection();

        if ($connection->getDatabaseName() !== 'testing') {
            throw new RuntimeException(
                'テスト用DBに接続していません。'
            );
        }

        $result = $connection->selectOne(
            'SELECT DATABASE() AS db_name'
        );

        if ($result->db_name !== 'testing') {
            throw new RuntimeException(
                '実際のDB接続先がtestingではありません。'
            );
        }

        return $app;
    }
}
