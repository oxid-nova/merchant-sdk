<?php

declare(strict_types=1);

namespace OxidNova\MerchantSdk\Tests\Support;

use PDO;
use RuntimeException;

/**
 * The database of the integration tests: the engine that DATABASE_URL names (MySQL or PostgreSQL).
 */
final class Database
{
    private const array DRIVERS = ['mysql' => 'mysql', 'postgresql' => 'pgsql'];

    public static function connect(): PDO
    {
        $url = getenv('DATABASE_URL');
        $parts = is_string($url) ? parse_url($url) : false;
        $driver = self::DRIVERS[is_array($parts) ? ($parts['scheme'] ?? '') : ''] ?? null;
        if (!is_array($parts) || $driver === null) {
            throw new RuntimeException('DATABASE_URL must name a MySQL or a PostgreSQL database for the tests.');
        }
        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s',
            $driver,
            $parts['host'] ?? '',
            $parts['port'] ?? 0,
            ltrim($parts['path'] ?? '', '/'),
        );

        return new PDO($dsn, $parts['user'] ?? '', $parts['pass'] ?? '');
    }
}
