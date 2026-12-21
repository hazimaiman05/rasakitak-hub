<?php
require __DIR__ . '/../includes/security.php';
header('Content-Type: application/json; charset=utf-8');

function reply($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}
if (empty($_SESSION['user_id'])) reply(['ok' => false, 'error' => 'Please log in.'], 401);
require __DIR__ . '/../includes/db.php';
$stmt = $pdo->prepare('SELECT role FROM users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
if ($stmt->fetchColumn() !== 'admin') reply(['ok' => false, 'error' => 'Administrators only.'], 403);

$get = fn($k) => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$from = $get('date_from') ?: date('Y-m-d', strtotime('-30 days'));
$to = $get('date_to') ?: date('Y-m-d', strtotime('+1 day'));
$status = $get('status');
$member = $get('member_q');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to)
    reply(['ok' => false, 'error' => 'Invalid date range.'], 400);
if ($status !== '' && !in_array($status, ['Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed'], true))
    reply(['ok' => false, 'error' => 'Invalid status.'], 400);

// One WHERE clause shared by every order query
$where = 'o.created_at BETWEEN ? AND ?';
$p = ["$from 00:00:00", "$to 23:59:59"];
if ($status !== '') { $where .= ' AND o.status = ?'; $p[] = $status; }
if ($member !== '') { $where .= ' AND u.full_name LIKE ?'; $p[] = "%$member%"; }
$joined = "orders o JOIN users u ON u.user_id = o.user_id";
$sold = "o.status IN ('Confirmed','Processing','Completed')";

function rows($pdo, $sql, $params = []) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
$kpi = rows($pdo, "SELECT COALESCE(SUM(CASE WHEN $sold THEN o.total END), 0) total_sales,
    COUNT(*) total_transactions FROM $joined WHERE $where", $p)[0];
$kpi += rows($pdo, "SELECT (SELECT COUNT(*) FROM users WHERE role = 'member') members,
    (SELECT COUNT(*) FROM products) products,
    (SELECT COUNT(*) FROM products WHERE stock <= 5) low_stock")[0];

reply(['ok' => true, 'kpis' => $kpi,
    'time' => rows($pdo, "SELECT DATE(o.created_at) label, SUM(o.total) value FROM $joined
        WHERE $where AND $sold GROUP BY DATE(o.created_at) ORDER BY label", $p),
    'category' => rows($pdo, "SELECT c.name label, SUM(oi.quantity * oi.unit_price) value FROM $joined
        JOIN order_items oi ON oi.order_id = o.order_id JOIN products pr ON pr.product_id = oi.product_id
        JOIN categories c ON c.category_id = pr.category_id WHERE $where AND $sold GROUP BY c.category_id, c.name", $p),
    'status' => rows($pdo, "SELECT o.status label, COUNT(*) value FROM $joined WHERE $where GROUP BY o.status", $p),
    'sellers' => rows($pdo, "SELECT s.full_name, SUM(oi.quantity) units, SUM(oi.quantity * oi.unit_price) sales
        FROM $joined JOIN order_items oi ON oi.order_id = o.order_id JOIN products pr ON pr.product_id = oi.product_id
        JOIN users s ON s.user_id = pr.seller_id WHERE $where AND $sold GROUP BY s.user_id, s.full_name", $p),
    'transactions' => rows($pdo, "SELECT o.order_id, u.full_name, o.total, o.status, o.created_at FROM $joined
        WHERE $where ORDER BY o.order_id DESC LIMIT 50", $p),
    'members' => rows($pdo, "SELECT full_name, email, contact_no FROM users
        WHERE role = 'member' AND full_name LIKE ? ORDER BY created_at DESC LIMIT 50", ["%$member%"]),
]);
