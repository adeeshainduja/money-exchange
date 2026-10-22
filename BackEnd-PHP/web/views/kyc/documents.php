<ol class="steps"><li class="done">Account</li><li class="done">Email</li><li class="done">Your details</li><li class="active">Identity</li></ol>
<h1>Verify your identity</h1>
<p class="muted">Upload clear photos of the front and back of your NIC (JPG, PNG, WEBP or PDF, up to 5 MB each).</p>
<div class="card">
  <form method="post" action="<?= e(url('/kyc/documents')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="grid g2">
      <div class="field">
        <label for="front">Front side</label>
        <input type="file" id="front" name="front" accept="image/jpeg,image/png,image/webp,application/pdf" required data-preview="pvFront">
        <img id="pvFront" class="hidden" alt="" style="max-width:100%;border-radius:10px;margin-top:.5rem">
      </div>
      <div class="field">
        <label for="back">Back side</label>
        <input type="file" id="back" name="back" accept="image/jpeg,image/png,image/webp,application/pdf" required data-preview="pvBack">
        <img id="pvBack" class="hidden" alt="" style="max-width:100%;border-radius:10px;margin-top:.5rem">
      </div>
    </div>
    <div class="form-actions">
      <a class="btn secondary" href="<?= e(url('/kyc')) ?>">Back</a>
      <button class="btn" type="submit">Submit for review</button>
    </div>
  </form>
</div>
