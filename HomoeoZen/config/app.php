<?php
declare(strict_types=1);

/**
 * Application configuration for HomoeoZen.
 * Kept separate from public web files.
 */
return [
    'app_name' => 'HomoeoZen',
    'env' => getenv('HOMOEOZEN_ENV') ?: (getenv('HOMEOZEN_ENV') ?: 'development'),
    'debug' => false,
    'timezone' => 'Asia/Dhaka',
    'log_file' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'php_error.log',
    'session' => [
        'name' => 'homoeozen_session',
        'lifetime' => 0,
        'idle_timeout' => 1800,
        'samesite' => 'Lax',
    ],
];
