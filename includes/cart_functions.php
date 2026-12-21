<?php

// Initialise shopping cart
function init_cart() {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

// Retrieve a product from the database
function get_cart_product($pdo, $productId) {
    $stmt = $pdo->prepare("
        SELECT product_id, name, price, stock,
               image, is_available
        FROM products
        WHERE product_id = ?
    ");

    $stmt->execute([$productId]);

    return $stmt->fetch();
}

// Add a product to the cart
function add_to_cart($pdo, $productId, $quantity) {
    init_cart();

    $product = get_cart_product($pdo, $productId);

    if (!$product || !$product['is_available']) {
        return 'Product is unavailable.';
    }

    if ($product['stock'] <= 0) {
        return 'Product is out of stock.';
    }

    if ($quantity < 1) {
        return 'Invalid quantity.';
    }

    $current = $_SESSION['cart'][$productId] ?? 0;
    $newQuantity = $current + $quantity;

    if ($newQuantity > $product['stock']) {
        return 'Quantity exceeds available stock.';
    }

    $_SESSION['cart'][$productId] = $newQuantity;

    return true;
}

// Update product quantity
function update_cart($pdo, $productId, $quantity) {
    init_cart();

    if (!isset($_SESSION['cart'][$productId])) {
        return 'Product is not in the cart.';
    }

    if ($quantity < 1) {
        return 'Invalid quantity.';
    }

    $product = get_cart_product($pdo, $productId);

    if (!$product || !$product['is_available']) {
        return 'Product is unavailable.';
    }

    if ($quantity > $product['stock']) {
        return 'Quantity exceeds available stock.';
    }

    $_SESSION['cart'][$productId] = $quantity;

    return true;
}

// Remove a product from the cart
function remove_from_cart($productId) {
    init_cart();

    unset($_SESSION['cart'][$productId]);
}

// Count total items in the cart
function cart_count() {
    init_cart();

    return array_sum($_SESSION['cart']);
}
