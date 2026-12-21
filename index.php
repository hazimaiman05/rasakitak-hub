<?php require 'includes/security.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>RasaKitak Hub</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<section class="hero">
    <div class="slides">
        <img src="catalogue_images/kek_lapis.jpg" alt="Sarawak kek lapis">
        <img src="catalogue_images/black_pepper.jpg" alt="Black peppercorns">
        <img src="catalogue_images/sarawak_coffee.jpg" alt="Coffee beans">
        <img src="catalogue_images/sambal_ikan_bilis.jpg" alt="Sambal ikan bilis">
    </div>
    <img src="public/img/logo.png" alt="RasaKitak: Taste Sarawak, Straight From The Source">
    <p>Authentic Sarawak foods from small local makers, all in one place.</p>
    <a class="btn" href="catalogue_products.php">Shop now</a>
    <?php if (empty($_SESSION['user_id'])): ?><a class="btn" href="register.php">Join now</a><?php endif; ?>
</section>
<h1>What you can discover</h1>
<div class="grid">
    <a class="tile" href="catalogue_products.php?category=1"><b>🍰</b>Kek Lapis &amp; Cakes</a>
    <a class="tile" href="catalogue_products.php?category=2"><b>🌶️</b>Sarawak Pepper</a>
    <a class="tile" href="catalogue_products.php?category=3"><b>☕</b>Coffee &amp; Beverages</a>
    <a class="tile" href="catalogue_products.php?category=4"><b>🍘</b>Snacks &amp; Sambal</a>
    <a class="tile" href="catalogue_products.php?category=5"><b>🎁</b>Gift Bundles</a>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
