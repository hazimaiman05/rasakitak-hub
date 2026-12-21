# Checkout Integration

## Before the checkout transaction

Include the following files:

```php
require_once __DIR__ . '/includes/cart_sync.php';
require_once __DIR__ . '/includes/order_email.php';
```

## After starting the transaction

```php
sync_cart_to_database($pdo, $userId);
```

## After successful payment and transaction commit

```php
unset($_SESSION['cart']);

$emailSent = send_order_confirmation(
    $pdo,
    $orderId,
    $userId
);

$_SESSION['order_email_sent'] = $emailSent;

header('Location: order_details.php?id=' . $orderId);
exit;
```

## Database Requirements

- Order total column: total
- Successful order status: Confirmed
- Successful payment status: Success
- Delivery address must be provided
- Validate stock and product availability
- Use check_csrf() for CSRF validation
- Use __DIR__ for file paths
- Use the existing security.php session handling
- Follow the shared audit_log schema

## Email Configuration

Configure the PHP mail server and replace the
placeholder sender address before testing email delivery.

Email failure must not cancel a successful order.

## Testing

Full checkout and email delivery testing are pending
integration with the checkout and payment module.
