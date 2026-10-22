<div class="page-head"><div><h1>My profile</h1><p>Contact the BGL team to change these details.</p></div></div>
<div class="card" style="max-width:640px">
  <table class="summary">
    <tr><td class="muted">Name</td><td><?= e(trim(($p['firstName'] ?? '') . ' ' . ($p['lastName'] ?? ''))) ?></td></tr>
    <tr><td class="muted">Email</td><td><?= e($p['email'] ?? '') ?></td></tr>
    <tr><td class="muted">Mobile</td><td><?= e($p['mobileNumber'] ?? '') ?></td></tr>
    <tr><td class="muted">Address</td><td><?= e(implode(', ', array_filter([$p['addressNo'] ?? '', $p['street'] ?? '', $p['cityTown'] ?? '']))) ?></td></tr>
    <tr><td class="muted">Customer ID</td><td>#<?= e($p['customerId'] ?? '') ?></td></tr>
    <tr><td class="muted">Affiliate</td><td><?= !empty($p['isAffiliate']) ? 'Yes' : '<a href="' . e(url('/affiliate')) . '">Join the programme</a>' ?></td></tr>
  </table>
</div>
