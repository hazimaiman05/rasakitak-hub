<?php
require __DIR__ . '/includes/security.php';   // starts the session
require_login('member');
require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/cart_sync.php';
require_once __DIR__ . '/includes/order_email.php';

$userId  = (int) $_SESSION['user_id'];
$methods = ['FPX', 'Card', 'E-wallet'];
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $method = $_POST['payment_method'] ?? '';

    try {
        if (!in_array($method, $methods, true)) {
            throw new RuntimeException('Choose a payment method.');
        }
        $pdo->beginTransaction();

        $cartId = sync_cart_to_database($pdo, $userId);

        // Lock the product rows so two buyers cannot take the last unit
        $stmt = $pdo->prepare('SELECT p.product_id, p.name, p.price, p.stock, p.is_available, ci.quantity
            FROM cart_items ci JOIN products p ON p.product_id = ci.product_id
            WHERE ci.cart_id = ? ORDER BY p.product_id FOR UPDATE');
        $stmt->execute([(int) $cartId]);
        $items = $stmt->fetchAll();
        if (!$items) {
            throw new RuntimeException('Your cart is empty.');
        }

        $total = 0;
        foreach ($items as $item) {
            if (!$item['is_available'] || $item['stock'] < $item['quantity']) {
                throw new RuntimeException('Not enough stock for ' . $item['name'] . '.');
            }
            $total += $item['price'] * $item['quantity'];
        }
        $total = number_format($total, 2, '.', '');

        $stmt = $pdo->prepare("INSERT INTO orders (user_id, status, total, delivery_address)
            SELECT user_id, 'Pending Payment', ?, CONCAT(address, ', ', postcode, ' ', city, ', ', state)
            FROM users WHERE user_id = ?");
        $stmt->execute([$total, $userId]);
        $orderId = (int) $pdo->lastInsertId();

        $addItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, quantity, unit_price)
            VALUES (?, ?, ?, ?)');
        $takeStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE product_id = ?');
        foreach ($items as $item) {
            $addItem->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
            $takeStock->execute([$item['quantity'], $item['product_id']]);
        }

        // Dummy payment: always succeeds
        $pdo->prepare("INSERT INTO payments (order_id, method, amount, status) VALUES (?, ?, ?, 'Success')")
            ->execute([$orderId, $method, $total]);
        $pdo->prepare("UPDATE orders SET status = 'Confirmed' WHERE order_id = ?")->execute([$orderId]);
        $pdo->prepare('DELETE FROM cart_items WHERE cart_id = ?')->execute([$cartId]);

        $pdo->commit();
        unset($_SESSION['cart']);
        send_order_confirmation($pdo, $orderId, $userId);   // a failed email keeps the order
        header('Location: order_details.php?id=' . $orderId);
        exit;
    } catch (PDOException $ex) {   // must come first: it is a kind of RuntimeException
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Checkout: ' . $ex->getMessage());
        $error = 'Checkout failed. Nothing was charged.';
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $ex->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Checkout</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<h1>Checkout</h1>
<?php if ($error): ?><p style="color:red"><?= e($error) ?></p><?php endif; ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <p><label>Payment method (dummy)<br><select name="payment_method">
        <?php foreach ($methods as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
    </select></label></p>
    <button>Pay now</button>
</form>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
