<?php

define('GREENLEDGER', true);   // views refuse to run without this
date_default_timezone_set('Asia/Manila');
ini_set('display_errors', '0');   // never show technical errors to users
ini_set('log_errors', '1');

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);

// Load a class file automatically the first time the class is used.
spl_autoload_register(function (string $class): void {
    foreach (['config', 'models', 'controllers'] as $folder) {
        $file = __DIR__ . "/$folder/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// Escapes text before showing it in a page (protects against XSS).
function e(mixed $value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES, 'UTF-8');
}

// Hidden security token that every POST form must include (CSRF protection).
function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

// Allowed pages and actions.
$crud   = ['index', 'store', 'edit', 'update', 'destroy'];
$routes = [
    'auth'          => ['AuthController',         ['login', 'logout', 'register']],
    'dashboard'     => ['DashboardController',    ['index', 'live']],
    'plant'         => ['PlantController',        $crud],
    'maintenance'   => ['MaintenanceController',  $crud],
    'growth_record' => ['GrowthRecordController', $crud],
    'species'       => ['SpeciesController',      $crud],
    'location'      => ['LocationController',     $crud],
];

$page   = is_string($_GET['page'] ?? null)   ? $_GET['page']   : 'dashboard';
$action = is_string($_GET['action'] ?? null) ? $_GET['action'] : ($page === 'auth' ? 'login' : 'index');
$isLive = ($page === 'dashboard' && $action === 'live');

if (!isset($routes[$page]) || !in_array($action, $routes[$page][1], true)) {
    http_response_code(404);
    $errorMessage = 'Page not found.';
    require __DIR__ . '/views/error_view.php';
    exit;
}

if (!empty($_SESSION['user_id'])
    && !in_array($_SESSION['role'] ?? null, ['user', 'admin', 'student'], true)) {
    $_SESSION = [
        'flash' => [
            'type' => 'info',
            'message' => 'Please log in again to refresh your account permissions.',
        ],
    ];
    session_regenerate_id(true);
}

// Everything except the login page requires a logged-in user.
if ($page !== 'auth' && empty($_SESSION['user_id'])) {
    if ($isLive) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Please log in again.']);
    } else {
        header('Location: index.php?page=auth');
    }
    exit;
}

if ($page !== 'auth' && !in_array($_SESSION['role'] ?? '', ['user', 'admin'], true)
    && in_array($action, ['edit', 'store', 'update'], true)) {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Your account cannot change records.',
    ];
    header("Location: index.php?page=$page");
    exit;
}

if ($page !== 'auth' && ($_SESSION['role'] ?? '') !== 'admin' && $action === 'destroy') {
    $_SESSION['flash'] = [
        'type'    => 'danger',
        'message' => 'Only administrators can delete records.',
    ];
    header("Location: index.php?page=$page");
    exit;
}

try {
    $controllerName = $routes[$page][0];
    $controller     = new $controllerName();
    $controller->$action();
} catch (Throwable $error) {
    error_log((string) $error);
    http_response_code(500);

    // Only our own RuntimeException messages are safe to show.
    $errorMessage = get_class($error) === RuntimeException::class
        ? $error->getMessage()
        : 'Something went wrong. Please try again.';

    if ($isLive) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $errorMessage]);
    } else {
        require __DIR__ . '/views/error_view.php';
    }
}
