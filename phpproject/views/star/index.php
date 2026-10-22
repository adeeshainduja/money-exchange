<?php
$pageTitle = 'Star Rewards';
$headerIcon = 'bi-star-fill';
$headerBadgeClass = 'badge-orange';

$tierGoal = ($availableStars >= 5000) ? 10000 : 5000;
$progressPercent = min(100, round(($availableStars / $tierGoal) * 100));
$tierName = ($availableStars >= 10000) ? 'Gold Tier' : (($availableStars >= 5000) ? 'Silver Tier' : 'Bronze Tier');
?>

<section class="fade-up-dash delay-1 mb-3">
  <p class="form-subtitle-custom" style="font-size: 1rem; color: rgba(255, 255, 255, 0.7); margin-bottom: 25px;">
    Earn Star loyalty points on completed deposits and withdrawals, climb tiers, and redeem exclusive cashback rewards.
  </p>
</section>

<!-- Star Rewards Summary Row (3 columns grid) -->
<div class="rewards-grid-row fade-up-dash delay-1 mb-4">
  <!-- Card 1: Balance -->
  <div class="rewards-card-block">
    <div class="rewards-top-header">
      <div class="rewards-badge-round-icon"><i class="bi bi-star-fill"></i></div>
      <span class="rewards-points-label">Balance</span>
    </div>
    <div>
      <h3 class="rewards-card-title">Star Rewards Balance</h3>
      <p class="rewards-card-main-val"><?= number_format($availableStars, 0) ?></p>
    </div>
    <p class="rewards-card-desc">
      You are currently at <strong><?= e($tierName) ?></strong> with enhanced cashback and redemption benefits.
    </p>
  </div>

  <!-- Card 2: Conversion & Redemption -->
  <div class="rewards-card-block">
    <div class="rewards-top-header">
      <div class="rewards-badge-round-icon rewards-badge-round-red"><i class="bi bi-star-half"></i></div>
      <span class="rewards-points-label" style="color: var(--accent-red);">Conversion</span>
    </div>
    <div>
      <h3 class="rewards-card-title">Reward Conversion</h3>
      <p class="rewards-card-main-val rewards-card-main-val-red">
        5,000 <span style="font-size: 1rem; color: rgba(255,255,255,0.45);">Pts</span> = 20 <span style="font-size: 1rem; color: rgba(255,255,255,0.45);">USD</span>
      </p>
    </div>
    <p class="rewards-card-desc">
      Redeem accumulated points to USD in your XM account or cash payout to your bank.
    </p>
    <button class="btn-rewards-card-action border-0" data-bs-toggle="modal" data-bs-target="#redeemModal" <?= ($availableStars < 5000) ? 'disabled style="opacity: 0.5;"' : '' ?>>
      <?= ($availableStars >= 5000) ? 'Redeem now' : 'Need 5,000 Pts to Redeem' ?>
    </button>
  </div>

  <!-- Card 3: Circle Gauge Progress -->
  <div class="rewards-card-block progress-dial-card">
    <h3 class="progress-dial-title">My Progress</h3>
    
    <div class="dial-svg-wrapper">
      <svg class="dial-circle-svg" viewBox="0 0 130 130">
        <circle class="dial-bg-stroke" cx="65" cy="65" r="60" stroke="rgba(255,255,255,0.1)" stroke-width="8" fill="none"></circle>
        <circle class="dial-active-stroke" cx="65" cy="65" r="60" stroke="#ff5e3a" stroke-width="8" fill="none"
                stroke-dasharray="377" stroke-dashoffset="<?= 377 - (377 * ($progressPercent / 100)) ?>"></circle>
      </svg>
      <div class="dial-percentage-label"><?= $progressPercent ?>%</div>
    </div>

    <h4 class="progress-dial-badge-name"><?= e($tierName) ?></h4>
    <p class="progress-dial-desc-text">
      <?= ($progressPercent >= 100) ? 'Highest milestone tier unlocked!' : (100 - $progressPercent) . '% away from unlocking the next rewards tier.' ?>
    </p>

    <div class="progress-dial-stats-row">
      <div class="dial-stat-item-badge"><?= number_format($availableStars, 0) ?> <i class="bi bi-star-fill dial-stat-orange ms-1"></i></div>
      <div class="dial-stat-item-badge"><?= number_format($tierGoal) ?> Goal</div>
    </div>
  </div>
