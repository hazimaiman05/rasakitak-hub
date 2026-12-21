<?php
/* Shared helpers for Bob's product/category module. Requires security.php and db.php first. */
function bob_redirect(string $url): never { header('Location: '.$url); exit; }
function bob_post_string(string $key, int $max): string {
    $v = trim((string)($_POST[$key] ?? ''));
    if (mb_strlen($v) > $max) throw new RuntimeException("$key is too long.");
    return $v;
}
function bob_validate_product(PDO $pdo, bool $isSeller, int $userId): array {
    $name = bob_post_string('name', 100);
    $description = bob_post_string('description', 1000);
    $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $priceRaw = trim((string)($_POST['price'] ?? ''));
    $stockRaw = trim((string)($_POST['stock'] ?? ''));
    if (mb_strlen($name) < 3) throw new RuntimeException('Name must be 3 to 100 characters.');
    if (mb_strlen($description) < 20) throw new RuntimeException('Description must be 20 to 1000 characters.');
    if (!$categoryId || $categoryId < 1) throw new RuntimeException('Please select a valid category.');
    if (!preg_match('/^(?:0|[1-9]\d{0,4})(?:\.\d{1,2})?$/', $priceRaw)) throw new RuntimeException('Price must be a positive amount with up to 2 decimal places.');
    $price = (float)$priceRaw;
    if ($price <= 0 || $price > 99999.99) throw new RuntimeException('Price must be between RM0.01 and RM99,999.99.');
    if (!preg_match('/^(0|[1-9]\d{0,3})$/', $stockRaw)) throw new RuntimeException('Stock must be a whole number between 0 and 9999.');
    $stock = (int)$stockRaw;
    $check = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_id=?');
    $check->execute([$categoryId]);
    if (!(int)$check->fetchColumn()) throw new RuntimeException('Selected category does not exist.');
    return ['name'=>$name,'description'=>$description,'category_id'=>$categoryId,'price'=>$price,'stock'=>$stock];
}
function bob_upload_image(?string $oldImage = null): ?string {
    if (empty($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) return $oldImage;
    $f = $_FILES['image'];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed.');
    if ($f['size'] > 2 * 1024 * 1024) throw new RuntimeException('Image must not exceed 2 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($f['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($allowed[$mime])) throw new RuntimeException('Only JPG, PNG and WebP images are allowed.');
    $imageInfo = getimagesize($f['tmp_name']);
    if ($imageInfo === false) throw new RuntimeException('Invalid image file.');
    $dir = __DIR__ . '/../public/uploads/products';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Cannot create upload directory.');
    $filename = bin2hex(random_bytes(16)).'.'.$allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir.'/'.$filename)) throw new RuntimeException('Could not save uploaded image.');
    return 'public/uploads/products/' . $filename;
}
function bob_record_product_audit(PDO $pdo, int $userId, int $productId, string $productName, string $action, ?float $oldPrice, ?float $newPrice, ?int $oldStock, ?int $newStock): void {
    $stmt = $pdo->prepare('INSERT INTO audit_logs (changed_by, product_id, product_name, action, old_price, new_price, old_stock, new_stock) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([$userId,$productId,$productName,$action,$oldPrice,$newPrice,$oldStock,$newStock]);
}
