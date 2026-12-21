<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/bob_product_helpers.php';
require_login('admin');
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    check_csrf();
    try {
        $action=$_POST['action'] ?? '';
        if ($action==='save') {
            $id=(int)($_POST['category_id'] ?? 0); $name=bob_post_string('name',100);
            if ($name==='') throw new RuntimeException('Category name is required.');
            if ($id>0) { $s=$pdo->prepare('UPDATE categories SET name=? WHERE category_id=?'); $s->execute([$name,$id]); $success='Category updated.'; }
            else { $s=$pdo->prepare('INSERT INTO categories(name) VALUES(?)'); $s->execute([$name]); $success='Category added.'; }
        } elseif ($action==='delete') {
            $id=(int)($_POST['category_id'] ?? 0);
            $s=$pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id=?'); $s->execute([$id]);
            if ((int)$s->fetchColumn()>0) throw new RuntimeException('This category contains products and cannot be deleted. Move or remove its products first.');
            $s=$pdo->prepare('DELETE FROM categories WHERE category_id=?'); $s->execute([$id]); $success='Category deleted.';
        }
    } catch (Throwable $ex) { $error=$ex instanceof PDOException ? 'Unable to save. Check for a duplicate category name.' : $ex->getMessage(); }
}
$edit=null;
if (isset($_GET['edit'])) { $s=$pdo->prepare('SELECT * FROM categories WHERE category_id=?'); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch(); }
$categories=$pdo->query('SELECT c.category_id,c.name,COUNT(p.product_id) product_count FROM categories c LEFT JOIN products p ON p.category_id=c.category_id GROUP BY c.category_id,c.name ORDER BY c.name')->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Categories | RasaKitak Hub</title><link rel="stylesheet" href="../public/css/bob-admin.css"></head><body><div class="topbar"><strong>RasaKitak Hub</strong><span>Admin workspace</span></div><div class="wrap"><aside class="sidebar"><h2>Admin</h2><a href="dashboard.php">Dashboard</a><a class="active" href="categories.php">Categories</a><a href="products.php">Products</a><a href="audit_logs.php">Audit log</a><a href="sellers.php">Seller applications</a><a href="orders.php">Orders</a><a href="../account.php">My account</a></aside><main class="content"><h1>Category management</h1><?php if($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?><?php if($success): ?><div class="alert success"><?=e($success)?></div><?php endif; ?>
<section class="panel"><h2><?= $edit?'Edit category':'Add category' ?></h2><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="category_id" value="<?= (int)($edit['category_id']??0) ?>"><label>Category name</label><input name="name" maxlength="100" required value="<?=e($edit['name']??'')?>"><button class="btn">Save category</button><?php if($edit): ?> <a href="categories.php">Cancel</a><?php endif; ?></form></section>
<section class="panel"><h2>Existing categories</h2><div class="table-scroll"><table><thead><tr><th>Category</th><th>Products</th><th>Actions</th></tr></thead><tbody><?php foreach($categories as $c): ?><tr><td><?=e($c['name'])?></td><td><?= (int)$c['product_count']?></td><td><a href="?edit=<?=(int)$c['category_id']?>">Edit</a> <form class="inline" method="post" onsubmit="return confirm('Delete this category?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="category_id" value="<?=(int)$c['category_id']?>"><button class="link danger">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section></main></div></body></html>
