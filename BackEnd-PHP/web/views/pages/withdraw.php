<div class="page-head"><div><h1>Withdraw</h1><p>Move money from your trading account to your bank or wallet.</p></div></div>

<?php if (!$platforms): ?>
  <div class="card empty">Withdrawals are not available right now.</div>
<?php else: ?>
<ol class="steps" id="steps">
  <li class="active">Platform</li><li>Amount</li><li>Payout</li><li>Proof</li><li>Review</li>
</ol>

<form method="post" action="<?= e(url('/withdraw')) ?>" enctype="multipart/form-data" id="wizard" data-kind="withdraw" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="platformId" id="platformId">
  <input type="hidden" name="paymentMethodId" id="paymentMethodId">
  <input type="hidden" name="currencyId" id="currencyId">
  <input type="hidden" name="bankAccountId" id="bankAccountId">

  <div class="card">
    <section class="panel active" data-step="0">
      <h2>Withdraw from which platform?</h2>
      <div class="choices">
        <?php foreach ($platforms as $p): ?>
          <button type="button" class="choice" data-platform
                  data-id="<?= (int) $p['platformId'] ?>" data-name="<?= e($p['name']) ?>" data-account="<?= e($p['myAccount'] ?? '') ?>">
            <img src="<?= e(asset('img/' . $p['image'])) ?>" alt="" onerror="this.style.display='none'">
            <b><?= e($p['name']) ?></b>
            <span><?= e(($p['withdrawal']['min'] ?? '–') . ' – ' . ($p['withdrawal']['max'] ?? '–')) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <div class="alert bad hidden mt" data-error="0"></div>
    </section>

    <section class="panel" data-step="1">
      <h2>How much do you want to withdraw?</h2>
      <div class="grid g2">
        <div class="field"><label for="accountNo" id="accountLabel">Account number</label>
          <input type="text" id="accountNo" name="platformAccountNumber" value="<?= old('platformAccountNumber') ?>" maxlength="100"></div>
        <div class="field"><label for="amount">Amount to withdraw</label>
          <input type="number" id="amount" name="amount" min="0" step="0.01" inputmode="decimal" value="<?= old('amount') ?>">
          <span class="hint" id="limitHint"></span></div>
      </div>
      <div class="alert bad hidden mt" data-error="1"></div>
    </section>

    <section class="panel" data-step="2">
      <h2>How would you like to be paid?</h2>
      <div class="grid g2">
        <div class="field"><label for="pmSelect">Payout method</label>
          <select id="pmSelect"><option value="">Select…</option></select></div>
        <div class="field"><label for="curSelect">Currency</label>
          <select id="curSelect" disabled><option value="">Select a method first</option></select></div>
      </div>
      <div class="calc"><span>You will receive</span><b id="payoutOut">–</b></div>
      <span class="hint" id="rateHint"></span>

      <div id="bankMode" class="hidden mt">
        <div class="field"><label for="bankSelect">Bank account</label>
          <select id="bankSelect">
            <option value="">Select a bank account…</option>
            <?php foreach ($banks as $b): ?>
              <option value="<?= (int) $b['bankAccountId'] ?>"><?= e($b['bankName'] . ' · ' . $b['accountNumber'] . ' (' . $b['accountHolderName'] . ')') ?></option>
            <?php endforeach; ?>
          </select>
          <span class="hint">Need another? <a href="<?= e(url('/banks')) ?>" target="_blank" rel="noopener">Add a bank account</a>, then reload this page.</span>
        </div>
      </div>
      <div id="walletMode" class="hidden mt">
        <div class="field"><label for="outsideDp">Your account on the payout platform</label>
          <input type="text" id="outsideDp" name="outsideDepositPlatformId" maxlength="100" value="<?= old('outsideDepositPlatformId') ?>">
          <span class="hint">Wallet address, email or account ID where we send the funds.</span></div>
      </div>
      <div class="alert bad hidden mt" data-error="2"></div>
    </section>

    <section class="panel" data-step="3">
      <h2>Upload your withdrawal request screenshot</h2>
      <p class="muted">A screenshot showing the withdrawal request on your trading platform (JPG, PNG, WEBP or PDF, up to 5 MB).</p>
      <div class="field"><input type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" data-preview="pvProof"></div>
      <img id="pvProof" class="hidden" alt="" style="max-width:320px;border-radius:10px">
      <div class="alert bad hidden mt" data-error="3"></div>
    </section>

    <section class="panel" data-step="4">
      <h2>Review &amp; submit</h2>
      <table class="summary" id="summary"></table>
      <p class="muted small mt">The payout is recalculated with the live rate when you submit.</p>
    </section>

    <div class="form-actions mt-2">
      <button type="button" class="btn secondary hidden" id="prevBtn">Back</button>
      <button type="button" class="btn" id="nextBtn">Continue</button>
      <button type="submit" class="btn hidden" id="submitBtn">Submit withdrawal</button>
    </div>
  </div>
</form>
<?php endif; ?>
