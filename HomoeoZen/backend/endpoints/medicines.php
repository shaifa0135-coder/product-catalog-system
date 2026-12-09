<?php
declare(strict_types=1);

/**
 * Public and Admin medicine reference endpoints.
 */
function handleMedicinesList(PDO $pdo): void
{
    $category = strtolower(sanitizeText($_GET['category'] ?? 'all'));
    $query = sanitizeText($_GET['q'] ?? '');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = (int)($_GET['per_page'] ?? 9);
    if ($perPage < 1 || $perPage > 50) {
        $perPage = 9;
    }

    $where = ' WHERE 1=1';
    $params = [];

    if ($category !== '' && $category !== 'all' && isValidMedicineCategory($category)) {
        $where .= ' AND m.category = :category';
        $params['category'] = $category;
    }

    if ($query !== '') {
        $where .= ' AND (m.name_en LIKE :q1 OR m.name_bn LIKE :q2 OR m.source_material_en LIKE :q3 OR m.source_material_bn LIKE :q4)';
        $like = '%' . $query . '%';
        $params['q1'] = $like;
        $params['q2'] = $like;
        $params['q3'] = $like;
        $params['q4'] = $like;
    }

    try {
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM medicines m' . $where);
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT m.id, m.slug, m.name_en, m.name_bn, m.source_material_en, m.source_material_bn,
                       m.category, m.icon, m.summary_en, m.summary_bn, m.verification_status
                FROM medicines m'
                . $where .
                ' ORDER BY m.name_en ASC LIMIT :limit OFFSET :offset';

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        jsonResponse([
            'medicines' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ]);
    } catch (PDOException $e) {
        error_log('HomoeoZen medicines list error: ' . $e->getMessage());
        jsonResponse(['error' => 'Failed to load medicine records'], 500);
    }
}

function handleMedicineDetail(PDO $pdo, ?array $user = null): void
{
    $rawId = $_GET['id'] ?? null;
    $slug = strtolower(sanitizeText($_GET['medicine'] ?? $_GET['slug'] ?? ''));

    $id = ($rawId !== null && $rawId !== '')
        ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;

    if ($id === false && !isValidSlug($slug)) {
        jsonResponse(['error' => 'Invalid medicine identifier'], 422);
    }

    try {
        if ($id !== false) {
            $stmt = $pdo->prepare(
                'SELECT m.*, mc.name_en AS category_name_en, mc.name_bn AS category_name_bn
                 FROM medicines m
                 LEFT JOIN medicine_categories mc ON mc.id = m.category_id
                 WHERE m.id = :id
                 LIMIT 1'
            );
            $stmt->execute(['id' => $id]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT m.*, mc.name_en AS category_name_en, mc.name_bn AS category_name_bn
                 FROM medicines m
                 LEFT JOIN medicine_categories mc ON mc.id = m.category_id
                 WHERE m.slug = :slug
                 LIMIT 1'
            );
            $stmt->execute(['slug' => $slug]);
        }

        $medicine = $stmt->fetch();
        if (!$medicine) {
            jsonResponse(['error' => 'Medicine not found'], 404);
        }

        $medId = (int)$medicine['id'];

        $indStmt = $pdo->prepare(
            'SELECT id, title_en, title_bn, description_en, description_bn, evidence_level
             FROM medicine_indications
             WHERE medicine_id = :mid
             ORDER BY id ASC'
        );
        $indStmt->execute(['mid' => $medId]);

        $condStmt = $pdo->prepare(
            'SELECT d.id, d.slug, d.name_en, d.name_bn, d.description_en, d.description_bn,
                    md.relationship_note_en, md.relationship_note_bn, md.is_demo
             FROM medicine_diseases md
             INNER JOIN diseases d ON d.id = md.disease_id
             WHERE md.medicine_id = :mid
             ORDER BY d.name_en ASC'
        );
        $condStmt->execute(['mid' => $medId]);

        $symStmt = $pdo->prepare(
            'SELECT DISTINCT s.id, s.slug, s.name_en, s.name_bn, s.description_en, s.description_bn
             FROM medicine_diseases md
             INNER JOIN disease_symptoms ds ON ds.disease_id = md.disease_id
             INNER JOIN symptoms s ON s.id = ds.symptom_id
             WHERE md.medicine_id = :mid
             ORDER BY s.name_en ASC'
        );
        $symStmt->execute(['mid' => $medId]);

        $srcStmt = $pdo->prepare(
            'SELECT id, source_title, author_or_org, publication_details, page_number, source_url, verification_status
             FROM medicine_sources
             WHERE medicine_id = :mid
             ORDER BY id ASC'
        );
        $srcStmt->execute(['mid' => $medId]);

        if ($user !== null && isset($user['id'])) {
            logActivity($pdo, (int)$user['id'], 'medicine_viewed', 'medicines', (string)$medicine['slug']);
        }

        jsonResponse([
            'medicine' => $medicine,
            'indications' => $indStmt->fetchAll(),
            'related_conditions' => $condStmt->fetchAll(),
            'related_symptoms' => $symStmt->fetchAll(),
            'sources' => $srcStmt->fetchAll(),
        ]);
    } catch (PDOException $e) {
        error_log('HomoeoZen medicine detail error: ' . $e->getMessage());
        jsonResponse(['error' => 'Failed to load medicine details'], 500);
    }
}

