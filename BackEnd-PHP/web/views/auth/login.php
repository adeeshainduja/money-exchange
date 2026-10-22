<h1>Welcome back</h1>
<p class="muted">Sign in to manage your deposits, withdrawals and rewards.</p>
<div class="card">
  <form method="post" action="<?= e(url('/login')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= old('email') ?>" required autofocus autocomplete="username">
    </div>
    <div class="field">
      <label for="password">Password</label>
      <div class="input-group">
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <button type="button" class="toggle" data-toggle-password="password">Show</button>
      </div>
    </div>
    <button class="btn block" type="submit">Sign in</button>
  </form>
  <div class="auth-links">
    <a href="<?= e(url('/forgot-password')) ?>">Forgot password?</a>
    <a href="<?= e(url('/register')) ?>">Create an account</a>
  </div>
</div>
