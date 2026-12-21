
<?php
require_once __DIR__ . '/includes/security.php';

$products = [];
$error = '';

try {
    require __DIR__ . '/includes/catalogue_db.php';

    $sql = "SELECT p.*, c.name AS category_name
            FROM products p
            JOIN categories c
            ON p.category_id = c.category_id
            WHERE p.is_available = 1
            ORDER BY p.product_id DESC
            LIMIT 4";

    $products = $cataloguePdo->query($sql)->fetchAll();

} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $error = 'Unable to load products. Please try again later.';
}

function validCatalogueImage($path) {
    return is_string($path)
        && preg_match(
            '~^(catalogue_images|public/uploads/products)/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~i',
            $path
        )
        && is_file(__DIR__ . '/' . $path);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Product Catalogue | RasaKitak Hub</title>

    <link rel="stylesheet"
          href="/rasakitak-hub/public/css/style.css">

    <style>
        .catalogue-hero {
            background: var(--red);
            color: white;
            padding: 40px 24px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 32px;
        }

        .catalogue-hero img {
            width: 100%;
            max-width: 340px;
        }

        .catalogue-hero h1 {
            color: white;
            margin: 16px 0 8px;
        }

        .catalogue-hero .btn {
            background: var(--gold);
            color: var(--ink);
            margin-top: 12px;
        }

        .catalogue-heading {
            font-family: Georgia, serif;
            color: var(--dark);
            text-align: center;
            margin-bottom: 24px;
        }

        .catalogue-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .catalogue-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            border-bottom: 5px solid var(--gold);
            box-shadow: 0 6px 18px #5c1a1b1a;
            display: flex;
            flex-direction: column;
        }

        .catalogue-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
        }

        .catalogue-placeholder {
            height: 180px;
            background: #f3e5ce;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--dark);
        }

        .catalogue-content {
            padding: 16px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .catalogue-category {
            font-size: 12px;
            color: var(--dark);
            font-weight: 600;
        }

        .catalogue-content h3 {
            margin: 8px 0;
            color: var(--dark);
        }

        .catalogue-price {
            font-size: 20px;
            font-weight: bold;
            color: var(--red);
            margin: 12px 0;
        }

        .catalogue-content .btn {
            margin-top: auto;
            text-align: center;
            padding: 10px 16px;
        }

        .catalogue-actions {
            text-align: center;
            margin: 30px 0;
        }

        .catalogue-error {
            padding: 16px;
            background: #fdeaea;
            color: var(--dark);
            border-radius: 10px;
            text-align: center;
        }

        @media (max-width: 480px) {
            .catalogue-grid {
                grid-template-columns: 1fr;
            }

            .catalogue-hero {
                padding: 24px 16px;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<section class="catalogue-hero">

    <img src="/rasakitak-hub/public/img/logo.png"
         alt="RasaKitak Hub">

    <h1>Discover Authentic Sarawak Products</h1>

    <p>
        Explore traditional cakes, local coffee,
        Sarawak pepper and delicious local delicacies.
    </p>

    <a class="btn" href="catalogue_products.php">
        Explore Products
    </a>

</section>

<h2 class="catalogue-heading">Featured Products</h2>

<?php if ($error !== ''): ?>

    <div class="catalogue-error">
        <?= e($error) ?>
    </div>

<?php elseif (empty($products)): ?>

    <p>No products available at the moment.</p>

<?php else: ?>

    <div class="catalogue-grid">

        <?php foreach ($products as $product): ?>

            <article class="catalogue-card">

                <?php if (validCatalogueImage($product['image'])): ?>

                    <img
                        class="catalogue-image"
                        src="<?= e($product['image']) ?>"
                        alt="<?= e($product['name']) ?>"
                        loading="lazy"
                    >

                <?php else: ?>

                    <div class="catalogue-placeholder">
                        No Image Available
                    </div>

                <?php endif; ?>

                <div class="catalogue-content">

                    <span class="catalogue-category">
                        <?= e($product['category_name']) ?>
                    </span>

                    <h3><?= e($product['name']) ?></h3>

                    <p>
                        <?= e($product['description']) ?>
                    </p>

                    <div class="catalogue-price">
                        RM <?= number_format(
                            (float) $product['price'], 2
                        ) ?>
                    </div>

                    <a class="btn"
                       href="catalogue_details.php?id=<?= (int) $product['product_id'] ?>">
                        View Details
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

<?php endif; ?>

<div class="catalogue-actions">

    <a class="btn" href="catalogue_products.php">
        View All Products
    </a>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
