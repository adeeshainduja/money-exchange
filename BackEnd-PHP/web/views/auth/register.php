<h1>Create your account</h1>
<p class="muted">It takes about two minutes. You will verify your email and identity next.</p>
<?php if (!empty($_SESSION['ref'])): ?>
  <div class="alert info">You were invited by an affiliate partner.</div>
<?php endif; ?>
<div class="card">
  <form method="post" action="<?= e(url('/register')) ?>" id="registerForm">
    <?= csrf_field() ?>
    <div class="field">
      <label for="firstName">First name</label>
      <input type="text" id="firstName" name="firstName" value="<?= old('firstName') ?>" required maxlength="100" autocomplete="given-name">
    </div>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" required maxlength="150" autocomplete="email">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <div class="input-group">
        <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
        <button type="button" class="toggle" data-toggle-password="password">Show</button>
      </div>
      <span class="hint">At least 6 characters.</span>
    </div>
    <div class="field">
      <label for="confirm">Confirm password</label>
      <input type="password" id="confirm" name="confirm" required autocomplete="new-password">
    </div>
    <label class="check mb">
      <input type="checkbox" name="agree" required>
      <span>I agree to the <a href="<?= e(url('/terms')) ?>" target="_blank" rel="noopener">terms and conditions</a>.</span>
    </label>
    <?php if (!empty($siteKey)): ?>
      <div class="g-recaptcha mb" data-sitekey="<?= e($siteKey) ?>"></div>
      <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>
    <button class="btn block" type="submit">Create account</button>
  </form>
  <div class="auth-links"><span>Already registered?</span><a href="<?= e(url('/login')) ?>">Sign in</a></div>
</div>
