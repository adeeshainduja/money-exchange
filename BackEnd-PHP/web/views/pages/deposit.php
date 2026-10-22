<div class="page-head"><div><h1>Deposit</h1><p>Pay BGL, and we credit your trading account.</p></div></div>

<?php if (!$platforms): ?>
  <div class="card empty">Deposits are not available right now.</div>
<?php else: ?>
<ol class="steps" id="steps">
  <li class="active">Platform</li><li>Amount</li><li>Pay to</li><li>Proof</li><li>Review</li>
</ol>

<form method="post" action="<?= e(url('/deposit')) ?>" enctype="multipart/form-data" id="wizard" data-kind="deposit" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="platformId" id="platformId">
  <input type="hidden" name="paymentMethodId" id="paymentMethodId">
  <input type="hidden" name="currencyId" id="currencyId">
  <input type="hidden" name="companyBankId" id="companyBankId">

  <div class="card">
    <section class="panel active" data-step="0">
      <h2>Choose a trading platform</h2>
      <div class="choices">
        <?php foreach ($platforms as $p): ?>
          <button type="button" class="choice" data-platform
                  data-id="<?= (int) $p['platformId'] ?>" data-name="<?= e($p['name']) ?>"
                  data-bgl="<?= e($p['tradePartnerName']) ?>" data-account="<?= e($p['myAccount'] ?? '') ?>">
            <img src="<?= e(asset('img/' . $p['image'])) ?>" alt="" onerror="this.style.display='none'">
            <b><?= e($p['name']) ?></b>
            <span><?= e(($p['deposit']['min'] ?? '–') . ' – ' . ($p['deposit']['max'] ?? '–')) ?></span>
          </button>
        <?php endforeach; ?>
      </div>
      <div class="alert bad hidden mt" data-error="0"></div>
    </section>

    <section class="panel" data-step="1">
      <h2>How much do you want to deposit?</h2>
      <div class="grid g2">
        <div class="field"><label for="accountNo" id="accountLabel">Account number</label>
          <input type="text" id="accountNo" name="platformAccountNumber" value="<?= old('platformAccountNumber') ?>" maxlength="100"></div>
        <div class="field"><label for="pmSelect">Payment method</label>
          <select id="pmSelect"><option value="">Select…</option></select></div>
        <div class="field"><label for="curSelect">Currency you pay in</label>
          <select id="curSelect" disabled><option value="">Select a payment method first</option></select></div>
        <div class="field"><label for="payAmount">Amount you pay</label>
          <input type="number" id="payAmount" name="payAmount" min="0" step="0.01" inputmode="decimal" value="<?= old('payAmount') ?>">
          <span class="hint" id="rateHint"></span></div>
      </div>
      <div class="calc"><span>Credited to your account</span><b id="creditOut">–</b></div>
      <span class="hint" id="limitHint"></span>
      <div class="alert bad hidden mt" data-error="1"></div>
    </section>

    <section class="panel" data-step="2">
      <h2>Where to send your payment</h2>
      <div id="bankMode" class="hidden">
        <p class="muted">Transfer the exact amount to one of these bank accounts, then select the one you used.</p>
        <div class="choices">
          <?php foreach ($banks as $b): ?>
            <button type="button" class="choice bank-pick" data-bank="<?= (int) $b['companyBankId'] ?>"
                    data-label="<?= e($b['bankName'] . ' · ' . $b['accountNumber']) ?>">
              <b><span class="dot" style="background:<?= e($b['color'] ?: '#1f6bff') ?>"></span><?= e($b['bankName']) ?></b>
              <span><?= e($b['branch']) ?></span>
              <span class="mono"><?= e($b['accountNumber']) ?></span>
              <span><?= e($b['accountName']) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <?php if (!$banks): ?><div class="alert warn">No company bank accounts are configured.</div><?php endif; ?>
      </div>
      <div id="walletMode" class="hidden">
        <p class="muted">Send the payment to this <span id="bglPlatformName"></span> account / address:</p>
        <div class="copybox"><span id="bglAccount"></span><button type="button" class="btn secondary sm" id="copyBgl">Copy</button></div>
        <div class="field mt"><label for="outsideWd">Your sending account (optional)</label>
          <input type="text" id="outsideWd" name="outsideWithdrawalPlatformId" maxlength="100" value="<?= old('outsideWithdrawalPlatformId') ?>">
          <span class="hint">The account, wallet or email you paid from.</span></div>
      </div>
      <div class="alert bad hidden mt" data-error="2"></div>
    </section>

    <section class="panel" data-step="3">
      <h2>Upload your payment slip</h2>
      <p class="muted">A clear screenshot or photo of the transfer (JPG, PNG, WEBP or PDF, up to 5 MB).</p>
      <div class="field"><input type="file" id="proof" name="proof" accept="image/jpeg,image/png,image/webp,application/pdf" data-preview="pvProof"></div>
      <img id="pvProof" class="hidden" alt="" style="max-width:320px;border-radius:10px">
      <div class="alert bad hidden mt" data-error="3"></div>
    </section>

    <section class="panel" data-step="4">
      <h2>Review &amp; submit</h2>
      <table class="summary" id="summary"></table>
      <p class="muted small mt">The credited amount is recalculated with the live rate when you submit.</p>
    </section>

    <div class="form-actions mt-2">
      <button type="button" class="btn secondary hidden" id="prevBtn">Back</button>
      <button type="button" class="btn" id="nextBtn">Continue</button>
      <button type="submit" class="btn hidden" id="submitBtn">Submit deposit</button>
    </div>
  </div>
</form>
<?php endif; ?>
