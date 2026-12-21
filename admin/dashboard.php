<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';
require_login('admin');

$counts = [
    'products' => (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'categories' => (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'sellers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='seller'")->fetchColumn(),
    'pending' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE seller_status='pending'")->fetchColumn(),
];
$recent = $pdo->query("SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.user_id=a.changed_by ORDER BY a.created_at DESC LIMIT 8")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin Dashboard | RasaKitak Hub</title><link rel="stylesheet" href="../public/css/bob-admin.css"></head><body>
<div class="topbar"><strong>RasaKitak Hub</strong><span>Admin workspace</span></div>
<div class="wrap"><aside class="sidebar"><h2>Admin</h2><a class="active" href="dashboard.php">Dashboard</a><a href="categories.php">Categories</a><a href="products.php">Products</a><a href="audit_logs.php">Audit log</a><a href="sellers.php">Seller applications</a><a href="../account.php">My account</a></aside>
<main class="content"><h1>Admin Dashboard</h1><p class="muted">Manage Sarawak products, categories, stock and prices.</p>
<div class="stats"><div class="stat"><span>Products</span><b><?= $counts['products'] ?></b></div><div class="stat"><span>Categories</span><b><?= $counts['categories'] ?></b></div><div class="stat"><span>Approved sellers</span><b><?= $counts['sellers'] ?></b></div><div class="stat"><span>Pending applications</span><b><?= $counts['pending'] ?></b></div></div>
<section class="panel"><div class="panel-head"><h2>Quick actions</h2></div><div class="actions"><a class="btn" href="categories.php">Manage categories</a><a class="btn" href="products.php">Manage products</a><a class="btn secondary" href="audit_logs.php">View audit log</a></div></section>
<section class="panel"><div class="panel-head"><h2>Recent price and stock changes</h2><a href="audit_logs.php">View all</a></div><?php if (!$recent): ?><p class="muted">No changes recorded yet.</p><?php else: ?><div class="table-scroll"><table><thead><tr><th>Date</th><th>Product</th><th>Action</th><th>Changed by</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['product_name']) ?></td><td><?= e($r['action']) ?></td><td><?= e($r['full_name'] ?? 'Unknown') ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</main></div></body></html>
