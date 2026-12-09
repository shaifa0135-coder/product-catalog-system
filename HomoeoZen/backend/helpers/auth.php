<?php
declare(strict_types=1);

/**
 * Initializes a hardened PHP session and enforces idle expiration.
 */
function initSecureSession(array $sessionConfig = []): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $name = (string)($sessionConfig['name'] ?? 'homoeozen_session');
    $samesite = (string)($sessionConfig['samesite'] ?? 'Lax');
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_name($name);
    session_set_cookie_params([
        'lifetime' => (int)($sessionConfig['lifetime'] ?? 0),
        'path' => '/',
        'httponly' => true,
        'samesite' => $samesite,
        'secure' => $isHttps,
    ]);

    session_start();

    $idleTimeout = (int)($sessionConfig['idle_timeout'] ?? 1800);
    if ($idleTimeout > 0 && isset($_SESSION['user'])) {
        $lastActivity = (int)($_SESSION['last_activity'] ?? time());
        if ((time() - $lastActivity) > $idleTimeout) {
            logoutUser();
            session_start();
            $_SESSION['expired_notice'] = true;
            generateCsrfToken();
            return;
        }
    }

    $_SESSION['last_activity'] = time();
}

/**
 * Returns the currently authenticated user array or null.
 */
function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

/**
 * Checks whether a user is logged in.
 */
function isLoggedIn(): bool
{
    return currentUser() !== null;
}

/**
 * Checks whether the current user has the given role.
 */
function hasRole(string $role): bool
{
    $user = currentUser();
    return $user !== null && ($user['role'] ?? '') === $role;
}

/**
 * Requires an authenticated user (and optional role) for API endpoints.
 * Re-validates role and doctor approval_status against the database.
 */
function requireAuth(?string $role = null, ?PDO $pdo = null): array
{
    $sessionUser = currentUser();
    if ($sessionUser === null) {
        $expired = !empty($_SESSION['expired_notice']);
        unset($_SESSION['expired_notice']);
        jsonResponse(['error' => $expired ? 'Session expired' : 'Unauthorized', 'expired' => $expired], 401);
    }

    if ($pdo === null && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    if ($pdo instanceof PDO) {
        $stmt = $pdo->prepare(
            'SELECT id, full_name, email, role, approval_status FROM users WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => (int)$sessionUser['id']]);
        $dbUser = $stmt->fetch();

        if (!$dbUser || ($dbUser['role'] === 'doctor' && $dbUser['approval_status'] !== 'approved')) {
            logoutUser();
            jsonResponse(['error' => 'Unauthorized'], 401);
        }

        $_SESSION['user'] = [
            'id' => (int)$dbUser['id'],
            'name' => (string)$dbUser['full_name'],
            'email' => (string)$dbUser['email'],
            'role' => (string)$dbUser['role'],
        ];
        $sessionUser = $_SESSION['user'];
    }

    if ($role !== null && ($sessionUser['role'] ?? '') !== $role) {
        jsonResponse(['error' => 'Forbidden'], 403);
    }

    return $sessionUser;
}

/**
 * Backward-compatible alias for requireAuth().
 */
function requireUser(?string $role = null): array
{
    return requireAuth($role);
}

/**
 * Stores authenticated user data in session and regenerates session ID.
 */
function loginUser(array $userRow): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$userRow['id'],
        'name' => (string)$userRow['full_name'],
        'email' => (string)$userRow['email'],
        'role' => (string)$userRow['role'],
    ];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['expired_notice']);
    generateCsrfToken();
}

/**
 * Destroys the current session and clears the session cookie.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Generates (or returns existing) per-session CSRF token.
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token against the session token.
 */
function verifyCsrfToken(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

/**
 * Checks that a POST request originates from the same host.
 */
function sameOriginPost(): bool
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return true;
    }

    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host === '' || !preg_match('/^[a-zA-Z0-9.\-:]+$/', $host)) {
        return false;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $expectedOrigin = $scheme . '://' . $host;

    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '') {
        return hash_equals($expectedOrigin, $origin);
    }

    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    if ($referer !== '') {
        $parsed = parse_url($referer);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return false;
        }
        $refOrigin = ($parsed['scheme'] ?? 'http') . '://' . $parsed['host']
            . (isset($parsed['port']) ? ':' . $parsed['port'] : '');
        return hash_equals($expectedOrigin, $refOrigin);
    }

    return true;
}

/**
 * Records an authentication or management event in activity_logs.
 */
function logActivity(
    PDO $pdo,
    ?int $userId,
    string $actionType,
    ?string $entityType = null,
    ?string $entityId = null,
    ?string $details = null
): void {
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, action_type, entity_type, entity_id, details, ip_address)
             VALUES (:uid, :action, :etype, :eid, :details, :ip)'
        );
        $stmt->execute([
            'uid' => $userId,
            'action' => $actionType,
            'etype' => $entityType,
            'eid' => $entityId,
            'details' => $details,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        error_log('HomoeoZen activity_logs warning: ' . $e->getMessage());
    }
}
