<h1>Forgot your password?</h1>
<p class="muted">Enter your email and we will send a reset code.</p>
<div class="card">
  <form method="post" action="<?= e(url('/forgot-password')) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required autofocus>
    </div>
    <button class="btn block" type="submit">Send reset code</button>
  </form>
  <div class="auth-links"><a href="<?= e(url('/login')) ?>">Back to sign in</a></div>
</div>
