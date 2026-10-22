<?php
$pageTitle = 'Email Verification';
?>
<h2 class="auth-title mb-2">Verify Email</h2>
<p class="auth-subtitle mb-4 text-white-50" style="font-size: 0.95rem;">
  We have sent a 6-digit verification code to <strong><?= e($_SESSION['email'] ?? 'your email') ?></strong>.
</p>

<form id="verifyOtpForm" method="POST" action="/auth/email-confirmation">
  <?= csrf_field() ?>
  
  <div class="mb-4">
    <label class="form-label text-white-50 mb-2" for="otpInput">Enter 6-Digit OTP Code</label>
    <input type="text" name="otpcode" class="form-control custom-form-input text-center" id="otpInput" placeholder="123456" maxlength="6" pattern="[0-9]{6}" style="font-size: 1.5rem; letter-spacing: 6px; font-weight: 600;" required autofocus>
  </div>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-3">Verify & Continue</button>
</form>

<div class="d-flex justify-content-between align-items-center mt-3">
  <form method="POST" action="/auth/resend-code" style="display:inline;">
    <?= csrf_field() ?>
    <button type="submit" class="btn btn-link p-0 auth-accent-link" style="text-decoration: none; font-size: 0.9rem;">
      <i class="bi bi-arrow-clockwise me-1"></i> Resend OTP Code
    </button>
  </form>
  <a href="/auth/logout" class="text-white-50" style="font-size: 0.85rem; text-decoration: none;">Sign Out</a>
</div>
