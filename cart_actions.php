<?php

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/cart_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

check_csrf();

$action = $_POST['action'] ?? '';

$productId = filter_var(
    $_POST['product_id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$quantity = filter_var(
    $_POST['quantity'] ?? 1,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($productId === false) {
    $_SESSION['cart_error'] = 'Invalid product.';
    header('Location: cart.php');
    exit;
}

try {
    switch ($action) {
        case 'add':
        case 'update':
            if ($quantity === false) {
                $result = 'Invalid quantity.';
                break;
            }

            require __DIR__ . '/includes/catalogue_db.php';

            if ($action === 'add') {
                $result = add_to_cart(
                    $cataloguePdo,
                    $productId,
                    $quantity
                );
            } else {
                $result = update_cart(
                    $cataloguePdo,
                    $productId,
                    $quantity
                );
            }
            break;

        case 'remove':
            remove_from_cart($productId);
            $result = true;
            break;

        default:
            $result = 'Invalid cart action.';
    }

    if ($result === true) {
        $_SESSION['cart_success'] = 'Cart updated successfully.';
    } else {
        $_SESSION['cart_error'] = $result;
    }

} catch (Throwable $e) {
    error_log($e->getMessage());

    $_SESSION['cart_error'] =
        'Unable to update cart. Please try again.';
}

header('Location: cart.php');
exit;
