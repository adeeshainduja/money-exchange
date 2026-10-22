<div class="page-head"><div><h1>Affiliate programme</h1><p>Invite friends with your personal link and earn rewards on their trading activity.</p></div></div>
<div class="card" style="max-width:560px">
  <h2>Join in one step</h2>
  <form method="post" action="<?= e(url('/affiliate/join')) ?>">
    <?= csrf_field() ?>
    <div class="field"><label for="name">Your name</label><input type="text" id="name" name="name" required maxlength="150" value="<?= e((user()['firstName'] ?? '') . ' ' . (user()['lastName'] ?? '')) ?>"></div>
    <div class="field"><label for="email">Contact email</label><input type="email" id="email" name="email" required maxlength="150" value="<?= e($a['email'] ?? '') ?>"></div>
    <button class="btn" type="submit">Become an affiliate</button>
  </form>
</div>
