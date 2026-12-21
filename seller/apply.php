<?php
require '../includes/security.php';
require '../includes/db.php';
require_login('member');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $stmt = $pdo->prepare("UPDATE users SET seller_status = 'pending'
        WHERE user_id = ? AND role = 'member'");
    $stmt->execute([$_SESSION['user_id']]);
    header('Location: apply.php');
    exit;
}

$stmt = $pdo->prepare('SELECT role, seller_status FROM users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Become a seller</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1>Become a seller</h1>
<?php if ($user['role'] === 'seller'): ?>
    <p>You are approved. Log out and log in again to use seller pages.</p>
<?php elseif ($user['seller_status'] === 'pending'): ?>
    <p>Your application is waiting for admin approval.</p>
<?php else: ?>
    <?php if ($user['seller_status'] === 'rejected'): ?><p>Your last application was rejected.</p><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button>Apply to sell</button>
    </form>
<?php endif; ?>
<p><a href="../account.php">Back to my account</a></p>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>