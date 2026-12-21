<?php
require 'includes/security.php';
require 'includes/db.php';
require_login();

$states = ['Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis',
    'Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','Kuala Lumpur','Labuan','Putrajaya'];
$fields = ['full_name'=>'Full name', 'contact_no'=>'Contact number',
    'address'=>'Address', 'postcode'=>'Postcode', 'city'=>'City'];
$errors = [];

$stmt = $pdo->prepare('SELECT full_name, contact_no, address, postcode, city, state
    FROM users WHERE user_id = ?');
$stmt->execute([$_SESSION['user_id']]);
$v = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($v as $key => $old) {
        $v[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    if (!preg_match("/^[\p{L} '\-.@\/]{3,100}$/u", $v['full_name']))
        $errors[] = "Full name: 3-100 characters; letters, spaces and ' - . @ / only.";
    if (!preg_match('/^(01|\+601)\d{8,9}$/', $v['contact_no']))
        $errors[] = 'Enter a Malaysian mobile number, e.g. 0128765432.';
    if (mb_strlen($v['address']) < 10 || mb_strlen($v['address']) > 200)
        $errors[] = 'Address must be 10-200 characters.';
    if (!preg_match('/^\d{5}$/', $v['postcode']))
        $errors[] = 'Postcode must be 5 digits.';
    if ($v['city'] === '' || mb_strlen($v['city']) > 60)
        $errors[] = 'Enter your city (max 60 characters).';
    if (!in_array($v['state'], $states, true))
        $errors[] = 'Choose a state.';

    if (!$errors) {
        $stmt = $pdo->prepare('UPDATE users SET full_name = ?, contact_no = ?, address = ?,
            postcode = ?, city = ?, state = ? WHERE user_id = ?');
        $stmt->execute([$v['full_name'], $v['contact_no'], $v['address'], $v['postcode'],
            $v['city'], $v['state'], $_SESSION['user_id']]);
        $_SESSION['name'] = $v['full_name'];
        header('Location: profile.php?saved=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit profile - RasaKitak Hub</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<h1>Edit profile</h1>
<?php if (isset($_GET['saved'])): ?><p>Profile saved.</p><?php endif; ?>
<?php foreach ($errors as $error): ?><p style="color:red"><?= e($error) ?></p><?php endforeach; ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php foreach ($fields as $name => $label): ?>
        <p><label><?= $label ?><br><input name="<?= $name ?>" value="<?= e($v[$name]) ?>" required></label></p>
    <?php endforeach; ?>
    <p><label>State<br><select name="state" required>
        <?php foreach ($states as $s): ?>
            <option <?= $v['state'] === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select></label></p>
    <button>Save</button>
</form>
<p><a href="account.php">Back to my account</a></p>
<script src="public/js/register.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>