<?php
declare(strict_types=1);

/**
 * Doctor workspace endpoints: dashboard stats, bookmarks, and private notes.
 */
function handleDoctorDashboard(PDO $pdo, array $user): void
{
    $userStmt = $pdo->prepare(
        'SELECT full_name, email, qualification, registration_no, institution
         FROM users
         WHERE id = :uid
         LIMIT 1'
    );
    $userStmt->execute(['uid' => $user['id']]);
    $doctorInfo = $userStmt->fetch() ?: [];

    $bookmarksStmt = $pdo->prepare(
        'SELECT b.medicine_slug, b.created_at, m.name_en, m.name_bn
         FROM bookmarks b
         LEFT JOIN medicines m ON m.slug = b.medicine_slug
         WHERE b.user_id = :uid
         ORDER BY b.created_at DESC'
    );
    $bookmarksStmt->execute(['uid' => $user['id']]);
    $bookmarkList = $bookmarksStmt->fetchAll();

    $notesStmt = $pdo->prepare(
        'SELECT n.medicine_slug, n.note, n.updated_at, m.name_en, m.name_bn
         FROM private_notes n
         LEFT JOIN medicines m ON m.slug = n.medicine_slug
         WHERE n.user_id = :uid
         ORDER BY n.updated_at DESC'
    );
    $notesStmt->execute(['uid' => $user['id']]);
    $noteList = $notesStmt->fetchAll();

    $medCount = (int)$pdo->query('SELECT COUNT(*) FROM medicines')->fetchColumn();

    $searchStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM activity_logs WHERE user_id = :uid AND action_type = 'clinical_reference_search'"
    );
    $searchStmt->execute(['uid' => $user['id']]);
    $searchesCount = (int)$searchStmt->fetchColumn();

    $recentStmt = $pdo->prepare(
        "SELECT a.entity_id AS medicine_slug, MAX(a.created_at) AS viewed_at, m.name_en, m.name_bn
         FROM activity_logs a
         LEFT JOIN medicines m ON m.slug = a.entity_id
         WHERE a.user_id = :uid AND a.action_type = 'medicine_viewed' AND a.entity_id IS NOT NULL
         GROUP BY a.entity_id, m.name_en, m.name_bn
         ORDER BY viewed_at DESC
         LIMIT 5"
    );
    $recentStmt->execute(['uid' => $user['id']]);
    $recentMedicines = $recentStmt->fetchAll();

    jsonResponse([
        'name' => $doctorInfo['full_name'] ?? $user['name'],
        'email' => $doctorInfo['email'] ?? $user['email'],
        'qualification' => $doctorInfo['qualification'] ?? '',
        'registration_no' => $doctorInfo['registration_no'] ?? '',
        'institution' => $doctorInfo['institution'] ?? '',
        'medicines_count' => $medCount,
        'searches_count' => $searchesCount,
        'bookmarks' => count($bookmarkList),
        'notes' => count($noteList),
        'saved_medicines' => $bookmarkList,
        'saved_notes' => $noteList,
        'recent_medicines' => $recentMedicines,
    ]);
}

