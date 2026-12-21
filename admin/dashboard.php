<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_admin_page();

require_once __DIR__ . '/../header.php';
?>
<main class="container my-4">
  <h1>RasaKitak Hub — Admin Dashboard</h1>
  <div id="dashboard-alert" class="alert alert-danger d-none" role="alert"></div>

  <form id="filter-form" class="row g-2 mb-4">
    <div class="col-md-3"><input type="date" id="filter-from" class="form-control" value="<?= date('Y-m-d', strtotime('-30 days')) ?>"></div>
    <div class="col-md-3"><input type="date" id="filter-to" class="form-control" value="<?= date('Y-m-d') ?>"></div>
    <div class="col-md-3">
      <select id="filter-status" class="form-select">
        <option value="">All Statuses</option>
        <option value="Pending Payment">Pending Payment</option>
        <option value="Confirmed">Confirmed</option>
        <option value="Processing">Processing</option>
        <option value="Completed">Completed</option>
        <option value="Cancelled">Cancelled</option>
        <option value="Failed">Failed</option>
      </select>
    </div>
    <div class="col-md-2"><input type="text" id="filter-member" class="form-control" placeholder="Search member"></div>
    <div class="col-md-1"><button type="submit" class="btn btn-dark w-100">Go</button></div>
  </form>

  <div class="row g-3 mb-4">
    <div class="col">Total Sales: <strong id="kpi-sales">RM 0.00</strong></div>
    <div class="col">Transactions: <strong id="kpi-tx">0</strong></div>
    <div class="col">Members: <strong id="kpi-members">0</strong></div>
    <div class="col">Products: <strong id="kpi-products">0</strong></div>
    <div class="col">Low Stock: <strong id="kpi-low-stock">0</strong></div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4" style="height:260px;"><canvas id="chart-time"></canvas></div>
    <div class="col-md-4" style="height:260px;"><canvas id="chart-category"></canvas></div>
    <div class="col-md-4" style="height:260px;"><canvas id="chart-status"></canvas></div>
  </div>

  <h2>Seller Sales Summary</h2>
  <table class="table"><thead><tr><th>Seller</th><th>Units</th><th>Gross Sales</th></tr></thead><tbody id="sellers-body"></tbody></table>

  <h2>Transactions</h2>
  <table class="table"><thead><tr><th>ID</th><th>Member</th><th>Total</th><th>Status</th><th>Date</th></tr></thead><tbody id="tx-body"></tbody></table>

  <h2>Members</h2>
  <table class="table"><thead><tr><th>Name</th><th>Email</th><th>Phone</th></tr></thead><tbody id="members-body"></tbody></table>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="/assets/js/admin-dashboard.js"></script>
<?php require_once __DIR__ . '/../footer.php'; ?>
