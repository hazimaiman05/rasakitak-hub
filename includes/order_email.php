<?php

require_once __DIR__ . '/order_functions.php';

// Send confirmation after successful payment
function send_order_confirmation($pdo, $orderId, $userId) {

    try {

        $order = get_member_order(
            $pdo, $orderId, $userId
        );

        $payments = get_order_payments(
            $pdo, $orderId, $userId
        );

        if (!$order || empty($payments)) {
            return false;
        }

        $items = get_order_items(
            $pdo, $orderId, $userId
        );

        $email = $order['email'];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $subject = 'RasaKitak Hub - Order Confirmation #' . $orderId;

        $message = "Dear " . $order['full_name'] . ",\n\n";

        $message .= "Thank you for shopping with RasaKitak Hub!\n";
        $message .= "Your payment has been received successfully.\n\n";

        $message .= "Order ID: #" . $orderId . "\n";
        $message .= "Order Status: " . $order['status'] . "\n\n";

        $message .= "Purchased Products:\n";

        foreach ($items as $item) {

            $message .= $item['name'];
            $message .= " x " . $item['quantity'];
            $message .= " - " . order_money($item['subtotal']);
            $message .= "\n";
        }

        $message .= "\nTotal: " . order_money($order['total']);

        $message .= "\n\nDelivery Address:\n";
        $message .= $order['delivery_address'];

        $message .= "\n\nYou can view your order and receipt";
        $message .= " through My Orders.";

        $message .= "\n\nThank you,\nRasaKitak Hub";

        $headers = "From: no-reply@rasakitak.example\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        $sent = @mail($email, $subject, $message, $headers);

        if (!$sent) {
            error_log(
                'Confirmation email failed for order #' . $orderId
            );
        }

        return $sent;

    } catch (Throwable $e) {

        error_log(
            'Order confirmation error: ' . $e->getMessage()
        );

        return false;
    }
}
