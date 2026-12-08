<div class="page-body">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <h1>My Profile</h1>
    <a class="btn ghost" href="/account">&larr; My bookings</a>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px">
    <!-- Personal details -->
    <div class="card">
      <h2 style="margin-top:0;color:var(--sea);font-size:1.3rem">Personal Details</h2>
      <form method="post" action="/account/profile" class="form" style="max-width:100%">
        <?= \App\Core\Csrf::field() ?>
        <label for="p_email">Email address</label>
        <input id="p_email" type="email" value="<?= e($profile['email'] ?? '') ?>" disabled>
        <small>Email is used for login and cannot be changed here.</small>

        <label for="p_name">Full name</label>
        <input id="p_name" name="name" value="<?= e($profile['full_name'] ?? '') ?>" required>

        <label for="p_phone">Phone number</label>
        <input id="p_phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" required>

        <button>Save Profile</button>
      </form>
    </div>

    <!-- Change password -->
    <div class="card">
      <h2 style="margin-top:0;color:var(--sea);font-size:1.3rem">Change Password</h2>
      <form method="post" action="/account/password" class="form" style="max-width:100%">
        <?= \App\Core\Csrf::field() ?>
        <label for="cur_pw">Current password</label>
        <input id="cur_pw" type="password" name="current_password" autocomplete="current-password" required>

        <label for="new_pw">New password</label>
        <input id="new_pw" type="password" name="new_password" autocomplete="new-password" required>
        <small>8+ characters with upper, lower, and a digit.</small>

        <label for="conf_pw">Confirm new password</label>
        <input id="conf_pw" type="password" name="confirm_password" autocomplete="new-password" required>

        <button class="ghost">Update Password</button>
      </form>
    </div>
  </div>
</div>
