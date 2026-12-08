<div class="page-body">
<h1>User management</h1>

<!-- Create user form -->
<details class="card" style="margin-bottom:20px">
  <summary><strong>Create user</strong></summary>
  <form method="post" action="/admin/users" class="search" style="margin-top:14px">
    <?= \App\Core\Csrf::field() ?>
    <label>Full name  <input name="name"     required></label>
    <label>Email      <input name="email" type="email" required></label>
    <label>Phone      <input name="phone" placeholder="+8801700000000" required></label>
    <label>Password   <input name="password" type="password" required></label>
    <label>Role
      <select name="role">
        <option value="customer">Customer</option>
        <option value="receptionist">Receptionist</option>
        <option value="admin">Admin</option>
      </select>
    </label>
    <button>Create account</button>
  </form>
</details>

<div class="scroll">
  <table>
    <thead>
      <tr>
        <th>Name</th><th>Email</th><th>Phone</th><th>Role</th>
        <th>Active</th><th>Joined</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
    <tr>
      <td><?= e($u['full_name']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= e($u['phone']) ?></td>
      <td>
        <!-- Change role inline -->
        <form method="post" action="/admin/users/<?= $u['id'] ?>/role" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <select name="role">
            <?php foreach (['customer','receptionist','admin'] as $r): ?>
              <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
          <button class="ghost">Set</button>
        </form>
      </td>
      <td>
        <span class="tag tag--<?= $u['is_active'] ? 'confirmed' : 'inactive' ?>">
          <?= $u['is_active'] ? 'Yes' : 'No' ?>
        </span>
      </td>
      <td><?= e(substr($u['created_at'], 0, 10)) ?></td>
      <td>
        <?php if ($u['id'] !== \App\Core\Auth::id()): ?>
        <form method="post" action="/admin/users/<?= $u['id'] ?>/toggle" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <button class="ghost <?= $u['is_active'] ? 'danger' : '' ?>">
            <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
          </button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</div>
