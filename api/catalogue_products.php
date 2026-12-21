<?php

header('Content-Type: application/json; charset=utf-8');

function respond($data, $status = 200) {
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function getParam($name, $default = '') {
    $value = $_GET[$name] ?? $default;

    if (!is_string($value)) {
        respond([
            'success' => false,
            'message' => 'Invalid input: ' . $name
        ], 400);
    }

    return trim($value);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');

    respond([
        'success' => false,
        'message' => 'Method not allowed.'
    ], 405);
}

try {

    require __DIR__ . '/../includes/catalogue_db.php';

    // Receive search and filter inputs.
    $search = getParam('search');
    $category = getParam('category');
    $minPrice = getParam('min_price');
    $maxPrice = getParam('max_price');
    $sort = getParam('sort', 'newest');
    $pageInput = getParam('page', '1');

    // Validate search keyword.
    if (strlen($search) > 100) {
        respond([
            'success' => false,
            'message' => 'Search keyword is too long.'
        ], 400);
    }

    // Validate category.
    if ($category !== '' &&
        filter_var(
            $category,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) === false) {

        respond([
            'success' => false,
            'message' => 'Invalid category.'
        ], 400);
    }

    // Validate price filters.
    foreach ([$minPrice, $maxPrice] as $price) {

        if ($price !== '' &&
            (!preg_match('/^\d{1,5}(\.\d{1,2})?$/D', $price) ||
             (float) $price > 99999.99)) {

            respond([
                'success' => false,
                'message' => 'Invalid price value.'
            ], 400);
        }
    }

    if ($minPrice !== '' &&
        $maxPrice !== '' &&
        (float) $minPrice > (float) $maxPrice) {

        respond([
            'success' => false,
            'message' =>
                'Minimum price cannot exceed maximum price.'
        ], 400);
    }

    // Validate pagination.
    $page = filter_var(
        $pageInput,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($page === false) {
        respond([
            'success' => false,
            'message' => 'Invalid page number.'
        ], 400);
    }

    $limit = 3;

    // Whitelist allowed sorting options.
    $sortOptions = [
        'newest' => 'p.created_at DESC, p.product_id DESC',
        'price_asc' => 'p.price ASC, p.product_id ASC',
        'price_desc' => 'p.price DESC, p.product_id ASC',
        'name_asc' => 'p.name ASC, p.product_id ASC',
        'name_desc' => 'p.name DESC, p.product_id ASC'
    ];

    if (!isset($sortOptions[$sort])) {
        respond([
            'success' => false,
            'message' => 'Invalid sorting option.'
        ], 400);
    }

    $orderBy = $sortOptions[$sort];

    // Build SQL filters.
    $conditions = ['p.is_available = 1'];
    $params = [];

    if ($search !== '') {
        $conditions[] =
            '(p.name LIKE :search1
              OR p.description LIKE :search2)';

        $keyword = strtr($search, [
            '!' => '!!',
            '%' => '!%',
            '_' => '!_'
        ]);

        $conditions[count($conditions) - 1] =
            "(p.name LIKE :search1 ESCAPE '!'
              OR p.description LIKE :search2 ESCAPE '!')";

        $params['search1'] = '%' . $keyword . '%';
        $params['search2'] = '%' . $keyword . '%';
    }

    if ($category !== '') {
        $conditions[] = 'p.category_id = :category';
        $params['category'] = (int) $category;
    }

    if ($minPrice !== '') {
        $conditions[] = 'p.price >= :min_price';
        $params['min_price'] = $minPrice;
    }

    if ($maxPrice !== '') {
        $conditions[] = 'p.price <= :max_price';
        $params['max_price'] = $maxPrice;
    }

    $where = implode(' AND ', $conditions);

    // Count matching products.
    $countSql = "
        SELECT COUNT(*)
        FROM products p
        JOIN categories c
            ON p.category_id = c.category_id
        WHERE $where
    ";

    $countStmt = $cataloguePdo->prepare($countSql);
    $countStmt->execute($params);

    $total = (int) $countStmt->fetchColumn();

    $totalPages = max(
        1,
        (int) ceil($total / $limit)
    );

    $page = min($page, $totalPages);
    $offset = ($page - 1) * $limit;

    // Retrieve products using JOIN and pagination.
    $sql = "
        SELECT
            p.product_id,
            p.name,
            p.description,
            p.price,
            p.stock,
            p.image,
            c.name AS category_name
        FROM products p
        JOIN categories c
            ON p.category_id = c.category_id
        WHERE $where
        ORDER BY $orderBy
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $cataloguePdo->prepare($sql);

    foreach ($params as $key => $value) {
        $stmt->bindValue(
            ':' . $key,
            $value,
            is_int($value)
                ? PDO::PARAM_INT
                : PDO::PARAM_STR
        );
    }

    $stmt->bindValue(
        ':limit',
        $limit,
        PDO::PARAM_INT
    );

    $stmt->bindValue(
        ':offset',
        $offset,
        PDO::PARAM_INT
    );

    $stmt->execute();

    $products = $stmt->fetchAll();

    // Return structured JSON response.
    respond([
        'success' => true,
        'products' => $products,
        'pagination' => [
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'total_pages' => $totalPages
        ]
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    respond([
        'success' => false,
        'message' =>
            'Unable to load products. Please try again.'
    ], 500);
}
