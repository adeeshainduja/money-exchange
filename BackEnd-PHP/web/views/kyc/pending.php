<?php require_once WEB_ROOT . '/views/_icons.php'; ?>
<div class="card center" id="pendingCard">
  <div class="pulse"><?= icon('clock') ?></div>
  <h1>Your account is under review</h1>
  <p class="muted">Thanks, we have your documents. Our team will approve your account shortly. This page updates automatically.</p>
  <a class="btn secondary" href="<?= e(url('/pending')) ?>">Check now</a>
</div>
