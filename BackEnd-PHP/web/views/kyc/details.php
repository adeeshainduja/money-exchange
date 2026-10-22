<?php
$v = static fn(string $k, string $o = '') => e($_SESSION['old'][$o ?: $k] ?? ($d[$k] ?? ''));
?>
<ol class="steps"><li class="done">Account</li><li class="done">Email</li><li class="active">Your details</li><li>Identity</li></ol>
<h1>Tell us about you</h1>
<p class="muted">These details must match your identity document.</p>
<div class="card">
  <form method="post" action="<?= e(url('/kyc')) ?>">
    <?= csrf_field() ?>
    <div class="grid g2">
      <div class="field"><label for="firstName">First name</label><input type="text" id="firstName" name="firstName" value="<?= $v('firstName') ?>" required></div>
      <div class="field"><label for="lastName">Last name</label><input type="text" id="lastName" name="lastName" value="<?= $v('lastName') ?>" required></div>
      <div class="field"><label for="mobileNumber">Mobile number</label><input type="tel" id="mobileNumber" name="mobileNumber" value="<?= $v('mobileNumber') ?>" placeholder="077 123 4567" required><span class="hint">Sri Lankan number, e.g. 0771234567</span></div>
      <div class="field"><label for="nic">NIC / Passport number</label><input type="text" id="nic" name="nic" value="<?= $v('nic') ?>" required></div>
      <div class="field"><label for="dateOfBirth">Date of birth</label><input type="date" id="dateOfBirth" name="dateOfBirth" value="<?= $v('dateOfBirth') ?>"></div>
      <div class="field"><label for="country">Country</label><input type="text" id="country" name="country" value="<?= $v('country') ?: 'Sri Lanka' ?>"></div>
      <div class="field"><label for="language">Language</label>
        <?php $lang = $_SESSION['old']['language'] ?? ($d['language'] ?? 'en'); ?>
        <select id="language" name="language">
          <?php foreach (['en' => 'English', 'si' => 'Sinhala', 'ta' => 'Tamil'] as $k => $l): ?>
            <option value="<?= e($k) ?>" <?= $lang === $k ? 'selected' : '' ?>><?= e($l) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="zipCode">Postal code</label><input type="text" id="zipCode" name="zipCode" value="<?= $v('zipCode') ?>"></div>
      <div class="field"><label for="addressNo">Address line 1</label><input type="text" id="addressNo" name="addressNo" value="<?= $v('addressNo') ?>"></div>
      <div class="field"><label for="street">Address line 2</label><input type="text" id="street" name="street" value="<?= $v('street') ?>"></div>
      <div class="field"><label for="cityTown">Town / city</label><input type="text" id="cityTown" name="cityTown" value="<?= $v('cityTown') ?>"></div>
    </div>
    <div class="form-actions"><button class="btn" type="submit">Continue</button></div>
  </form>
</div>
