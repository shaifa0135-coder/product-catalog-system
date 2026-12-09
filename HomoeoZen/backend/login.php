<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function loginRedirect(string $status): void
{
    redirectTo('../login.html?status=' . rawurlencode($status));
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !sameOriginPost()) {
    loginRedirect('invalid_request');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    loginRedirect('csrf_invalid');
}

$validation = validateLoginInput($_POST);
if (!$validation['ok']) {
    loginRedirect($validation['status']);
}

$data = $validation['data'];

try {
    $stmt = $pdo->prepare(
        'SELECT id, full_name, email, password_hash, role, approval_status FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute(['email' => $data['email']]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($data['password'], $user['password_hash'])) {
        logActivity($pdo, $user ? (int)$user['id'] : null, 'login_failed', 'users', $user ? (string)$user['id'] : null, 'Invalid password');
        loginRedirect('invalid_credentials');
    }

    if ($user['role'] === 'doctor' && $user['approval_status'] !== 'approved') {
        loginRedirect($user['approval_status'] === 'rejected' ? 'rejected' : 'pending');
    }

    loginUser($user);
    logActivity($pdo, (int)$user['id'], 'login_success', 'users', (string)$user['id']);

    $target = $user['role'] === 'admin'
        ? '../pages/admin-dashboard.html'
        : '../pages/dashboard.html';
    redirectTo($target);
} catch (PDOException $e) {
    error_log('HomoeoZen login error: ' . $e->getMessage());
    loginRedirect('server_error');
}
