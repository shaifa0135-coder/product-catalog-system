<?php
declare(strict_types=1);

/**
 * Configures secure PHP error handling and logging.
 * Prevents leaking internal stack traces or database details to clients.
 */
function registerErrorHandlers(array $appConfig): void
{
    $logFile = $appConfig['log_file'] ?? (dirname(__DIR__, 2) . '/storage/logs/php_error.log');
    $logDir = dirname($logFile);

    if (!is_dir($logDir)) {
        @mkdir($logDir, 0750, true);
    }

    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', $logFile);
    error_reporting(E_ALL);

    if (!empty($appConfig['timezone'])) {
        date_default_timezone_set((string)$appConfig['timezone']);
    }

    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        error_log(sprintf('[PHP Error %d] %s in %s:%d', $severity, $message, $file, $line));
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    set_exception_handler(static function (Throwable $e): void {
        error_log(sprintf(
            '[Uncaught %s] %s in %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        if (!headers_sent()) {
            http_response_code(500);
        }

        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $isApi = str_contains($accept, 'application/json')
            || str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'api.php');

        if ($isApi) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store');
            }
            echo json_encode(['error' => 'An internal server error occurred.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo 'An internal server error occurred. Please try again later.';
        exit;
    });
}
