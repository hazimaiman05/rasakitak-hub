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

// BR2: Check receipt ownership
if (!$order) {
    http_response_code(404);
    exit('Receipt not found or access denied.');
}

$items = get_order_items($pdo, $orderId, $userId);
$payments = get_order_payments($pdo, $orderId, $userId);

if (empty($payments)) {
    http_response_code(404);
    exit('Receipt unavailable. No successful payment.');
}

$totalPaid = array_sum(
    array_column($payments, 'amount')
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Receipt | RasaKitak Hub</title>

    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/orders.css">
</head>

<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<div class="orders-container">

    <div class="orders-card receipt-card">

        <div class="receipt-heading">

            <h1>RasaKitak Hub</h1>

            <p>Taste Sarawak, Straight From The Source</p>

            <h2>Payment Receipt</h2>

        </div>

        <hr>

        <p>
            <strong>Order ID:</strong>
            #<?= (int) $orderId ?>
        </p>

        <p>
            <strong>Customer:</strong>
            <?= e($order['full_name']) ?>
        </p>

        <p>
            <strong>Email:</strong>
            <?= e($order['email']) ?>
        </p>

        <p>
            <strong>Order Date:</strong>
            <?= e($order['created_at']) ?>
        </p>

        <div class="order-table-wrapper">

            <table class="order-table">

                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($items as $item): ?>

                        <tr>
                            <td><?= e($item['name']) ?></td>

                            <td><?= (int) $item['quantity'] ?></td>

                            <td>
                                <?= order_money($item['unit_price']) ?>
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
            Order Total: <?= order_money($order['total']) ?>
        </p>

        <hr>

        <?php foreach ($payments as $payment): ?>

            <p>
                <strong>Payment ID:</strong>
                #<?= (int) $payment['payment_id'] ?>
            </p>

            <p>
                <strong>Payment Method:</strong>
                <?= e($payment['method']) ?>
            </p>

            <p>
                <strong>Payment Date:</strong>
                <?= e($payment['paid_at']) ?>
            </p>

            <p>
                <strong>Amount:</strong>
                <?= order_money($payment['amount']) ?>
            </p>

        <?php endforeach; ?>

        <p class="order-price">
            Total Paid: <?= order_money($totalPaid) ?>
        </p>

        <div class="receipt-heading">
            <p>Thank you for shopping with RasaKitak Hub!</p>
        </div>

    </div>

    <div class="receipt-actions">

        <button class="order-btn"
                onclick="window.print()">
            Print / Save Receipt
        </button>

        <a class="order-btn"
           href="order_details.php?id=<?= (int) $orderId ?>">
            Back to Order
        </a>

    </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
