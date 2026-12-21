<?php
require_once __DIR__ . '/includes/security.php';
require_login('member');

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/order_functions.php';

$orderId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$userId = $_SESSION['user_id'];

$order = $orderId
    ? get_member_order($pdo, $orderId, $userId)
    : false;

// BR2: Prevent access to other members' orders
if (!$order) {
    http_response_code(404);
    exit('Order not found or access denied.');
}

$items = get_order_items($pdo, $orderId, $userId);
$payments = get_order_payments($pdo, $orderId, $userId);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Order Details | RasaKitak Hub</title>

    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/orders.css">
</head>

<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<div class="orders-container">

    <h1>Order Details</h1>

    <div class="orders-card">

        <h2>Order #<?= (int) $order['order_id'] ?></h2>

        <p>
            <strong>Order Date:</strong>
            <?= e($order['created_at']) ?>
        </p>

        <p>
            <strong>Status:</strong>
            <span class="order-status">
                <?= e($order['status']) ?>
            </span>
        </p>

        <p>
            <strong>Customer:</strong>
            <?= e($order['full_name']) ?>
        </p>

        <p>
            <strong>Delivery Address:</strong>
            <?= nl2br(e($order['delivery_address'])) ?>
        </p>

    </div>

    <div class="orders-card">

        <h2>Purchased Products</h2>

        <div class="order-table-wrapper">

            <table class="order-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($items as $item): ?>

                        <tr>
                            <td><?= e($item['name']) ?></td>

                            <td>
                                <?= order_money($item['unit_price']) ?>
                            </td>

                            <td>
                                <?= (int) $item['quantity'] ?>
                            </td>

                            <td>
                                <?= order_money($item['subtotal']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <p class="order-price">
            Total: <?= order_money($order['total']) ?>
        </p>

    </div>

    <div class="orders-card">

        <h2>Payment Information</h2>

        <?php if (!empty($payments)): ?>

            <?php foreach ($payments as $payment): ?>

                <p>
                    <strong>Payment Method:</strong>
                    <?= e($payment['method']) ?>
                </p>

                <p>
                    <strong>Amount Paid:</strong>
                    <?= order_money($payment['amount']) ?>
                </p>

                <p>
                    <strong>Payment Status:</strong>
                    Successful
                </p>

                <p>
                    <strong>Payment Date:</strong>
                    <?= e($payment['paid_at']) ?>
                </p>

            <?php endforeach; ?>

            <a class="order-btn"
               href="receipt.php?id=<?= (int) $orderId ?>">
                View Receipt
            </a>

        <?php else: ?>

            <p>No successful payment recorded.</p>

        <?php endif; ?>

    </div>

    <a href="order_history.php" class="order-btn">
        Back to My Orders
    </a>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
