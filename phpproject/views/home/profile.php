<?php
$pageTitle = 'User Profile';
$headerIcon = 'bi-person-fill';
$headerBadgeClass = 'badge-gray';
?>

<section class="fade-up-dash delay-1">
  <p class="form-subtitle-custom" style="font-size: 1rem; color: rgba(255, 255, 255, 0.7); margin-bottom: 25px;">
    Manage your personal information, verified contact details, and account security settings.
  </p>
</section>

<!-- Profile Management Form -->
<form id="profileForm" class="fade-up-dash delay-2" method="POST" action="/home/profile" style="margin-bottom: 40px;">
  <?= csrf_field() ?>
  
  <h2 class="form-title-custom mb-3" style="text-align: left; font-size: 1.45rem;">Personal Information</h2>
  
  <div class="row">
    <!-- First Name -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profFirstName">First Name</label>
      <input type="text" name="fname" class="form-control-custom" id="profFirstName" value="<?= e($user['fname'] ?? '') ?>" required>
    </div>
    <!-- Last Name -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profLastName">Last Name</label>
      <input type="text" name="lname" class="form-control-custom" id="profLastName" value="<?= e($user['lname'] ?? '') ?>" required>
    </div>
  </div>

  <div class="row">
    <!-- Email (Readonly) -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom">Email Address (Verified)</label>
      <input type="email" class="form-control-custom" value="<?= e($user['email'] ?? '') ?>" readonly style="opacity: 0.75; cursor: not-allowed;">
    </div>
    <!-- NIC / Passport -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom">National ID / Passport</label>
      <input type="text" name="nic" class="form-control-custom" value="<?= e($user['nic'] ?? '') ?>" required>
    </div>
  </div>

  <div class="row">
    <!-- Mobile Number -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profMobile">Primary Mobile Number</label>
      <input type="text" name="mobile_number" class="form-control-custom" id="profMobile" value="<?= e($user['mobile_number'] ?? '') ?>" required>
    </div>
    <!-- Alternative Mobile Number -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profMobileAlt">Alternative Mobile Number</label>
      <input type="text" name="alt_mobile_number" class="form-control-custom" id="profMobileAlt" value="<?= e($user['alt_mobile_number'] ?? '') ?>">
    </div>
  </div>

  <div class="row">
    <!-- Street Address 1 -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profAddr1">Address Line 1</label>
      <input type="text" name="address_no" class="form-control-custom" id="profAddr1" value="<?= e($user['address_no'] ?? '') ?>" placeholder="House/Unit No">
    </div>
    <!-- Street Address 2 -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profAddr2">Address Line 2 (Street)</label>
      <input type="text" name="street" class="form-control-custom" id="profAddr2" value="<?= e($user['street'] ?? '') ?>" placeholder="Street Name">
    </div>
  </div>

  <div class="row">
    <!-- Town / City -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profCity">Town / City</label>
      <input type="text" name="city_town" class="form-control-custom" id="profCity" value="<?= e($user['city_town'] ?? '') ?>" required>
    </div>
    <!-- Postal / Zip Code -->
    <div class="col-md-6 form-group-custom">
      <label class="form-label-custom" for="profZip">Postal / Zip Code</label>
      <input type="text" name="zipcode" class="form-control-custom" id="profZip" value="<?= e($user['zipcode'] ?? '') ?>">
    </div>
  </div>

  <div class="form-actions-custom mt-4 justify-content-end">
    <button type="submit" class="btn btn-pill btn-pill-danger px-5 py-3">Save Profile</button>
  </div>
</form>
