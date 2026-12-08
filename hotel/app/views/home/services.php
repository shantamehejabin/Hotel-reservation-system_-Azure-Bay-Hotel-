<div class="page-body">
  <h1>Hotel Services &amp; Amenities</h1>
  <p style="color:#4b6a70;margin-bottom:28px">
    Every stay at Azure Bay Hotel includes thoughtful coastal comforts designed for rest and serenity.
  </p>

  <?php if (!empty($amenities)): ?>
  <h2 class="section-title" style="font-size:1.35rem;margin-bottom:14px">In-Room &amp; Suite Amenities</h2>
  <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:36px">
    <?php foreach ($amenities as $a): ?>
      <span class="tag" style="padding:8px 14px;font-size:.9rem">
        <?= e($a['icon'] ?? '') ?> <?= e($a['name']) ?>
      </span>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <h2 class="section-title" style="font-size:1.35rem;margin-bottom:18px">Resort Experiences</h2>
  <div class="why-grid" style="margin-top:0">
    <div class="why-card">
      <div class="why-card__icon">🍽️</div>
      <h4>Bayfront Dining</h4>
      <p>Fresh coastal seafood, daily complimentary breakfast options, and sunset terrace dining from 7 AM to 11 PM.</p>
    </div>
    <div class="why-card">
      <div class="why-card__icon">🏊</div>
      <h4>Infinity Pool &amp; Cabanas</h4>
      <p>Heated rooftop infinity pool overlooking the bay, open daily to all registered hotel guests.</p>
    </div>
    <div class="why-card">
      <div class="why-card__icon">💆</div>
      <h4>Coastal Spa &amp; Wellness</h4>
      <p>Aromatherapy massages, steam sauna, and quiet sea-breeze relaxation lounges.</p>
    </div>
    <div class="why-card">
      <div class="why-card__icon">🚐</div>
      <h4>Airport Shuttle &amp; Concierge</h4>
      <p>24/7 front-desk support, private airport transfers, and guided bay excursions.</p>
    </div>
  </div>

  <div class="card" style="margin-top:36px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px">
    <div>
      <h3 style="margin-bottom:4px;color:var(--sea)">Ready to plan your stay?</h3>
      <p style="color:#4b6a70">Check live room availability for your preferred dates.</p>
    </div>
    <a class="btn" href="/">Browse Available Rooms</a>
  </div>
</div>
