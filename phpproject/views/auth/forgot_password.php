<?php
$pageTitle = 'Reset Password';
?>
<h2 class="auth-title mb-2">Reset Password</h2>
<p class="auth-subtitle mb-4 text-white-50">Enter your Email Address</p>

<form id="forgetPasswordForm" method="POST" action="/auth/forgot-password">
  <?= csrf_field() ?>
  
  <div class="mb-4">
    <input type="email" name="email" class="form-control custom-form-input text-center" id="emailInput" placeholder="Email address" required autofocus>
  </div>
  
  <p class="forget-info-text text-center mb-4 text-white-50" style="font-size: 0.9rem;">
    We'll email you a 6-digit OTP code to reset your password.
  </p>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-4">Send OTP</button>
  
  <div class="text-center">
    <a href="/auth/login" class="auth-accent-link">Back to Sign in</a>
  </div>
</form>
