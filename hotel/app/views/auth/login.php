<div class="page-body">
<h1>Log in</h1>
<p style="color:#4b6a70;margin-bottom:24px">Welcome back — enter your details below.</p>

<form method="post" action="/login" class="form">
  <?= \App\Core\Csrf::field() ?>

  <label for="email">
    Email address
  </label>
  <input id="email" type="email" name="email"
         value="<?= e($_POST['email'] ?? '') ?>"
         autocomplete="email" required>

  <label for="password">Password</label>
  <input id="password" type="password" name="password"
         autocomplete="current-password" required>

  <button style="margin-top:4px">Log in</button>
</form>

<p style="margin-top:20px;color:#4b6a70">
  Don't have an account? <a href="/register">Create one free</a>.
</p>
</div>
