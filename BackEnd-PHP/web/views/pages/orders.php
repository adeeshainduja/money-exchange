<?php
$f = $filters;
$sel = static fn(string $k, string $v) => (($f[$k] ?? '') === $v) ? 'selected' : '';
$items = $page['items'] ?? [];
$total = (int) ($page['total'] ?? 0);
$size = (int) ($page['pageSize'] ?? 15);
$cur = (int) ($page['page'] ?? 1);
$pages = max(1, (int) ceil($total / max(1, $size)));
$qs = static fn(int $p) => '?' . http_build_query(array_filter(['type' => $f['type'] ?? '', 'status' => $f['status'] ?? '', 'from' => $f['from'] ?? '', 'to' => $f['to'] ?? '', 'page' => $p], static fn($x) => $x !== ''));
?>
<div class="page-head">
  <div><h1>My orders</h1><p>Deposits, withdrawals and reward redemptions.</p></div>
</div>

<div class="card mb">
  <div class="row between"><h2>Today</h2><a class="small" href="<?= e(url('/orders')) ?>">Refresh</a></div>
  <?php $rows = $ongoing; require WEB_ROOT . '/views/pages/_orders_table.php'; ?>
</div>

<div class="card">
  <h2>History</h2>
  <form method="get" class="filters mb">
    <div class="field"><label>Type</label>
      <select name="type"><option value="">All</option>
        <option value="deposit" <?= $sel('type', 'deposit') ?>>Deposits</option>
        <option value="withdrawal" <?= $sel('type', 'withdrawal') ?>>Withdrawals</option>
        <option value="reward" <?= $sel('type', 'reward') ?>>Reward redemptions</option>
      </select></div>
    <div class="field"><label>Status</label>
      <select name="status"><option value="">Any</option>
        <?php foreach ([1 => 'Pending', 2 => 'Processing', 3 => 'Completed', 4 => 'Failed'] as $k => $l): ?>
          <option value="<?= $k ?>" <?= $sel('status', (string) $k) ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($f['from'] ?? '') ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($f['to'] ?? '') ?>"></div>
    <div class="row"><button class="btn" type="submit">Filter</button><a class="btn secondary" href="<?= e(url('/orders')) ?>">Reset</a></div>
  </form>
  <?php $rows = $items; require WEB_ROOT . '/views/pages/_orders_table.php'; ?>
  <?php if ($pages > 1): ?>
    <div class="pager">
      <span class="muted small">Page <?= $cur ?> of <?= $pages ?> · <?= $total ?> orders</span>
      <?php if ($cur > 1): ?><a class="btn secondary sm" href="<?= e($qs($cur - 1)) ?>">Previous</a><?php endif; ?>
      <?php if ($cur < $pages): ?><a class="btn secondary sm" href="<?= e($qs($cur + 1)) ?>">Next</a><?php endif; ?>
    </div>
  <?php endif; ?>
</div>
