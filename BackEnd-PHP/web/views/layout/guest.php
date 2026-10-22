<?php require_once WEB_ROOT . '/views/_icons.php'; ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(env('APP_NAME', 'BGL Capital')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="auth">
  <section class="auth-hero">
    <div class="brand"><span class="brand-mark">B</span><?= e(env('APP_NAME', 'BGL Capital')) ?></div>
    <div>
      <h1>Move money to your trading account with confidence.</h1>
      <p>Deposit, withdraw and track every order in one place. Earn star rewards on each completed trade.</p>
      <ul>
        <li>Live exchange rates and clear limits</li>
        <li>Track every order from pending to completed</li>
        <li>Refer friends and earn affiliate rewards</li>
      </ul>
      <?php if (!empty($banner)): ?><img class="banner" src="<?= e($banner) ?>" alt="" loading="lazy" onerror="this.remove()"><?php endif; ?>
    </div>
    <p class="small muted" style="margin:0">&copy; <?= date('Y') ?> <?= e(env('APP_NAME', 'BGL Capital')) ?></p>
  </section>
  <section class="auth-form">
    <div class="auth-card" data-page="guest" data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(base_path()) ?>">
      <?= $content ?>
    </div>
  </section>
</div>
<?php require WEB_ROOT . '/views/layout/_flash.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
