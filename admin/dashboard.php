<?php
require __DIR__ . '/../includes/security.php';
require_login('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin dashboard</title><link rel="stylesheet" href="/rasakitak-hub/public/css/style.css">
<style>
table{width:100%;border-collapse:collapse;background:#fff}td,th{padding:8px;border-bottom:1px solid #eee;text-align:left}
.scroll{overflow-x:auto}#filter-form{max-width:none;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
.charts{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}.charts div{height:260px;background:#fff;padding:10px}
</style></head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>
<h1>Admin dashboard</h1>
<p id="alert" style="color:red"></p>
<form id="filter-form">
    <label>From<input type="date" name="date_from" value="<?= date('Y-m-d', strtotime('-30 days')) ?>"></label>
    <label>To<input type="date" name="date_to" value="<?= date('Y-m-d', strtotime('+1 day')) ?>"></label>
    <label>Status<select name="status"><option value="">All</option>
        <?php foreach (['Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed'] as $s): ?><option><?= $s ?></option><?php endforeach; ?>
    </select></label>
    <label>Member<input name="member_q" maxlength="100"></label>
    <button>Apply</button>
</form>
<div class="grid">
    <?php foreach (['total_sales'=>'Sales (RM)','total_transactions'=>'Transactions','members'=>'Members','products'=>'Products','low_stock'=>'Low stock'] as $k => $label): ?>
        <div class="tile"><b id="<?= $k ?>">0</b><?= $label ?></div>
    <?php endforeach; ?>
</div>
<div class="charts"><div><canvas id="chart-time"></canvas></div><div><canvas id="chart-category"></canvas></div><div><canvas id="chart-status"></canvas></div></div>
<h2>Seller sales</h2><div class="scroll"><table><thead><tr><th>Seller</th><th>Units</th><th>Sales (RM)</th></tr></thead><tbody id="sellers"></tbody></table></div>
<h2>Transactions</h2><div class="scroll"><table><thead><tr><th>ID</th><th>Member</th><th>Total (RM)</th><th>Status</th><th>Date</th></tr></thead><tbody id="transactions"></tbody></table></div>
<h2>Members</h2><div class="scroll"><table><thead><tr><th>Name</th><th>Email</th><th>Phone</th></tr></thead><tbody id="members-list"></tbody></table></div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="/rasakitak-hub/assets/js/admin-dashboard.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
