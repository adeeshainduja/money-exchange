<?php
require_once WEB_ROOT . '/views/_icons.php';
$u = user() ?? [];
$name = trim(($u['firstName'] ?? '') ?: ($u['email'] ?? 'Customer'));
$initial = strtoupper(mb_substr($name, 0, 1));
$nav = $nav ?? '';
$items = [
    ['dashboard', '/dashboard', 'home', 'Dashboard'],
    ['deposit', '/deposit', 'deposit', 'Deposit'],
    ['withdraw', '/withdraw', 'withdraw', 'Withdraw'],
    ['orders', '/orders', 'orders', 'My orders'],
    ['rewards', '/rewards', 'star', 'Star rewards'],
    ['affiliate', '/affiliate', 'users', 'Affiliate'],
];
$items2 = [
    ['banks', '/banks', 'bank', 'Bank accounts'],
    ['platforms', '/platforms', 'chart', 'Trading platforms'],
    ['chat', '/chat', 'chat', 'Group chat'],
    ['profile', '/profile', 'user', 'Profile'],
];
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(env('APP_NAME', 'BGL Capital')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="app" id="app">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><span class="brand-mark">B</span><?= e(env('APP_NAME', 'BGL Capital')) ?></div>
    <nav class="nav">
      <?php foreach ($items as [$key, $href, $ico, $label]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $nav === $key ? 'active' : '' ?>"><?= icon($ico) ?><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="nav-sep">Account</div>
      <?php foreach ($items2 as [$key, $href, $ico, $label]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $nav === $key ? 'active' : '' ?>"><?= icon($ico) ?><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="userbox">
        <div class="avatar"><?= e($initial) ?></div>
        <div><b><?= e($name) ?></b><span>Customer #<?= e($u['customerId'] ?? '') ?></span></div>
      </div>
      <form method="post" action="<?= e(url('/logout')) ?>" class="mt">
        <?= csrf_field() ?>
        <button class="btn secondary block sm" type="submit"><?= icon('logout') ?>Sign out</button>
      </form>
    </div>
  </aside>
  <div class="scrim" id="scrim"></div>
  <div class="main">
    <header class="topbar">
      <button class="menu-btn" id="menuBtn" aria-label="Open menu"><?= icon('menu') ?></button>
      <b><?= e(env('APP_NAME', 'BGL Capital')) ?></b>
      <span></span>
    </header>
    <main class="content" data-page="<?= e($nav) ?>" data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(base_path()) ?>">
      <?= $content ?>
    </main>
  </div>
</div>
<?php require WEB_ROOT . '/views/layout/_flash.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
