
<header class="top">

    <a class="brand" href="/rasakitak-hub/index.php">

        <img src="/rasakitak-hub/public/img/mark.png"
             alt="RasaKitak Hub">

        <span>Rasa<span>Kitak</span></span>

    </a>

    <nav>

        <a href="/rasakitak-hub/index.php">
            Home
        </a>

        <a href="/rasakitak-hub/catalogue_products.php">
            Products
        </a>

        <a href="/rasakitak-hub/cart.php">Cart</a>

<?php if (
    !empty($_SESSION['user_id']) &&
    ($_SESSION['role'] ?? '') === 'member'
): ?>

    <a href="/rasakitak-hub/order_history.php">
        My Orders
    </a>

<?php endif; ?>

        <?php if (!empty($_SESSION['user_id'])): ?>

            <a href="/rasakitak-hub/account.php">
                My account
            </a>

        <?php else: ?>

            <a href="/rasakitak-hub/login.php">
                Login
            </a>

            <a href="/rasakitak-hub/register.php">
                Register
            </a>

        <?php endif; ?>

    </nav>

</header>

<main>
