<?php
declare(strict_types=1);

/**
 * Database connection configuration and PDO factory.
 * Supports environment variables and defaults to local XAMPP MySQL settings.
 */
function getDbConfig(): array
{
    return [
        'host' => getenv('HOMOEOZEN_DB_HOST') ?: (getenv('HOMEOZEN_DB_HOST') ?: '127.0.0.1'),
        'port' => getenv('HOMOEOZEN_DB_PORT') ?: (getenv('HOMEOZEN_DB_PORT') ?: '3306'),
        'name' => getenv('HOMOEOZEN_DB_NAME') ?: (getenv('HOMEOZEN_DB_NAME') ?: 'homoeozen'),
        'user' => getenv('HOMOEOZEN_DB_USER') ?: (getenv('HOMEOZEN_DB_USER') ?: 'root'),
        'password' => getenv('HOMOEOZEN_DB_PASSWORD') !== false
            ? getenv('HOMOEOZEN_DB_PASSWORD')
            : (getenv('HOMEOZEN_DB_PASSWORD') !== false ? getenv('HOMEOZEN_DB_PASSWORD') : ''),
        'charset' => 'utf8mb4',
    ];
}

/**
 * Returns a shared PDO connection with prepared statements enforced.
 */
function getDbConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = getDbConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['name'],
        $cfg['charset']
    );

    $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
