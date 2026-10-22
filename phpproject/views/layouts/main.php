<?php
$user = auth_user();
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$currentUri = rtrim($currentUri, '/') ?: '/';
$pageTitle = $pageTitle ?? 'Dashboard';
$headerIcon = $headerIcon ?? 'bi-grid-fill';
$headerBadgeClass = $headerBadgeClass ?? 'badge-gray';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BGL Capital | <?= e($pageTitle) ?></title>
  
  <!-- SEO Meta Tags -->
  <meta name="description" content="BGL Capital Corporation User Portal. Secure financial trading, deposits, withdrawals and star rewards.">
  
  <!-- Bootstrap 5 CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  
  <!-- Bootstrap Icons CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <!-- Custom Base CSS -->
  <link href="/style.css" rel="stylesheet">
  
  <!-- Custom Dashboard CSS -->
  <link href="/dashboard.css" rel="stylesheet">
</head>
<body class="dashboard-body">

  <!-- Sidebar Overlay Backdrop for Mobile Menu -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- SIDEBAR -->
  <aside class="sidebar-wrapper">
    <!-- Brand/Logo -->
    <div class="sidebar-brand">
      <a class="sidebar-logo text-start" href="/home/dashboard">
        <img src="/assets/logo.png" alt="BGL Capital Logo" class="sidebar-logo-img">
        <span class="sidebar-logo-text">CAPITAL</span>
      </a>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-menu">
      <a href="/home/dashboard" class="sidebar-nav-link <?= ($currentUri === '/home/dashboard') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-grid-fill"></i></span>
        Dashboard
      </a>
      <a href="/deposit" class="sidebar-nav-link <?= str_starts_with($currentUri, '/deposit') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-green"><i class="bi bi-arrow-up"></i></span>
        Deposit
      </a>
      <a href="/withdrawal" class="sidebar-nav-link <?= str_starts_with($currentUri, '/withdrawal') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-red"><i class="bi bi-arrow-down"></i></span>
        Withdrawal
      </a>
      <a href="/track-order" class="sidebar-nav-link <?= str_starts_with($currentUri, '/track-order') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-purple"><i class="bi bi-arrow-left-right"></i></span>
        Transactions
      </a>
      <a href="/star" class="sidebar-nav-link <?= str_starts_with($currentUri, '/star') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-orange"><i class="bi bi-star-fill"></i></span>
        Star Rewards
      </a>
      <a href="/affiliate" class="sidebar-nav-link <?= str_starts_with($currentUri, '/affiliate') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-people-fill"></i></span>
        Affiliate
      </a>
      <a href="/home/profile" class="sidebar-nav-link <?= ($currentUri === '/home/profile') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-person-fill"></i></span>
        User Profile
      </a>
      <a href="/home/help" class="sidebar-nav-link <?= ($currentUri === '/home/help') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-question-circle-fill"></i></span>
        Help
      </a>
      
      <!-- Divider -->
      <div class="sidebar-menu-divider"></div>
      
      <!-- Bottom Section Nav Links -->
      <a href="/home/trading-platforms" class="sidebar-nav-link <?= ($currentUri === '/home/trading-platforms') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-briefcase-fill"></i></span>
        Trading Platform
      </a>
      <a href="/home/banks" class="sidebar-nav-link <?= ($currentUri === '/home/banks') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-bank"></i></span>
        Bank Details
      </a>
      <a href="/track-order" class="sidebar-nav-link <?= ($currentUri === '/track-order') ? 'active' : '' ?>">
        <span class="nav-icon-badge badge-gray"><i class="bi bi-radar"></i></span>
        Track My Order
      </a>
    </nav>

    <!-- Sidebar Bottom (Live Chat) -->
    <div class="sidebar-bottom">
      <a href="/home/help" class="live-chat-card">
        <div class="live-chat-info">
          <span class="live-chat-status-dot"></span>
          <span class="live-chat-text text-gradient-green">Live Chat</span>
        </div>
        <div class="live-chat-badge-arrow">
          <span class="live-chat-badge">01</span>
          <i class="bi bi-chevron-right live-chat-arrow"></i>
        </div>
      </a>
    </div>
  </aside>

  <!-- MAIN CONTENT PANEL -->
  <main class="dashboard-panel">
    
    <!-- Top Header -->
    <header class="dash-header fade-up-dash">
      <div class="dash-header-title">
        <!-- Hamburger (Mobile Only) -->
        <button class="hamburger-toggle" id="mobileToggle" aria-label="Open sidebar menu">
          <i class="bi bi-list"></i>
        </button>
        <span class="nav-icon-badge <?= e($headerBadgeClass) ?>" style="width: 32px; height: 32px; margin-right: 2px;">
          <i class="bi <?= e($headerIcon) ?>"></i>
        </span>
        <h1><?= e($pageTitle) ?></h1>
      </div>
      
      <div class="dash-header-actions">
        <!-- Search Button -->
        <button class="dash-util-btn" aria-label="Search" onclick="document.getElementById('dashSearchModal')?.focus()">
          <i class="bi bi-search"></i>
        </button>
        <!-- Notifications Button -->
        <button class="dash-util-btn" aria-label="Notifications" style="position: relative;">
          <i class="bi bi-bell"></i>
          <span style="position: absolute; top: 10px; right: 12px; width: 6px; height: 6px; background-color: var(--accent-red); border-radius: 50%;"></span>
        </button>
        <!-- Shopping/Gift Bag Button -->
        <a href="/star" class="dash-util-btn" aria-label="Star Rewards" style="display: flex; align-items: center; justify-content: center; text-decoration: none;">
          <i class="bi bi-bag"></i>
        </a>
        
        <!-- Profile Group -->
        <div class="dash-profile-group">
          <a href="/home/profile" class="dash-profile-avatar-wrapper" title="<?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?>">
            <img src="<?= !empty($user['profile_image']) ? e($user['profile_image']) : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&q=80&w=120&h=120' ?>" alt="User Avatar" class="dash-profile-avatar">
          </a>
          <a href="/auth/logout" class="dash-logout-btn">Logout</a>
        </div>
      </div>
    </header>

    <!-- Flash Alerts -->
    <?php if (!empty($_SESSION['flash_success'])): ?>
      <div class="alert alert-success alert-dismissible fade show my-3" role="alert" style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #10b981; border-radius: 10px;">
        <i class="bi bi-check-circle-fill me-2"></i> <?= e($_SESSION['flash_success']) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
      <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <?php if (!empty($_SESSION['flash_error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show my-3" role="alert" style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #ef4444; border-radius: 10px;">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= e($_SESSION['flash_error']) ?>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
      <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <!-- View Content Injected Here -->
    <?= $content ?>

    <!-- Footer -->
    <footer class="dash-footer fade-up-dash delay-2">
      <p class="dash-footer-copyright">
        &copy; Copyright 2026 BGL Capital | All Rights Reserved
      </p>
      <a href="/home/help" class="dash-footer-link">Terms and Conditions</a>
    </footer>

  </main>

  <!-- Bootstrap 5 Bundle with Popper CDN -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

  <!-- Interactive Drawer Toggle & Responsive Nav -->
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const mobileToggle = document.getElementById("mobileToggle");
      const sidebarOverlay = document.getElementById("sidebarOverlay");
      
      if (mobileToggle && sidebarOverlay) {
        mobileToggle.addEventListener("click", (e) => {
          e.stopPropagation();
          document.body.classList.toggle("sidebar-open");
          sidebarOverlay.classList.toggle("show");
        });

        sidebarOverlay.addEventListener("click", () => {
          document.body.classList.remove("sidebar-open");
          sidebarOverlay.classList.remove("show");
        });

        window.addEventListener("resize", () => {
          if (window.innerWidth >= 992) {
            document.body.classList.remove("sidebar-open");
            sidebarOverlay.classList.remove("show");
          }
        });
      }
    });
  </script>
</body>
</html>
