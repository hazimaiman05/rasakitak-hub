<?php
declare(strict_types=1);

session_start();

require_once DIR . '/includes/security.php';
require_once DIR . '/includes/catalogue_db.php';

require_login('member');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (function_exists('verify_csrf_token')) {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$method = trim((string)($_POST['payment_method'] ?? 'dummy'));
if ($method === '') {
    $method = 'dummy';
}

if ($userId <= 0) {
    http_response_code(401);
    exit('Unauthorized');
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Database connection unavailable');
}
