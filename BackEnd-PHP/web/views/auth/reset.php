<h1>Set a new password</h1>
<p class="muted">Use the code from your email.</p>
<div class="card">
  <form method="post" action="<?= e(url('/reset-password')) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
    </div>
    <div class="field">
      <label for="code">Reset code</label>
      <input type="text" id="code" name="code" inputmode="numeric" maxlength="6" required autocomplete="one-time-code">
    </div>
    <div class="field">
      <label for="newPassword">New password</label>
      <div class="input-group">
        <input type="password" id="newPassword" name="newPassword" required minlength="6" autocomplete="new-password">
        <button type="button" class="toggle" data-toggle-password="newPassword">Show</button>
      </div>
    </div>
    <div class="field">
      <label for="confirm">Confirm password</label>
      <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
    </div>
    <button class="btn block" type="submit">Update password</button>
  </form>
  <div class="auth-links"><a href="<?= e(url('/forgot-password')) ?>">Resend code</a><a href="<?= e(url('/login')) ?>">Back to sign in</a></div>
</div>
