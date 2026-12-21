<?php
$categories = [];
$error = '';

try {
    require __DIR__ . '/includes/catalogue_db.php';

    $categories = $cataloguePdo->query("
        SELECT category_id, name
        FROM categories
        ORDER BY name ASC
    ")->fetchAll();

} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = 'Unable to load categories.';
}

function escape($value) {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products | RasaKitak Hub</title>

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

.heading {
    background: #e9dfc9;
    padding: 40px 20px;
    text-align: center;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 30px 20px;
}

.filters {
    background: white;
    padding: 24px;
    border-radius: 12px;
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(160px, 1fr));
    gap: 15px;
    box-shadow: 0 3px 12px #00000012;
}

label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select, button {
    width: 100%;
    padding: 12px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 7px;
}

button, .btn {
    background: #214e34;
    color: white;
    border: none;
    cursor: pointer;
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 7px;
}

.btn {
    display: block;
    text-align: center;
    margin-top: auto;
}

button:hover:not(:disabled), .btn:hover {
    background: #163a26;
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.reset {
    background: #e3eadf;
    color: #214e34;
}

.reset:hover:not(:disabled) {
    background: #ccd9c7;
}

.actions {
    display: flex;
    gap: 10px;
    grid-column: 1 / -1;
}

.products {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 20px;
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
    justify-content: center;
    align-items: center;
}

.card-body {
    padding: 20px;
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow-wrap: anywhere;
}

.category {
    font-size: 13px;
    color: #65736a;
}

.price {
    color: #214e34;
    font-size: 22px;
    font-weight: bold;
}

.message {
    padding: 20px;
    text-align: center;
}

.message:empty {
    display: none;
}

.error {
    color: #a00000;
    background: #ffe4e4;
    padding: 15px;
    border-radius: 8px;
}

.pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin: 30px 0;
}

