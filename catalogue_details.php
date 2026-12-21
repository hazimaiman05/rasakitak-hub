<?php
$product = null;
$error = '';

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

$productId = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($productId === false) {

    http_response_code(400);
    $error = 'Invalid product ID.';

} else {

    try {

        require __DIR__ . '/includes/catalogue_db.php';

        $sql = "
            SELECT
                p.product_id,
                p.name,
                p.description,
                p.price,
                p.stock,
                p.image,
                p.is_available,
                c.name AS category_name
            FROM products p
            JOIN categories c
                ON p.category_id = c.category_id
            WHERE p.product_id = :id
                AND p.is_available = 1
            LIMIT 1
        ";

        $stmt = $cataloguePdo->prepare($sql);

        $stmt->bindValue(
            ':id',
            $productId,
            PDO::PARAM_INT
        );

        $stmt->execute();

        $product = $stmt->fetch();

        if (!$product) {

            http_response_code(404);

            $error = 'Product not found or unavailable.';
        }

    } catch (Throwable $e) {

        error_log($e->getMessage());

        http_response_code(500);

        $error =
            'Unable to load product details. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>
    <?= $product
        ? escape($product['name'])
        : 'Product Details' ?>
    | RasaKitak Hub
</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #faf7f2;
    color: #26352c;
    min-height: 100vh;
    display: flex;
    flex-direction: column;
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

.container {
    width: 100%;
    max-width: 1100px;
    margin: auto;
    padding: 40px 20px;
    flex: 1;
}

.breadcrumb {
    margin-bottom: 25px;
    font-size: 14px;
    color: #65736a;
}

.breadcrumb a {
    color: #214e34;
    text-decoration: none;
}

.product-details {
    background: white;
    border-radius: 15px;
    padding: 30px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 35px;
    box-shadow: 0 3px 12px #00000012;
}

.product-image {
    width: 100%;
    height: 380px;
    object-fit: contain;
    background: #faf7f2;
    border-radius: 12px;
    display: block;
}

.placeholder {
    min-height: 350px;
    background: #e3eadf;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #526758;
}

.category {
    color: #65736a;
    font-size: 14px;
}

h1 {
    font-size: 36px;
    margin: 15px 0;
    overflow-wrap: anywhere;
}

.price {
    font-size: 32px;
    font-weight: bold;
    color: #214e34;
    margin: 20px 0;
}

.description {
    line-height: 1.8;
    color: #526758;
    overflow-wrap: anywhere;
}

.in-stock {
    display: inline-block;
    background: #e3eadf;
    color: #214e34;
    padding: 8px 15px;
    border-radius: 6px;
    font-weight: bold;
}

.out-stock {
    display: inline-block;
    background: #ffe4e4;
    color: #a00000;
    padding: 8px 15px;
    border-radius: 6px;
    font-weight: bold;
}

.btn {
    display: inline-block;
    background: #214e34;
    color: white;
    padding: 13px 22px;
    border-radius: 8px;
    text-decoration: none;
    margin-top: 20px;
}

.btn:hover {
    background: #163a26;
}

.error {
    background: #ffe4e4;
    color: #a00000;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
}

footer {
    background: #214e34;
    color: white;
    text-align: center;
    padding: 25px;
}

@media (max-width: 700px) {

    .product-details {
        grid-template-columns: 1fr;
        padding: 20px;
    }

    .product-image {
        height: 280px;
    }

    .placeholder {
        min-height: 230px;
    }

    h1 {
        font-size: 28px;
    }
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

<main class="container">

    <div class="breadcrumb">

        <a href="catalogue_home.php">Home</a>

        &gt;

        <a href="catalogue_products.php">Products</a>

        &gt; Product Details

    </div>

    <?php if ($error): ?>

        <div class="error">

            <h2>Unable to Display Product</h2>

            <p><?= escape($error) ?></p>

            <a href="catalogue_products.php" class="btn">
                Back to Products
            </a>

        </div>

    <?php elseif ($product): ?>

        <section class="product-details">

            <?php if (validImage($product['image'])): ?>

                <img
                    class="product-image"
                    src="<?= escape($product['image']) ?>"
                    alt="<?= escape($product['name']) ?>">

            <?php else: ?>

                <div class="placeholder">
                    Product Image
                </div>

            <?php endif; ?>

            <div>

                <span class="category">
                    <?= escape($product['category_name']) ?>
                </span>

                <h1>
                    <?= escape($product['name']) ?>
                </h1>

                <p class="price">

                    RM <?= number_format(
                        (float) $product['price'],
                        2
                    ) ?>

                </p>

                <?php if ((int) $product['stock'] > 0): ?>

                    <span class="in-stock">
                        In Stock
                    </span>

                <?php else: ?>

                    <span class="out-stock">
                        Out of Stock
                    </span>

                <?php endif; ?>

                <p>
                    Available Quantity:

                    <strong>
                        <?= (int) $product['stock'] ?>
                    </strong>
                </p>

                <hr>

                <h3>Product Description</h3>

                <p class="description">

                    <?= nl2br(
                        escape($product['description'])
                    ) ?>

                </p>

                <a href="catalogue_products.php" class="btn">
                    Back to Products
                </a>

            </div>

        </section>

    <?php endif; ?>

</main>

<footer>
    &copy; <?= date('Y') ?> RasaKitak Hub.
    All rights reserved.
</footer>

</body>
</html>
