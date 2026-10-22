<?php
$pageTitle = 'Deposit';
$headerIcon = 'bi-arrow-up';
$headerBadgeClass = 'badge-green';
?>

<section class="platform-card-wrapper fade-up-dash delay-1">
  <h2 class="platform-grid-title">Select the Platform</h2>
  
  <!-- Platform Selection Grid -->
  <div class="row g-4">
    <?php foreach ($partners as $partner): ?>
      <?php
        $badgeClass = match(strtolower($partner['tpart_name'])) {
          'xm' => 'logo-badge-xm',
          'skrill' => 'logo-badge-skrill',
          'deriv' => 'logo-badge-deriv',
          'usdt' => 'logo-badge-usdt',
          default => 'logo-badge-xm'
        };
        $imgFilter = (strtolower($partner['tpart_name']) === 'skrill') ? 'style="filter: brightness(0) invert(1);"' : '';
      ?>
      <div class="col-md-6 col-12">
        <a href="/deposit/create?platform=<?= (int)$partner['tpart_id'] ?>" class="platform-card">
          <div class="platform-logo-badge <?= $badgeClass ?>">
            <img src="/<?= e($partner['tpart_image'] ?? 'assets/logo.png') ?>" alt="<?= e($partner['tpart_name']) ?> Logo" class="platform-logo-img" <?= $imgFilter ?>>
          </div>
          <h3 class="platform-name"><?= e($partner['trade_partner_name'] ?? $partner['tpart_name']) ?></h3>
          <span class="platform-chevron"><i class="bi bi-chevron-right"></i></span>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>
