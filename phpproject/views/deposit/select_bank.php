<?php
$pageTitle = 'Select Company Bank';
$headerIcon = 'bi-arrow-up';
$headerBadgeClass = 'badge-green';
?>

<h2 class="form-title-custom mb-4 fade-up-dash delay-1">Select the receiving company bank account</h2>

<!-- User Profile Summary Row -->
<section class="bank-user-row fade-up-dash delay-1 mb-4">
  <div class="bank-user-profile">
    <div class="bank-user-avatar-wrapper">
      <img src="<?= !empty($user['profile_image']) ? e($user['profile_image']) : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&q=80&w=120&h=120' ?>" alt="User Avatar" class="bank-user-avatar">
    </div>
    <div class="bank-user-info">
      <h3 class="bank-user-name"><?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?></h3>
      <p class="bank-user-id">Account: <?= e($step1['xmAccountNumber'] ?? '') ?> (<?= e($platform['tpart_name'] ?? 'Trading') ?>)</p>
    </div>
  </div>
  
  <div class="text-white-50">
    Deposit Amount: <strong class="text-white fs-5">LKR <?= number_format((float)($step1['depositAmountLKR'] ?? 0), 2) ?></strong>
    (~$<?= number_format((float)($step1['depositAmountcurrency'] ?? 0), 2) ?> USD)
  </div>
</section>

<form method="POST" action="/deposit/step3" id="selectBankForm">
  <?= csrf_field() ?>

  <!-- Bank Accounts Option Cards Stack -->
  <section class="bank-accounts-list fade-up-dash delay-2 mb-4">
    <?php foreach ($companyBanks as $index => $cBank): ?>
      <?php $cbId = (int)$cBank['com_bank_id']; ?>
      <div class="bank-card <?= ($index === 0) ? 'selected' : '' ?>" id="bankCard_<?= $cbId ?>" onclick="selectBank(<?= $cbId ?>)" style="cursor: pointer;">
        <input type="radio" name="depositBankID" value="<?= $cbId ?>" id="radioBank_<?= $cbId ?>" <?= ($index === 0) ? 'checked' : '' ?> style="display: none;">
        <div class="bank-card-details">
          <h4 class="bank-card-title"><?= e($cBank['com_bank_name']) ?> – <?= e($cBank['com_bank_branch']) ?></h4>
          <p class="bank-card-meta">Account Name : <strong><?= e($cBank['account_name']) ?></strong></p>
          <p class="bank-card-meta">Account Number : <strong style="letter-spacing: 1px; color: #10b981;"><?= e($cBank['com_bank_account_no']) ?></strong></p>
        </div>
        <div class="bank-card-checkbox-wrapper">
          <i class="bi bi-check-lg"></i>
        </div>
      </div>
    <?php endforeach; ?>
  </section>

  <!-- Terms & Conditions Scrollable Box -->
  <section class="terms-box-wrapper fade-up-dash delay-3 mb-4">
    <div class="terms-scroll-box" style="max-height: 140px; overflow-y: auto; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 10px; padding: 15px;">
      <h4 class="terms-box-title text-white fs-6 mb-2">Deposit Instructions & Terms:</h4>
      <ol class="terms-list text-white-50 small mb-0 ps-3">
        <li>Please transfer the exact amount of LKR <?= number_format((float)($step1['depositAmountLKR'] ?? 0), 2) ?> to the selected bank account above.</li>
        <li>Include your trading account number (<?= e($step1['xmAccountNumber'] ?? '') ?>) or full name in the bank transfer remarks / reference.</li>
        <li>On the next step, take a clear screenshot or photo of the payment slip/receipt and upload it.</li>
        <li>Transfers are processed within 15-30 minutes upon funds clearance.</li>
      </ol>
    </div>
  </section>

  <!-- Navigation Action Buttons -->
  <div class="form-actions-custom fade-up-dash delay-3">
    <a href="/deposit/create?platform=<?= (int)($platform['tpart_id'] ?? 1) ?>" class="btn-form-custom btn-form-back">Back</a>
    <button type="submit" class="btn-form-custom btn-form-next border-0">Proceed to Upload Slip</button>
  </div>
</form>

<script>
function selectBank(id) {
  document.querySelectorAll('.bank-card').forEach(card => card.classList.remove('selected'));
  const selectedCard = document.getElementById('bankCard_' + id);
  if (selectedCard) {
    selectedCard.classList.add('selected');
    const radio = document.getElementById('radioBank_' + id);
    if (radio) radio.checked = true;
  }
}
</script>
