<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/endpoints/medicines.php';
require_once __DIR__ . '/endpoints/doctor.php';
require_once __DIR__ . '/endpoints/admin.php';
require_once __DIR__ . '/endpoints/profile.php';
require_once __DIR__ . '/endpoints/clinical_reference.php';
require_once __DIR__ . '/endpoints/admin_catalog.php';

$action = strtolower(sanitizeText($_GET['action'] ?? $_POST['action'] ?? ''));
$user = currentUser();

// Public endpoints
if ($action === 'session') {
    $devResetLink = null;
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
    if (($appConfig['env'] ?? 'development') === 'development' && in_array($remoteAddr, ['127.0.0.1', '::1'], true)) {
        $devResetLink = $_SESSION['dev_reset_link'] ?? null;
        unset($_SESSION['dev_reset_link']);
    }

    jsonResponse([
        'user' => $user,
        'csrf_token' => generateCsrfToken(),
        'dev_reset_link' => $devResetLink,
    ]);
}

// Authenticated endpoints (approved doctors and admins)
if ($user === null) {
    jsonResponse(['error' => 'Unauthorized'], 401);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!sameOriginPost()) {
        jsonResponse(['error' => 'Invalid request origin'], 403);
    }
    $csrfHeader = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? null);
    if (!verifyCsrfToken(is_string($csrfHeader) ? $csrfHeader : null)) {
        jsonResponse(['error' => 'Invalid CSRF token'], 403);
    }
}

switch ($action) {
    case 'medicines':
        requireAuth(null, $pdo);
        handleMedicinesList($pdo);
        break;

    case 'medicine':
        $authUser = requireAuth(null, $pdo);
        handleMedicineDetail($pdo, $authUser);
        break;

    case 'clinical_reference_meta':
        $authUser = requireAuth(null, $pdo);
        handleClinicalReferenceMeta($pdo, $authUser);
        break;

    case 'clinical_reference':
        $authUser = requireAuth(null, $pdo);
        handleClinicalReferenceSearch($pdo, $authUser);
        break;

    case 'dashboard':
        $authUser = requireAuth('doctor', $pdo);
        handleDoctorDashboard($pdo, $authUser);
        break;

    case 'bookmark':
        $authUser = requireAuth('doctor', $pdo);
        handleDoctorBookmark($pdo, $authUser);
        break;

    case 'workspace':
        $authUser = requireAuth('doctor', $pdo);
        handleDoctorWorkspace($pdo, $authUser);
        break;

    case 'note':
        $authUser = requireAuth('doctor', $pdo);
        handleDoctorNote($pdo, $authUser);
        break;

    case 'profile':
        $authUser = requireAuth(null, $pdo);
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            handleProfileUpdate($pdo, $authUser);
        } else {
            handleProfileGet($pdo, $authUser);
        }
        break;

    case 'change_password':
        $authUser = requireAuth(null, $pdo);
        handlePasswordChange($pdo, $authUser);
        break;

    case 'admin':
        handleAdminDoctors($pdo);
        break;

    case 'admin_medicine':
        $adminUser = requireAuth('admin', $pdo);
        handleAdminMedicine($pdo, $adminUser);
        break;

    case 'admin_category':
        handleAdminCategories($pdo);
        break;

    case 'admin_disease':
        handleAdminDiseases($pdo);
        break;

    case 'admin_symptom':
        handleAdminSymptoms($pdo);
        break;

    case 'admin_disease_symptom':
        handleAdminDiseaseSymptoms($pdo);
        break;

    case 'admin_disease_medicine':
        handleAdminDiseaseMedicines($pdo);
        break;

    case 'admin_source':
        handleAdminSources($pdo);
        break;

    default:
        jsonResponse(['error' => 'Unknown action'], 404);
}
