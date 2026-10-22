<?php require_once WEB_ROOT . '/views/_icons.php'; ?>
<div class="page-head"><div><h1>Star rewards</h1><p>Earn stars on every completed deposit and withdrawal.</p></div></div>

<div class="grid g4">
  <div class="card stat hero"><span class="label">Balance</span><span class="value mono"><?= money($s['balance'] ?? 0) ?></span><span class="hint">Redeemable: <?= money($s['redeemableAmount'] ?? 0, 0) ?></span></div>
  <div class="card stat"><span class="label">From deposits</span><span class="value mono"><?= money($s['depositRewards'] ?? 0) ?></span></div>
  <div class="card stat"><span class="label">From withdrawals</span><span class="value mono"><?= money($s['withdrawalRewards'] ?? 0) ?></span></div>
  <div class="card stat"><span class="label">Already redeemed</span><span class="value mono"><?= money($s['alreadyRedeemed'] ?? 0) ?></span></div>
</div>

<div class="grid g2 mt-2">
  <div class="card">
    <h2>Redeem</h2>
    <?php $redeemable = (int) ($s['redeemableAmount'] ?? 0); require WEB_ROOT . '/views/pages/_redeem_form.php'; ?>
  </div>
  <div class="card">
    <h2>Redemption history</h2>
    <?php if (!$history): ?>
      <div class="empty"><?= icon('star') ?><div>No redemptions yet.</div></div>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Date</th><th class="num">Amount</th><th>Paid to</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e($h['date']) ?></td>
            <td class="num"><?= money($h['amount'], 0) ?><br><span class="muted small"><?= $h['amountLKR'] ? 'LKR ' . money($h['amountLKR']) : '$' . money($h['amountUSD'] ?? 0) ?></span></td>
            <td><?= e($h['paidTo']) ?></td>
            <td><?= status_badge($h['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</div>
