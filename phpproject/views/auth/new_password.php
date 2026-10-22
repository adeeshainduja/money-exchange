<?php
$pageTitle = 'Set New Password';
?>
<h2 class="auth-title mb-2">New Password</h2>
<p class="auth-subtitle mb-4 text-white-50">Enter the OTP code and your new password</p>

<form id="newPasswordForm" method="POST" action="/auth/new-password">
  <?= csrf_field() ?>
  
  <div class="mb-4">
    <label class="form-label text-white-50" style="font-size: 0.85rem;">6-Digit OTP Code</label>
    <input type="text" name="otp" class="form-control custom-form-input text-center" placeholder="123456" maxlength="6" style="letter-spacing: 4px; font-weight: 600;" required autofocus>
  </div>

  <div class="mb-4 position-relative">
    <label class="form-label text-white-50" style="font-size: 0.85rem;">New Password</label>
    <input type="password" name="new_password" class="form-control custom-form-input pe-5" id="newPasswordInput" placeholder="New Password" required minlength="6">
  </div>

  <div class="mb-4 position-relative">
    <label class="form-label text-white-50" style="font-size: 0.85rem;">Confirm New Password</label>
    <input type="password" name="confirm_password" class="form-control custom-form-input pe-5" id="confirmPasswordInput" placeholder="Confirm New Password" required minlength="6">
  </div>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-4">Update Password</button>
  
  <div class="text-center">
    <a href="/auth/login" class="auth-accent-link">Back to Sign in</a>
  </div>
</form>
