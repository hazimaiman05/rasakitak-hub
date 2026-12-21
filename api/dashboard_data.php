<?php
declare(strict_types=1);

require_once __DIR__ . '/../admin/auth_guard.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');
require_admin_api();

$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo   = $_GET['date_to'] ?? date('Y-m-d');
$status   = $_GET['status'] ?? '';
$memberQ  = trim($_GET['member_q'] ?? '');

$allowedStatuses = ['Pending Payment', 'Confirmed', 'Processing', 'Completed', 'Cancelled', 'Failed'];
if ($status !== '' && !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid order status filter.']);
    exit;
}

try {
    $where  = ['o.created_at BETWEEN :date_from AND :date_to'];
    $params = [
        ':date_from' => $dateFrom . ' 00:00:00',
        ':date_to'   => $dateTo . ' 23:59:59',
    ];
    if ($status !== '') {
        $where[] = 'o.status = :status';
        $params[':status'] = $status;
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $kpiStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN o.status IN ('Confirmed','Processing','Completed') THEN o.total_amount ELSE 0 END), 0) AS total_sales,
            COUNT(o.id) AS total_transactions
        FROM orders o
        $whereSql
    ");
    $kpiStmt->execute($params);
    $orderKpi = $kpiStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_sales' => 0, 'total_transactions' => 0];

    $membersCount  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'member'")->fetchColumn();
    $productsCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();

    $timeStmt = $pdo->prepare("
        SELECT DATE(o.created_at) AS day, COALESCE(SUM(o.total_amount), 0) AS revenue
        FROM orders o
        $whereSql
        GROUP BY DATE(o.created_at)
        ORDER BY day ASC
    ");
    $timeStmt->execute($params);

    $catSql = "
        SELECT c.name AS category_name, COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS revenue
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        LEFT JOIN order_items oi ON oi.product_id = p.id
        LEFT JOIN orders o ON o.id = oi.order_id
            AND o.created_at BETWEEN :date_from AND :date_to
            " . ($status !== '' ? " AND o.status = :status" : "") . "
        GROUP BY c.id, c.name
        ORDER BY revenue DESC
    ";
    $catStmt = $pdo->prepare($catSql);
    $catStmt->execute($params);

    $statusStmt = $pdo->prepare("
        SELECT o.status, COUNT(*) AS cnt
        FROM orders o
        $whereSql
        GROUP BY o.status
    ");
    $statusStmt->execute($params);

    $sellers = $pdo->query("
        SELECT u.id AS seller_id, u.full_name AS seller_name,
               COALESCE(SUM(oi.quantity), 0) AS units_sold,
               COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS gross_sales
        FROM users u
        LEFT JOIN products p ON p.seller_id = u.id
        LEFT JOIN order_items oi ON oi.product_id = p.id
        LEFT JOIN orders o ON o.id = oi.order_id AND o.status IN ('Confirmed','Processing','Completed')
        WHERE u.role = 'seller'
        GROUP BY u.id, u.full_name
        ORDER BY gross_sales DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $txStmt = $pdo->prepare("
        SELECT o.id, u.full_name AS member_name, o.total_amount, o.status, o.created_at
        FROM orders o
        JOIN users u ON u.id = o.user_id
        $whereSql
        ORDER BY o.created_at DESC
        LIMIT 50
    ");
    $txStmt->execute($params);

    $memberSql = "SELECT id, full_name, email, phone, created_at FROM users WHERE role = 'member'";
    $mParams = [];
    if ($memberQ !== '') {
        $memberSql .= " AND (full_name LIKE :q OR email LIKE :q)";
        $mParams[':q'] = '%' . $memberQ . '%';
    }
    $memberSql .= " ORDER BY created_at DESC LIMIT 50";
    $mStmt = $pdo->prepare($memberSql);
    $mStmt->execute($mParams);

    echo json_encode([
        'ok' => true,
        'kpis' => [
            'total_sales'        => (float)$orderKpi['total_sales'],
            'total_transactions' => (int)$orderKpi['total_transactions'],
            'members'            => $membersCount,
            'products'           => $productsCount,
            'low_stock'          => $lowStockCount,
        ],
        'charts' => [
            'sales_over_time'   => $timeStmt->fetchAll(PDO::FETCH_ASSOC),
            'sales_by_category' => $catStmt->fetchAll(PDO::FETCH_ASSOC),
            'orders_by_status'  => $statusStmt->fetchAll(PDO::FETCH_ASSOC),
        ],
        'sellers'      => $sellers,
        'transactions' => $txStmt->fetchAll(PDO::FETCH_ASSOC),
        'members'      => $mStmt->fetchAll(PDO::FETCH_ASSOC),
    ]);
} catch (Throwable $e) {
    error_log('[RasaKitak Admin Dashboard Error] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load dashboard analytics right now.']);
}