<?php
$pageTitle = 'Deposit Details & Slip Upload';
$headerIcon = 'bi-arrow-up';
$headerBadgeClass = 'badge-green';
?>

<h2 class="form-title-custom mb-4 fade-up-dash delay-1">Review Deposit & Upload Slip</h2>

<section class="fade-up-dash delay-1">
  <div class="row g-4">
    
    <!-- Left Form Column -->
    <div class="col-lg-7 col-12">
      
      <!-- User Profile Detail Section -->
      <div class="bank-user-profile mb-4">
        <div class="bank-user-avatar-wrapper" style="width: 50px; height: 50px;">
          <img src="<?= !empty($user['profile_image']) ? e($user['profile_image']) : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&q=80&w=120&h=120' ?>" alt="User Avatar" class="bank-user-avatar">
        </div>
        <div class="bank-user-info">
          <h3 class="bank-user-name" style="font-size: 1.25rem;"><?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?></h3>
          <p class="bank-user-id" style="font-size: 0.82rem;">Trading Account ID : <?= e($step1['xmAccountNumber'] ?? '') ?> (<?= e($platform['tpart_name'] ?? 'XM') ?>)</p>
        </div>
      </div>
      
      <!-- Details Summary Card -->
      <div class="details-card-custom mb-4">
        
        <!-- Deposit Amount -->
        <div class="details-group-custom">
          <span class="details-label-custom">Deposit Amount</span>
          <p class="details-val-custom details-val-amount">LKR <?= number_format((float)($step1['depositAmountLKR'] ?? 0), 2) ?></p>
        </div>

        <!-- Equivalent Credit -->
        <div class="details-group-custom">
          <span class="details-label-custom">Credited Currency</span>
          <p class="details-val-custom text-success fw-bold">$<?= number_format((float)($step1['depositAmountcurrency'] ?? 0), 2) ?> USD</p>
        </div>

        <!-- Company Receiving Bank -->
        <div class="details-group-custom">
          <span class="details-label-custom">Receiving Bank</span>
          <p class="details-val-custom"><?= e($selectedBank['com_bank_name'] ?? 'Bank') ?></p>
        </div>

        <!-- Receiving Account Number -->
        <div class="details-group-custom">
          <span class="details-label-custom">Account Number</span>
          <p class="details-val-custom" style="color: #10b981; font-weight: 600;"><?= e($selectedBank['com_bank_account_no'] ?? '') ?></p>
        </div>

        <!-- Account Holder -->
        <div class="details-group-custom">
          <span class="details-label-custom">Account Name</span>
          <p class="details-val-custom"><?= e($selectedBank['account_name'] ?? 'BGL Capital Corp Ltd') ?></p>
        </div>

        <!-- Branch -->
        <div class="details-group-custom">
          <span class="details-label-custom">Branch</span>
          <p class="details-val-custom"><?= e($selectedBank['com_bank_branch'] ?? '') ?></p>
        </div>

      </div>

      <!-- File Upload Form -->
      <form method="POST" action="/deposit/submit" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="mb-4">
          <label class="form-label text-white d-flex justify-content-between" for="customFile2">
            <span><strong>Upload Payment Slip / Transfer Screenshot</strong></span>
            <span class="text-white-50 small">JPG, PNG, PDF (Max 5MB)</span>
          </label>
          <input type="file" name="customFile2" id="customFile2" class="form-control custom-form-input py-2" accept=".jpg,.jpeg,.png,.pdf" required>
        </div>

        <div class="form-actions-custom">
          <a href="/deposit/bank" class="btn-form-custom btn-form-back">Back</a>
          <button type="submit" class="btn-form-custom btn-form-next border-0">Submit Deposit Request</button>
        </div>
      </form>

    </div>
    
    <!-- Right Promo/Info Column -->
    <div class="col-lg-5 col-12 d-flex flex-column justify-content-between">
      <div>
        <div class="xm-promo-card mb-4">
          <img src="/<?= e($platform['tpart_image'] ?? 'assets/logo_xm.png') ?>" alt="<?= e($platform['tpart_name']) ?> Logo" class="xm-promo-logo">
        </div>
        
        <div class="rate-info-card">
          <h3 class="rate-info-title">
            Deposit Exchange Rate Applied
          </h3>
          <p class="rate-info-value">LKR <?= number_format((float)($step1['depositCurrencyRate'] ?? 310), 2) ?></p>
          <p class="rate-info-date">Valid: <?= date('m/d/Y') ?></p>
        </div>
      </div>
    </div>

  </div>
</section>
