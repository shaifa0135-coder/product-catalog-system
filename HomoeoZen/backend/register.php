<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !sameOriginPost()) {
    redirectTo('../pages/register.html');
}

function redirectWithStatus(string $status): void
{
    redirectTo('../pages/register.html?status=' . rawurlencode($status));
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    redirectWithStatus('csrf_invalid');
}

$validation = validateRegistrationInput($_POST);
if (!$validation['ok']) {
    redirectWithStatus($validation['status']);
}

$data = $validation['data'];

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $data['email']]);

    if ($check->fetch()) {
        redirectWithStatus('email_exists');
    }

    $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (
                full_name,
                email,
                phone,
                qualification,
                registration_no,
                institution,
                password_hash,
                role,
                approval_status
            ) VALUES (
                :full_name,
                :email,
                :phone,
                :qualification,
                :registration_no,
                :institution,
                :password_hash,
                'doctor',
                'pending'
            )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'full_name' => $data['full_name'],
        'email' => $data['email'],
        'phone' => $data['phone'],
        'qualification' => $data['qualification'],
        'registration_no' => $data['registration_no'],
        'institution' => $data['institution'],
        'password_hash' => $passwordHash,
    ]);

    $newUserId = (int)$pdo->lastInsertId();
    $profileStmt = $pdo->prepare('INSERT IGNORE INTO doctor_profiles (user_id) VALUES (:uid)');
    $profileStmt->execute(['uid' => $newUserId]);

    logActivity($pdo, $newUserId, 'doctor_registered', 'users', (string)$newUserId);

    redirectWithStatus('success');
} catch (PDOException $e) {
    error_log('HomoeoZen registration error: ' . $e->getMessage());
    redirectWithStatus('server_error');
}
