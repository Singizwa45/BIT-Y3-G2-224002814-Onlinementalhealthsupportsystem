<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'login' || $action === 'register' || $action === 'logout') {
        require __DIR__ . '/../app/controllers/AuthController.php';
        (new AuthController($pdo))->handle($action);
    } elseif ($action === 'save' || $action === 'delete') {
        require __DIR__ . '/../app/controllers/RecordController.php';
        (new RecordController($pdo))->handle($action);
    }
}

$page = (string) ($_GET['page'] ?? 'home');
$publicPages = ['home', 'login', 'register'];

if (!in_array($page, $publicPages, true)) {
    require_auth();
}

if (($page === 'login' || $page === 'register') && current_user()) {
    redirect('index.php?page=dashboard');
}

$pageTitles = [
    'home' => 'Home',
    'login' => 'Sign in',
    'register' => 'Create account',
    'dashboard' => 'Dashboard',
    'users' => 'User accounts',
    'counsellors' => 'Counsellors',
    'clients' => 'Clients',
    'sessions' => 'Sessions',
];
$title = $pageTitles[$page] ?? 'Page not found';
if (!isset($assetBase)) {
    $assetBase = '../assets';
}
require __DIR__ . '/../app/views/partials/header.php';

if ($page === 'home') {
    require __DIR__ . '/../app/views/home.php';
} elseif ($page === 'login' || $page === 'register') {
    require __DIR__ . '/../app/views/auth.php';
} elseif ($page === 'dashboard') {
    require __DIR__ . '/../app/views/dashboard.php';
} elseif (in_array($page, ['users', 'counsellors', 'clients', 'sessions'], true)) {
    require __DIR__ . '/../app/views/records.php';
} else {
    http_response_code(404);
    require __DIR__ . '/../app/views/not-found.php';
}

require __DIR__ . '/../app/views/partials/footer.php';
