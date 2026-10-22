<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BGL Capital | Unlock Limitless Opportunities</title>
  
  <!-- SEO Meta Tags -->
  <meta name="description" content="Trade Forex, Cryptocurrencies, Indices, and Shares with BGL Capital. Enjoy competitive spreads, Tier-1 security, and ultra-fast trade execution.">
  <meta name="keywords" content="BGL Capital, Trading, Forex, Crypto, MT5, Local Depositor, Investment, Stocks">
  
  <!-- Bootstrap 5 CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  
  <!-- Bootstrap Icons CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link href="/style.css" rel="stylesheet">
</head>
<body>

  <!-- NAVBAR -->
  <nav class="navbar navbar-expand-lg navbar-dark fixed-top navbar-custom" id="mainNavbar">
    <div class="container">
      <a class="navbar-brand navbar-brand-logo" href="/">
        <img src="/assets/logo.png" alt="BGL Capital Logo" class="logo-mark" style="height: 22px; width: auto; vertical-align: middle; margin-top: -2px;">
      </a>
      <button class="navbar-toggler" type="button" id="mobileMenuToggler" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarContent">
        <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link active" href="/">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#why-choose-us">Why choose us</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#who-we-are">Who is BGL</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#footer-contact">Contact us</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="/home/help">Help</a>
          </li>
        </ul>
        <div class="d-flex gap-2 align-items-center justify-content-center mt-3 mt-lg-0">
          <?php if (auth_check()): ?>
            <a href="/home/dashboard" class="btn btn-pill btn-pill-danger btn-sm">My Dashboard</a>
          <?php else: ?>
            <a href="/auth/login" class="btn-login-link me-3">Login</a>
            <a href="/auth/register" class="btn btn-pill btn-pill-danger btn-sm">Register</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>

  <!-- MOBILE NAV OVERLAY -->
  <div class="mobile-nav-overlay" id="mobileNavOverlay">
    <div class="mobile-nav-header d-flex justify-content-between align-items-center">
      <button class="mobile-nav-close" id="mobileNavCloseBtn" aria-label="Close menu">
        <i class="bi bi-x-lg"></i>
      </button>
      <a class="mobile-nav-logo" href="/">
        <img src="/assets/logo.png" alt="BGL Capital Logo" class="logo-mark" style="height: 22px; width: auto; vertical-align: middle;">
        <span class="ms-1 logo-text">BGLCAPITAL</span>
      </a>
    </div>
    
    <div class="mobile-nav-body d-flex flex-column justify-content-between">
      <ul class="mobile-nav-links list-unstyled">
        <?php if (auth_check()): ?>
          <li><a href="/home/dashboard" class="mobile-link">Dashboard</a></li>
        <?php else: ?>
          <li><a href="/auth/login" class="mobile-link">Login</a></li>
          <li><a href="/auth/register" class="mobile-link">Register</a></li>
        <?php endif; ?>
        <li><a href="/" class="mobile-link">Home</a></li>
        <li><a href="#why-choose-us" class="mobile-link">Why choose us</a></li>
        <li><a href="#who-we-are" class="mobile-link">Who is BGL</a></li>
        <li><a href="#footer-contact" class="mobile-link">Contact us</a></li>
        <li><a href="/home/help" class="mobile-link">Help</a></li>
      </ul>
      
      <div class="mobile-nav-footer text-end">
        <div class="mb-4">
          <a href="/home/help" class="mobile-privacy-link">Privacy Policy</a>
        </div>
        <p class="mobile-copyright mb-0">
          &copy; Copyright 2026 BGL Capital<br>All Rights Reserved
        </p>
      </div>
    </div>
  </div>

  <?= $content ?>

  <!-- Custom JS -->
  <script src="/script.js"></script>
</body>
</html>
