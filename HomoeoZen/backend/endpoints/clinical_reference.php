<?php
declare(strict_types=1);

/**
 * Clinical Reference Aid endpoints for approved doctors.
 * Provides transparent, reference-based disease & symptom lookup without
 * claiming definitive diagnosis or auto-prescribing medicine.
 */
function handleClinicalReferenceMeta(PDO $pdo, array $user): void
{
    try {
        $symptoms = $pdo->query(
            'SELECT id, slug, name_en, name_bn FROM symptoms ORDER BY name_en ASC'
        )->fetchAll();

        $categories = $pdo->query(
            "SELECT DISTINCT category_en, category_bn
             FROM diseases
             WHERE category_en IS NOT NULL AND category_en <> ''
             ORDER BY category_en ASC"
        )->fetchAll();

        $historyStmt = $pdo->prepare(
            "SELECT details, created_at
             FROM activity_logs
             WHERE user_id = :uid AND action_type = 'clinical_reference_search'
             ORDER BY created_at DESC
             LIMIT 5"
        );
        $historyStmt->execute(['uid' => (int)$user['id']]);

        jsonResponse([
            'symptoms' => $symptoms,
            'categories' => $categories,
            'history' => $historyStmt->fetchAll(),
        ]);
    } catch (PDOException $e) {
        error_log('HomoeoZen clinical meta error: ' . $e->getMessage());
        jsonResponse(['error' => 'Failed to load reference metadata'], 500);
    }
}

