<?php
$pageTitle = 'Bank Details';
$headerIcon = 'bi-bank';
$headerBadgeClass = 'badge-gray';
?>

<h2 class="form-title-custom mb-4 fade-up-dash delay-1">Verified Bank Accounts</h2>

<!-- User Account and Add Bank Row -->
<div class="bank-user-row fade-up-dash delay-1 mb-4">
  <div class="bank-user-profile">
    <div class="bank-user-avatar-wrapper">
      <img src="<?= !empty($user['profile_image']) ? e($user['profile_image']) : 'https://images.unsplash.com/photo-1560250097-0b93528c311a?auto=format&fit=crop&q=80&w=120&h=120' ?>" alt="User Avatar" class="bank-user-avatar">
    </div>
    <div class="bank-user-info">
      <span class="bank-user-id" style="text-transform: capitalize;">Account holder</span>
      <h3 class="bank-user-name"><?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?></h3>
      <span class="bank-user-id">Customer ID : BGL-<?= str_pad((string)($user['customer_id'] ?? 1), 5, '0', STR_PAD_LEFT) ?></span>
    </div>
  </div>
  
  <button type="button" class="add-bank-account-btn border-0" data-bs-toggle="modal" data-bs-target="#addBankModal">
    Add new bank account
    <i class="bi bi-plus-circle-fill" style="color: var(--accent-red);"></i>
  </button>
</div>

<!-- Bank Accounts Table Layout -->
<div class="bank-details-wrapper fade-up-dash delay-2">
  <!-- Headers (Desktop only) -->
  <div class="bank-details-header-row">
    <div class="bank-details-header-columns">
      <span class="bank-details-header-cell">Bank Name</span>
      <span class="bank-details-header-cell">Branch</span>
      <span class="bank-details-header-cell">Account number</span>
      <span class="bank-details-header-cell">Account holder's name</span>
    </div>
    <span class="bank-details-header-actions-label">Action</span>
  </div>

  <?php if (empty($banks)): ?>
    <div class="p-5 text-center text-white-50">
      <i class="bi bi-bank fs-1 mb-3 d-block"></i>
      No bank accounts added yet. Click "Add new bank account" above to link your withdrawal bank.
    </div>
  <?php else: ?>
    <?php foreach ($banks as $b): ?>
      <div class="bank-details-row" id="bankRow_<?= (int)$b['cust_bank_id'] ?>">
        <div class="bank-details-columns">
          <div class="bank-details-cell">
            <span class="bank-details-label-mobile">Bank Name</span>
            <p class="bank-details-val"><?= e($b['bank_name']) ?></p>
          </div>
          <div class="bank-details-cell">
            <span class="bank-details-label-mobile">Branch</span>
            <p class="bank-details-val bank-details-val-sub"><?= e($b['branch_name']) ?></p>
          </div>
          <div class="bank-details-cell">
            <span class="bank-details-label-mobile">Account number</span>
            <p class="bank-details-val"><?= e($b['account_number']) ?></p>
          </div>
          <div class="bank-details-cell">
            <span class="bank-details-label-mobile">Account holder's name</span>
            <p class="bank-details-val bank-details-val-sub"><?= e($b['bank_username']) ?></p>
          </div>
        </div>
        <div class="bank-details-actions">
          <button class="bank-details-action-btn bank-action-delete-btn" title="Delete bank account" onclick="deleteBankAccount(<?= (int)$b['cust_bank_id'] ?>, '<?= e($b['bank_name']) ?>')">
            <i class="bi bi-trash3-fill"></i>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Add Bank Modal -->
<div class="modal fade" id="addBankModal" tabindex="-1" aria-labelledby="addBankModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background: #181d24; border: 1px solid rgba(255,255,255,0.1); border-radius: 16px; color: #fff;">
      <div class="modal-header" style="border-bottom: 1px solid rgba(255,255,255,0.08);">
        <h5 class="modal-title text-white" id="addBankModalLabel">Add Bank Account</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="POST" action="/home/save-bank">
        <div class="modal-body">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label text-white-50 small">Bank Name</label>
            <input type="text" name="bankName" class="form-control custom-form-input" placeholder="e.g. Commercial Bank of Ceylon" required>
          </div>
          <div class="mb-3">
            <label class="form-label text-white-50 small">Branch Name & Code</label>
            <input type="text" name="branchName" class="form-control custom-form-input" placeholder="e.g. Kollupitiya - 012" required>
          </div>
          <div class="mb-3">
            <label class="form-label text-white-50 small">Account Number</label>
            <input type="text" name="bankAccountNumber" class="form-control custom-form-input" placeholder="e.g. 8001928374" required>
          </div>
          <div class="mb-3">
            <label class="form-label text-white-50 small">Account Holder's Name</label>
            <input type="text" name="bankHolderName" class="form-control custom-form-input" value="<?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?>" required>
          </div>
        </div>
        <div class="modal-footer" style="border-top: 1px solid rgba(255,255,255,0.08);">
          <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-pill btn-pill-danger px-4">Save Account</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function deleteBankAccount(bankId, bankName) {
  if (!confirm('Are you sure you want to remove ' + bankName + '?')) {
    return;
  }

  const formData = new FormData();
  formData.append('bank_id', bankId);
  formData.append('csrf_token', '<?= csrf_token() ?>');

  fetch('/home/delete-bank', {
    method: 'POST',
    body: formData,
    headers: { 'X-Requested-With': 'XMLHttpRequest' }
  })
  .then(res => res.json())
  .then(data => {
    if (data.success) {
      const row = document.getElementById('bankRow_' + bankId);
      if (row) row.remove();
    } else {
      alert(data.error || 'Failed to delete bank account.');
    }
  })
  .catch(err => alert('An error occurred. Please try again.'));
}
</script>
