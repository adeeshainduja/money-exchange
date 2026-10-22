<?php require_once WEB_ROOT . '/views/_icons.php'; ?>
<div class="page-head"><div><h1>Bank accounts</h1><p>Accounts we can pay your withdrawals into.</p></div></div>
<div class="grid g2">
  <div class="card">
    <h2>Your accounts</h2>
    <?php if (!$banks): ?>
      <div class="empty"><?= icon('bank') ?><div>No bank accounts yet.</div></div>
    <?php else: ?>
      <div class="table-wrap"><table class="table">
        <thead><tr><th>Bank</th><th>Account</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($banks as $b): ?>
          <tr>
            <td><b><?= e($b['bankName']) ?></b><br><span class="muted small"><?= e($b['branchName']) ?></span></td>
            <td><?= e($b['accountNumber']) ?><br><span class="muted small"><?= e($b['accountHolderName']) ?></span></td>
            <td class="right">
              <form method="post" action="<?= e(url('/banks/delete')) ?>" data-confirm="Remove this bank account?">
                <?= csrf_field() ?><input type="hidden" name="bankAccountId" value="<?= (int) $b['bankAccountId'] ?>">
                <button class="btn danger sm" type="submit">Remove</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
  <div class="card">
    <h2>Add a bank account</h2>
    <form method="post" action="<?= e(url('/banks')) ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="accountHolderName">Account holder name</label><input type="text" id="accountHolderName" name="accountHolderName" required maxlength="150"></div>
      <div class="field"><label for="bankName">Bank name</label><input type="text" id="bankName" name="bankName" required maxlength="150"></div>
      <div class="field"><label for="branchName">Branch</label><input type="text" id="branchName" name="branchName" maxlength="150"></div>
      <div class="field"><label for="accountNumber">Account number</label><input type="text" id="accountNumber" name="accountNumber" required maxlength="150"></div>
      <button class="btn" type="submit">Save account</button>
    </form>
  </div>
</div>
