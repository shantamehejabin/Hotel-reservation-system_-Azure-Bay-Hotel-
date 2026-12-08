<!-- app/Views/home/index.php – Public landing page -->

<!-- ══ Hero banner ══════════════════════════════════════════════════════════ -->
<section class="landing-hero">
  <div class="landing-hero__overlay"></div>
  <div class="landing-hero__content">
    <p class="landing-hero__eyebrow">Welcome to</p>
    <h1 class="landing-hero__title">Azure Bay Hotel</h1>
    <p class="landing-hero__sub">Where the sea meets serenity — your perfect escape on the bay</p>

    <!-- ── Availability search card ───────────────────────────────────────── -->
    <form method="get" action="/" class="search-card">
      <div class="search-card__field">
        <label for="s_in">Check-in</label>
        <input id="s_in" type="date" name="check_in"
               value="<?= e($check_in) ?>"
               min="<?= date('Y-m-d') ?>" required>
        <?php if (!empty($errors['check_in'])): ?>
          <span class="field-err"><?= e($errors['check_in']) ?></span>
        <?php endif; ?>
      </div>
      <div class="search-card__field">
        <label for="s_out">Check-out</label>
        <input id="s_out" type="date" name="check_out"
               value="<?= e($check_out) ?>" required>
        <?php if (!empty($errors['check_out'])): ?>
          <span class="field-err"><?= e($errors['check_out']) ?></span>
        <?php endif; ?>
      </div>
      <div class="search-card__field search-card__field--sm">
        <label for="s_guests">Guests</label>
        <input id="s_guests" type="number" name="guests" min="1" max="10"
               value="<?= e($guests) ?>">
      </div>
      <button class="btn-search">Check availability</button>
    </form>
  </div>
</section>

<!-- ══ Perks strip ══════════════════════════════════════════════════════════ -->
<section class="perks">
  <div class="perk">🌊 <span>Bayfront location</span></div>
  <div class="perk">🛎️ <span>24/7 front desk</span></div>
  <div class="perk">🔒 <span>Secure online booking</span></div>
  <div class="perk">❌ <span>Free cancellation 48 h</span></div>
</section>

<!-- ══ Search results ═══════════════════════════════════════════════════════ -->
<?php if (!empty($errors)): ?>
  <div class="container" style="margin-top:24px">
    <div class="flash flash--error">
      <?= e(implode(' ', array_filter($errors))) ?>
    </div>
  </div>

<?php elseif ($rooms !== null): ?>
  <div class="container" style="margin-top:40px">
    <h2 class="section-title">
      <?= count($rooms) ?> room<?= count($rooms) === 1 ? '' : 's' ?> available
      <small style="font-weight:400;font-size:1rem;color:#4b6a70">
        · <?= e($check_in) ?> → <?= e($check_out) ?>, <?= e($guests) ?> guest<?= $guests > 1 ? 's' : '' ?>
      </small>
    </h2>

    <?php if (!$rooms): ?>
      <p class="empty-msg">No rooms are free for those dates. Try different dates or fewer guests.</p>
    <?php endif; ?>

    <div class="rooms-grid">
      <?php foreach ($rooms as $room): ?>
      <article class="room-card">
        <div class="room-card__img-wrap">
          <?php if (!empty($room['image_path']) && file_exists(UPLOAD_DIR . $room['image_path'])): ?>
            <img src="/uploads/<?= e($room['image_path']) ?>" alt="<?= e($room['type_name']) ?>">
          <?php else: ?>
            <div class="room-card__img-placeholder">🛏️</div>
          <?php endif; ?>
          <span class="room-card__badge"><?= e($room['type_name']) ?></span>
        </div>
        <div class="room-card__body">
          <h3>Room <?= e($room['room_number']) ?></h3>
          <p><?= e($room['type_description'] ?? '') ?></p>
          <p class="room-card__meta">👤 Sleeps <?= e($room['capacity']) ?> &nbsp;·&nbsp; Floor <?= e($room['floor']) ?></p>
          <?php if (!empty($room['amenities'])): ?>
          <div style="display:flex;flex-wrap:wrap;gap:6px;margin:4px 0">
            <?php foreach (array_slice($room['amenities'], 0, 4) as $am): ?>
              <span class="tag" style="font-size:.72rem"><?= e($am['icon'] ?? '') ?> <?= e($am['name']) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="room-card__footer">
            <span class="room-card__price">
              <?= money((float)$room['base_price']) ?><small>/night</small>
            </span>
            <a class="btn" href="/book?room=<?= $room['id'] ?>&check_in=<?= e($check_in) ?>&check_out=<?= e($check_out) ?>&guests=<?= e($guests) ?>">
              Book now
            </a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>

<?php else: ?>
<!-- ══ Room-type showcase (no search yet) ══════════════════════════════════ -->
  <div class="container" style="margin-top:56px">
    <h2 class="section-title" style="text-align:center">Our room categories</h2>
    <p style="text-align:center;color:#4b6a70;margin-top:0 0 32px">
      Choose a room type below, then pick your dates above.
    </p>
    <div class="rooms-grid">
      <?php foreach ($room_types as $type): ?>
      <article class="room-card">
        <div class="room-card__img-wrap">
          <?php if (!empty($type['image_path']) && file_exists(UPLOAD_DIR . $type['image_path'])): ?>
            <img src="/uploads/<?= e($type['image_path']) ?>" alt="<?= e($type['name']) ?>">
          <?php else: ?>
            <div class="room-card__img-placeholder">🛏️</div>
          <?php endif; ?>
        </div>
        <div class="room-card__body">
          <h3><?= e($type['name']) ?></h3>
          <p><?= e($type['description'] ?? '') ?></p>
          <p class="room-card__meta">👤 Up to <?= e($type['capacity']) ?> guests</p>
          <?php if (!empty($type['amenities'])): ?>
          <div style="display:flex;flex-wrap:wrap;gap:6px;margin:4px 0">
            <?php foreach (array_slice($type['amenities'], 0, 4) as $am): ?>
              <span class="tag" style="font-size:.72rem"><?= e($am['icon'] ?? '') ?> <?= e($am['name']) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="room-card__footer">
            <span class="room-card__price">
              from <?= money((float)$type['base_price']) ?><small>/night</small>
            </span>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<!-- ══ Why us section ═══════════════════════════════════════════════════════ -->
<section class="why-us">
  <div class="container">
    <h2 class="section-title" style="text-align:center">Why guests love Azure Bay</h2>
    <div class="why-grid">
      <div class="why-card">
        <div class="why-card__icon">🌅</div>
        <h4>Breathtaking Views</h4>
        <p>Wake up to panoramic bay views from every sea-facing room.</p>
      </div>
      <div class="why-card">
        <div class="why-card__icon">🍽️</div>
        <h4>Fine Dining</h4>
        <p>Farm-to-table cuisine crafted by award-winning chefs.</p>
      </div>
      <div class="why-card">
        <div class="why-card__icon">🏊</div>
        <h4>Infinity Pool</h4>
        <p>Our rooftop pool merges seamlessly with the horizon.</p>
      </div>
      <div class="why-card">
        <div class="why-card__icon">🛡️</div>
        <h4>Your Privacy Matters</h4>
        <p>End-to-end encrypted bookings and no data sharing.</p>
      </div>
    </div>
  </div>
</section>