.pagination button {
    width: auto;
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

<section class="heading">
    <h1>Explore Our Products</h1>
    <p>Discover authentic Sarawak delicacies.</p>
</section>

<main class="container">

    <?php if ($error): ?>
        <p class="error"><?= escape($error) ?></p>
    <?php endif; ?>

    <form id="filterForm" class="filters">

        <div>
            <label for="search">Search Products</label>

            <input type="search"
                   id="search"
                   name="search"
                   maxlength="100"
                   placeholder="Search products...">
        </div>

        <div>
            <label for="category">Category</label>

            <select id="category" name="category">

                <option value="">All Categories</option>

                <?php foreach ($categories as $category): ?>

                    <option value="<?= (int) $category['category_id'] ?>">
                        <?= escape($category['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <div>
            <label for="minPrice">Minimum Price (RM)</label>

            <input type="number"
                   id="minPrice"
                   name="min_price"
                   min="0"
                   max="99999.99"
                   step="0.01"
                   placeholder="0.00">
        </div>

        <div>
            <label for="maxPrice">Maximum Price (RM)</label>

            <input type="number"
                   id="maxPrice"
                   name="max_price"
                   min="0"
                   max="99999.99"
                   step="0.01"
                   placeholder="100.00">
        </div>

        <div>
            <label for="sort">Sort By</label>

            <select id="sort" name="sort">
                <option value="newest">Newest</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
                <option value="name_asc">Name: A to Z</option>
                <option value="name_desc">Name: Z to A</option>
            </select>
        </div>

        <div class="actions">
            <button type="submit">Search & Filter</button>
            <button type="reset" class="reset">Reset</button>
        </div>

    </form>

    <h2>Available Products</h2>

    <p id="resultCount" aria-live="polite"></p>

    <div id="statusMessage" class="message" role="status">
        Loading products...
    </div>

    <div id="productGrid" class="products"></div>

    <div class="pagination">

        <button id="prevPage" type="button" disabled>
            Previous
        </button>

        <span id="pageInfo">Page 1</span>

        <button id="nextPage" type="button" disabled>
            Next
        </button>

    </div>

</main>

<footer>
    &copy; <?= date('Y') ?> RasaKitak Hub.
    All rights reserved.
</footer>

<script>

const form = document.getElementById('filterForm');
const productGrid = document.getElementById('productGrid');
const statusMessage = document.getElementById('statusMessage');
const resultCount = document.getElementById('resultCount');
const pageInfo = document.getElementById('pageInfo');
const prevPage = document.getElementById('prevPage');
const nextPage = document.getElementById('nextPage');

let currentPage = 1;
let totalPages = 1;
let activeRequest = null;
let appliedFilters = new URLSearchParams();

function createElement(tag, className, text) {

    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (text !== undefined) {
        element.textContent = text;
    }

    return element;
}

// Display local product image with fallback.
function createProductImage(product) {

    const placeholder = createElement(
        'div',
        'placeholder',
        'Product Image'
    );

    const validPath =
        /^catalogue_images\/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i;

    if (
        typeof product.image !== 'string' ||
        !validPath.test(product.image)
    ) {
        return placeholder;
    }

    const image = createElement(
        'img',
        'product-image'
    );

    image.alt = product.name;
    image.loading = 'lazy';

    image.addEventListener('error', function() {
        image.replaceWith(placeholder);
    }, { once: true });

    image.src = product.image;

    return image;
}

// Display products.
function renderProducts(products) {

    productGrid.replaceChildren();

    products.forEach(product => {

        const card = createElement('article', 'card');

        const image = createProductImage(product);

        const body = createElement('div', 'card-body');

        const category = createElement(
            'span',
            'category',
            product.category_name
        );

        const name = createElement(
            'h3',
            '',
            product.name
        );

        const description = createElement(
            'p',
            '',
            product.description
        );

        const price = createElement(
            'p',
            'price',
            'RM ' + Number(product.price).toFixed(2)
        );

        const stock = createElement(
            'p',
            '',
            'Stock: ' + product.stock
        );

        const details = createElement(
            'a',
            'btn',
            'View Details'
        );

        details.href =
            'catalogue_details.php?id=' +
            encodeURIComponent(product.product_id);

        body.append(
            category,
            name,
            description,
            price,
            stock,
            details
        );

        card.append(image, body);

        productGrid.appendChild(card);
    });
}

// Fetch products from PHP API.
async function loadProducts(page = 1) {

    if (activeRequest) {
        activeRequest.abort();
    }

    const controller = new AbortController();
    activeRequest = controller;

    statusMessage.className = 'message';
    statusMessage.textContent = 'Loading products...';

    productGrid.replaceChildren();
    resultCount.textContent = '';

    prevPage.disabled = true;
    nextPage.disabled = true;

    const params = new URLSearchParams(appliedFilters);

    params.set('page', page);

    try {

        const response = await fetch(
            'api/catalogue_products.php?' +
            params.toString(),
            {
                signal: controller.signal,
                cache: 'no-store'
            }
        );

        const data = await response.json();

        if (activeRequest !== controller) {
            return;
        }

        if (!response.ok || !data.success) {
            throw new Error(
                data.message || 'Unable to load products.'
            );
        }

        currentPage = data.pagination.page;
        totalPages = data.pagination.total_pages;

        resultCount.textContent =
            data.pagination.total + ' product(s) found';

        pageInfo.textContent =
            'Page ' + currentPage + ' of ' + totalPages;

        if (data.products.length === 0) {

            statusMessage.textContent =
                'No products found. Try another search.';

        } else {

            statusMessage.textContent = '';

            renderProducts(data.products);
        }

        prevPage.disabled = currentPage <= 1;
        nextPage.disabled = currentPage >= totalPages;

    } catch (error) {

        if (
            error.name === 'AbortError' ||
            activeRequest !== controller
        ) {
            return;
        }

        productGrid.replaceChildren();

        statusMessage.className = 'message error';

        statusMessage.textContent =
            'Error: ' + error.message;

        resultCount.textContent = '';
        pageInfo.textContent = 'Page unavailable';

        prevPage.disabled = true;
        nextPage.disabled = true;

    } finally {

        if (activeRequest === controller) {
            activeRequest = null;
        }
    }
}

function applyFilters() {

    if (!form.reportValidity()) {
        return;
    }

    appliedFilters = new URLSearchParams(
        new FormData(form)
    );

    loadProducts(1);
}

form.addEventListener('submit', function(event) {

    event.preventDefault();

    applyFilters();
});

form.addEventListener('reset', function() {

    setTimeout(function() {
        applyFilters();
    }, 0);
});

document.getElementById('category')
    .addEventListener('change', applyFilters);

document.getElementById('sort')
    .addEventListener('change', applyFilters);

prevPage.addEventListener('click', function() {

    if (currentPage > 1) {
        loadProducts(currentPage - 1);
    }
});

nextPage.addEventListener('click', function() {

    if (currentPage < totalPages) {
        loadProducts(currentPage + 1);
    }
});

applyFilters();

</script>

</body>
</html>
