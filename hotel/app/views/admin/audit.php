<div class="page-body">
<h1>Audit Log</h1>

<!-- Filters -->
<form method="get" action="/admin/audit" class="search" style="margin-bottom:20px">
  <label>Action
    <select name="action">
      <option value="">All</option>
      <?php foreach ($actions as $a): ?>
        <option value="<?= e($a['action']) ?>"
          <?= ($filters['action'] ?? '') === $a['action'] ? 'selected' : '' ?>>
          <?= e($a['action']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>User
    <select name="user_id">
      <option value="">All</option>
      <?php foreach ($users as $u): ?>
        <option value="<?= $u['id'] ?>"
          <?= ((int)($filters['user_id'] ?? 0)) === $u['id'] ? 'selected' : '' ?>>
          <?= e($u['full_name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>From <input type="date" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>"></label>
  <label>To   <input type="date" name="date_to"   value="<?= e($filters['date_to']   ?? '') ?>"></label>
  <button>Filter</button>
  <a class="btn ghost" href="/admin/audit">Clear</a>
</form>

<p><?= number_format($total) ?> entries</p>

<div class="scroll">
  <table>
    <thead>
      <tr>
        <th>When</th><th>User</th><th>Action</th>
        <th>Entity</th><th>ID</th><th>Details</th><th>IP</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($logs as $log): ?>
    <tr>
      <td><?= e($log['created_at']) ?></td>
      <td><?= e($log['user_name'] ?? '—') ?></td>
      <td><code><?= e($log['action']) ?></code></td>
      <td><?= e($log['entity_type'] ?? '') ?></td>
      <td><?= e($log['entity_id']   ?? '') ?></td>
      <td><?= e($log['details']     ?? '') ?></td>
      <td><?= e($log['ip_address']  ?? '') ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php
$totalPages = (int)ceil($total / $perPage);
if ($totalPages > 1):
  $q = http_build_query(array_filter(array_merge($filters, [])));
?>
<nav class="pagination">
  <?php for ($p = 1; $p <= $totalPages; $p++): ?>
    <a href="/admin/audit?<?= $q ?>&page=<?= $p ?>"
       class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>

<div style="margin-top:16px">
  <a href="/admin/reports/export?from=<?= date('Y-m-01') ?>&to=<?= date('Y-m-d') ?>"
     class="btn ghost">📥 Export reservations CSV (this month)</a>
</div>
</div>
