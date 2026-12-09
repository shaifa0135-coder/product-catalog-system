<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function resetRedirect(string $status, string $token = ''): void
{
    $url = '../pages/reset-password.html?status=' . rawurlencode($status);
    if ($token !== '') {
        $url .= '&token=' . rawurlencode($token);
    }
    redirectTo($url);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !sameOriginPost()) {
    redirectTo('../login.html?status=invalid_request');
}

$token = sanitizeText($_POST['token'] ?? '');
if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    resetRedirect('csrf_invalid', $token);
}

$password = (string)($_POST['password'] ?? '');
$confirmPassword = (string)($_POST['confirmPassword'] ?? '');

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    resetRedirect('invalid_token');
}

if (mb_strlen($password, 'UTF-8') < 8) {
    resetRedirect('weak_password', $token);
}

if ($password !== $confirmPassword) {
    resetRedirect('password_mismatch', $token);
}

try {
    $tokenHash = hash('sha256', $token);
    $stmt = $pdo->prepare(
        'SELECT id, user_id
         FROM password_resets
         WHERE token_hash = :thash
           AND used_at IS NULL
           AND expires_at > NOW()
         LIMIT 1'
    );
    $stmt->execute(['thash' => $tokenHash]);
    $resetRow = $stmt->fetch();

    if (!$resetRow) {
        resetRedirect('invalid_token');
    }

    $pdo->beginTransaction();

    $updUser = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :uid');
    $updUser->execute([
        'hash' => password_hash($password, PASSWORD_DEFAULT),
        'uid' => (int)$resetRow['user_id'],
    ]);

    $updReset = $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = :id');
    $updReset->execute(['id' => (int)$resetRow['id']]);

    $pdo->commit();

    session_regenerate_id(true);
    generateCsrfToken();
    logActivity($pdo, (int)$resetRow['user_id'], 'password_reset_completed', 'users', (string)$resetRow['user_id']);

    redirectTo('../login.html?status=password_reset_success');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('HomoeoZen reset-password error: ' . $e->getMessage());
    resetRedirect('server_error', $token);
}
