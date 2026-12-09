<?php
declare(strict_types=1);

/**
 * Reusable input sanitization and validation helpers.
 */
function sanitizeText(mixed $value): string
{
    return trim((string)($value ?? ''));
}

function normalizeEmail(mixed $value): string
{
    return strtolower(trim((string)($value ?? '')));
}

function isValidEmail(string $email): bool
{
    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false && mb_strlen($email) <= 190;
}

function isWithinLength(string $value, int $min, int $max): bool
{
    $len = mb_strlen($value, 'UTF-8');
    return $len >= $min && $len <= $max;
}

function isValidSlug(string $slug): bool
{
    return preg_match('/^[a-z0-9-]{2,100}$/', $slug) === 1;
}

function isValidApprovalStatus(string $status): bool
{
    return in_array($status, ['approved', 'rejected', 'pending'], true);
}

function isValidMedicineCategory(string $category): bool
{
    return in_array($category, ['plant', 'mineral', 'animal'], true);
}

/**
 * Validates doctor registration POST data.
 * Returns ['ok' => true, 'data' => [...]] or ['ok' => false, 'status' => '<error_code>'].
 */
function validateRegistrationInput(array $post): array
{
    $fullName = sanitizeText($post['fullName'] ?? '');
    $email = normalizeEmail($post['email'] ?? '');
    $phone = sanitizeText($post['phone'] ?? '');
    $qualification = sanitizeText($post['qualification'] ?? '');
    $registrationNumber = sanitizeText($post['registrationNumber'] ?? '');
    $institution = sanitizeText($post['institution'] ?? '');
    $password = (string)($post['password'] ?? '');
    $confirmPassword = (string)($post['confirmPassword'] ?? '');
    $terms = (string)($post['terms'] ?? '');

    if (
        $fullName === '' ||
        $email === '' ||
        $phone === '' ||
        $qualification === '' ||
        $password === '' ||
        $confirmPassword === ''
    ) {
        return ['ok' => false, 'status' => 'missing_fields'];
    }

    if (!isValidEmail($email)) {
        return ['ok' => false, 'status' => 'invalid_email'];
    }

    if (
        !isWithinLength($fullName, 1, 150) ||
        !isWithinLength($phone, 1, 40) ||
        !isWithinLength($qualification, 1, 190) ||
        !isWithinLength($registrationNumber, 0, 100) ||
        !isWithinLength($institution, 0, 190)
    ) {
        return ['ok' => false, 'status' => 'invalid_fields'];
    }

    if (mb_strlen($password, 'UTF-8') < 8) {
        return ['ok' => false, 'status' => 'weak_password'];
    }

    if ($password !== $confirmPassword) {
        return ['ok' => false, 'status' => 'password_mismatch'];
    }

    if ($terms !== '1') {
        return ['ok' => false, 'status' => 'terms_required'];
    }

    return [
        'ok' => true,
        'data' => [
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'qualification' => $qualification,
            'registration_no' => $registrationNumber !== '' ? $registrationNumber : null,
            'institution' => $institution !== '' ? $institution : null,
            'password' => $password,
        ],
    ];
}

/**
 * Validates login POST data.
 */
function validateLoginInput(array $post): array
{
    $email = normalizeEmail($post['email'] ?? '');
    $password = (string)($post['password'] ?? '');

    if (!isValidEmail($email) || $password === '') {
        return ['ok' => false, 'status' => 'invalid_credentials'];
    }

    return [
        'ok' => true,
        'data' => [
            'email' => $email,
            'password' => $password,
        ],
    ];
}
