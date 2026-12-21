<?php
$products = [];
$error = '';

try {
    require __DIR__ . '/includes/catalogue_db.php';

    $products = $cataloguePdo->query("
        SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c
            ON p.category_id = c.category_id
        WHERE p.is_available = 1
        ORDER BY p.created_at DESC, p.product_id DESC
        LIMIT 4
    ")->fetchAll();

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Unable to load products.';
}

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function validImage($image) {
    return is_string($image)
        && preg_match(
            '~^catalogue_images/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i',
            $image
        )
        && is_file(__DIR__ . '/' . $image);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>RasaKitak Hub | Home</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #faf7f2;
    color: #26352c;
}

nav {
    background: #214e34;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 25px;
    font-weight: bold;
}

nav a {
    color: white;
    text-decoration: none;
    margin-right: 15px;
}

.hero {
    background: #e9dfc9;
    padding: 75px 8%;
    text-align: center;
}

.hero h1 {
    font-size: clamp(32px, 5vw, 48px);
    margin: 0 0 20px;
}

.hero p {
    font-size: 18px;
    line-height: 1.6;
}

.btn {
    display: inline-block;
    background: #214e34;
    color: white;
    padding: 12px 22px;
    border-radius: 8px;
    text-decoration: none;
    text-align: center;
}

.btn:hover {
    background: #163a26;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 40px 20px;
}

.products {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 3px 12px #00000012;
    display: flex;
    flex-direction: column;
}

.product-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
}

.placeholder {
    height: 200px;
    background: #e3eadf;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #526758;
}

.card-body {
    padding: 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow-wrap: anywhere;
}

.card-body .btn {
    margin-top: auto;
}

.category {
    font-size: 13px;
    color: #65736a;
}

.price {
    font-size: 22px;
    font-weight: bold;
    color: #214e34;
}

.stock {
    font-size: 14px;
}

.error {
    padding: 15px;
    background: #ffe4e4;
    color: #a00000;
}

.view-all {
    text-align: center;
    margin-top: 30px;
}

footer {
    background: #214e34;
    color: white;
    text-align: center;
    padding: 25px;
}
</style>
</head>

<body>

<nav>
    <div class="logo">RasaKitak Hub</div>

    <div>
        <a href="catalogue_home.php">Home</a>
        <a href="catalogue_products.php">Products</a>
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </div>
</nav>

<section class="hero">

    <h1>Discover the Taste of Sarawak</h1>

    <p>
        Explore authentic local delicacies
        and traditional Sarawak products.
    </p>

    <a href="catalogue_products.php" class="btn">
        Explore Products
    </a>

</section>

<main class="container">

    <h2>Featured Products</h2>

    <?php if ($error): ?>

        <p class="error">
            <?= escape($error) ?>
        </p>

    <?php elseif (empty($products)): ?>

        <p>No products available at the moment.</p>

    <?php else: ?>

        <div class="products">

            <?php foreach ($products as $product): ?>

                <article class="card">

                    <?php if (validImage($product['image'])): ?>

                        <img
                            class="product-image"
                            src="<?= escape($product['image']) ?>"
                            alt="<?= escape($product['name']) ?>"
                            loading="lazy">

                    <?php else: ?>

                        <div class="placeholder">
                            Product Image
                        </div>

                    <?php endif; ?>

                    <div class="card-body">

                        <span class="category">
                            <?= escape($product['category_name']) ?>
                        </span>

                        <h3>
                            <?= escape($product['name']) ?>
                        </h3>

                        <p>
                            <?= escape($product['description']) ?>
                        </p>

                        <p class="price">
                            RM <?= number_format(
                                (float) $product['price'], 2
                            ) ?>
                        </p>

                        <p class="stock">
                            Stock:
                            <?= (int) $product['stock'] ?>
                        </p>

                        <a
                            href="catalogue_details.php?id=<?= (int) $product['product_id'] ?>"
                            class="btn">
                            View Details
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div class="view-all">
        <a href="catalogue_products.php" class="btn">
            View All Products
        </a>
    </div>

</main>

<footer>
    &copy; <?= date('Y') ?> RasaKitak Hub.
    All rights reserved.
</footer>

</body>
</html>
