<?php

// Transfer the session cart into the database
// Call this inside the checkout transaction
function sync_cart_to_database($pdo, $userId) {

    $cart = $_SESSION['cart'] ?? [];

    if (empty($cart)) {
        throw new RuntimeException('Your cart is empty.');
    }

    // Create a database cart if the member has none
    $stmt = $pdo->prepare("
        INSERT INTO carts (user_id)
        VALUES (?)
        ON DUPLICATE KEY UPDATE user_id = user_id
    ");

    $stmt->execute([$userId]);

    // Retrieve the member's cart ID
    $stmt = $pdo->prepare("
        SELECT cart_id
        FROM carts
        WHERE user_id = ?
        FOR UPDATE
    ");

    $stmt->execute([$userId]);

    $cartId = $stmt->fetchColumn();

    // Remove outdated cart items
    $stmt = $pdo->prepare("
        DELETE FROM cart_items
        WHERE cart_id = ?
    ");

    $stmt->execute([$cartId]);

    // Prepare product validation
    $checkProduct = $pdo->prepare("
        SELECT name, stock, is_available
        FROM products
        WHERE product_id = ?
        FOR UPDATE
    ");

    // Prepare cart item insertion
    $insertItem = $pdo->prepare("
        INSERT INTO cart_items
        (cart_id, product_id, quantity)
        VALUES (?, ?, ?)
    ");

    ksort($cart);

    foreach ($cart as $productId => $quantity) {

        $checkProduct->execute([$productId]);

        $product = $checkProduct->fetch();

        if (!$product || !$product['is_available']) {
            throw new RuntimeException(
                'A product is unavailable.'
            );
        }

        if ($quantity < 1 ||
            $quantity > $product['stock']) {

            throw new RuntimeException(
                'Invalid stock quantity for ' .
                $product['name']
            );
        }

        $insertItem->execute([
            $cartId,
            $productId,
            $quantity
        ]);
    }

    return $cartId;
}
