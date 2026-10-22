<div class="page-head"><div><h1>Trading platforms</h1><p>Save your account number for each platform so forms are pre-filled.</p></div></div>
<div class="grid g2">
  <?php foreach ($platforms as $p): ?>
    <div class="card">
      <div class="row" style="margin-bottom:.75rem">
        <img src="<?= e(asset('img/' . $p['image'])) ?>" alt="" width="44" height="44" style="object-fit:contain" onerror="this.style.display='none'">
        <div>
          <h3 style="margin:0"><?= e($p['name']) ?></h3>
          <span class="muted small">
            <?= $p['isDeposit'] ? 'Deposit ' . e($p['deposit']['min'] ?? '–') . ' – ' . e($p['deposit']['max'] ?? '–') : '' ?>
            <?= $p['isWithdrawal'] ? ' · Withdraw ' . e($p['withdrawal']['min'] ?? '–') . ' – ' . e($p['withdrawal']['max'] ?? '–') : '' ?>
          </span>
        </div>
      </div>
      <form method="post" action="<?= e(url('/platforms')) ?>" class="row" style="flex-wrap:nowrap">
        <?= csrf_field() ?><input type="hidden" name="platformId" value="<?= (int) $p['platformId'] ?>">
        <input type="text" name="accountName" value="<?= e($p['myAccount'] ?? '') ?>" placeholder="Your account number / email" required maxlength="150">
        <button class="btn" type="submit">Save</button>
      </form>
    </div>
  <?php endforeach; ?>
  <?php if (!$platforms): ?><div class="card empty">No platforms are available right now.</div><?php endif; ?>
</div>
