<?php
/** @var array $rows list of unified orders from the API */
require_once WEB_ROOT . '/views/_icons.php';
?>
<?php if (!$rows): ?>
  <div class="empty"><?= icon('inbox') ?><div>No orders to show.</div></div>
<?php else: ?>
<div class="table-wrap">
  <table class="table">
    <thead><tr><th>Order</th><th>Platform</th><th class="num">You send</th><th class="num">You receive</th><th>Method</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $o): ?>
      <tr>
        <td class="nowrap">
          <span class="badge <?= (int) $o['orderTypeId'] === 1 ? 'badge-dep' : 'badge-wd' ?>"><?= e($o['orderType']) ?></span><br>
          <span class="muted small">#<?= e($o['orderId']) ?></span>
        </td>
        <td><?= e($o['tradingPlatform']) ?><br><span class="muted small"><?= e($o['platformAccount']) ?></span></td>
        <td class="num"><?= $o['sendAmount'] ? money($o['sendAmount']) : '–' ?></td>
        <td class="num"><?= money($o['receivedAmount']) ?></td>
        <td><?= e($o['paymentMethod']) ?></td>
        <td><?= status_badge($o['status']) ?><?php if (!empty($o['message'])): ?><br><span class="muted small"><?= e($o['message']) ?></span><?php endif; ?></td>
        <td class="nowrap"><?= e($o['orderDate']) ?><br><span class="muted small"><?= e($o['orderTime']) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
