<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocal = in_array($remoteAddr, ['127.0.0.1', '::1'], true) || PHP_SAPI === 'cli';

if (($appConfig['env'] ?? 'development') !== 'development' || !$isLocal) {
    http_response_code(403);
    exit('Forbidden');
}

$tables = [
    'users',
    'doctor_profiles',
    'medicine_categories',
    'medicines',
    'medicine_indications',
    'diseases',
    'symptoms',
    'disease_symptoms',
    'medicine_diseases',
    'medicine_sources',
    'bookmarks',
    'private_notes',
    'activity_logs',
];
$statusRows = [];
foreach ($tables as $table) {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :tbl'
    );
    $stmt->execute(['tbl' => $table]);
    $exists = (bool)$stmt->fetchColumn();
    $statusRows[$table] = $exists ? 'OK' : 'Missing (import database/schema.sql)';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HomoeoZen Database Test</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f9ff;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .message {
            background: white;
            padding: 35px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            max-width: 480px;
            width: 90%;
        }
        h2 { color: #0284c7; margin-top: 0; }
        p { color: #475569; }
        ul { text-align: left; color: #334155; padding-left: 20px; }
    </style>
</head>
<body>
    <div class="message">
        <h2>HomoeoZen Database Connected Successfully!</h2>
        <p>PHP and MySQL PDO connection is working.</p>
        <ul>
            <?php foreach ($statusRows as $tbl => $state): ?>
                <li><strong><?= htmlspecialchars($tbl, ENT_QUOTES, 'UTF-8') ?>:</strong> <?= htmlspecialchars($state, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</body>
</html>
