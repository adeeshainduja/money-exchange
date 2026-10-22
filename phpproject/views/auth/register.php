<?php
$pageTitle = 'Sign up';
$security = require __DIR__ . '/../../config/security.php';
?>
<h2 class="auth-title mb-4">Sign up</h2>

<form id="signUpForm" method="POST" action="/auth/register">
  <?= csrf_field() ?>
  
  <div class="row g-3 mb-4">
    <div class="col-md-6 col-12">
      <input type="text" name="FName" class="form-control custom-form-input" id="firstNameInput" placeholder="First Name" value="<?= e($_POST['FName'] ?? '') ?>" required>
    </div>
    <div class="col-md-6 col-12">
      <input type="text" name="LName" class="form-control custom-form-input" id="lastNameInput" placeholder="Last Name" value="<?= e($_POST['LName'] ?? '') ?>" required>
    </div>
  </div>
  
  <div class="mb-4">
    <input type="email" name="email" class="form-control custom-form-input" id="emailInput" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required>
  </div>
  
  <div class="mb-4 position-relative">
    <input type="password" name="Password" class="form-control custom-form-input pe-5" id="passwordInput" placeholder="Password" required minlength="6">
    <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility" onclick="togglePasswordVisibility('passwordInput', this)">
      <i class="bi bi-eye-slash"></i>
    </button>
  </div>

  <div class="mb-4 position-relative">
    <input type="password" name="ConfirmPassword" class="form-control custom-form-input pe-5" id="confirmPasswordInput" placeholder="Confirm password" required minlength="6">
    <button type="button" class="password-toggle-btn" aria-label="Toggle password visibility" onclick="togglePasswordVisibility('confirmPasswordInput', this)">
      <i class="bi bi-eye-slash"></i>
    </button>
  </div>

  <!-- reCAPTCHA Widget -->
  <div class="mb-4 d-flex justify-content-start">
    <div class="recaptcha-widget-mock d-flex align-items-center justify-content-between w-100">
      <div class="d-flex align-items-center">
        <input class="form-check-input recaptcha-checkbox me-3" type="checkbox" name="recaptcha_check" id="recaptchaCheck" required checked>
        <label class="recaptcha-label" for="recaptchaCheck">I'm not a robot</label>
      </div>
      <div class="recaptcha-logo-wrapper text-center">
        <img src="https://www.gstatic.com/recaptcha/api2/logo_48.png" alt="reCAPTCHA" class="recaptcha-logo-img">
        <div class="recaptcha-text-links">reCAPTCHA</div>
        <div class="recaptcha-sub-links"><a href="#" style="color:#888;">Privacy</a> - <a href="#" style="color:#888;">Terms</a></div>
      </div>
    </div>
  </div>
  
  <div class="mb-4">
    <div class="form-check custom-checkbox-wrapper">
      <input class="form-check-input custom-checkbox" type="checkbox" name="agree_terms" id="termsCheck" required checked>
      <label class="form-check-label checkbox-label" for="termsCheck">
        I agree with the terms of use
      </label>
    </div>
  </div>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-4">Sign up</button>
  
  <div class="text-center auth-footer-text">
    Already have an Account? <a href="/auth/login" class="auth-accent-link">Sign in</a>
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
