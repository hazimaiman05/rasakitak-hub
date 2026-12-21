<?php
require 'includes/security.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>My account</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<h1>Welcome, <?= e($_SESSION['name']) ?></h1>
<p>Role: <?= e($_SESSION['role']) ?></p>
<div class="actions">
    <a class="btn" href="profile.php">Edit profile</a>
    <?php if ($_SESSION['role'] === 'member'): ?>
        <a class="btn" href="order_history.php">My orders</a>
        <a class="btn" href="seller/apply.php">Become a seller</a>
    <?php elseif ($_SESSION['role'] === 'seller'): ?>
        <a class="btn" href="seller/products.php">My products</a>
    <?php elseif ($_SESSION['role'] === 'admin'): ?>
        <a class="btn" href="admin/dashboard.php">Dashboard</a>
        <a class="btn" href="admin/products.php">Products</a>
        <a class="btn" href="admin/categories.php">Categories</a>
        <a class="btn" href="admin/orders.php">Orders</a>
        <a class="btn" href="admin/sellers.php">Seller applications</a>
        <a class="btn" href="admin/audit_logs.php">Audit log</a>
    <?php endif; ?>
</div>
<form class="logout" method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button>Logout</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>