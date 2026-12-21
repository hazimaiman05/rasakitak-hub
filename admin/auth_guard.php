<?php
declare(strict_types=1);

$rootSecurity = __DIR__ . '/../security.php';
if (is_file($rootSecurity)) {
    require_once $rootSecurity;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function current_user_role(): string
{
    $role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? '';
    return is_string($role) ? strtolower(trim($role)) : '';
}

function require_admin_page(): void
{
    if (empty($_SESSION['user_id'])) {
        $redirect = $_SERVER['REQUEST_URI'] ?? '/admin/dashboard.php';
        header('Location: /login.php?redirect=' . urlencode($redirect));
        exit;
    }

    if (current_user_role() !== 'admin') {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('403 Forbidden: Member accounts cannot access the Admin Dashboard.');
    }
}

function require_admin_api(): void
{
    if (empty($_SESSION['user_id']) || current_user_role() !== 'admin') {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok'    => false,
            'error' => 'Forbidden: administrator access is required.',
        ]);
        exit;
    }
}