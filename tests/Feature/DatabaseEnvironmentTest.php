<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseEnvironmentTest extends TestCase
{
    public function test_database_connection_uses_testing_database(): void
    {
        $this->assertSame('testing', app()->environment());

        $this->assertSame(
            'testing',
            DB::connection()->getDatabaseName()
        );

        $result = DB::selectOne('SELECT DATABASE() AS db_name');

        $this->assertSame('testing', $result->db_name);
    }
}