function handleClinicalReferenceSearch(PDO $pdo, array $user): void
{
    $diseaseQ = sanitizeText($_GET['disease_q'] ?? '');
    $symptomQ = sanitizeText($_GET['symptom_q'] ?? '');
    $category = sanitizeText($_GET['category'] ?? '');
    $rawIds = sanitizeText($_GET['symptom_ids'] ?? '');

    $selectedSymptomIds = [];
    if ($rawIds !== '') {
        foreach (explode(',', $rawIds) as $part) {
            $id = filter_var(trim($part), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $selectedSymptomIds[(int)$id] = (int)$id;
            }
        }
    }

    try {
        // Resolve symptom text query to matching symptom IDs
        $matchedSymptomIds = array_values($selectedSymptomIds);
        if ($symptomQ !== '') {
            $symSearch = $pdo->prepare(
                'SELECT id FROM symptoms WHERE name_en LIKE :sq1 OR name_bn LIKE :sq2'
            );
            $likeSym = '%' . $symptomQ . '%';
            $symSearch->execute(['sq1' => $likeSym, 'sq2' => $likeSym]);
            foreach ($symSearch->fetchAll() as $row) {
                $matchedSymptomIds[] = (int)$row['id'];
            }
        }
        $matchedSymptomIds = array_values(array_unique($matchedSymptomIds));

        // Build candidate disease query
        $sql = 'SELECT DISTINCT d.*
                FROM diseases d
                LEFT JOIN disease_symptoms ds ON ds.disease_id = d.id
                WHERE 1=1';
        $params = [];

        if ($category !== '' && $category !== 'all') {
            $sql .= ' AND d.category_en = :category';
            $params[':category'] = $category;
        }

        if ($diseaseQ !== '' && !empty($matchedSymptomIds)) {
            $inPlaceholders = [];
            foreach ($matchedSymptomIds as $idx => $sid) {
                $ph = ':sid_' . $idx;
                $inPlaceholders[] = $ph;
                $params[$ph] = $sid;
            }
            $sql .= ' AND ((d.name_en LIKE :dq1 OR d.name_bn LIKE :dq2 OR d.description_en LIKE :dq3)
                      OR ds.symptom_id IN (' . implode(',', $inPlaceholders) . '))';
            $likeDis = '%' . $diseaseQ . '%';
            $params[':dq1'] = $likeDis;
            $params[':dq2'] = $likeDis;
            $params[':dq3'] = $likeDis;
        } elseif ($diseaseQ !== '') {
            $sql .= ' AND (d.name_en LIKE :dq1 OR d.name_bn LIKE :dq2 OR d.description_en LIKE :dq3)';
            $likeDis = '%' . $diseaseQ . '%';
            $params[':dq1'] = $likeDis;
            $params[':dq2'] = $likeDis;
            $params[':dq3'] = $likeDis;
        } elseif (!empty($matchedSymptomIds)) {
            $inPlaceholders = [];
            foreach ($matchedSymptomIds as $idx => $sid) {
                $ph = ':sid_' . $idx;
                $inPlaceholders[] = $ph;
                $params[$ph] = $sid;
            }
            $sql .= ' AND ds.symptom_id IN (' . implode(',', $inPlaceholders) . ')';
        } elseif ($symptomQ !== '') {
            // Symptom text did not match any symptom record
            $sql .= ' AND 1=0';
        }

        $sql .= ' ORDER BY d.name_en ASC LIMIT 50';
        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $diseases = $stmt->fetchAll();

        $symDetailStmt = $pdo->prepare(
            'SELECT s.id, s.slug, s.name_en, s.name_bn, ds.relevance_note_en, ds.relevance_note_bn
             FROM disease_symptoms ds
             INNER JOIN symptoms s ON s.id = ds.symptom_id
             WHERE ds.disease_id = :did
             ORDER BY s.name_en ASC'
        );

        $medDetailStmt = $pdo->prepare(
            'SELECT m.slug, m.name_en, m.name_bn, md.relationship_note_en, md.relationship_note_bn, md.is_demo
             FROM medicine_diseases md
             INNER JOIN medicines m ON m.id = md.medicine_id
             WHERE md.disease_id = :did
             ORDER BY m.name_en ASC'
        );

        $results = [];
        $matchedLookup = array_flip($matchedSymptomIds);

        foreach ($diseases as $d) {
            $did = (int)$d['id'];
            $symDetailStmt->execute(['did' => $did]);
            $linkedSymptoms = $symDetailStmt->fetchAll();

            $matchCount = 0;
            foreach ($linkedSymptoms as &$sym) {
                $isMatched = isset($matchedLookup[(int)$sym['id']]);
                $sym['matched'] = $isMatched;
                if ($isMatched) {
                    $matchCount++;
                }
            }
            unset($sym);

            $totalSyms = count($linkedSymptoms);
            $matchRatio = (!empty($matchedSymptomIds) && $totalSyms > 0)
                ? round($matchCount / $totalSyms, 4)
                : null;

            $medDetailStmt->execute(['did' => $did]);
            $linkedMedicines = $medDetailStmt->fetchAll();

            $results[] = [
                'id' => $did,
                'slug' => $d['slug'],
                'category_en' => $d['category_en'],
                'category_bn' => $d['category_bn'],
                'name_en' => $d['name_en'],
                'name_bn' => $d['name_bn'],
                'description_en' => $d['description_en'],
                'description_bn' => $d['description_bn'],
                'warning_signs_en' => $d['warning_signs_en'],
                'warning_signs_bn' => $d['warning_signs_bn'],
                'reference_source' => $d['reference_source'],
                'is_demo' => (bool)$d['is_demo'],
                'matched_symptoms_count' => $matchCount,
                'total_symptoms_count' => $totalSyms,
                'match_ratio' => $matchRatio,
                'symptoms' => $linkedSymptoms,
                'medicines' => $linkedMedicines,
            ];
        }

        // Transparent ranking: highest matched symptom count, then highest coverage ratio
        usort($results, static function (array $a, array $b): int {
            if ($a['matched_symptoms_count'] !== $b['matched_symptoms_count']) {
                return $b['matched_symptoms_count'] <=> $a['matched_symptoms_count'];
            }
            $ra = $a['match_ratio'] ?? 0.0;
            $rb = $b['match_ratio'] ?? 0.0;
            if ($ra !== $rb) {
                return $rb <=> $ra;
            }
            return strcmp((string)$a['name_en'], (string)$b['name_en']);
        });

        if ($diseaseQ !== '' || $symptomQ !== '' || !empty($selectedSymptomIds) || ($category !== '' && $category !== 'all')) {
            $summary = json_encode([
                'disease_q' => $diseaseQ,
                'symptom_q' => $symptomQ,
                'symptom_ids' => array_values($selectedSymptomIds),
                'category' => $category,
                'results_count' => count($results),
            ], JSON_UNESCAPED_UNICODE);
            logActivity($pdo, (int)$user['id'], 'clinical_reference_search', 'diseases', null, $summary ?: null);
        }

        $historyStmt = $pdo->prepare(
            "SELECT details, created_at
             FROM activity_logs
             WHERE user_id = :uid AND action_type = 'clinical_reference_search'
             ORDER BY created_at DESC
             LIMIT 5"
        );
        $historyStmt->execute(['uid' => (int)$user['id']]);

        jsonResponse([
            'results' => $results,
            'matched_symptom_ids' => $matchedSymptomIds,
            'history' => $historyStmt->fetchAll(),
        ]);
    } catch (PDOException $e) {
        error_log('HomoeoZen clinical reference search error: ' . $e->getMessage());
        jsonResponse(['error' => 'Failed to run reference search'], 500);
    }
}
