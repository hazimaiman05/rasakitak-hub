
<?php
require_once __DIR__ . '/includes/security.php';

$categories = [];
$error = '';

try {
    require __DIR__ . '/includes/catalogue_db.php';

    $categories = $cataloguePdo->query("
        SELECT category_id, name
        FROM categories
        ORDER BY name ASC
    ")->fetchAll();

} catch (Throwable $ex) {
    error_log($ex->getMessage());
    $error = 'Unable to load categories.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Products | RasaKitak Hub</title>

<link rel="stylesheet"
      href="/rasakitak-hub/public/css/style.css">

<style>
main {
    max-width: 1200px;
}

.catalogue-heading {
    background: var(--red);
    color: white;
    padding: 32px 20px;
    text-align: center;
    border-radius: 20px;
    margin-bottom: 28px;
    border-bottom: 6px solid var(--gold);
}

.catalogue-heading h1 {
    color: white;
    margin: 0 0 10px;
}

.catalogue-heading p {
    margin: 0;
}

.catalogue-heading a {
    display: inline-block;
    color: var(--gold);
    margin-top: 12px;
}

.filters {
    background: var(--card);
    max-width: none;
    width: 100%;
    margin: 0 0 28px;
    padding: 24px;
    border-radius: 14px;
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(160px, 1fr));
    gap: 16px;
    border-top: 6px solid var(--red);
    box-shadow: 0 8px 24px #5c1a1b1f;
}

.filters > div {
    min-width: 0;
}

.filters label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--dark);
}

.filters input,
.filters select {
    width: 100%;
    padding: 12px;
    font-size: 14px;
    border: 1px solid #d8c9b4;
    border-radius: 8px;
}

.filters input:focus,
.filters select:focus {
    outline: 3px solid var(--gold);
    border-color: var(--red);
}

.actions {
    display: flex;
    gap: 12px;
    grid-column: 1 / -1;
    flex-wrap: wrap;
}

.actions button {
    flex: 1;
    min-width: 130px;
}

button,
.btn {
    background: var(--red);
    color: white;
    border: none;
    cursor: pointer;
    text-decoration: none;
    padding: 12px 20px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
}

button:hover:not(:disabled),
.btn:hover {
    background: var(--dark);
}

button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.reset {
    background: var(--gold);
    color: var(--ink);
}

.reset:hover:not(:disabled) {
    background: #e6b200;
}

.section-title {
    font-family: Georgia, serif;
    color: var(--dark);
    text-align: center;
    margin-top: 28px;
}

#resultCount {
    text-align: center;
    color: var(--dark);
    font-weight: 600;
}

.products {
    display: grid;
    grid-template-columns:
        repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.card {
    background: var(--card);
    border-radius: 14px;
    overflow: hidden;
    border-bottom: 6px solid var(--gold);
    box-shadow: 0 6px 18px #5c1a1b1a;
    display: flex;
    flex-direction: column;
    transition: transform 0.2s;
}

.card:hover {
    transform: translateY(-4px);
}

.product-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
}

.placeholder {
    height: 200px;
    background: #f3e5ce;
    color: var(--dark);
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

.card-body h3 {
    color: var(--dark);
    margin: 10px 0;
}

.card-body p {
    margin: 8px 0;
}

.category {
    font-size: 13px;
    color: var(--dark);
    font-weight: 600;
}

.price {
    color: var(--red);
    font-size: 22px;
    font-weight: bold;
}

.card-body .btn {
    display: block;
    text-align: center;
    margin-top: auto;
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
    background: #fdeaea;
    padding: 15px;
    border-radius: 10px;
}

.pagination {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-wrap: wrap;
    gap: 15px;
    margin: 30px 0;
}

.pagination button {
    width: auto;
}

#pageInfo {
    color: var(--dark);
    font-weight: 600;
}

.catalogue-navigation {
    text-align: center;
    margin: 24px 0;
}

