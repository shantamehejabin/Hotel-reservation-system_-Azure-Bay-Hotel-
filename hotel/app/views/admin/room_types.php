<div class="page-body">
<h1>Room Types &amp; Amenities</h1>

<!-- Add new room type -->
<details class="card" style="margin-bottom:20px">
  <summary><strong>Add room type</strong></summary>
  <form method="post" action="/admin/room-types" enctype="multipart/form-data"
        class="search" style="margin-top:14px">
    <?= \App\Core\Csrf::field() ?>
    <label>Name <input name="name" required></label>
    <label>Base price/night <input name="base_price" type="number" step="0.01" min="0" required></label>
    <label>Capacity <input name="capacity" type="number" min="1" max="10" value="2" required></label>
    <label>Description <input name="description"></label>
    <label>Image (JPG/PNG/WebP, max 2MB)
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
    </label>
    <fieldset>
      <legend>Amenities</legend>
      <?php foreach ($amenities as $a): ?>
        <label style="flex-direction:row;gap:6px;font-weight:normal">
          <input type="checkbox" name="amenities[]" value="<?= $a['id'] ?>">
          <?= e($a['name']) ?>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <button>Add room type</button>
  </form>
</details>

<!-- Room type list -->
<?php foreach ($types as $type): ?>
<div class="card" style="margin-bottom:16px">
  <div style="display:flex;gap:16px;align-items:flex-start">
    <?php if (!empty($type['image_path']) && file_exists(UPLOAD_DIR . $type['image_path'])): ?>
      <img src="/uploads/<?= e($type['image_path']) ?>"
           alt="" style="width:100px;height:70px;object-fit:cover;border-radius:4px">
    <?php endif; ?>
    <div style="flex:1">
      <h3 style="margin-top:0"><?= e($type['name']) ?>
        <span class="tag tag--<?= $type['is_active'] ? 'confirmed' : 'inactive' ?>">
          <?= $type['is_active'] ? 'active' : 'inactive' ?>
        </span>
      </h3>
      <p><?= e($type['description'] ?? '') ?></p>
      <p><?= money((float)$type['base_price']) ?>/night &middot; Sleeps <?= e($type['capacity']) ?></p>
      <?php if ($type['amenities']): ?>
      <p>
        <?php foreach ($type['amenities'] as $a): ?>
          <span class="tag"><?= e($a['name']) ?></span>
        <?php endforeach; ?>
      </p>
      <?php endif; ?>
    </div>
  </div>

  <!-- Edit form -->
  <details style="margin-top:12px">
    <summary>Edit</summary>
    <form method="post" action="/admin/room-types/<?= $type['id'] ?>"
          enctype="multipart/form-data" class="search" style="margin-top:10px">
      <?= \App\Core\Csrf::field() ?>
      <label>Name <input name="name" value="<?= e($type['name']) ?>" required></label>
      <label>Price <input name="base_price" type="number" step="0.01" value="<?= e($type['base_price']) ?>" required></label>
      <label>Capacity <input name="capacity" type="number" value="<?= e($type['capacity']) ?>" required></label>
      <label>Description <input name="description" value="<?= e($type['description'] ?? '') ?>"></label>
      <label>New image <input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
      <label style="flex-direction:row;gap:6px;font-weight:normal">
        <input type="checkbox" name="is_active" value="1" <?= $type['is_active'] ? 'checked' : '' ?>>
        Active
      </label>
      <fieldset>
        <legend>Amenities</legend>
        <?php $linked = array_column($type['amenities'], 'id'); ?>
        <?php foreach ($amenities as $a): ?>
          <label style="flex-direction:row;gap:6px;font-weight:normal">
            <input type="checkbox" name="amenities[]" value="<?= $a['id'] ?>"
                   <?= in_array($a['id'], $linked) ? 'checked' : '' ?>>
            <?= e($a['name']) ?>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <button>Save changes</button>
    </form>
  </details>
</div>
<?php endforeach; ?>

<!-- Manage amenities -->
<h2>Amenities</h2>
<form method="post" action="/admin/amenities" class="search">
  <?= \App\Core\Csrf::field() ?>
  <label>New amenity <input name="name" required placeholder="e.g. Free WiFi"></label>
  <button>Add</button>
</form>

<div class="scroll" style="margin-top:14px">
  <table>
    <thead><tr><th>Name</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($amenities as $a): ?>
    <tr>
      <td><?= e($a['name']) ?></td>
      <td>
        <form method="post" action="/admin/amenities/<?= $a['id'] ?>/delete"
              onsubmit="return confirm('Delete this amenity?')">
          <?= \App\Core\Csrf::field() ?>
          <button class="ghost danger">Delete</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</div>
