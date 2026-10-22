<?php require_once WEB_ROOT . '/views/_icons.php'; ?>
<div class="page-head">
  <div><h1>Referred members</h1><p>Identities are masked to protect member privacy.</p></div>
  <a class="btn secondary" href="<?= e(url('/affiliate/dashboard')) ?>">Back to dashboard</a>
</div>
<div class="card">
  <?php if (!$members): ?>
    <div class="empty"><?= icon('users') ?><div>Nobody has joined through your link yet.</div></div>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Member</th><th>Contact</th><th>Registration</th><th class="num">Stars earned</th></tr></thead>
      <tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><b><?= e($m['displayName']) ?></b></td>
          <td class="muted"><?= e($m['email']) ?><br><?= e($m['phone']) ?></td>
          <td><?= status_badge($m['registrationStage'] === 'Complete' ? 'Completed' : $m['registrationStage']) ?></td>
          <td class="num"><?= money($m['starRewards']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
