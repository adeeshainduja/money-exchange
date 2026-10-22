<h1>Verify your email</h1>
<p class="muted">Enter the 6-digit code we sent to your inbox.</p>
<div class="card">
  <form method="post" action="<?= e(url('/verify-email')) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
    </div>
    <div class="field">
      <label for="code">Verification code</label>
      <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" style="letter-spacing:.4em;font-size:1.3rem;text-align:center">
    </div>
    <button class="btn block" type="submit">Verify</button>
  </form>
  <form method="post" action="<?= e(url('/verify-email/resend')) ?>" class="center mt">
    <?= csrf_field() ?>
    <input type="hidden" name="email" value="<?= e($email) ?>">
    <span class="muted small">Didn't get it?</span> <button class="btn-link small" type="submit">Resend code</button>
  </form>
</div>
