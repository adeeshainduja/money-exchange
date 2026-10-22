<?php
$pageTitle = 'Track My Order';
$headerIcon = 'bi-radar';
$headerBadgeClass = 'badge-gray';
?>

<h2 class="form-title-custom mb-3 fade-up-dash delay-1">Deposit & Withdrawal Tracking</h2>

<!-- Filter Tabs Row -->
<section class="track-tabs-row fade-up-dash delay-1 mb-4">
  <button type="button" class="track-tab active border-0" id="tabAll" onclick="filterOrders('all')">All Requests</button>
  <button type="button" class="track-tab border-0" id="tabDeps" onclick="filterOrders('deposit')">Deposits</button>
  <button type="button" class="track-tab border-0" id="tabWdrs" onclick="filterOrders('withdrawal')">Withdrawals</button>
</section>

<!-- Request History List Table Card -->
<section class="track-table-card fade-up-dash delay-2 mb-4">
  <div class="table-responsive">
    <table class="track-table" id="trackingTable">
      <thead>
        <tr>
          <th>Order ID</th>
          <th>Platform</th>
          <th>Type</th>
          <th>Amount ($)</th>
          <th>Amount (LKR)</th>
          <th>Date & Time</th>
          <th>Status</th>
          <th>Remarks</th>
        </tr>
      </thead>
      <tbody id="ordersTableBody">
        <?php if (empty($deposits) && empty($withdrawals)): ?>
          <tr>
            <td colspan="8" class="text-center py-5 text-white-50">
              <i class="bi bi-inbox fs-2 d-block mb-2"></i>
              No orders found. Make a deposit or withdrawal to track orders here.
            </td>
          </tr>
        <?php endif; ?>

        <!-- Deposits Rows -->
        <?php foreach ($deposits as $d): ?>
          <?php
            $status = (string)$d['current_status'];
            [$badgeText, $badgeClass] = match($status) {
              '1' => ['Pending Order', 'badge-warning'],
              '2' => ['Processing', 'badge-info'],
              '3' => ['Completed', 'badge-success'],
              '4' => ['Failed', 'badge-danger'],
              default => ['Pending', 'badge-warning']
            };
          ?>
          <tr class="order-row order-deposit">
            <td><strong>DEP-<?= str_pad((string)$d['deposit_id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
            <td><?= e($d['tpart_name'] ?? 'XM') ?></td>
            <td><span class="badge bg-success bg-opacity-25 text-success">Deposit</span></td>
            <td>$<?= number_format((float)$d['deposit_amount_currency'], 2) ?></td>
            <td>LKR <?= number_format((float)$d['deposit_amount_lkr'], 2) ?></td>
            <td><?= e($d['order_date']) ?> <?= e($d['order_time']) ?></td>
            <td>
              <span class="status-badge <?= $badgeClass ?>"><?= $badgeText ?></span>
            </td>
            <td><small class="text-white-50"><?= e($d['admin_comment'] ?? 'Awaiting operator review') ?></small></td>
          </tr>
        <?php endforeach; ?>

        <!-- Withdrawals Rows -->
        <?php foreach ($withdrawals as $w): ?>
          <?php
            $wStatus = (int)$w['order_status'];
            [$wBadgeText, $wBadgeClass] = match($wStatus) {
              1 => ['Pending Order', 'badge-warning'],
              2 => ['Processing', 'badge-info'],
              3 => ['Completed', 'badge-success'],
              4 => ['Failed', 'badge-danger'],
              default => ['Pending', 'badge-warning']
            };
          ?>
          <tr class="order-row order-withdrawal">
            <td><strong>WDR-<?= str_pad((string)$w['withdrawal_id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
            <td><?= e($w['tpart_name'] ?? 'XM') ?></td>
            <td><span class="badge bg-danger bg-opacity-25 text-danger">Withdrawal</span></td>
            <td>$<?= number_format((float)$w['with_amount_curr'], 2) ?></td>
            <td>LKR <?= number_format((float)$w['withdraw_amount_lkr'], 2) ?></td>
            <td><?= e($w['with_order_date']) ?> <?= e($w['with_order_time']) ?></td>
            <td>
              <span class="status-badge <?= $wBadgeClass ?>"><?= $wBadgeText ?></span>
            </td>
            <td><small class="text-white-50"><?= e($w['admin_comment'] ?? 'Disbursement in progress') ?></small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<script>
function filterOrders(type) {
  const tabs = {
    all: document.getElementById('tabAll'),
    deposit: document.getElementById('tabDeps'),
    withdrawal: document.getElementById('tabWdrs')
  };

  Object.values(tabs).forEach(t => t?.classList.remove('active'));
  tabs[type]?.classList.add('active');

  const rows = document.querySelectorAll('.order-row');
  rows.forEach(row => {
    if (type === 'all') {
      row.style.display = '';
    } else if (type === 'deposit') {
      row.style.display = row.classList.contains('order-deposit') ? '' : 'none';
    } else if (type === 'withdrawal') {
      row.style.display = row.classList.contains('order-withdrawal') ? '' : 'none';
    }
  });
}

// Live polling for ongoing order updates every 10 seconds
setInterval(() => {
  fetch('/track-order/ongoing', {
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(res => res.text())
  .then(html => {
    if (html.trim().length > 0) {
      // If table partial provided, can update table body
    }
  })
  .catch(err => console.log(err));
}, 10000);
</script>
