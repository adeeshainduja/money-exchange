<?php require_once WEB_ROOT . '/views/_icons.php'; ?>
<div class="page-head">
  <div><h1>Affiliate dashboard</h1><p>Track your referrals and redeem your affiliate rewards.</p></div>
  <a class="btn secondary" href="<?= e(url('/affiliate/members')) ?>"><?= icon('users') ?>Referred members</a>
</div>

<div class="card mb">
  <h2>Your referral link</h2>
  <div class="copybox"><span id="refLink"><?= e($a['referralLink'] ?? '') ?></span><button type="button" class="btn secondary sm" data-copy="refLink">Copy</button></div>
</div>

<div class="grid g4">
  <div class="card stat"><span class="label">Link clicks</span><span class="value mono"><?= (int) ($d['linkClicks'] ?? 0) ?></span></div>
  <div class="card stat"><span class="label">Members referred</span><span class="value mono"><?= (int) ($d['totalReferred'] ?? 0) ?></span></div>
  <div class="card stat hero"><span class="label">Reward balance</span><span class="value mono"><?= money($d['rewardBalance'] ?? 0) ?></span></div>
  <div class="card stat gold"><span class="label">Redeemable now</span><span class="value mono"><?= money($d['redeemableAmount'] ?? 0, 0) ?></span></div>
</div>

<div class="grid g2 mt-2">
  <div class="card">
    <h2>Redeem</h2>
    <?php $redeemable = (int) ($d['redeemableAmount'] ?? 0); $action = '/affiliate/redeem'; require WEB_ROOT . '/views/pages/_redeem_form.php'; ?>
  </div>
  <div class="card">
    <h2>Redemption history</h2>
    <?php $hist = $d['rewardWithdrawals'] ?? []; if (!$hist): ?>
      <div class="empty"><?= icon('inbox') ?><div>No redemptions yet.</div></div>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Date</th><th class="num">Amount</th><th>Paid to</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($hist as $h): ?>
          <tr><td><?= e($h['date']) ?></td><td class="num"><?= money($h['amount'], 0) ?></td><td><?= e($h['paidTo']) ?></td><td><?= status_badge($h['status']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</div>
