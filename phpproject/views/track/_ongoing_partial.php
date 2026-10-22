<?php
// Partial for live AJAX updates of today's ongoing orders
?>
<?php foreach ($deposits as $d): ?>
  <?php
    $status = (string)$d['current_status'];
    [$badgeText, $badgeClass] = match($status) {
      '1' => ['Pending Order', 'badge-warning'],
      '2' => ['BGL agent processing your Order', 'badge-info'],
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
    <td><span class="status-badge <?= $badgeClass ?>"><?= $badgeText ?></span></td>
    <td><small class="text-white-50"><?= e($d['admin_comment'] ?? 'Processing') ?></small></td>
  </tr>
<?php endforeach; ?>

<?php foreach ($withdrawals as $w): ?>
  <?php
    $wStatus = (int)$w['order_status'];
    [$wBadgeText, $wBadgeClass] = match($wStatus) {
      1 => ['Pending Order', 'badge-warning'],
      2 => ['BGL agent processing your Order', 'badge-info'],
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
    <td><span class="status-badge <?= $wBadgeClass ?>"><?= $wBadgeText ?></span></td>
    <td><small class="text-white-50"><?= e($w['admin_comment'] ?? 'Processing') ?></small></td>
  </tr>
<?php endforeach; ?>
