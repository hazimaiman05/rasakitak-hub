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
<p><a href="profile.php">Edit profile</a></p>
<?php if ($_SESSION['role'] === 'member'): ?><p><a href="seller/apply.php">Become a seller</a></p><?php endif; ?>
<?php if ($_SESSION['role'] === 'admin'): ?><p><a href="admin/sellers.php">Seller applications</a></p><?php endif; ?>
<form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button>Logout</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>