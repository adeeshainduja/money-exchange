<?php require_once WEB_ROOT . '/views/_icons.php'; $u = user() ?? []; ?>
<div class="page-head">
  <div>
    <h1>Hello<?= !empty($u['firstName']) ? ', ' . e($u['firstName']) : '' ?></h1>
    <p>Here is a snapshot of your account.</p>
  </div>
  <div class="row">
    <a class="btn" href="<?= e(url('/deposit')) ?>"><?= icon('deposit') ?>Deposit</a>
    <a class="btn secondary" href="<?= e(url('/withdraw')) ?>"><?= icon('withdraw') ?>Withdraw</a>
  </div>
</div>

<div class="grid g3">
  <div class="card stat hero">
    <span class="label">Reward balance</span>
    <span class="value mono"><?= money($rewards['balance'] ?? 0) ?></span>
    <span class="hint">Redeemable now: <?= money($rewards['redeemableAmount'] ?? 0, 0) ?></span>
  </div>
  <div class="card stat">
    <span class="label">Total deposited (completed)</span>
    <span class="value mono"><?= money($dash['totalDeposited'] ?? 0) ?></span>
    <span class="hint">Amount you paid in</span>
  </div>
  <div class="card stat">
    <span class="label">Total withdrawn (completed)</span>
    <span class="value mono"><?= money($dash['totalWithdrawn'] ?? 0) ?></span>
    <span class="hint">LKR received</span>
  </div>
</div>

<?php if (!empty($dash['newsImages'])): ?>
<div class="grid g2 mt">
  <?php foreach (['xmNews' => 'Market news', 'update' => 'Latest update'] as $k => $label): ?>
    <?php if (!empty($dash['newsImages'][$k])): ?>
      <div class="card" style="padding:.6rem">
        <img src="<?= e($dash['newsImages'][$k]) ?>" alt="<?= e($label) ?>" loading="lazy" style="width:100%;border-radius:10px;display:block" onerror="this.closest('.card').remove()">
      </div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="grid g4 mt-2">
  <a class="card quick" href="<?= e(url('/rewards')) ?>"><span class="ico"><?= icon('star') ?></span><b>Star rewards</b><span class="muted small">Redeem your balance</span></a>
  <a class="card quick" href="<?= e(url('/affiliate')) ?>"><span class="ico"><?= icon('users') ?></span><b>Affiliate</b><span class="muted small">Invite &amp; earn</span></a>
  <a class="card quick" href="<?= e(url('/banks')) ?>"><span class="ico"><?= icon('bank') ?></span><b>Bank accounts</b><span class="muted small">Manage payout banks</span></a>
  <a class="card quick" href="<?= e(url('/platforms')) ?>"><span class="ico"><?= icon('chart') ?></span><b>Platforms</b><span class="muted small">Your trading accounts</span></a>
</div>

<div class="card mt-2">
  <div class="row between"><h2>Recent orders</h2><a href="<?= e(url('/orders')) ?>" class="small">View all</a></div>
  <?php $rows = $recent; require WEB_ROOT . '/views/pages/_orders_table.php'; ?>
</div>
