<?php
/** @var string $action  @var int $redeemable  @var array $banks */
?>
<?php if ($redeemable <= 0): ?>
  <div class="alert info">You need a balance of at least 5,000 to redeem. Keep trading to earn more stars.</div>
<?php else: ?>
<form method="post" action="<?= e(url($action)) ?>" id="redeemForm">
  <?= csrf_field() ?>
  <div class="field"><label for="rAmount">Amount to redeem</label>
    <select id="rAmount" name="amount">
      <?php foreach ([5000, 10000] as $t): if ($t <= $redeemable): ?>
        <option value="<?= $t ?>" <?= $t === $redeemable ? 'selected' : '' ?>><?= number_format($t) ?></option>
      <?php endif; endforeach; ?>
    </select></div>
  <div class="field"><label>Pay out to</label>
    <div class="row">
      <label class="check"><input type="radio" name="target" value="xm" checked> XM account</label>
      <label class="check"><input type="radio" name="target" value="bank"> Bank account</label>
    </div></div>
  <div class="field" id="rXm"><label for="xmAccount">XM account number</label><input type="text" id="xmAccount" name="xmAccount" maxlength="50"></div>
  <div class="field hidden" id="rBank"><label for="rBankSel">Bank account</label>
    <select id="rBankSel" name="bankAccountId">
      <option value="">Select…</option>
      <?php foreach ($banks as $b): ?>
        <option value="<?= (int) $b['bankAccountId'] ?>"><?= e($b['bankName'] . ' · ' . $b['accountNumber']) ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!$banks): ?><span class="hint"><a href="<?= e(url('/banks')) ?>">Add a bank account</a> first.</span><?php endif; ?></div>
  <button class="btn" type="submit">Request redemption</button>
</form>
<?php endif; ?>
