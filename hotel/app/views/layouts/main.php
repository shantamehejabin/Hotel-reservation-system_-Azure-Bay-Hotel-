<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="/assets/style.css">
</head>
<body>

<!-- ══ Header ══════════════════════════════════════════════════════════════ -->
<header>
  <div class="header-inner">
    <a class="logo" href="/">Azure Bay&nbsp;Hotel</a>
    <nav>
      <a href="/services">Services</a>
      <?php if (user()): ?>
        <?php if (in_array(user()['role'], ['admin','receptionist'])): ?>
          <a href="/staff">Front desk</a>
        <?php endif; ?>
        <?php if (user()['role'] === 'admin'): ?>
          <a href="/admin/rooms">Rooms</a>
          <a href="/admin/room-types">Types</a>
          <a href="/admin/users">Users</a>
          <a href="/admin/audit">Audit</a>
        <?php endif; ?>
        <a href="/account">My bookings</a>
        <a href="/account/profile">Profile</a>
        <!-- Logout is a POST to prevent CSRF-logout via crafted GET links -->
        <form method="post" action="/logout" style="display:contents">
          <?= \App\Core\Csrf::field() ?>
          <button class="ghost-nav" type="submit">
            Log out (<?= e(user()['name']) ?>)
          </button>
        </form>
      <?php else: ?>
        <a href="/login">Log in</a>
        <a href="/register" class="btn" style="padding:6px 14px">Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<!-- ══ Flash message ════════════════════════════════════════════════════════ -->
<?php $flash = flash(); if ($flash): ?>
<div class="container" style="margin-top:16px">
  <div class="flash flash--<?= e($flash['type']) ?>" role="alert">
    <?= e($flash['message']) ?>
  </div>
</div>
<?php endif; ?>

<!-- ══ Main content ═════════════════════════════════════════════════════════ -->
<main>
  <?= $content ?>
</main>

<!-- ══ Footer ═══════════════════════════════════════════════════════════════ -->
<footer>
  &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &nbsp;·&nbsp; Semester project demo
</footer>

</body>
</html>
