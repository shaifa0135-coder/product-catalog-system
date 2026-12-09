<?php
declare(strict_types=1);

/**
 * CLI-only setup script to create the initial HomoeoZen Admin account.
 * Usage: php backend/seed-admin.php <email> <password> [full_name]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This setup script may only be run from the command line.');
}

require_once __DIR__ . '/config/database.php';

$email = strtolower(trim((string)($argv[1] ?? 'admin@homoeozen.local')));
$password = (string)($argv[2] ?? 'Admin@12345');
$fullName = trim((string)($argv[3] ?? 'HomoeoZen Administrator'));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}

if (mb_strlen($password, 'UTF-8') < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

$pdo = getDbConnection();
$check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$check->execute(['email' => $email]);

if ($check->fetch()) {
    fwrite(STDOUT, "Admin user already exists for {$email}.\n");
    exit(0);
}

$stmt = $pdo->prepare(
    "INSERT INTO users (full_name, email, phone, qualification, password_hash, role, approval_status)
     VALUES (:name, :email, 'N/A', 'System Administrator', :hash, 'admin', 'approved')"
);
$stmt->execute([
    'name' => $fullName,
    'email' => $email,
    'hash' => password_hash($password, PASSWORD_DEFAULT),
]);

$adminId = (int)$pdo->lastInsertId();
$logStmt = $pdo->prepare(
    "INSERT INTO activity_logs (user_id, action_type, entity_type, entity_id, details)
     VALUES (:uid, 'admin_seeded', 'users', :eid, 'Initial administrator account created via CLI')"
);
$logStmt->execute(['uid' => $adminId, 'eid' => (string)$adminId]);

fwrite(STDOUT, "Created admin user: {$email}\n");
