<?php
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/bob_product_helpers.php';
require_login('seller');
$userId=(int)$_SESSION['user_id']; $error=''; $success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 check_csrf();
 try{
  $action=$_POST['action']??''; $id=(int)($_POST['product_id']??0);
  if($action==='save'){
   $v=bob_validate_product($pdo,true,$userId); $old=null;
   if($id>0){$s=$pdo->prepare('SELECT * FROM products WHERE product_id=? AND seller_id=?');$s->execute([$id,$userId]);$old=$s->fetch();if(!$old)throw new RuntimeException('You can only edit your own products.');}
   $image=bob_upload_image($old['image']??null);
   if($id>0){
    $s=$pdo->prepare('UPDATE products SET category_id=?,name=?,description=?,price=?,stock=?,image=?,is_available=? WHERE product_id=? AND seller_id=?');
    $s->execute([$v['category_id'],$v['name'],$v['description'],$v['price'],$v['stock'],$image,isset($_POST['is_available'])?1:0,$id,$userId]);
    if((float)$old['price']!==(float)$v['price']||(int)$old['stock']!==$v['stock']) bob_record_product_audit($pdo,$userId,$id,$v['name'],'seller_updated',$old['price'],$v['price'],(int)$old['stock'],$v['stock']);
    $success='Your product has been updated.';
   }else{
    $s=$pdo->prepare('INSERT INTO products(category_id,seller_id,name,description,price,stock,image,is_available) VALUES(?,?,?,?,?,?,?,?)');
    $s->execute([$v['category_id'],$userId,$v['name'],$v['description'],$v['price'],$v['stock'],$image,isset($_POST['is_available'])?1:0]);
    $pid=(int)$pdo->lastInsertId(); bob_record_product_audit($pdo,$userId,$pid,$v['name'],'seller_created',null,$v['price'],null,$v['stock']); $success='Your product has been added.';
   }
  }elseif($action==='pause'){
   $s=$pdo->prepare('UPDATE products SET is_available=0 WHERE product_id=? AND seller_id=?');$s->execute([$id,$userId]);
   if(!$s->rowCount()) throw new RuntimeException('Product not found or it does not belong to you.');
   $success='Your product is now paused.';
  }elseif($action==='resume'){
   $s=$pdo->prepare('UPDATE products SET is_available=1 WHERE product_id=? AND seller_id=?');$s->execute([$id,$userId]);
   if(!$s->rowCount()) throw new RuntimeException('Product not found or it does not belong to you.');
   $success='Your product is available again.';
  }
 }catch(Throwable $ex){$error=$ex instanceof PDOException?'Unable to save product. Check the category and database migration.':$ex->getMessage();}
}
$edit=null;if(isset($_GET['edit'])){$s=$pdo->prepare('SELECT * FROM products WHERE product_id=? AND seller_id=?');$s->execute([(int)$_GET['edit'],$userId]);$edit=$s->fetch();}
$categories=$pdo->query('SELECT category_id,name FROM categories ORDER BY name')->fetchAll();
$s=$pdo->prepare('SELECT p.*,c.name category_name FROM products p JOIN categories c ON c.category_id=p.category_id WHERE p.seller_id=? ORDER BY p.product_id DESC');$s->execute([$userId]);$products=$s->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My products | RasaKitak Hub</title><link rel="stylesheet" href="../public/css/bob-admin.css"></head><body><div class="topbar"><strong>RasaKitak Hub</strong><span>Seller workspace</span></div><div class="wrap"><aside class="sidebar"><h2>Seller</h2><a class="active" href="products.php">My products</a><a href="../account.php">My account</a></aside><main class="content"><h1>My products</h1><p class="muted">You can only manage products belonging to your seller account.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="alert success"><?=e($success)?></div><?php endif;?>
<section class="panel"><h2><?= $edit?'Edit my product':'Add a product' ?></h2><?php if(!$categories):?><p>No categories are available. Contact an administrator.</p><?php else:?><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="product_id" value="<?=(int)($edit['product_id']??0)?>"><label>Product name</label><input name="name" maxlength="100" required value="<?=e($edit['name']??'')?>"><label>Category</label><select name="category_id" required><?php foreach($categories as $c):?><option value="<?=(int)$c['category_id']?>" <?=((int)($edit['category_id']??0)===(int)$c['category_id'])?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select><label>Description</label><textarea name="description" maxlength="1000" required><?=e($edit['description']??'')?></textarea><div class="two"><div><label>Price (RM)</label><input type="number" name="price" min="0.01" max="99999.99" step="0.01" required value="<?=e((string)($edit['price']??''))?>"></div><div><label>Stock (0–9999)</label><input type="number" name="stock" min="0" max="9999" step="1" required value="<?=e((string)($edit['stock']??0))?>"></div></div><label>Image (JPG/PNG/WebP, max 2 MB)</label><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><label class="check"><input type="checkbox" name="is_available" value="1" <?=(!isset($edit['is_available'])||(int)$edit['is_available']===1)?'checked':''?>> Available for sale</label><button class="btn">Save product</button><?php if($edit):?> <a href="products.php">Cancel</a><?php endif;?></form><?php endif;?></section>
<section class="panel"><h2>My product list</h2><div class="table-scroll"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($products as $p):?><tr><td><?=e($p['name'])?></td><td><?=e($p['category_name'])?></td><td>RM <?=number_format((float)$p['price'],2)?></td><td><?=(int)$p['stock']?></td><td><?=((int)$p['is_available']===1)?'Available':'Paused'?></td><td><a href="?edit=<?=(int)$p['product_id']?>">Edit</a><form class="inline" method="post"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="product_id" value="<?=(int)$p['product_id']?>"><input type="hidden" name="action" value="<?=((int)$p['is_available']===1)?'pause':'resume'?>"><button class="link"><?=((int)$p['is_available']===1)?'Pause':'Resume'?></button></form></td></tr><?php endforeach;?></tbody></table></div><?php if(!$products):?><p class="muted">You have not added any products.</p><?php endif;?></section></main></div></body></html>
