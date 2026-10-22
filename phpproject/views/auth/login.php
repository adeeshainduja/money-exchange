<?php
$pageTitle = 'Sign in';
?>
<h2 class="auth-title mb-4">Sign in</h2>

<form id="signInForm" method="POST" action="/auth/login">
  <?= csrf_field() ?>
  
  <div class="mb-4">
    <input type="email" name="User" class="form-control custom-form-input" id="emailInput" placeholder="Email" value="<?= e($_POST['User'] ?? '') ?>" required autofocus>
  </div>
  
  <div class="mb-4 position-relative">
    <input type="password" name="password" class="form-control custom-form-input pe-5" id="passwordInput" placeholder="Password" required>
    <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility" onclick="togglePasswordVisibility('passwordInput', this)">
      <i class="bi bi-eye-slash"></i>
    </button>
  </div>
  
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div class="form-check custom-checkbox-wrapper">
      <input class="form-check-input custom-checkbox" type="checkbox" name="remember" id="rememberMeCheck">
      <label class="form-check-label checkbox-label" for="rememberMeCheck">
        Remember me?
      </label>
    </div>
    <a href="/auth/forgot-password" class="auth-accent-link">Forgot Password?</a>
  </div>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-4">Sign in</button>
  
  <div class="text-center auth-footer-text">
    Don't have an account yet? <a href="/auth/register" class="auth-accent-link">Sign up</a>
  </div>
</form>

<script>
function togglePasswordVisibility(inputId, btn) {
  const input = document.getElementById(inputId);
  const icon = btn.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('bi-eye-slash', 'bi-eye');
  } else {
    input.type = 'password';
    icon.classList.replace('bi-eye', 'bi-eye-slash');
  }
}
</script>
