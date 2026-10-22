<?php
$pageTitle = 'Deposit Submitted';
$headerIcon = 'bi-check-circle-fill';
$headerBadgeClass = 'badge-green';
?>

<section class="success-container-custom fade-up-dash delay-1">
  
  <!-- Sparkle Glowing Success Checkmark -->
  <div class="success-checkmark-wrapper">
    <svg class="success-sparkle-svg" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
      <path d="M 15 25 L 18 20 L 21 25 L 18 30 Z" fill="#10b981" opacity="0.8"/>
      <path d="M 80 20 L 83 15 L 86 20 L 83 25 Z" fill="#10b981" opacity="0.8"/>
      <path d="M 10 70 L 13 65 L 16 70 L 13 75 Z" fill="#10b981" opacity="0.8"/>
      <path d="M 85 75 L 88 70 L 91 75 L 88 80 Z" fill="#10b981" opacity="0.8"/>
      <circle cx="50" cy="12" r="2.2" fill="#10b981" opacity="0.6"/>
      <circle cx="12" cy="45" r="2.5" fill="#10b981" opacity="0.6"/>
      <circle cx="88" cy="48" r="2.2" fill="#10b981" opacity="0.6"/>
    </svg>
    <div class="success-checkmark-circle">
      <i class="bi bi-check-lg"></i>
    </div>
  </div>

  <!-- Main Messages -->
  <h2 class="success-title">Your request has been submitted!</h2>
  <p class="success-subtitle">
    Thank you! Your deposit request has been received successfully.<br>
    Our operations team is verifying your payment slip and will credit your account shortly.
  </p>

  <!-- Details Summary Card -->
  <div class="success-details-card mb-4">
    
    <!-- Row 1: Request ID -->
    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-file-earmark-text"></i>
        Request ID
      </span>
      <span class="success-row-value-group text-green-success">BGL-DEP-<?= str_pad((string)$order['deposit_id'], 5, '0', STR_PAD_LEFT) ?></span>
    </div>

    <!-- Row 2: Status -->
    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-shield-exclamation"></i>
        Status
      </span>
      <span class="success-row-value-group">
        <span class="status-badge-pending">Pending Review</span>
      </span>
    </div>

    <!-- Row 3: Deposit Amount -->
    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-arrow-up-circle"></i>
        Deposit Amount
      </span>
      <span class="success-row-value-group">LKR <?= number_format((float)$order['deposit_amount_lkr'], 2) ?> ($<?= number_format((float)$order['deposit_amount_currency'], 2) ?> USD)</span>
    </div>

    <!-- Row 4: Trading Account -->
    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-person-badge"></i>
        Trading Account
      </span>
      <span class="success-row-value-group"><?= e($order['xm_account_number']) ?></span>
    </div>

    <!-- Row 5: Submitted Date & Time -->
    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-clock-history"></i>
        Submitted At
      </span>
      <span class="success-row-value-group"><?= e($order['order_date']) ?> <?= e($order['order_time']) ?></span>
    </div>

  </div>

  <div class="d-flex gap-3 justify-content-center">
    <a href="/track-order" class="btn btn-pill btn-pill-danger px-4 py-2">Track My Order</a>
    <a href="/home/dashboard" class="btn btn-outline-light px-4 py-2" style="border-radius: 50px;">Go to Dashboard</a>
  </div>

</section>
