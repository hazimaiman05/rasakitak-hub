<?php
require __DIR__ . '/../includes/security.php';
require_login('admin');
require __DIR__ . '/../includes/db.php';

// Only these status changes are allowed
$next = [
    'Pending Payment' => ['Confirmed', 'Cancelled', 'Failed'],
    'Confirmed'       => ['Processing', 'Cancelled'],
    'Processing'      => ['Completed', 'Cancelled'],
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id  = (int) ($_POST['order_id'] ?? 0);
    $new = $_POST['status'] ?? '';
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT status FROM orders WHERE order_id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();
        if ($old === false || !in_array($new, $next[$old] ?? [], true)) {
            throw new RuntimeException('That status change is not allowed.');
        }
        $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?')->execute([$new, $id]);
        if ($new === 'Cancelled' || $new === 'Failed') {   // return the stock
            $pdo->prepare('UPDATE products p JOIN order_items oi ON oi.product_id = p.product_id
                SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?')->execute([$id]);
        }
        $pdo->prepare("INSERT INTO audit_log (admin_id, action, record_id, old_value, new_value)
            VALUES (?, 'order_status', ?, ?, ?)")->execute([$_SESSION['user_id'], $id, $old, $new]);
        $pdo->commit();
        header('Location: orders.php');
        exit;
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($ex->getMessage());
        $error = 'Unable to update the order.';
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex->getMessage();
    }
}
$orders = $pdo->query('SELECT o.order_id, o.status, o.total, o.created_at, u.full_name
    FROM orders o JOIN users u ON u.user_id = o.user_id ORDER BY o.order_id DESC LIMIT 100')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Orders</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1>Orders</h1>
<?php if ($error): ?><p style="color:red"><?= e($error) ?></p><?php endif; ?>
<?php if (!$orders): ?><p>No orders yet.</p><?php endif; ?>
<?php foreach ($orders as $o): ?>
    <form method="post">
        <p><strong>#<?= (int) $o['order_id'] ?></strong> <?= e($o['full_name']) ?> · RM<?= e($o['total']) ?><br>
        <?= e($o['created_at']) ?> · <?= e($o['status']) ?></p>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="order_id" value="<?= (int) $o['order_id'] ?>">
        <?php foreach ($next[$o['status']] ?? [] as $s): ?>
            <button name="status" value="<?= e($s) ?>"><?= e($s) ?></button>
        <?php endforeach; ?>
    </form>
<?php endforeach; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
