<div class="page-body">
<h1>Create account</h1>
<p style="color:#4b6a70;margin-bottom:24px">Join Azure Bay Hotel for seamless online booking.</p>

<?php if (!empty($errors)): ?>
<div class="err-list" role="alert">
  <ul>
    <?php foreach ($errors as $msg): ?>
      <li><?= e($msg) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<form method="post" action="/register" class="form">
  <?= \App\Core\Csrf::field() ?>

  <label for="name">
    Full name
    <?php if (!empty($errors['name'])): ?>
      <span class="field-err"><?= e($errors['name']) ?></span>
    <?php endif; ?>
  </label>
  <input id="name" name="name" value="<?= e($old['name'] ?? '') ?>"
         autocomplete="name" required>

  <label for="email">
    Email address
    <?php if (!empty($errors['email'])): ?>
      <span class="field-err"><?= e($errors['email']) ?></span>
    <?php endif; ?>
  </label>
  <input id="email" type="email" name="email" value="<?= e($old['email'] ?? '') ?>"
         autocomplete="email" required>

  <label for="phone">
    Phone number
    <?php if (!empty($errors['phone'])): ?>
      <span class="field-err"><?= e($errors['phone']) ?></span>
    <?php endif; ?>
  </label>
  <input id="phone" name="phone" value="<?= e($old['phone'] ?? '') ?>"
         placeholder="+8801700000000" autocomplete="tel" required>

  <label for="password">
    Password
    <?php if (!empty($errors['password'])): ?>
      <span class="field-err"><?= e($errors['password']) ?></span>
    <?php endif; ?>
  </label>
  <input id="password" type="password" name="password"
         autocomplete="new-password" required>
  <small>8+ characters with at least one uppercase letter and one digit.</small>

  <button style="margin-top:4px">Create account</button>
</form>

<p style="margin-top:20px;color:#4b6a70">
  Already registered? <a href="/login">Log in</a>.
</p>
</div>
