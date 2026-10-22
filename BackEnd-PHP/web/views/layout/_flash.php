<?php if (!empty($flashes)): ?>
<div class="flash-stack" id="flashStack">
  <?php foreach ($flashes as $f): ?>
    <div class="flash <?= e($f['type']) ?>" role="status"><span><?= e($f['message']) ?></span><button type="button" aria-label="Dismiss">&times;</button></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
