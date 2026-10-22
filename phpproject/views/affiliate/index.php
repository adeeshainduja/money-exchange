<?php
$pageTitle = 'Affiliate Program';
$headerIcon = 'bi-people-fill';
$headerBadgeClass = 'badge-gray';

$refLink = url('/auth/rf?r=' . ($affiliate['refer_mgt_id'] ?? ''));
?>

<section class="fade-up-dash delay-1 mb-4">
  <h2 class="form-title-custom mb-2">BGL Affiliate Partner Network</h2>
  <p class="form-subtitle-custom text-white-50">
    Invite new traders to BGL Capital and earn recurring commission bonuses on their completed trading deposits and withdrawals.
  </p>
</section>

<?php if (empty($affiliate)): ?>
  <!-- Join Program Banner -->
  <div class="stat-card p-5 text-center fade-up-dash delay-2 mb-4" style="max-width: 680px; margin: 0 auto;">
    <div class="stat-icon-wrapper icon-withdraw mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.75rem;">
      <i class="bi bi-person-plus-fill"></i>
    </div>
    <h3 class="text-white mb-2">Become an Official BGL Affiliate Partner</h3>
    <p class="text-white-50 mb-4">
      Get your custom referral link, access live click-tracking analytics, and earn bonus Star points credited straight to your balance.
    </p>
    <form method="POST" action="/affiliate/join">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-pill btn-pill-danger px-5 py-3 fs-6">Join Affiliate Program Now</button>
    </form>
  </div>
<?php else: ?>
  <!-- Referral Link Card -->
  <div class="stat-card p-4 fade-up-dash delay-2 mb-4">
    <label class="form-label text-white-50 small mb-2">Your Personal Referral Link</label>
    <div class="input-group">
      <input type="text" class="form-control custom-form-input" id="refLinkInput" value="<?= e($refLink) ?>" readonly style="background: rgba(0,0,0,0.3); color: #fff;">
      <button class="btn btn-pill btn-pill-danger px-4" type="button" onclick="copyRefLink()">
        <i class="bi bi-clipboard me-1"></i> Copy Link
      </button>
    </div>
    <small class="text-white-50 mt-2 d-block">Share this link across social media, Telegram, or WhatsApp to automatically track invitations.</small>
  </div>

  <!-- Stats Row -->
  <div class="row g-3 fade-up-dash delay-2 mb-4">
    <div class="col-md-4 col-12">
      <div class="stat-card">
        <div class="stat-icon-wrapper icon-balance">
          <i class="bi bi-cursor-fill"></i>
        </div>
        <div class="stat-info">
          <h3 class="stat-title">Total Link Clicks</h3>
          <p class="stat-value"><?= number_format($totalClicks) ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4 col-12">
      <div class="stat-card">
        <div class="stat-icon-wrapper icon-deposit">
          <i class="bi bi-people-fill"></i>
        </div>
        <div class="stat-info">
          <h3 class="stat-title">Referred Downline</h3>
          <p class="stat-value"><?= number_format($memberCount) ?></p>
        </div>
      </div>
    </div>
    <div class="col-md-4 col-12">
      <div class="stat-card">
        <div class="stat-icon-wrapper icon-withdraw">
          <i class="bi bi-star-fill text-warning"></i>
        </div>
        <div class="stat-info">
          <h3 class="stat-title">Commission Points</h3>
          <p class="stat-value"><?= number_format($affiliatePoints, 0) ?></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Downline Members Table -->
  <section class="track-table-card fade-up-dash delay-3 mb-4">
    <div class="p-3 border-bottom border-secondary border-opacity-25 d-flex justify-content-between align-items-center">
      <h4 class="text-white fs-5 mb-0">Referred Members</h4>
      <span class="text-white-50 small">Track downline customer onboarding status</span>
    </div>
    <div class="table-responsive">
      <table class="track-table">
        <thead>
          <tr>
            <th>Member Name</th>
            <th>Email</th>
            <th>Onboarding Stage</th>
            <th>Status</th>
            <th>Joined Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($members)): ?>
            <tr>
              <td colspan="5" class="text-center py-4 text-white-50">
                No referred members yet. Share your referral link to start building your network.
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($members as $m): ?>
              <?php
                $stageText = match((int)$m['registration_stage']) {
                  1 => 'Email Pending',
                  2 => 'KYC Profile Pending',
                  3 => 'Docs Upload Pending',
                  4 => 'Documents Uploaded',
                  default => 'Stage ' . $m['registration_stage']
                };
                $posText = match((int)$m['customer_position']) {
                  2 => 'Approved',
                  3 => 'Leader',
                  default => 'Pending Review'
                };
                $badgeClass = ((int)$m['customer_position'] === 2) ? 'badge-success' : 'badge-warning';
              ?>
              <tr>
                <td><strong><?= e($m['fname'] . ' ' . $m['lname']) ?></strong></td>
                <td><?= e($m['email']) ?></td>
                <td><span class="badge bg-secondary"><?= e($stageText) ?></span></td>
                <td><span class="status-badge <?= $badgeClass ?>"><?= e($posText) ?></span></td>
                <td><?= e(date('Y-m-d', strtotime($m['date_of_join']))) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<script>
function copyRefLink() {
  const copyText = document.getElementById("refLinkInput");
  copyText.select();
  copyText.setSelectionRange(0, 99999);
  navigator.clipboard.writeText(copyText.value).then(() => {
    alert("Referral link copied to clipboard!");
  });
}
</script>
