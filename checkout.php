<?php
declare(strict_types=1);

session_start();

require_once DIR . '/includes/security.php';
require_once DIR . '/includes/catalogue_db.php';

require_login('member');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if (function_exists('verify_csrf_token')) {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$method = trim((string)($_POST['payment_method'] ?? 'dummy'));
if ($method === '') {
    $method = 'dummy';
}

if ($userId <= 0) {
    http_response_code(401);
    exit('Unauthorized');
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Database connection unavailable');
}

try {
$pdo->beginTransaction();

$stmtCart = $pdo->prepare('SELECT cart_id FROM carts WHERE user_id = :user_id FOR UPDATE');
$stmtCart->execute([':user_id' => $userId]);
$cart = $stmtCart->fetch(PDO::FETCH_ASSOC);

if (!$cart) {
    throw new RuntimeException('Cart is empty.');
}

$cartId = (int)$cart['cart_id'];

$stmtItems = $pdo->prepare('
    SELECT
        ci.product_id,
        ci.quantity,
        p.name,
        p.price,
        p.stock
    FROM cart_items ci
    INNER JOIN products p ON p.product_id = ci.product_id
    WHERE ci.cart_id = :cart_id
    FOR UPDATE
');
$stmtItems->execute([':cart_id' => $cartId]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

if (empty($items)) {
    throw new RuntimeException('Cart has no items.');
}

$totalAmount = 0.0;
foreach ($items as $item) {
    $qty   = (int)$item['quantity'];
    $stock = (int)$item['stock'];
    $price = (float)$item['price'];

    if ($qty <= 0) {
        throw new RuntimeException('Invalid quantity for product #' . (int)$item['product_id']);
    }
    if ($stock < $qty) {
        throw new RuntimeException('Insufficient stock for ' . (string)$item['name']);
    }
    $totalAmount += ($price * $qty);
}

$totalAmountFormatted = number_format($totalAmount, 2, '.', '');

$stmtOrder = $pdo->prepare('
    INSERT INTO orders (user_id, total_amount, status)
    VALUES (:user_id, :total_amount, :status)
');
$stmtOrder->execute([
    ':user_id'      => $userId,
    ':total_amount' => $totalAmountFormatted,
    ':status'       => 'pending',
]);
$orderId = (int)$pdo->lastInsertId();

$stmtOrderItem = $pdo->prepare('
    INSERT INTO order_items (order_id, product_id, quantity, unit_price)
    VALUES (:order_id, :product_id, :quantity, :unit_price)
');
$stmtDeductStock = $pdo->prepare('
    UPDATE products
    SET stock = stock - :qty
    WHERE product_id = :product_id AND stock >= :qty
');

foreach ($items as $item) {
    $productId = (int)$item['product_id'];
    $qty       = (int)$item['quantity'];
    $unitPrice = number_format((float)$item['price'], 2, '.', '');

    $stmtDeductStock->execute([
        ':qty'        => $qty,
        ':product_id' => $productId,
    ]);
    if ($stmtDeductStock->rowCount() !== 1) {
        throw new RuntimeException('Stock deduction failed for product #' . $productId);
    }

    $stmtOrderItem->execute([
        ':order_id'   => $orderId,
        ':product_id' => $productId,
        ':quantity'   => $qty,
        ':unit_price' => $unitPrice,
    ]);
}

$stmtPayment = $pdo->prepare('
    INSERT INTO payments (order_id, method, amount, status, paid_at)
    VALUES (:order_id, :method, :amount, :status, CURRENT_TIMESTAMP)
');
$stmtPayment->execute([
    ':order_id' => $orderId,
    ':method'   => $method,
    ':amount'   => $totalAmountFormatted,
    ':status'   => 'paid',
]);

$stmtUpdateOrder = $pdo->prepare('
    UPDATE orders
    SET status = :status
    WHERE order_id = :order_id
');
$stmtUpdateOrder->execute([
    ':status'   => 'paid',
    ':order_id' => $orderId,
]);

$stmtClearCart = $pdo->prepare('DELETE FROM cart_items WHERE cart_id = :cart_id');
$stmtClearCart->execute([':cart_id' => $cartId]);

$stmtAudit = $pdo->prepare('
    INSERT INTO audit_log (actor_id, entity_type, entity_id, action, old_value, new_value)
    VALUES (:actor_id, :entity_type, :entity_id, :action, :old_value, :new_value)
');
$stmtAudit->execute([
    ':actor_id'    => $userId,
    ':entity_type' => 'order',
    ':entity_id'   => $orderId,
    ':action'      => 'checkout_paid',
    ':old_value'   => 'pending',
    ':new_value'   => 'paid',
]);

$pdo->commit();

header('Location: order_success.php?order_id=' . $orderId);
exit;
} catch (Throwable $e) {
if ($pdo->inTransaction()) {
$pdo->rollBack();
}

error_log('Checkout failed for user ' . $userId . ': ' . $e->getMessage());
http_response_code(400);
echo 'Checkout gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
exit;
}
