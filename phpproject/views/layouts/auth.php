<?php
$pageTitle = $pageTitle ?? 'Authentication';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BGL Capital | <?= e($pageTitle) ?></title>
  
  <!-- Bootstrap 5 CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  
  <!-- Bootstrap Icons CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link href="/style.css" rel="stylesheet">
</head>
<body class="auth-page-body">

  <div class="auth-container">
    
    <!-- Left Column: Form -->
    <div class="auth-form-column d-flex align-items-center justify-content-center">
      <div class="auth-card glass-card fade-up">
        
        <!-- Logo -->
        <div class="text-start mb-4">
          <a class="auth-logo" href="/">
            <img src="/assets/logo.png" alt="BGL Capital Logo" class="logo-mark" style="height: 24px; width: auto; vertical-align: middle; margin-right: 8px;">
            <span class="logo-text"> CAPITAL</span>
          </a>
        </div>
        
        <!-- Flash Alerts -->
        <?php if (!empty($error) || !empty($_SESSION['flash_error'])): ?>
          <div class="alert alert-danger mb-4 py-2 px-3" role="alert" style="background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #f87171; border-radius: 8px; font-size: 0.9rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= e($error ?? $_SESSION['flash_error']) ?>
          </div>
          <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <?php if (!empty($success) || !empty($_SESSION['flash_success'])): ?>
          <div class="alert alert-success mb-4 py-2 px-3" role="alert" style="background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399; border-radius: 8px; font-size: 0.9rem;">
            <i class="bi bi-check-circle-fill me-1"></i> <?= e($success ?? $_SESSION['flash_success']) ?>
          </div>
          <?php unset($_SESSION['flash_success']); ?>
        <?php endif; ?>

        <!-- Content Injected Here -->
        <?= $content ?>
        
      </div>
    </div>
    
    <!-- Right Column: Graphic -->
    <div class="auth-graphic-column">
      <div class="signup-bg-glow"></div>
      <img src="/assets/hero_bg.png" alt="BGL Capital Graphic" class="signup-hero-image">
    </div>
    
  </div>

  <!-- Custom JS -->
  <script src="/script.js"></script>
</body>
</html>
