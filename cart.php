
<?php
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/security.php';

$pageTitle = 'Shopping Cart';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | RasaKitak Hub</title>
    <link rel="stylesheet" href="public/css/style.css">
    <link rel="stylesheet" href="public/css/cart.css">
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<h1>Shopping Cart</h1>

<div class="cart-empty">
    <div class="cart-icon">🛒</div>
    <h2>Your cart is empty</h2>
    <p>Discover authentic Sarawak products and add your favourites to your cart.</p>
    <a href="index.php" class="btn">Continue Shopping</a>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
