<?php
$pageTitle = 'Deposit - ' . e($platform['tpart_name']);
$headerIcon = 'bi-arrow-up';
$headerBadgeClass = 'badge-green';
?>

<section class="fade-up-dash delay-1" style="margin-top: 10px;">
  <div class="row g-4">
    
    <!-- Left Form Column -->
    <div class="col-lg-7 col-12">
      <h2 class="form-title-custom">Select the deposit method</h2>
      
      <form id="depositMethodForm" method="POST" action="/deposit/step2">
        <?= csrf_field() ?>
        <input type="hidden" name="depotradepatnerID" id="tradingPlatformId" value="<?= (int)$platform['tpart_id'] ?>">
        <input type="hidden" name="depositCurrencyRate" id="depositCurrencyRate" value="<?= e($baseRate) ?>">
        <input type="hidden" name="exchangerRateID" id="exchangerRateID" value="<?= (int)$exchangeRateId ?>">

        <!-- Payment Option Selection -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="paymentOption">Payment Option</label>
          <select class="form-control-custom" name="depositPaymentOption" id="paymentOption" required onchange="calculateRates()">
            <option value="100" selected>Bank Transfer (LKR)</option>
            <option value="101">USDT TRC20</option>
            <?php if (strtolower($platform['tpart_name']) === 'skrill'): ?>
              <option value="102">Skrill Transfer</option>
            <?php endif; ?>
            <?php if (strtolower($platform['tpart_name']) === 'deriv'): ?>
              <option value="103">Deriv P2P</option>
            <?php endif; ?>
          </select>
        </div>
        
        <!-- Deposit Currency Selection -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="depositCurrency">Deposit Currency</label>
          <select class="form-control-custom" name="depositCurrency" id="depositCurrency" required onchange="calculateRates()">
            <option value="10" selected>LKR (Sri Lankan Rupee)</option>
            <option value="20">USD (US Dollar)</option>
            <option value="30">USDT</option>
          </select>
        </div>
        
        <!-- Deposit Amount Input (LKR) -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="depositAmount">Deposit Amount (LKR)</label>
          <div class="input-suffix-wrapper">
            <input type="number" step="any" class="form-control-custom" name="depositAmountLKR" id="depositAmountLKR" value="150000" min="<?= (float)$platform['depo_min_limit'] ?>" max="<?= (float)$platform['depo_max_limit'] ?>" placeholder="1500" required oninput="calculateRates()">
            <span class="input-suffix">LKR</span>
          </div>
          <small class="text-white-50 mt-1 d-block">
            Limits: LKR <?= number_format((float)$platform['depo_min_limit'], 2) ?> - LKR <?= number_format((float)$platform['depo_max_limit'], 2) ?>
          </small>
        </div>
        
        <!-- Account Number Input -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="xmAccountNumber"><?= e($platform['tpart_name']) ?> Account Number / ID</label>
          <input type="text" class="form-control-custom" name="xmAccountNumber" id="xmAccountNumber" value="<?= e($userPlatformId) ?>" placeholder="Enter trading account number" required>
        </div>
        
        <!-- Amount Deposit (USD Calculated Output) -->
        <div class="form-group-custom">
          <label class="form-label-custom" for="depositAmountcurrency">Calculated Credit Value</label>
          <div class="input-suffix-wrapper">
            <input type="text" class="form-control-custom" name="depositAmountcurrency" id="depositAmountcurrency" value="" readonly>
            <span class="input-suffix" id="calcCurrencySuffix">USD</span>
          </div>
        </div>
        
        <!-- Form Action Buttons -->
        <div class="form-actions-custom">
          <a href="/deposit" class="btn-form-custom btn-form-back">Back</a>
          <button type="submit" class="btn-form-custom btn-form-next border-0">Next</button>
        </div>
      </form>
    </div>
    
    <!-- Right Promo/Info Column -->
    <div class="col-lg-5 col-12">
      <div class="info-column-wrapper">
        <!-- Platform Branding Graphic Card -->
        <div class="xm-promo-card">
          <img src="/<?= e($platform['tpart_image'] ?? 'assets/logo_xm.png') ?>" alt="<?= e($platform['tpart_name']) ?> Logo" class="xm-promo-logo">
        </div>
        
        <!-- Exchange Rate Card -->
        <div class="rate-info-card">
          <h3 class="rate-info-title">
            Today's buying rate<br>per $1 USD
          </h3>
          <p class="rate-info-value" id="rateDisplay">LKR <?= number_format((float)$baseRate, 2) ?></p>
          <p class="rate-info-date"><?= date('m/d/Y') ?></p>
        </div>
      </div>
    </div>

  </div>
</section>

<script>
let currentRate = <?= (float)$baseRate ?>;

function calculateRates() {
  const lkrInput = document.getElementById('depositAmountLKR');
  const usdOutput = document.getElementById('depositAmountcurrency');
  const rateInput = document.getElementById('depositCurrencyRate');
  const rateDisplay = document.getElementById('rateDisplay');
  const currencySelect = document.getElementById('depositCurrency');
  const currencySuffix = document.getElementById('calcCurrencySuffix');

  const lkrVal = parseFloat(lkrInput.value) || 0;
  
  if (currentRate > 0) {
    const usdVal = (lkrVal / currentRate).toFixed(2);
    usdOutput.value = usdVal;
  } else {
    usdOutput.value = "0.00";
  }

  rateInput.value = currentRate;
  rateDisplay.innerText = "LKR " + currentRate.toFixed(2);
}

document.addEventListener("DOMContentLoaded", () => {
  calculateRates();
});
</script>
