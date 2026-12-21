<?php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

// Escape output to stop XSS
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function check_csrf() {
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid request. Please reload the page.');
    }
}

// Put at the top of protected pages
function require_login(...$roles) {
    if (empty($_SESSION['user_id'])) {
        header('Location: /rasakitak-hub/login.php');
        exit;
    }

    // Read the current role, in case an admin changed it
    global $pdo;
    require_once __DIR__ . '/db.php';
    $stmt = $pdo->prepare('SELECT role FROM users WHERE user_id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();

    if ($role === false) { // account no longer exists
        session_destroy();
        header('Location: /rasakitak-hub/login.php');
        exit;
    }
    $_SESSION['role'] = $role;

    if ($roles && !in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Access denied.');
    }
}