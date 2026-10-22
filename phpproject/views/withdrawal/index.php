<?php
$pageTitle = 'Withdrawal';
$headerIcon = 'bi-arrow-down';
$headerBadgeClass = 'badge-red';
?>

<section class="fade-up-dash delay-1" style="margin-top: 10px;">
  <div class="row g-4">
    
    <!-- Left Form Column -->
    <div class="col-lg-7 col-12">
      <h2 class="form-title-custom">Submit Withdrawal Request</h2>
      
      <?php if (empty($customerBanks)): ?>
        <div class="alert alert-warning mb-4" style="background: rgba(245, 158, 11, 0.15); border: 1px solid #f59e0b; color: #fbbf24; border-radius: 10px;">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          You do not have any verified bank accounts linked.
          <a href="/home/banks" class="alert-link text-white text-decoration-underline ms-1">Add a bank account</a> before submitting a withdrawal request.
        </div>
      <?php endif; ?>

      <form id="withdrawalForm" method="POST" action="/withdrawal/create" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="with_rate" id="withRate" value="<?= (float)$baseRate ?>">

        <!-- Trading Platform Selection -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="withPlatform">Select Trading Platform</label>
          <select class="form-control-custom" name="with_trade_partner_id" id="withPlatform" required onchange="calculateWithdrawal()">
            <?php foreach ($partners as $p): ?>
              <option value="<?= (int)$p['tpart_id'] ?>"><?= e($p['trade_partner_name'] ?? $p['tpart_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Payment Method -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="withMethod">Withdrawal Method</label>
          <select class="form-control-custom" name="with_payment_method_id" id="withMethod" required>
            <option value="200" selected>Bank Transfer (LKR)</option>
            <option value="201">USDT TRC20</option>
          </select>
        </div>

        <!-- Currency -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="withCurrency">Currency</label>
          <select class="form-control-custom" name="currency_id" id="withCurrency" required>
            <option value="20" selected>USD (US Dollar)</option>
            <option value="10">LKR (Sri Lankan Rupee)</option>
          </select>
        </div>

        <!-- Customer Verified Bank Account Selection -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="custBankId">Payout Bank Account</label>
          <select class="form-control-custom" name="bank_id" id="custBankId" required>
            <option value="" disabled selected>Select destination bank account</option>
            <?php foreach ($customerBanks as $cb): ?>
              <option value="<?= (int)$cb['cust_bank_id'] ?>">
                <?= e($cb['bank_name']) ?> - <?= e($cb['branch_name']) ?> (<?= e($cb['account_number']) ?> - <?= e($cb['bank_username']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Trading Account Number -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="withAccountNumber">Trading Account Number</label>
          <input type="text" class="form-control-custom" name="xm_account_number" id="withAccountNumber" value="<?= e($userPlatformId) ?>" placeholder="e.g. 1029384" required>
        </div>

        <!-- Withdrawal Amount (USD) -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="withAmountUSD">Withdrawal Amount ($ USD)</label>
          <div class="input-suffix-wrapper">
            <input type="number" step="any" class="form-control-custom" name="with_amount_curr" id="withAmountUSD" value="500" min="5" placeholder="50.00" required oninput="calculateWithdrawal()">
            <span class="input-suffix">USD</span>
          </div>
        </div>

        <!-- Calculated Payout in LKR -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="withAmountLKR">Estimated Payout Amount (LKR)</label>
          <div class="input-suffix-wrapper">
            <input type="text" class="form-control-custom" name="withdraw_amount_lkr" id="withAmountLKR" readonly>
            <span class="input-suffix">LKR</span>
          </div>
        </div>

        <!-- Upload Trading Account Balance Screenshot -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="fileUpload">
            Proof of Account Balance / MT5 Screenshot
          </label>
          <input type="file" name="file_upload" id="fileUpload" class="form-control custom-form-input py-2" accept=".jpg,.jpeg,.png,.pdf" required>
          <small class="text-white-50 mt-1 d-block">Upload screenshot showing your account number and current trading balance.</small>
        </div>

        <!-- Actions -->
        <div class="form-actions-custom mt-4">
          <a href="/home/dashboard" class="btn-form-custom btn-form-back">Cancel</a>
          <button type="submit" class="btn-form-custom btn-dash-withdraw border-0 text-white" <?= empty($customerBanks) ? 'disabled' : '' ?>>
            Submit Withdrawal
          </button>
        </div>
      </form>
    </div>

    <!-- Right Promo/Info Column -->
    <div class="col-lg-5 col-12">
      <div class="info-column-wrapper">
        <div class="xm-promo-card mb-4">
          <img src="/assets/logo_xm.png" alt="XM Trade Logo" class="xm-promo-logo">
        </div>
        
        <div class="rate-info-card mb-4">
          <h3 class="rate-info-title">
            Today's withdrawal rate<br>per $1 USD
          </h3>
          <p class="rate-info-value" id="withRateDisplay">LKR <?= number_format((float)$baseRate, 2) ?></p>
          <p class="rate-info-date"><?= date('m/d/Y') ?></p>
        </div>

        <div class="terms-scroll-box p-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 10px;">
          <h4 class="text-white fs-6 mb-2">Withdrawal Notice:</h4>
          <ul class="text-white-50 small mb-0 ps-3">
            <li>Funds will be disbursed strictly to your verified bank account.</li>
            <li>Average settlement time is 1-2 hours during business hours.</li>
            <li>Earn Star loyalty points on all approved withdrawals!</li>
          </ul>
        </div>
      </div>
    </div>

  </div>
</section>

<script>
const withdrawalRate = <?= (float)$baseRate ?>;

function calculateWithdrawal() {
  const usdInput = document.getElementById('withAmountUSD');
  const lkrOutput = document.getElementById('withAmountLKR');
  const usdVal = parseFloat(usdInput.value) || 0;

  const lkrVal = (usdVal * withdrawalRate).toFixed(2);
  lkrOutput.value = lkrVal;
}

document.addEventListener("DOMContentLoaded", () => {
  calculateWithdrawal();
});
</script>
