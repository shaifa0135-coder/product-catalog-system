<?php
declare(strict_types=1);

$appConfig = require dirname(__DIR__) . '/config/app.php';

require_once __DIR__ . '/helpers/error_handler.php';
registerErrorHandlers($appConfig);

require_once __DIR__ . '/helpers/response.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/validation.php';
require_once __DIR__ . '/config/database.php';

sendSecurityHeaders();
initSecureSession($appConfig['session'] ?? []);
