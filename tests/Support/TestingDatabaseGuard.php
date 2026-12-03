<?php

namespace Tests\Support;

use RuntimeException;

final class TestingDatabaseGuard
{
    private const TEST_CONNECTION = 'mysql_testing';

    private const TEST_DATABASE = 'db_suarapelajar_test';

    private const MAIN_DATABASE = 'db_suarapelajar';

    private const TEST_USERNAME = 'suarapelajar_test';

    public static function assertSafe(array $database): void
    {
        $connectionName = $database['default'] ?? null;
        $connections = $database['connections'] ?? null;

        if ($connectionName !== self::TEST_CONNECTION || ! is_array($connections)) {
            throw new RuntimeException('Test dihentikan: koneksi aktif wajib mysql_testing.');
        }

        if (array_keys($connections) !== [self::TEST_CONNECTION]) {
            throw new RuntimeException('Test dihentikan: mysql_testing harus menjadi satu-satunya koneksi database yang tersedia.');
        }

        $connection = $connections[self::TEST_CONNECTION] ?? null;

        if (! is_array($connection)) {
            throw new RuntimeException('Test dihentikan: konfigurasi mysql_testing tidak valid.');
        }

        if (($connection['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Test dihentikan: driver mysql_testing wajib mysql.');
        }

        if (($connection['database'] ?? null) !== self::TEST_DATABASE
            || ($connection['database'] ?? null) === self::MAIN_DATABASE) {
            throw new RuntimeException('Test dihentikan: database wajib db_suarapelajar_test dan harus terpisah dari database utama.');
        }

        if (($connection['host'] ?? null) !== '127.0.0.1'
            || (string) ($connection['port'] ?? '') !== '3307') {
            throw new RuntimeException('Test dihentikan: host dan port mysql_testing harus 127.0.0.1:3307.');
        }

        if (($connection['url'] ?? null) !== null && $connection['url'] !== '') {
            throw new RuntimeException('Test dihentikan: mysql_testing tidak boleh menggunakan URL koneksi.');
        }

        $socket = $connection['unix_socket'] ?? null;

        if ($socket !== null && $socket !== '') {
            throw new RuntimeException('Test dihentikan: DB_TEST_SOCKET harus kosong agar koneksi memakai host dan port yang diverifikasi.');
        }

        foreach (['read', 'write'] as $override) {
            $value = $connection[$override] ?? null;

            if ($value !== null && $value !== '' && $value !== []) {
                throw new RuntimeException('Test dihentikan: override read/write tidak diizinkan pada koneksi testing.');
            }
        }

        $testUsername = $connection['username'] ?? null;

        if ($testUsername !== self::TEST_USERNAME
            || ! is_string($connection['password'] ?? null)
            || $connection['password'] === '') {
            throw new RuntimeException('Test dihentikan: kredensial harus menggunakan akun MySQL testing khusus.');
        }

    }
}
