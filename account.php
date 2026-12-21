<?php
require 'includes/security.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>My account</title></head>
<body>
<h1>Welcome, <?= e($_SESSION['name']) ?></h1>
<p><a href="profile.php">Edit profile</a></p>
<p>Role: <?= e($_SESSION['role']) ?></p>
<form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <button>Logout</button>
</form>
</body>
</html>