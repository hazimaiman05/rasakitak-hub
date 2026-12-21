<?php
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/cart_functions.php';

init_cart();

$pageTitle = 'Shopping Cart';
$items = [];
$total = 0;
$loadError = '';

$error = $_SESSION['cart_error'] ?? '';
$success = $_SESSION['cart_success'] ?? '';

unset($_SESSION['cart_error'], $_SESSION['cart_success']);

try {
    require __DIR__ . '/includes/catalogue_db.php';

    foreach ($_SESSION['cart'] as $productId => $quantity) {
        $product = get_cart_product(
            $cataloguePdo,
            $productId
        );

        if (!$product) {
            unset($_SESSION['cart'][$productId]);
            $error = 'A deleted product was removed from your cart.';
            continue;
        }

        $product['quantity'] = $quantity;

        $product['subtotal'] =
            (float) $product['price'] * $quantity;

        $product['valid'] =
            $product['is_available']
            && $quantity > 0
            && $quantity <= $product['stock'];

        $total += $product['subtotal'];

        $items[] = $product;
    }

} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $loadError = 'Unable to load your cart. Please try again.';
}

$canCheckout = !empty($items) && !$loadError;

foreach ($items as $item) {
    if (!$item['valid']) {
        $canCheckout = false;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart | RasaKitak Hub</title>

    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/cart.css">
</head>

<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<div class="cart-container">

    <h1>Shopping Cart</h1>

    <?php if ($error): ?>
        <div class="cart-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="cart-success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($loadError): ?>

        <div class="cart-error">
            <?= e($loadError) ?>
        </div>

    <?php elseif (empty($items)): ?>

        <div class="cart-empty">
            <div class="cart-icon">🛒</div>

            <h2>Your cart is empty</h2>

            <p>Discover authentic Sarawak products
               and add your favourites to your cart.</p>

            <a href="catalogue_products.php"
               class="cart-btn">
                Continue Shopping
            </a>
        </div>

    <?php else: ?>

        <div class="cart-layout">

            <section class="cart-items">

                <?php foreach ($items as $item): ?>

                    <article class="cart-item">

                        <?php
                        $image = $item['image'] ?? '';

                        $validImage = preg_match(
                            '~^catalogue_images/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i',
                            $image
                        ) && is_file(__DIR__ . '/' . $image);
                        ?>

                        <?php if ($validImage): ?>

                            <img class="cart-product-image"
                                 src="<?= e($image) ?>"
                                 alt="<?= e($item['name']) ?>">

                        <?php else: ?>

                            <div class="cart-image-placeholder">
                                No Image
                            </div>

                        <?php endif; ?>

                        <div class="cart-product-info">

                            <h3><?= e($item['name']) ?></h3>

                            <p class="cart-price">
                                RM <?= number_format(
                                    $item['price'], 2
                                ) ?>
                            </p>

                            <p class="cart-stock">
                                Available stock:
                                <?= (int) $item['stock'] ?>
                            </p>

                            <?php if (!$item['valid']): ?>
                                <p class="cart-warning">
                                    Product unavailable or
                                    quantity exceeds stock.
                                </p>
                            <?php endif; ?>

                            <div class="cart-controls">

                                <form action="cart_actions.php"
                                      method="POST">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="update">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= (int) $item['product_id'] ?>">

                                    <input type="number"
                                           name="quantity"
                                           aria-label="Product quantity"
                                           value="<?= (int) $item['quantity'] ?>"
                                           min="1"
                                           max="<?= (int) $item['stock'] ?>"
                                           required>

                                    <button type="submit"
                                            class="cart-update">
                                        Update
                                    </button>

                                </form>

                                <form action="cart_actions.php"
                                      method="POST">

                                    <input type="hidden"
                                           name="csrf"
                                           value="<?= e(csrf_token()) ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="remove">

                                    <input type="hidden"
                                           name="product_id"
                                           value="<?= (int) $item['product_id'] ?>">

                                    <button type="submit"
                                            class="cart-remove">
                                        Remove
                                    </button>

                                </form>

                            </div>

                        </div>

                        <div class="cart-subtotal">
                            RM <?= number_format(
                                $item['subtotal'], 2
                            ) ?>
                        </div>

                    </article>

                <?php endforeach; ?>

            </section>

            <aside class="cart-summary">

                <h2>Order Summary</h2>

                <div class="summary-row">
                    <span>Total items</span>
                    <strong><?= cart_count() ?></strong>
                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong>
                        RM <?= number_format($total, 2) ?>
                    </strong>
                </div>

                <hr>

                <div class="summary-row summary-total">
                    <span>Total</span>
                    <strong>
                        RM <?= number_format($total, 2) ?>
                    </strong>
                </div>

                <?php if (!$canCheckout): ?>

                    <p class="cart-warning">
                        Please resolve the stock or
                        availability issues before checkout.
                    </p>

                <?php elseif (empty($_SESSION['user_id'])): ?>

                    <a href="login.php" class="cart-btn">
                        Login to Checkout
                    </a>

                <?php elseif ($_SESSION['role'] === 'member'): ?>

    <form action="checkout.php" method="POST">

        <input type="hidden"
               name="csrf"
               value="<?= e(csrf_token()) ?>">

        <button type="submit" class="cart-btn">
            Proceed to Checkout
        </button>

    </form>

<?php else: ?>

    <p class="cart-warning">
        Please use a member account to checkout.
    </p>

<?php endif; ?>

                <a href="catalogue_products.php"
                   class="continue-shopping">
                    Continue Shopping
                </a>

            </aside>

        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