function handleDoctorBookmark(PDO $pdo, array $user): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    $slug = strtolower(sanitizeText($_POST['medicine'] ?? ''));
    $operation = strtolower(sanitizeText($_POST['operation'] ?? 'toggle'));
    if (!isValidSlug($slug) || !in_array($operation, ['toggle', 'add', 'remove'], true)) {
        jsonResponse(['error' => 'Invalid medicine or operation'], 422);
    }

    $medStmt = $pdo->prepare('SELECT id FROM medicines WHERE slug = :slug LIMIT 1');
    $medStmt->execute(['slug' => $slug]);
    $medicineId = $medStmt->fetchColumn();
    if (!$medicineId) {
        jsonResponse(['error' => 'Medicine not found'], 404);
    }

    $exists = $pdo->prepare('SELECT 1 FROM bookmarks WHERE user_id = :uid AND medicine_slug = :slug');
    $exists->execute(['uid' => (int)$user['id'], 'slug' => $slug]);
    $isSaved = (bool)$exists->fetchColumn();

    if ($operation === 'remove' || ($operation === 'toggle' && $isSaved)) {
        $del = $pdo->prepare('DELETE FROM bookmarks WHERE user_id = :uid AND medicine_slug = :slug');
        $del->execute(['uid' => (int)$user['id'], 'slug' => $slug]);
        logActivity($pdo, (int)$user['id'], 'bookmark_removed', 'medicines', $slug);
        jsonResponse(['saved' => false]);
    }

    if (!$isSaved) {
        $ins = $pdo->prepare(
            'INSERT IGNORE INTO bookmarks (user_id, medicine_slug, medicine_id) VALUES (:uid, :slug, :mid)'
        );
        $ins->execute(['uid' => (int)$user['id'], 'slug' => $slug, 'mid' => (int)$medicineId]);
        logActivity($pdo, (int)$user['id'], 'bookmark_added', 'medicines', $slug);
    }

    jsonResponse(['saved' => true]);
}

function handleDoctorWorkspace(PDO $pdo, array $user): void
{
    $slug = strtolower(sanitizeText($_GET['medicine'] ?? ''));
    if (!isValidSlug($slug)) {
        jsonResponse(['error' => 'Invalid medicine'], 422);
    }

    $bookmark = $pdo->prepare('SELECT 1 FROM bookmarks WHERE user_id = :uid AND medicine_slug = :slug');
    $bookmark->execute(['uid' => $user['id'], 'slug' => $slug]);

    $note = $pdo->prepare('SELECT note FROM private_notes WHERE user_id = :uid AND medicine_slug = :slug');
    $note->execute(['uid' => $user['id'], 'slug' => $slug]);

    jsonResponse([
        'saved' => (bool)$bookmark->fetchColumn(),
        'note' => (string)($note->fetchColumn() ?: ''),
    ]);
}

function handleDoctorNote(PDO $pdo, array $user): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    $slug = strtolower(sanitizeText($_POST['medicine'] ?? ''));
    $operation = strtolower(sanitizeText($_POST['operation'] ?? 'save'));
    $note = sanitizeText($_POST['note'] ?? '');

    if (!isValidSlug($slug) || !isWithinLength($note, 0, 5000) || !in_array($operation, ['save', 'delete'], true)) {
        jsonResponse(['error' => 'Invalid note'], 422);
    }

    $medStmt = $pdo->prepare('SELECT id FROM medicines WHERE slug = :slug LIMIT 1');
    $medStmt->execute(['slug' => $slug]);
    $medicineId = $medStmt->fetchColumn();
    if (!$medicineId) {
        jsonResponse(['error' => 'Medicine not found'], 404);
    }

    if ($operation === 'delete' || $note === '') {
        $del = $pdo->prepare('DELETE FROM private_notes WHERE user_id = :uid AND medicine_slug = :slug');
        $del->execute(['uid' => (int)$user['id'], 'slug' => $slug]);
        logActivity($pdo, (int)$user['id'], 'note_deleted', 'medicines', $slug);
        jsonResponse(['saved' => false, 'deleted' => true]);
    }

    $upsert = $pdo->prepare(
        'INSERT INTO private_notes (user_id, medicine_slug, medicine_id, note)
         VALUES (:uid, :slug, :mid, :note)
         ON DUPLICATE KEY UPDATE medicine_id = VALUES(medicine_id), note = VALUES(note)'
    );
    $upsert->execute([
        'uid' => (int)$user['id'],
        'slug' => $slug,
        'mid' => (int)$medicineId,
        'note' => $note,
    ]);
    logActivity($pdo, (int)$user['id'], 'note_saved', 'medicines', $slug);

    jsonResponse(['saved' => true]);
}
