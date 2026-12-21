<?php
require 'includes/security.php';
require 'includes/db.php';

$states = ['Johor','Kedah','Kelantan','Melaka','Negeri Sembilan','Pahang','Perak','Perlis',
    'Pulau Pinang','Sabah','Sarawak','Selangor','Terengganu','Kuala Lumpur','Labuan','Putrajaya'];
$fields = ['full_name'=>'Full name', 'email'=>'Email', 'contact_no'=>'Contact number',
    'address'=>'Address', 'postcode'=>'Postcode', 'city'=>'City'];
$v = array_fill_keys(array_keys($fields), '') + ['state' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($v as $key => $old) {
        $v[$key] = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }
    $v['email'] = strtolower($v['email']);
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirm = $_POST['confirm'] ?? '';

    if (!preg_match("/^[\p{L} '\-.@\/]{3,100}$/u", $v['full_name']))
        $errors[] = "Full name: 3-100 characters; letters, spaces and ' - . @ / only.";
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 100)
        $errors[] = 'Enter a valid email (max 100 characters).';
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
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{10,64}$/', $pass))
        $errors[] = 'Password: 10-64 characters with uppercase, lowercase, number and symbol.';
    if ($pass !== $confirm)
        $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            $stmt = $pdo->prepare('INSERT INTO users
                (full_name, email, contact_no, address, postcode, city, state, password_hash)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$v['full_name'], $v['email'], $v['contact_no'], $v['address'],
                $v['postcode'], $v['city'], $v['state'], password_hash($pass, PASSWORD_DEFAULT)]);
            header('Location: register.php?done=1');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') throw $ex;
            $errors[] = 'That email is already registered.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register - RasaKitak Hub</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css"></head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<h1>Create account</h1>
<?php if (isset($_GET['done'])): ?><p>Registration successful.</p><?php endif; ?>
<?php foreach ($errors as $error): ?><p style="color:red"><?= e($error) ?></p><?php endforeach; ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <?php foreach ($fields as $name => $label): ?>
        <p><label><?= $label ?><br><input name="<?= $name ?>" value="<?= e($v[$name]) ?>" required></label></p>
    <?php endforeach; ?>
    <p><label>State<br><select name="state" required>
        <option value="">Choose</option>
        <?php foreach ($states as $s): ?>
            <option <?= $v['state'] === $s ? 'selected' : '' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select></label></p>
    <p><label>Password<br><input type="password" name="password" required></label></p>
    <p><label>Confirm password<br><input type="password" name="confirm" required></label></p>
    <button>Register</button>
</form>
<script src="public/js/register.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>