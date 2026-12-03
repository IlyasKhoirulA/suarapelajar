<?php

namespace Tests\Unit;

use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\TestingDatabaseGuard;

class TestingDatabaseGuardTest extends TestCase
{
    public function test_testing_environment_configures_only_mysql_testing(): void
    {
        $previousContainer = Container::getInstance();
        new Application(dirname(__DIR__, 2));

        try {
            $configuration = require dirname(__DIR__, 2).'/config/database.php';

            $this->assertSame(['mysql_testing'], array_keys($configuration['connections']));
        } finally {
            Container::setInstance($previousContainer);
        }
    }

    public function test_guard_accepts_only_the_dedicated_testing_connection(): void
    {
        TestingDatabaseGuard::assertSafe($this->configuration());

        $this->assertTrue(true);
    }

    public function test_guard_rejects_the_main_database(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['database'] = 'db_suarapelajar';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('database wajib db_suarapelajar_test');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_connection_other_than_mysql_testing(): void
    {
        $configuration = $this->configuration();
        $configuration['default'] = 'mysql';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('koneksi aktif wajib mysql_testing');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_an_unexpected_testing_database_name(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['database'] = 'another_database';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('database wajib db_suarapelajar_test');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_database_url_on_either_connection(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['url'] = 'mysql://invalid-placeholder';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('mysql_testing tidak boleh menggunakan URL');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_socket_override(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['unix_socket'] = '\\mysql\\alternate.sock';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_TEST_SOCKET harus kosong');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_socket_value_of_zero(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['unix_socket'] = '0';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DB_TEST_SOCKET harus kosong');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_an_alternative_connection_pointing_to_main_database(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql'] = [
            'driver' => 'mysql',
            'database' => 'db_suarapelajar',
        ];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('mysql_testing harus menjadi satu-satunya koneksi');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_an_alternative_connection_with_main_credentials(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql'] = [
            'driver' => 'mysql',
            'database' => 'another_database',
            'username' => 'main-user',
            'password' => 'main-password-placeholder',
        ];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('mysql_testing harus menjadi satu-satunya koneksi');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_read_or_write_connection_overrides(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['read'] = ['database' => 'db_suarapelajar'];

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('override read/write tidak diizinkan');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_non_testing_database_username(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['username'] = 'main-user';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('akun MySQL testing khusus');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_non_mysql_driver(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['driver'] = 'sqlite';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('driver mysql_testing wajib mysql');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    public function test_guard_rejects_a_host_or_port_override(): void
    {
        $configuration = $this->configuration();
        $configuration['connections']['mysql_testing']['port'] = '3306';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('host dan port mysql_testing harus 127.0.0.1:3307');
        TestingDatabaseGuard::assertSafe($configuration);
    }

    private function configuration(): array
    {
        return [
            'default' => 'mysql_testing',
            'connections' => [
                'mysql_testing' => [
                    'driver' => 'mysql',
                    'url' => null,
                    'host' => '127.0.0.1',
                    'port' => '3307',
                    'unix_socket' => '',
                    'database' => 'db_suarapelajar_test',
                    'username' => 'suarapelajar_test',
                    'password' => 'placeholder-not-a-secret',
                ],
            ],
        ];
    }
}
