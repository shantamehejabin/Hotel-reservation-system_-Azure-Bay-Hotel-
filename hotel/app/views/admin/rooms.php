<div class="page-body">
<h1>Manage rooms</h1>

<!-- Add room form -->
<details open class="card" style="margin-bottom:20px">
  <summary><strong>Add a room</strong></summary>
  <form method="post" action="/admin/rooms" class="search" style="margin-top:14px">
    <?= \App\Core\Csrf::field() ?>

    <label>
      Room number
      <input name="room_number" placeholder="e.g. 203A" required>
    </label>
    <label>
      Floor
      <input name="floor" type="number" min="1" max="50" value="1" required>
    </label>
    <label>
      Type
      <select name="room_type_id" required>
        <?php foreach ($types as $type): ?>
          <option value="<?= $type['id'] ?>"><?= e($type['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button>Add room</button>
  </form>
</details>

<!-- Room list -->
<div class="scroll">
  <table>
    <thead>
      <tr>
        <th>Number</th><th>Floor</th><th>Type</th><th>Rate/night</th>
        <th>Status</th><th>Change status</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rooms as $room): ?>
    <tr>
      <td><?= e($room['room_number']) ?></td>
      <td><?= e($room['floor']) ?></td>
      <td><?= e($room['type_name']) ?></td>
      <td><?= money((float)$room['base_price']) ?></td>
      <td><span class="tag tag--<?= e($room['status']) ?>"><?= e($room['status']) ?></span></td>
      <td>
        <form method="post" action="/admin/rooms/<?= $room['id'] ?>/status" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <select name="status">
            <option value="available"   <?= $room['status'] === 'available'    ? 'selected' : '' ?>>Available</option>
            <option value="maintenance" <?= $room['status'] === 'maintenance'  ? 'selected' : '' ?>>Maintenance</option>
            <option value="inactive"   <?= $room['status'] === 'inactive'     ? 'selected' : '' ?>>Inactive</option>
          </select>
          <button class="ghost">Update</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Pagination -->
<?php
$totalPages = (int)ceil($total / $perPage);
if ($totalPages > 1):
?>
<nav class="pagination">
  <?php for ($p = 1; $p <= $totalPages; $p++): ?>
    <a href="/admin/rooms?page=<?= $p ?>"
       class="<?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
</div>
