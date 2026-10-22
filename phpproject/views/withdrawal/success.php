<?php
$pageTitle = 'Withdrawal Submitted';
$headerIcon = 'bi-check-circle-fill';
$headerBadgeClass = 'badge-green';
?>

<section class="success-container-custom fade-up-dash delay-1">
  
  <div class="success-checkmark-wrapper">
    <div class="success-checkmark-circle">
      <i class="bi bi-check-lg"></i>
    </div>
  </div>

  <h2 class="success-title">Withdrawal Request Submitted!</h2>
  <p class="success-subtitle">
    Your withdrawal request has been received.<br>
    Our treasury desk will process the payout to your bank account shortly.
  </p>

  <div class="success-details-card mb-4">
    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-file-earmark-text"></i>
        Withdrawal ID
      </span>
      <span class="success-row-value-group text-green-success">BGL-WDR-<?= str_pad((string)$order['withdrawal_id'], 5, '0', STR_PAD_LEFT) ?></span>
    </div>

    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-shield-exclamation"></i>
        Status
      </span>
      <span class="success-row-value-group">
        <span class="status-badge-pending">Pending Review</span>
      </span>
    </div>

    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-cash-stack"></i>
        Withdrawal Amount
      </span>
      <span class="success-row-value-group">$<?= number_format((float)$order['with_amount_curr'], 2) ?> USD (~LKR <?= number_format((float)$order['withdraw_amount_lkr'], 2) ?>)</span>
    </div>

    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-bank"></i>
        Destination Bank
      </span>
      <span class="success-row-value-group"><?= e($bank['bank_name'] ?? 'Bank') ?> (<?= e($bank['account_number'] ?? '') ?>)</span>
    </div>

    <div class="success-details-row">
      <span class="success-row-label-group">
        <i class="bi bi-clock-history"></i>
        Submitted At
      </span>
      <span class="success-row-value-group"><?= e($order['with_order_date']) ?> <?= e($order['with_order_time']) ?></span>
    </div>
  </div>

  <div class="d-flex gap-3 justify-content-center">
    <a href="/track-order" class="btn btn-pill btn-pill-danger px-4 py-2">Track Orders</a>
    <a href="/home/dashboard" class="btn btn-outline-light px-4 py-2" style="border-radius: 50px;">Go to Dashboard</a>
  </div>

</section>
