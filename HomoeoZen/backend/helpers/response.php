<?php
declare(strict_types=1);

/**
 * Sends baseline HTTP security headers for all responses.
 */
function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/**
 * Outputs a JSON response with no-store caching and terminates execution.
 */
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Redirects safely to a relative or local URL and terminates execution.
 */
function redirectTo(string $location): void
{
    header('Location: ' . $location);
    exit;
}
