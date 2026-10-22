<?php
$pageTitle = 'Upload Identity Documents';
?>
<h2 class="auth-title mb-2">Upload Documents</h2>
<p class="auth-subtitle mb-4 text-white-50" style="font-size: 0.95rem;">
  Please upload clear photos or scanned copies of your National Identity Card (NIC) or Passport.
</p>

<form id="docsForm" method="POST" action="/auth/upload-documents" enctype="multipart/form-data">
  <?= csrf_field() ?>
  
  <div class="mb-4">
    <label class="form-label text-white d-flex justify-content-between" for="customFile1">
      <span>Front Side (NIC / Passport)</span>
      <span class="text-white-50" style="font-size: 0.8rem;">Max 5MB (JPG, PNG, PDF)</span>
    </label>
    <input type="file" name="customFile1" class="form-control custom-form-input py-2" id="customFile1" accept=".jpg,.jpeg,.png,.pdf" required>
  </div>

  <div class="mb-4">
    <label class="form-label text-white d-flex justify-content-between" for="customFile2">
      <span>Back Side (NIC / Passport)</span>
      <span class="text-white-50" style="font-size: 0.8rem;">Max 5MB (JPG, PNG, PDF)</span>
    </label>
    <input type="file" name="customFile2" class="form-control custom-form-input py-2" id="customFile2" accept=".jpg,.jpeg,.png,.pdf" required>
  </div>
  
  <button type="submit" class="btn btn-auth-submit w-100 py-3 mb-3">Submit Documents for Review</button>
  
  <div class="text-center">
    <a href="/auth/logout" class="text-white-50" style="font-size: 0.85rem; text-decoration: none;">Sign Out</a>
  </div>
</form>