</div>

<!-- Past Redemptions Table -->
<section class="track-table-card fade-up-dash delay-2 mb-4">
  <div class="p-3 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
    <h4 class="text-white fs-5 mb-0">Redemption History</h4>
    <span class="text-white-50 small">Points converted to XM credits & bank transfers</span>
  </div>
  <div class="table-responsive">
    <table class="track-table">
      <thead>
        <tr>
          <th>Redemption ID</th>
          <th>Points Redeemed</th>
          <th>Reward USD</th>
          <th>Destination</th>
          <th>Date</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($redemptions)): ?>
          <tr>
            <td colspan="6" class="text-center py-4 text-white-50">No star point redemptions yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($redemptions as $r): ?>
            <tr>
              <td><strong>SR-<?= str_pad((string)$r['star_with_id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
              <td><span class="text-warning fw-bold">-<?= number_format((float)$r['with_amount']) ?> Stars</span></td>
              <td>$<?= number_format((float)$r['amount_dollar'], 2) ?> USD</td>
              <td>
                <?php if (!empty($r['xm_account'])): ?>
                  <span>XM: <?= e($r['xm_account']) ?></span>
                <?php else: ?>
                  <span>Bank: <?= e($r['bank_name'] ?? 'Bank') ?></span>
                <?php endif; ?>
              </td>
              <td><?= e($r['with_date']) ?></td>
              <td>
                <?php if ((int)$r['is_approved'] === 1): ?>
                  <span class="status-badge badge-success">Approved</span>
                <?php elseif ((int)$r['is_approved'] === 2): ?>
                  <span class="status-badge badge-danger">Rejected</span>
                <?php else: ?>
                  <span class="status-badge badge-warning">Pending</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<!-- Redemption Modal -->
<div class="modal fade" id="redeemModal" tabindex="-1" aria-labelledby="redeemModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background: #181d24; border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; color: #fff;">
      <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.08);">
        <h5 class="modal-title text-white" id="redeemModalLabel">Redeem Star Loyalty Points</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="/star/redeem">
        <div class="modal-body">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label text-white-50 small">Select Points Milestone Tier</label>
            <select name="milestone" class="form-control custom-form-input" required>
              <option value="5000" <?= ($availableStars < 5000) ? 'disabled' : '' ?>>5,000 Points ($20.00 USD)</option>
              <option value="10000" <?= ($availableStars < 10000) ? 'disabled' : '' ?>>10,000 Points ($40.00 USD)</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label text-white-50 small">Payout Destination</label>
            <select name="payout_type" class="form-control custom-form-input" id="payoutTypeSelect" required onchange="togglePayoutField()">
              <option value="xm" selected>Direct Credit to XM Trading Account (USD)</option>
              <option value="bank">Direct Bank Transfer (LKR)</option>
            </select>
          </div>

          <div class="mb-3" id="xmAccountField">
            <label class="form-label text-white-50 small">XM Account Number</label>
            <input type="text" name="xm_account" class="form-control custom-form-input" value="<?= e($xmAccountId ?? '') ?>" placeholder="Enter XM account number">
          </div>

          <div class="mb-3" id="bankSelectField" style="display: none;">
            <label class="form-label text-white-50 small">Select Destination Bank Account</label>
            <select name="bank_id" class="form-control custom-form-input">
              <?php foreach ($banks as $b): ?>
                <option value="<?= (int)$b['cust_bank_id'] ?>"><?= e($b['bank_name']) ?> (<?= e($b['account_number']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.08);">
          <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-pill btn-pill-danger px-4">Confirm Redemption</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function togglePayoutField() {
  const type = document.getElementById('payoutTypeSelect').value;
  document.getElementById('xmAccountField').style.display = (type === 'xm') ? 'block' : 'none';
  document.getElementById('bankSelectField').style.display = (type === 'bank') ? 'block' : 'none';
}
</script>
