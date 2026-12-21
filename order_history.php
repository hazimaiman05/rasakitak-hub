<?php
require_once __DIR__ . '/includes/security.php';
require_login('member');

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/order_functions.php';

$orders = get_member_orders(
    $pdo,
    $_SESSION['user_id']
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Orders | RasaKitak Hub</title>

    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/orders.css">
</head>

<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<div class="orders-container">

    <h1>My Orders</h1>

    <p class="orders-intro">
        View your previous purchases and track your orders.
    </p>

    <?php if (empty($orders)): ?>

        <div class="orders-card orders-empty">

            <h2>No orders yet</h2>

            <p>Your purchases will appear here.</p>

            <a href="catalogue_products.php"
               class="order-btn">
                Start Shopping
            </a>

        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <div class="orders-card order-list-item">

                <div>
                    <h2>
                        Order #<?= (int) $order['order_id'] ?>
                    </h2>

                    <p><?= e($order['created_at']) ?></p>

                    <span class="order-status">
                        <?= e($order['status']) ?>
                    </span>
                </div>

                <div>
                    <p class="order-price">
                        <?= order_money($order['total']) ?>
                    </p>

                    <a class="order-btn"
                       href="order_details.php?id=<?= (int) $order['order_id'] ?>">
                        View Details
                    </a>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
