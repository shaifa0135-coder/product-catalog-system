<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function forgotRedirect(string $status): void
{
    redirectTo('../pages/forgot-password.html?status=' . rawurlencode($status));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !sameOriginPost()) {
    forgotRedirect('invalid_request');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    forgotRedirect('csrf_invalid');
}

$email = normalizeEmail($_POST['email'] ?? '');
if (!isValidEmail($email)) {
    forgotRedirect('invalid_email');
}

try {
    $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        $pdo->prepare('DELETE FROM password_resets WHERE user_id = :uid AND used_at IS NULL')
            ->execute(['uid' => (int)$user['id']]);

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $ins = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:uid, :thash, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
        );
        $ins->execute([
            'uid' => (int)$user['id'],
            'thash' => $tokenHash,
        ]);

        logActivity($pdo, (int)$user['id'], 'password_reset_requested', 'users', (string)$user['id']);

        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
        $isLocal = in_array($remoteAddr, ['127.0.0.1', '::1'], true);
        if (($appConfig['env'] ?? 'development') === 'development' && $isLocal) {
            $_SESSION['dev_reset_link'] = 'reset-password.html?token=' . rawurlencode($rawToken);
        }
    }

    forgotRedirect('sent');
} catch (PDOException $e) {
    error_log('HomoeoZen forgot-password error: ' . $e->getMessage());
    forgotRedirect('server_error');
}
