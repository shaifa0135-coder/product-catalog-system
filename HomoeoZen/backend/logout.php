<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$user = currentUser();
if ($user !== null) {
    logActivity($pdo, (int)$user['id'], 'logout', 'users', (string)$user['id']);
}

logoutUser();
redirectTo('../login.html?status=logged_out');
