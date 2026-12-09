<?php
declare(strict_types=1);

/**
 * Compatibility wrapper for legacy includes pointing to backend/config/database.php.
 * Delegates to the separated application configuration in /config/database.php.
 */
require_once dirname(__DIR__, 2) . '/config/database.php';

try {
    $pdo = getDbConnection();
} catch (PDOException $e) {
    error_log('HomoeoZen database connection error: ' . $e->getMessage());
    http_response_code(500);
    exit('A database connection could not be established.');
}
