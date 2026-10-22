<?php require_once WEB_ROOT . '/views/_icons.php'; ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e(env('APP_NAME', 'BGL Capital')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<div class="onboard">
  <div class="onboard-head">
    <div class="brand" style="color:var(--ink);padding:0"><span class="brand-mark">B</span><?= e(env('APP_NAME', 'BGL Capital')) ?></div>
    <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="btn secondary sm" type="submit">Sign out</button></form>
  </div>
  <main data-page="onboard" data-csrf="<?= e(csrf_token()) ?>" data-base="<?= e(base_path()) ?>">
    <?= $content ?>
  </main>
</div>
<?php require WEB_ROOT . '/views/layout/_flash.php'; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
