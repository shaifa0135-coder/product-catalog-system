<?php
declare(strict_types=1);

/**
 * Profile management and password change endpoints for authenticated users.
 * Explicitly prevents users from changing their own role or approval_status.
 */
function handleProfileGet(PDO $pdo, array $user): void
{
    $stmt = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.phone, u.qualification, u.registration_no, u.institution,
                u.role, u.approval_status, u.created_at,
                dp.specialization, dp.bio, dp.clinic_name, dp.clinic_address, dp.experience_years
         FROM users u
         LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $user['id']]);
    $profile = $stmt->fetch();

    if (!$profile) {
        jsonResponse(['error' => 'Profile not found'], 404);
    }

    jsonResponse(['profile' => $profile]);
}

function handleProfileUpdate(PDO $pdo, array $user): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    $fullName = sanitizeText($_POST['full_name'] ?? '');
    $phone = sanitizeText($_POST['phone'] ?? '');
    $qualification = sanitizeText($_POST['qualification'] ?? '');
    $registrationNo = sanitizeText($_POST['registration_no'] ?? '');
    $institution = sanitizeText($_POST['institution'] ?? '');

    $specialization = sanitizeText($_POST['specialization'] ?? '');
    $bio = sanitizeText($_POST['bio'] ?? '');
    $clinicName = sanitizeText($_POST['clinic_name'] ?? '');
    $clinicAddress = sanitizeText($_POST['clinic_address'] ?? '');
    $experienceRaw = $_POST['experience_years'] ?? '';
    $experienceYears = ($experienceRaw === '' || $experienceRaw === null)
        ? null
        : filter_var($experienceRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 80]]);

    if (
        !isWithinLength($fullName, 1, 150) ||
        !isWithinLength($phone, 1, 40) ||
        !isWithinLength($qualification, 1, 190) ||
        !isWithinLength($registrationNo, 0, 100) ||
        !isWithinLength($institution, 0, 190) ||
        !isWithinLength($specialization, 0, 150) ||
        !isWithinLength($bio, 0, 2000) ||
        !isWithinLength($clinicName, 0, 190) ||
        !isWithinLength($clinicAddress, 0, 255) ||
        ($experienceRaw !== '' && $experienceRaw !== null && $experienceYears === false)
    ) {
        jsonResponse(['error' => 'Invalid profile fields'], 422);
    }

    $stmt = $pdo->prepare(
        'UPDATE users
         SET full_name = :full_name,
             phone = :phone,
             qualification = :qualification,
             registration_no = :registration_no,
             institution = :institution
         WHERE id = :id'
    );
    $stmt->execute([
        'full_name' => $fullName,
        'phone' => $phone,
        'qualification' => $qualification,
        'registration_no' => $registrationNo !== '' ? $registrationNo : null,
        'institution' => $institution !== '' ? $institution : null,
        'id' => $user['id'],
    ]);

    $profileStmt = $pdo->prepare(
        'INSERT INTO doctor_profiles (user_id, specialization, bio, clinic_name, clinic_address, experience_years)
         VALUES (:uid, :spec, :bio, :clinic_name, :clinic_addr, :exp)
         ON DUPLICATE KEY UPDATE
            specialization = VALUES(specialization),
            bio = VALUES(bio),
            clinic_name = VALUES(clinic_name),
            clinic_address = VALUES(clinic_address),
            experience_years = VALUES(experience_years)'
    );
    $profileStmt->execute([
        'uid' => $user['id'],
        'spec' => $specialization !== '' ? $specialization : null,
        'bio' => $bio !== '' ? $bio : null,
        'clinic_name' => $clinicName !== '' ? $clinicName : null,
        'clinic_addr' => $clinicAddress !== '' ? $clinicAddress : null,
        'exp' => $experienceYears,
    ]);

    $_SESSION['user']['name'] = $fullName;
    logActivity($pdo, (int)$user['id'], 'profile_updated', 'users', (string)$user['id']);

    jsonResponse(['updated' => true, 'name' => $fullName]);
}

function handlePasswordChange(PDO $pdo, array $user): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if ($currentPassword === '' || mb_strlen($newPassword, 'UTF-8') < 8 || $newPassword !== $confirmPassword) {
        jsonResponse(['error' => 'Invalid password input'], 422);
    }

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $user['id']]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
        jsonResponse(['error' => 'Current password is incorrect'], 422);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
    $upd->execute(['hash' => $newHash, 'id' => $user['id']]);

    session_regenerate_id(true);
    generateCsrfToken();
    logActivity($pdo, (int)$user['id'], 'password_changed', 'users', (string)$user['id']);

    jsonResponse(['changed' => true, 'csrf_token' => $_SESSION['csrf_token']]);
}