@media (max-width: 600px) {
    main {
        padding: 20px 15px;
    }

    .filters {
        grid-template-columns: 1fr;
        padding: 16px;
    }

    .products {
        grid-template-columns: 1fr;
    }

    .actions {
        flex-direction: column;
    }

    .actions button {
        width: 100%;
    }

    .catalogue-heading {
        padding: 24px 16px;
    }

    .pagination {
        gap: 8px;
    }

    .pagination button {
        padding: 10px 15px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<section class="catalogue-heading">

    <h1>Explore Our Products</h1>

    <p>Discover authentic Sarawak delicacies.</p>

    <a href="catalogue_home.php">
        Back to Catalogue Home
    </a>

</section>

<?php if ($error !== ''): ?>

    <div class="error">
        <?= e($error) ?>
    </div>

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
                    <?= e($category['name']) ?>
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

            <option value="newest">
                Newest
            </option>

            <option value="price_asc">
                Price: Low to High
            </option>

            <option value="price_desc">
                Price: High to Low
            </option>

            <option value="name_asc">
                Name: A to Z
            </option>

            <option value="name_desc">
                Name: Z to A
            </option>

        </select>
    </div>

    <div class="actions">

        <button type="submit">
            Search &amp; Filter
        </button>

        <button type="reset" class="reset">
            Reset
        </button>

    </div>

</form>

<h2 class="section-title">
    Available Products
</h2>

<p id="resultCount" aria-live="polite"></p>

<div id="statusMessage"
     class="message"
     role="status">

    Loading products...

</div>

<div id="productGrid" class="products"></div>

<div class="pagination">

    <button id="prevPage"
            type="button"
            disabled>
        Previous
    </button>

    <span id="pageInfo">
        Page 1
    </span>

    <button id="nextPage"
            type="button"
            disabled>
        Next
    </button>

</div>

<div class="catalogue-navigation">

    <a class="btn" href="catalogue_home.php">
        Back to Catalogue Home
    </a>

</div>

<?php include __DIR__ . '/includes/footer.php'; ?>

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
        /^(catalogue_images|public\/uploads\/products)\/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i;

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

        const card = createElement(
            'article',
            'card'
        );

        const image = createProductImage(product);

        const body = createElement(
            'div',
            'card-body'
        );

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

    statusMessage.textContent =
        'Loading products...';

    productGrid.replaceChildren();

    resultCount.textContent = '';

    prevPage.disabled = true;
    nextPage.disabled = true;

    const params = new URLSearchParams(
        appliedFilters
    );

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
                data.message ||
                'Unable to load products.'
            );

        }

        currentPage = data.pagination.page;

        totalPages = data.pagination.total_pages;

        resultCount.textContent =
            data.pagination.total +
            ' product(s) found';

        pageInfo.textContent =
            'Page ' + currentPage +
            ' of ' + totalPages;

        if (data.products.length === 0) {

            statusMessage.textContent =
                'No products found. Try another search.';

        } else {

            statusMessage.textContent = '';

            renderProducts(data.products);

        }

        prevPage.disabled = currentPage <= 1;

        nextPage.disabled =
            currentPage >= totalPages;

    } catch (error) {

        if (
            error.name === 'AbortError' ||
            activeRequest !== controller
        ) {
            return;
        }

        productGrid.replaceChildren();

        statusMessage.className =
            'message error';

        statusMessage.textContent =
            'Error: ' + error.message;

        resultCount.textContent = '';

        pageInfo.textContent =
            'Page unavailable';

        prevPage.disabled = true;
        nextPage.disabled = true;

    } finally {

        if (activeRequest === controller) {
            activeRequest = null;
        }

    }

}

// Apply search, filters and sorting.
function applyFilters() {

    if (!form.reportValidity()) {
        return;
    }

    appliedFilters = new URLSearchParams(
        new FormData(form)
    );

    loadProducts(1);

}

// Submit search and filters.
form.addEventListener('submit', function(event) {

    event.preventDefault();

    applyFilters();

});

// Reset filters.
form.addEventListener('reset', function() {

    setTimeout(function() {

        applyFilters();

    }, 0);

});

// Automatically apply category filter.
document.getElementById('category')
    .addEventListener('change', applyFilters);

// Automatically apply sorting.
document.getElementById('sort')
    .addEventListener('change', applyFilters);

// Previous page.
prevPage.addEventListener('click', function() {

    if (currentPage > 1) {

        loadProducts(currentPage - 1);

    }

});

// Next page.
nextPage.addEventListener('click', function() {

    if (currentPage < totalPages) {

        loadProducts(currentPage + 1);

    }

});

// Load products when page opens, using ?category= from the home page.
const chosen = new URLSearchParams(location.search).get('category');
const categoryBox = document.getElementById('category');
if ([...categoryBox.options].some(option => option.value === chosen)) {
    categoryBox.value = chosen;
}
applyFilters();

</script>

</body>
</html>