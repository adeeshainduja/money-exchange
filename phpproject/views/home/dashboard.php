<?php
$pageTitle = 'Dashboard';
$headerIcon = 'bi-grid-3x3-gap-fill';
$headerBadgeClass = 'badge-gray';
?>

<!-- Deposit & Withdrawal Action Buttons Row -->
<section class="dash-quick-actions-row fade-up-dash delay-1">
  <div class="row g-3">
    <div class="col-md-6 col-12">
      <a href="/deposit" class="btn-dash-action btn-dash-deposit">
        <span class="action-icon-circle"><i class="bi bi-plus-lg"></i></span>
        Deposit
      </a>
    </div>
    <div class="col-md-6 col-12">
      <a href="/withdrawal" class="btn-dash-action btn-dash-withdraw">
        <span class="action-icon-circle"><i class="bi bi-dash-lg"></i></span>
        Withdrawal
      </a>
    </div>
  </div>
</section>

<!-- Statistics Cards Row -->
<section class="dash-stats-row fade-up-dash delay-2">
  <div class="row g-3">
    <!-- Card 1: Total Deposits -->
    <div class="col-lg-4 col-md-6 col-12">
      <div class="stat-card">
        <div class="stat-icon-wrapper icon-deposit">
          <i class="bi bi-wallet2"></i>
        </div>
        <div class="stat-info">
          <h3 class="stat-title">Total Deposits</h3>
          <p class="stat-value" id="stat-dep">LKR <?= number_format($totalDepositsLKR ?? 0, 2) ?></p>
          <div class="stat-trend trend-up">
            <i class="bi bi-caret-up-fill"></i>
            <span><?= (int)($depositCount ?? 0) ?> Completed</span>
            <span class="trend-label">VS 2026</span>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Card 2: Total Withdrawals -->
    <div class="col-lg-4 col-md-6 col-12">
      <div class="stat-card">
        <div class="stat-icon-wrapper icon-withdraw">
          <i class="bi bi-wallet2"></i>
        </div>
        <div class="stat-info">
          <h3 class="stat-title">Total Withdrawals</h3>
          <p class="stat-value" id="stat-wit">LKR <?= number_format($totalWithdrawalsLKR ?? 0, 2) ?></p>
          <div class="stat-trend trend-down">
            <i class="bi bi-caret-down-fill"></i>
            <span><?= (int)($withdrawCount ?? 0) ?> Processed</span>
            <span class="trend-label">VS 2026</span>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Card 3: Account Balance -->
    <div class="col-lg-4 col-md-12 col-12">
      <div class="stat-card">
        <div class="stat-icon-wrapper icon-balance">
          <i class="bi bi-wallet2"></i>
        </div>
        <div class="stat-info">
          <h3 class="stat-title">Net Volume Balance</h3>
          <p class="stat-value" id="stat-bal">LKR <?= number_format($netBalanceLKR ?? 0, 2) ?></p>
          <div class="stat-trend trend-up">
            <i class="bi bi-star-fill text-warning"></i>
            <span><?= number_format($availableStars ?? 0) ?> Stars</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- News Grid Row -->
<section class="dash-news-row fade-up-dash delay-3">
  <div class="row g-4">
    
    <!-- News Card 1 -->
    <div class="col-lg-4 col-md-6 col-12">
      <article class="news-card">
        <div class="news-img-wrapper">
          <img src="/assets/update1_funding.png" alt="Instant Funding Update" class="news-thumbnail">
          <span class="news-tag">Market Update</span>
        </div>
        <div class="news-body">
          <h4 class="news-headline">Direct XM Deposit Gateways Are Now Zero Commission</h4>
          <p class="news-excerpt">Instant local depositor solutions with Commercial Bank and Sampath Bank with 0% gateway fees.</p>
          <div class="news-footer-meta">
            <span class="news-date">Sep 05, 2026</span>
            <a href="/deposit" class="news-read-more">Deposit Now <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
    </div>

    <!-- News Card 2 -->
    <div class="col-lg-4 col-md-6 col-12">
      <article class="news-card">
        <div class="news-img-wrapper">
          <img src="/assets/update2_bonus.png" alt="Star Rewards Promotion" class="news-thumbnail">
          <span class="news-tag">Promotions</span>
        </div>
        <div class="news-body">
          <h4 class="news-headline">Star Rewards: Earn Points on Every Deposit & Withdrawal</h4>
          <p class="news-excerpt">Accumulate Star points on all approved transactions and redeem directly to USD or your bank.</p>
          <div class="news-footer-meta">
            <span class="news-date">Sep 02, 2026</span>
            <a href="/star" class="news-read-more">View Rewards <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
    </div>

    <!-- News Card 3 -->
    <div class="col-lg-4 col-md-6 col-12">
      <article class="news-card">
        <div class="news-img-wrapper">
          <img src="/assets/update3_campaign.png" alt="Affiliate Program" class="news-thumbnail">
          <span class="news-tag">Affiliates</span>
        </div>
        <div class="news-body">
          <h4 class="news-headline">Earn Tier Commissions with the BGL Affiliate Network</h4>
          <p class="news-excerpt">Share your referral link, track downline registrations, and earn bonuses on trading volume.</p>
          <div class="news-footer-meta">
            <span class="news-date">Aug 28, 2026</span>
            <a href="/affiliate" class="news-read-more">Learn More <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
    </div>

    <!-- News Card 4 -->
    <div class="col-lg-4 col-md-6 col-12">
      <article class="news-card">
        <div class="news-img-wrapper">
          <img src="/assets/update4_insights.png" alt="Fast Withdrawals" class="news-thumbnail">
          <span class="news-tag">Payments</span>
        </div>
        <div class="news-body">
          <h4 class="news-headline">Same-Day Local Bank Withdrawals Now Guaranteed</h4>
          <p class="news-excerpt">Withdraw funds to your verified Sri Lankan bank account with expedited 1-hour processing windows.</p>
          <div class="news-footer-meta">
            <span class="news-date">Aug 20, 2026</span>
            <a href="/withdrawal" class="news-read-more">Withdraw <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
    </div>

    <!-- News Card 5 -->
    <div class="col-lg-4 col-md-6 col-12">
      <article class="news-card">
        <div class="news-img-wrapper">
          <img src="/assets/update5_giveaway.png" alt="Crypto TRC20" class="news-thumbnail">
          <span class="news-tag">Crypto</span>
        </div>
        <div class="news-body">
          <h4 class="news-headline">USDT TRC-20 Support Added with Ultra-Low Network Gas</h4>
          <p class="news-excerpt">Deposit and withdraw using stablecoin USDT directly from your Web3 or exchange wallet.</p>
          <div class="news-footer-meta">
            <span class="news-date">Aug 14, 2026</span>
            <a href="/deposit" class="news-read-more">Try Crypto <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
    </div>

    <!-- News Card 6 -->
    <div class="col-lg-4 col-md-6 col-12">
      <article class="news-card">
        <div class="news-img-wrapper">
          <img src="/assets/update6_trading.png" alt="Live Chat Support" class="news-thumbnail">
          <span class="news-tag">Support</span>
        </div>
        <div class="news-body">
          <h4 class="news-headline">24/7 Multilingual Support Desk via WhatsApp & Live Chat</h4>
          <p class="news-excerpt">Our customer success specialists are always on standby to assist with verification and transfers.</p>
          <div class="news-footer-meta">
            <span class="news-date">Aug 01, 2026</span>
            <a href="/home/help" class="news-read-more">Contact Us <i class="bi bi-arrow-right"></i></a>
          </div>
        </div>
      </article>
    </div>

  </div>
</section>
