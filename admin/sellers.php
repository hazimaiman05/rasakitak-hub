<?php
require '../includes/security.php';
require '../includes/db.php';
require_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve') {
        $sql = "UPDATE users SET role = 'seller', seller_status = 'approved'
            WHERE user_id = ? AND seller_status = 'pending'";
    } elseif ($action === 'reject') {
        $sql = "UPDATE users SET seller_status = 'rejected'
            WHERE user_id = ? AND seller_status = 'pending'";
    } else {
        exit('Unknown action.');
    }
    $pdo->prepare($sql)->execute([$id]);
    header('Location: sellers.php');
    exit;
}

$pending = $pdo->query("SELECT user_id, full_name, email FROM users
    WHERE seller_status = 'pending' ORDER BY created_at")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Seller applications</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1>Seller applications</h1>
<?php if (!$pending): ?><p>No pending applications.</p><?php endif; ?>
<?php foreach ($pending as $p): ?>
    <form method="post">
        <?= e($p['full_name']) ?> (<?= e($p['email']) ?>)
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="user_id" value="<?= (int) $p['user_id'] ?>">
        <button name="action" value="approve">Approve</button>
        <button name="action" value="reject">Reject</button>
    </form>
<?php endforeach; ?>
<p><a href="../account.php">Back to my account</a></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>