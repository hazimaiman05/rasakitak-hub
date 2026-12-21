
<?php
require_once __DIR__ . '/includes/security.php';

$product = null;
$error = '';

function validImage($image) {
    return is_string($image)
        && preg_match(
            '~^(catalogue_images|public/uploads/products)/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i',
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

    } catch (Throwable $ex) {

        error_log($ex->getMessage());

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

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    <?= $product
        ? e($product['name'])
        : 'Product Details' ?>
    | RasaKitak Hub
</title>

<link rel="stylesheet"
      href="/rasakitak-hub/public/css/style.css">

<style>

main {
    max-width: 1100px;
    padding: 32px 20px;
}

.breadcrumb {
    margin-bottom: 25px;
    font-size: 14px;
    color: var(--dark);
    overflow-wrap: anywhere;
}

.breadcrumb a {
    color: var(--red);
    text-decoration: none;
}

.breadcrumb a:hover {
    text-decoration: underline;
}

.product-details {
    background: var(--card);
    border-radius: 20px;
    padding: 30px;
    display: grid;
    grid-template-columns:
        minmax(0, 1fr) minmax(0, 1fr);
    gap: 35px;
    border-top: 6px solid var(--red);
    border-bottom: 6px solid var(--gold);
    box-shadow: 0 8px 24px #5c1a1b1f;
}

.product-image {
    width: 100%;
    height: 380px;
    object-fit: contain;
    background: var(--bg);
    border-radius: 14px;
    display: block;
}

.placeholder {
    min-height: 350px;
    background: #f3e5ce;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--dark);
}

.product-info {
    min-width: 0;
}

.category {
    display: inline-block;
    background: var(--gold);
    color: var(--dark);
    padding: 6px 14px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: 600;
    overflow-wrap: anywhere;
    max-width: 100%;
}

.product-info h1 {
    font-family: Georgia, serif;
    color: var(--dark);
    font-size: 36px;
    margin: 15px 0;
    text-align: left;
    overflow-wrap: anywhere;
}

.price {
    font-size: 32px;
    font-weight: bold;
    color: var(--red);
    margin: 20px 0;
}

.description {
    line-height: 1.8;
    color: var(--ink);
    overflow-wrap: anywhere;
}

.product-info h3 {
    color: var(--dark);
    margin-bottom: 10px;
}

.in-stock {
    display: inline-block;
    background: #e3f3e5;
    color: #216b35;
    padding: 8px 15px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 14px;
}

.out-stock {
    display: inline-block;
    background: #fdeaea;
    color: #a00000;
    padding: 8px 15px;
    border-radius: 20px;
    font-weight: bold;
    font-size: 14px;
}

.quantity {
    color: var(--ink);
    margin: 16px 0;
}

hr {
    border: none;
    border-top: 1px solid #e6d8c3;
    margin: 24px 0;
}

.product-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 25px;
}

.product-actions .btn {
    text-align: center;
}

.secondary-btn {
    background: var(--gold);
    color: var(--ink);
}

.secondary-btn:hover {
    background: #e6b200;
    color: var(--ink);
}

.error {
    background: #fdeaea;
    color: var(--dark);
    padding: 30px;
    border-radius: 14px;
    text-align: center;
    border-top: 5px solid var(--red);
}

.error h2 {
    font-family: Georgia, serif;
    color: var(--dark);
}

.error .btn {
    margin-top: 15px;
}

@media (max-width: 700px) {

    main {
        padding: 20px 15px;
    }

    .product-details {
        grid-template-columns: 1fr;
        padding: 20px;
        gap: 20px;
    }

    .product-image {
        height: 280px;
    }

    .placeholder {
        min-height: 230px;
    }

    .product-info h1 {
        font-size: 28px;
    }

    .price {
        font-size: 28px;
    }

    .product-actions {
        flex-direction: column;
    }

    .product-actions .btn {
        width: 100%;
    }
}

</style>

</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<div class="breadcrumb">

    <a href="catalogue_home.php">
        Catalogue Home
    </a>

    &gt;

    <a href="catalogue_products.php">
        Products
    </a>

    &gt; Product Details

</div>

<?php if ($error !== ''): ?>

    <div class="error">

        <h2>Unable to Display Product</h2>

        <p><?= e($error) ?></p>

        <a href="catalogue_products.php"
           class="btn">

            Back to Products

        </a>

    </div>

<?php elseif ($product): ?>

    <section class="product-details">

        <div class="product-media">

            <?php if (validImage($product['image'])): ?>

                <img
                    class="product-image"
                    src="<?= e($product['image']) ?>"
                    alt="<?= e($product['name']) ?>"
                >

            <?php else: ?>

                <div class="placeholder">

                    No Image Available

                </div>

            <?php endif; ?>

        </div>

        <div class="product-info">

            <span class="category">

                <?= e($product['category_name']) ?>

            </span>

            <h1>

                <?= e($product['name']) ?>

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

            <p class="quantity">

                Available Quantity:

                <strong>

                    <?= (int) $product['stock'] ?>

                </strong>

            </p>

            <hr>

            <h3>Product Description</h3>

            <p class="description">

                <?= nl2br(
                    e($product['description'])
                ) ?>

            </p>
<?php if ((int) $product['stock'] > 0 && !empty($product['is_available'])): ?>

    <form action="cart_actions.php" method="POST">

        <input type="hidden"
               name="csrf"
               value="<?= e(csrf_token()) ?>">

        <input type="hidden"
               name="action"
               value="add">

        <input type="hidden"
               name="product_id"
               value="<?= (int) $product['product_id'] ?>">

        <label for="quantity">Quantity</label>

        <input type="number"
               id="quantity"
               name="quantity"
               value="1"
               min="1"
               max="<?= (int) $product['stock'] ?>"
               required>

        <button type="submit" class="btn">
            Add to Cart
        </button>

    </form>

<?php endif; ?>
            <div class="product-actions">

                <a href="catalogue_products.php"
                   class="btn">

                    Back to Products

                </a>

                <a href="catalogue_home.php"
                   class="btn secondary-btn">

                    Catalogue Home

                </a>

            </div>

        </div>

    </section>

<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