function handleAdminMedicine(PDO $pdo, ?array $admin = null): void
{
    if ($admin === null) {
        $admin = requireAuth('admin', $pdo);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $rows = $pdo->query('SELECT * FROM medicines ORDER BY name_en ASC')->fetchAll();
        jsonResponse(['medicines' => $rows]);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['error' => 'Method not allowed'], 405);
    }

    $operation = strtolower(sanitizeText($_POST['operation'] ?? 'save'));

    if ($operation === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            jsonResponse(['error' => 'Invalid medicine ID'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM medicines WHERE id = :id');
        $stmt->execute(['id' => $id]);
        logActivity($pdo, (int)$admin['id'], 'medicine_deleted', 'medicines', (string)$id);
        jsonResponse(['deleted' => $stmt->rowCount() > 0]);
    }

    $slug = strtolower(sanitizeText($_POST['slug'] ?? ''));
    $nameEn = sanitizeText($_POST['name_en'] ?? '');
    $nameBn = sanitizeText($_POST['name_bn'] ?? '');
    $sourceEn = sanitizeText($_POST['source_material_en'] ?? '');
    $sourceBn = sanitizeText($_POST['source_material_bn'] ?? '');
    $category = strtolower(sanitizeText($_POST['category'] ?? 'plant'));
    $icon = sanitizeText($_POST['icon'] ?? '🌿');
    $summaryEn = sanitizeText($_POST['summary_en'] ?? '');
    $summaryBn = sanitizeText($_POST['summary_bn'] ?? '');
    $descEn = sanitizeText($_POST['description_en'] ?? '');
    $descBn = sanitizeText($_POST['description_bn'] ?? '');
    $tradEn = sanitizeText($_POST['traditional_reference_en'] ?? '');
    $prepEn = sanitizeText($_POST['preparation_info_en'] ?? '');
    $usageEn = sanitizeText($_POST['usage_info_en'] ?? '');
    $durationEn = sanitizeText($_POST['duration_info_en'] ?? '');
    $precautionsEn = sanitizeText($_POST['precautions_en'] ?? '');
    $contraindicationsEn = sanitizeText($_POST['contraindications_en'] ?? '');
    $safetyEn = sanitizeText($_POST['safety_notes_en'] ?? '');
    $status = strtolower(sanitizeText($_POST['verification_status'] ?? 'demo'));

    if (
        !isValidSlug($slug) ||
        !isWithinLength($nameEn, 1, 150) ||
        !isWithinLength($nameBn, 1, 150) ||
        !isWithinLength($sourceEn, 1, 190) ||
        !isValidMedicineCategory($category) ||
        !in_array($status, ['demo', 'verified'], true)
    ) {
        jsonResponse(['error' => 'Invalid medicine fields'], 422);
    }

    $catStmt = $pdo->prepare('SELECT id FROM medicine_categories WHERE slug = :slug LIMIT 1');
    $catStmt->execute(['slug' => $category]);
    $catId = $catStmt->fetchColumn() ?: null;

    $sql = 'INSERT INTO medicines (
                slug, category_id, name_en, name_bn, source_material_en, source_material_bn,
                category, icon, summary_en, summary_bn, description_en, description_bn,
                traditional_reference_en, preparation_info_en, usage_info_en, duration_info_en,
                precautions_en, contraindications_en, safety_notes_en, verification_status
            ) VALUES (
                :slug, :cat_id, :name_en, :name_bn, :source_en, :source_bn,
                :category, :icon, :summary_en, :summary_bn, :desc_en, :desc_bn,
                :trad_en, :prep_en, :usage_en, :duration_en,
                :precautions_en, :contra_en, :safety_en, :status
            )
            ON DUPLICATE KEY UPDATE
                category_id = VALUES(category_id),
                name_en = VALUES(name_en),
                name_bn = VALUES(name_bn),
                source_material_en = VALUES(source_material_en),
                source_material_bn = VALUES(source_material_bn),
                category = VALUES(category),
                icon = VALUES(icon),
                summary_en = VALUES(summary_en),
                summary_bn = VALUES(summary_bn),
                description_en = VALUES(description_en),
                description_bn = VALUES(description_bn),
                traditional_reference_en = VALUES(traditional_reference_en),
                preparation_info_en = VALUES(preparation_info_en),
                usage_info_en = VALUES(usage_info_en),
                duration_info_en = VALUES(duration_info_en),
                precautions_en = VALUES(precautions_en),
                contraindications_en = VALUES(contraindications_en),
                safety_notes_en = VALUES(safety_notes_en),
                verification_status = VALUES(verification_status)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'slug' => $slug,
        'cat_id' => $catId,
        'name_en' => $nameEn,
        'name_bn' => $nameBn,
        'source_en' => $sourceEn,
        'source_bn' => $sourceBn !== '' ? $sourceBn : $sourceEn,
        'category' => $category,
        'icon' => $icon !== '' ? $icon : '🌿',
        'summary_en' => $summaryEn !== '' ? $summaryEn : $nameEn,
        'summary_bn' => $summaryBn !== '' ? $summaryBn : $nameBn,
        'desc_en' => $descEn !== '' ? $descEn : null,
        'desc_bn' => $descBn !== '' ? $descBn : null,
        'trad_en' => $tradEn !== '' ? $tradEn : null,
        'prep_en' => $prepEn !== '' ? $prepEn : null,
        'usage_en' => $usageEn !== '' ? $usageEn : null,
        'duration_en' => $durationEn !== '' ? $durationEn : null,
        'precautions_en' => $precautionsEn !== '' ? $precautionsEn : null,
        'contra_en' => $contraindicationsEn !== '' ? $contraindicationsEn : null,
        'safety_en' => $safetyEn !== '' ? $safetyEn : null,
        'status' => $status,
    ]);

    logActivity($pdo, (int)$admin['id'], 'medicine_saved', 'medicines', $slug);
    jsonResponse(['saved' => true, 'slug' => $slug]);
}
