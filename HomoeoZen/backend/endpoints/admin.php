<?php
declare(strict_types=1);

/**
 * Admin management endpoints: doctor approvals, account management, overview stats, and activity logs.
 */
function handleAdminDoctors(PDO $pdo): void
{
    $admin = requireAuth('admin', $pdo);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $operation = strtolower(sanitizeText($_POST['operation'] ?? 'status'));
        $id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (!$id) {
            jsonResponse(['error' => 'Invalid doctor ID'], 422);
        }

        if ($operation === 'delete') {
            $del = $pdo->prepare("DELETE FROM users WHERE id = :id AND role = 'doctor'");
            $del->execute(['id' => $id]);
            logActivity($pdo, (int)$admin['id'], 'doctor_deleted', 'users', (string)$id);
            jsonResponse(['deleted' => $del->rowCount() > 0]);
        }

        $status = sanitizeText($_POST['status'] ?? '');
        if (!isValidApprovalStatus($status)) {
            jsonResponse(['error' => 'Invalid approval status'], 422);
        }

        $stmt = $pdo->prepare("UPDATE users SET approval_status = :status WHERE id = :id AND role = 'doctor'");
        $stmt->execute(['status' => $status, 'id' => $id]);

        if ($status === 'approved') {
            $prof = $pdo->prepare(
                'INSERT INTO doctor_profiles (user_id, verified_by, verified_at)
                 VALUES (:uid, :vid, NOW())
                 ON DUPLICATE KEY UPDATE verified_by = VALUES(verified_by), verified_at = VALUES(verified_at)'
            );
            $prof->execute(['uid' => $id, 'vid' => $admin['id']]);
        }

        logActivity($pdo, (int)$admin['id'], 'doctor_status_updated', 'users', (string)$id, 'status=' . $status);
        jsonResponse(['updated' => true, 'status' => $status]);
    }

    $counts = $pdo->query(
        "SELECT COUNT(*) AS total, SUM(approval_status = 'pending') AS pending
         FROM users
         WHERE role = 'doctor'"
    )->fetch();

    $doctors = $pdo->query(
        "SELECT id, full_name, email, phone, qualification, registration_no, institution, approval_status, created_at
         FROM users
         WHERE role = 'doctor'
         ORDER BY created_at DESC"
    )->fetchAll();

    $medicinesCount = (int)$pdo->query('SELECT COUNT(*) FROM medicines')->fetchColumn();
    $demoMeds = (int)$pdo->query("SELECT COUNT(*) FROM medicines WHERE verification_status = 'demo'")->fetchColumn();
    $demoSources = (int)$pdo->query("SELECT COUNT(*) FROM medicine_sources WHERE verification_status = 'demo'")->fetchColumn();

    $activity = $pdo->query(
        "SELECT a.id, a.action_type, a.entity_type, a.entity_id, a.details, a.created_at,
                u.full_name AS actor_name, u.email AS actor_email
         FROM activity_logs a
         LEFT JOIN users u ON u.id = a.user_id
         ORDER BY a.created_at DESC
         LIMIT 20"
    )->fetchAll();

    jsonResponse([
        'admin_name' => $admin['name'],
        'total' => (int)($counts['total'] ?? 0),
        'pending' => (int)($counts['pending'] ?? 0),
        'medicines_count' => $medicinesCount,
        'references_to_review' => $demoMeds + $demoSources,
        'doctors' => $doctors,
        'activity' => $activity,
    ]);
}
