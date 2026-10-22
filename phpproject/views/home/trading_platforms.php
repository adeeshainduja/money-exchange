<?php
$pageTitle = 'Trading Platforms';
$headerIcon = 'bi-briefcase-fill';
$headerBadgeClass = 'badge-gray';
?>

<h2 class="form-title-custom mb-4 fade-up-dash delay-1">Manage Your Platform Accounts</h2>

<div class="platform-id-wrapper fade-up-dash delay-2">
  <!-- Headers (Desktop only) -->
  <div class="bank-details-header-row" style="padding: 10px 30px;">
    <div class="bank-details-header-columns">
      <span class="bank-details-header-cell" style="flex: 0 0 160px;">Platform name</span>
      <span class="bank-details-header-cell">Your Platform ID / Wallet Address</span>
    </div>
    <span class="bank-details-header-actions-label" style="width: 120px; text-align: center;">Action</span>
  </div>

  <?php foreach ($platforms as $platform): ?>
    <?php
      $pid = (int)$platform['tpart_id'];
      $currentVal = $platformData[$pid] ?? '';
      $badgeClass = match(strtolower($platform['tpart_name'])) {
          'xm' => 'logo-badge-xm',
          'skrill' => 'logo-badge-skrill',
          'deriv' => 'logo-badge-deriv',
          'usdt' => 'logo-badge-usdt',
          default => 'logo-badge-xm'
      };
      $imgFilter = (strtolower($platform['tpart_name']) === 'skrill') ? 'style="filter: brightness(0) invert(1);"' : '';
    ?>
    <div class="platform-id-row">
      <div class="platform-id-logo-box <?= $badgeClass ?>">
        <img src="/<?= e($platform['tpart_image'] ?? 'assets/logo.png') ?>" alt="<?= e($platform['tpart_name']) ?> Logo" class="platform-logo-img" <?= $imgFilter ?>>
      </div>
      <div class="platform-id-field-wrapper">
        <input type="text" class="platform-id-field" id="platformField_<?= $pid ?>" value="<?= e($currentVal) ?>" placeholder="Enter <?= e($platform['tpart_name']) ?> Account / Address">
      </div>
      <button class="btn-platform-update" id="btnUpdate_<?= $pid ?>" onclick="updatePlatform(<?= $pid ?>, '<?= e($platform['tpart_name']) ?>')">
        Update
      </button>
    </div>
  <?php endforeach; ?>
</div>

<script>
function updatePlatform(platformId, platformName) {
  const input = document.getElementById('platformField_' + platformId);
  const val = input.value.trim();
  const btn = document.getElementById('btnUpdate_' + platformId);
  
  btn.disabled = true;
  btn.innerText = 'Saving...';

  const formData = new FormData();
  formData.append('trading_platform_id', platformId);
  formData.append('platform_name', val);
  formData.append('csrf_token', '<?= csrf_token() ?>');

  fetch('/home/update-platform', {
    method: 'POST',
    body: formData,
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(res => res.json())
  .then(data => {
    btn.disabled = false;
    btn.innerText = 'Update';
    if (data.success) {
      alert(platformName + ' account details saved successfully.');
    } else {
      alert(data.error || 'Failed to update platform account.');
    }
  })
  .catch(err => {
    btn.disabled = false;
    btn.innerText = 'Update';
    alert('An error occurred. Please try again.');
  });
}
</script>
