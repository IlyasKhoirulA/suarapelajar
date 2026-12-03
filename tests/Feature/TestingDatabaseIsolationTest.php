<?php

namespace Tests\Feature;

use InvalidArgumentException;
use Tests\TestCase;

class TestingDatabaseIsolationTest extends TestCase
{
    public function test_testing_application_exposes_only_mysql_testing_connection(): void
    {
        $this->assertSame('testing', config('app.env'));
        $this->assertSame('testing', env('APP_ENV'));
        $this->assertSame('mysql_testing', config('database.default'));
        $this->assertSame(['mysql_testing'], array_keys(config('database.connections')));
    }

    public function test_named_mysql_connection_cannot_be_resolved_in_testing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Database connection [mysql] not configured.');

        app('db')->connection('mysql');
    }
}
