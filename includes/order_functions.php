<?php

// Get all orders belonging to the logged-in member
function get_member_orders($pdo, $userId) {
    $stmt = $pdo->prepare("
        SELECT order_id, status, total,
               delivery_address, created_at
        FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC, order_id DESC
    ");

    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

// Get an order and check its owner (BR2)
function get_member_order($pdo, $orderId, $userId) {
    $stmt = $pdo->prepare("
        SELECT o.*, u.full_name, u.email
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        WHERE o.order_id = ?
        AND o.user_id = ?
    ");

    $stmt->execute([$orderId, $userId]);

    return $stmt->fetch();
}

// Get purchased products for an owned order
function get_order_items($pdo, $orderId, $userId) {
    $stmt = $pdo->prepare("
        SELECT p.name, oi.quantity, oi.unit_price,
               (oi.quantity * oi.unit_price) AS subtotal
        FROM order_items oi
        JOIN products p
            ON oi.product_id = p.product_id
        JOIN orders o
            ON oi.order_id = o.order_id
        WHERE oi.order_id = ?
        AND o.user_id = ?
    ");

    $stmt->execute([$orderId, $userId]);

    return $stmt->fetchAll();
}

// Get successful payments for an owned order
function get_order_payments($pdo, $orderId, $userId) {
    $stmt = $pdo->prepare("
        SELECT p.*
        FROM payments p
        JOIN orders o ON p.order_id = o.order_id
        WHERE p.order_id = ?
        AND o.user_id = ?
        AND p.status = 'Success'
        ORDER BY p.paid_at DESC
    ");

    $stmt->execute([$orderId, $userId]);

    return $stmt->fetchAll();
}

// Format prices
function order_money($amount) {
    return 'RM ' . number_format((float) $amount, 2);
}
