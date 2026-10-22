<?php
$pageTitle = 'KYC Verification Details';
?>
<h2 class="auth-title mb-2">KYC Details</h2>
<p class="auth-subtitle mb-4 text-white-50" style="font-size: 0.95rem;">
  Please provide your verified personal information to secure your account.
</p>

<form id="kycForm" method="POST" action="/auth/kyc-process">
  <?= csrf_field() ?>
  
  <div class="row g-3 mb-3">
    <div class="col-md-6 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">National ID / Passport Number</label>
      <input type="text" name="nic" class="form-control custom-form-input" placeholder="e.g. 199512345678" value="<?= e($user['nic'] ?? '') ?>" required>
    </div>
    <div class="col-md-6 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">Mobile Phone Number</label>
      <input type="text" name="mobile_number" class="form-control custom-form-input" placeholder="e.g. 0771234567" value="<?= e($user['mobile_number'] ?? '') ?>" required>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-6 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">Date of Birth</label>
      <input type="date" name="dob" class="form-control custom-form-input" value="<?= e($user['dob'] ?? '') ?>" required>
    </div>
    <div class="col-md-6 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">Country</label>
      <input type="text" name="country" class="form-control custom-form-input" value="<?= e($user['country'] ?? 'Sri Lanka') ?>" required>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-4 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">Address No / Unit</label>
      <input type="text" name="address_no" class="form-control custom-form-input" placeholder="e.g. No 45" value="<?= e($user['address_no'] ?? '') ?>" required>
    </div>
    <div class="col-md-8 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">Street Address</label>
      <input type="text" name="street" class="form-control custom-form-input" placeholder="e.g. Main Street, Horana" value="<?= e($user['street'] ?? '') ?>" required>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-6 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">City / Town</label>
      <input type="text" name="city_town" class="form-control custom-form-input" placeholder="e.g. Horana" value="<?= e($user['city_town'] ?? '') ?>" required>
    </div>
    <div class="col-md-6 col-12">
      <label class="form-label text-white-50" style="font-size: 0.85rem;">Postal / Zip Code</label>
      <input type="text" name="zipcode" class="form-control custom-form-input" placeholder="e.g. 12400" value="<?= e($user['zipcode'] ?? '') ?>" required>
    </div>
  </div>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-3">Save & Proceed to Documents</button>
  
  <div class="text-center">
    <a href="/auth/logout" class="text-white-50" style="font-size: 0.85rem; text-decoration: none;">Sign Out</a>
  </div>
</form>
