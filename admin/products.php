<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/bob_product_helpers.php';
require_login('admin');
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 check_csrf();
 try {
  $action=$_POST['action']??'';
  if ($action==='save') {
   $id=(int)($_POST['product_id']??0); $v=bob_validate_product($pdo,false,(int)$_SESSION['user_id']);
   $old=null;
   if($id>0){$s=$pdo->prepare('SELECT * FROM products WHERE product_id=?');$s->execute([$id]);$old=$s->fetch();if(!$old)throw new RuntimeException('Product not found.');}
   $image=bob_upload_image($old['image']??null);
   if($id>0){
    $s=$pdo->prepare('UPDATE products SET category_id=?,name=?,description=?,price=?,stock=?,image=?,is_available=? WHERE product_id=?');
    $s->execute([$v['category_id'],$v['name'],$v['description'],$v['price'],$v['stock'],$image,isset($_POST['is_available'])?1:0,$id]);
    if((float)$old['price']!==(float)$v['price'] || (int)$old['stock']!==$v['stock']) bob_record_product_audit($pdo,(int)$_SESSION['user_id'],$id,$v['name'],'updated',$old['price'],$v['price'],(int)$old['stock'],$v['stock']);
    $success='Product updated.';
   } else {
    $s=$pdo->prepare('INSERT INTO products(category_id,seller_id,name,description,price,stock,image,is_available) VALUES(?,NULL,?,?,?,?,?,?)');
    $s->execute([$v['category_id'],$v['name'],$v['description'],$v['price'],$v['stock'],$image,isset($_POST['is_available'])?1:0]);
    $newId=(int)$pdo->lastInsertId(); bob_record_product_audit($pdo,(int)$_SESSION['user_id'],$newId,$v['name'],'created',null,$v['price'],null,$v['stock']); $success='Product added.';
   }
  } elseif($action==='delete') {
   $id=(int)($_POST['product_id']??0); $s=$pdo->prepare('SELECT * FROM products WHERE product_id=?');$s->execute([$id]);$old=$s->fetch();
   if($old){$pdo->prepare('DELETE FROM products WHERE product_id=?')->execute([$id]);bob_record_product_audit($pdo,(int)$_SESSION['user_id'],$id,$old['name'],'deleted',(float)$old['price'],null,(int)$old['stock'],null);}
   $success='Product deleted.';
  }
 } catch(Throwable $ex){$error=($ex instanceof PDOException && ($_POST['action']??'')==='delete')?'This product is in a cart or order, so it cannot be deleted. Untick Available to pause it.':($ex instanceof PDOException?'Unable to save product. Check duplicate name/category and database migration.':$ex->getMessage());}
}
$edit=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM products WHERE product_id=?');$s->execute([(int)$_GET['edit']]);$edit=$s->fetch();}
$categories=$pdo->query('SELECT category_id,name FROM categories ORDER BY name')->fetchAll();
$products=$pdo->query('SELECT p.*,c.name category_name,u.full_name seller_name FROM products p JOIN categories c ON c.category_id=p.category_id LEFT JOIN users u ON u.user_id=p.seller_id ORDER BY p.product_id DESC')->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Products | RasaKitak Hub</title><link rel="stylesheet" href="../public/css/bob-admin.css"></head><body><div class="topbar"><strong>RasaKitak Hub</strong><span>Admin workspace</span></div><div class="wrap"><aside class="sidebar"><h2>Admin</h2><a href="dashboard.php">Dashboard</a><a href="categories.php">Categories</a><a class="active" href="products.php">Products</a><a href="audit_logs.php">Audit log</a><a href="sellers.php">Seller applications</a><a href="orders.php">Orders</a><a href="../account.php">My account</a></aside><main class="content"><h1>Product management</h1><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="alert success"><?=e($success)?></div><?php endif;?>
<section class="panel"><h2><?= $edit?'Edit product':'Add product' ?></h2><?php if(!$categories):?><p>Create a category first.</p><?php else:?><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="product_id" value="<?=(int)($edit['product_id']??0)?>">
<label>Product name</label><input name="name" maxlength="100" required value="<?=e($edit['name']??'')?>"><label>Category</label><select name="category_id" required><?php foreach($categories as $c):?><option value="<?=(int)$c['category_id']?>" <?=((int)($edit['category_id']??0)===(int)$c['category_id'])?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select><label>Description</label><textarea name="description" maxlength="1000" required><?=e($edit['description']??'')?></textarea><div class="two"><div><label>Price (RM)</label><input type="number" name="price" min="0.01" max="99999.99" step="0.01" required value="<?=e((string)($edit['price']??''))?>"></div><div><label>Stock (0–9999)</label><input type="number" name="stock" min="0" max="9999" step="1" required value="<?=e((string)($edit['stock']??0))?>"></div></div><label>Product image (JPG/PNG/WebP, max 2 MB)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><label class="check"><input type="checkbox" name="is_available" value="1" <?=(!isset($edit['is_available'])||(int)$edit['is_available']===1)?'checked':''?>> Available for sale</label><button class="btn">Save product</button><?php if($edit):?> <a href="products.php">Cancel</a><?php endif;?></form><?php endif;?></section>
<section class="panel"><h2>All products</h2><div class="table-scroll"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Owner</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($products as $p):?><tr><td><?=e($p['name'])?></td><td><?=e($p['category_name'])?></td><td>RM <?=number_format((float)$p['price'],2)?></td><td><?=(int)$p['stock']?></td><td><?=e($p['seller_name']??'Admin catalogue')?></td><td><?=((int)$p['is_available']===1)?'Available':'Paused'?></td><td><a href="?edit=<?=(int)$p['product_id']?>">Edit</a><form class="inline" method="post" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?=(int)$p['product_id']?>"><button class="link danger">Delete</button></form></td></tr><?php endforeach;?></tbody></table></div></section></main></div></body></html>
