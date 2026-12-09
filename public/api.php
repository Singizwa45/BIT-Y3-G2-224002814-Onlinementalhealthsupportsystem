<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/controllers/ApiController.php';

$action = (string) ($_GET['action'] ?? '');
if ($action === 'counsellor-search') {
    (new ApiController($pdo))->search();
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['error' => 'API endpoint not found.'], JSON_THROW_ON_ERROR);
