<div class="page-body">
<h1>Confirm your stay</h1>

<div class="card" style="max-width:580px">
  <h3 style="margin-top:0;color:var(--sea)">
    Room <?= e($room['room_number']) ?> &nbsp;·&nbsp; <?= e($room['type_name']) ?>
  </h3>
  <p style="color:#4b6a70;margin-bottom:18px"><?= e($room['type_description'] ?? '') ?></p>

  <table class="summary-table" style="margin-bottom:20px">
    <tr><th>Check-in</th>  <td><?= e($in) ?></td></tr>
    <tr><th>Check-out</th> <td><?= e($out) ?></td></tr>
    <tr><th>Nights</th>    <td><?= e($nights) ?></td></tr>
    <tr><th>Guests</th>    <td><?= e($guests) ?></td></tr>
    <tr><th>Rate / night</th>
        <td><?= money((float)$room['base_price']) ?></td></tr>
    <tr><th>Subtotal</th>
        <td><?= money(round($nights * (float)$room['base_price'], 2)) ?></td></tr>
    <tr><th>Tax (<?= (int)(TAX_RATE * 100) ?>%)</th>
        <td><?= money(round($nights * (float)$room['base_price'] * TAX_RATE, 2)) ?></td></tr>
    <tr class="total-row"><th>Total due</th><td><?= money($total) ?></td></tr>
  </table>

  <form method="post" action="/book" style="display:flex;gap:12px;flex-wrap:wrap">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="room"       value="<?= e($room['id']) ?>">
    <input type="hidden" name="check_in"   value="<?= e($in) ?>">
    <input type="hidden" name="check_out"  value="<?= e($out) ?>">
    <input type="hidden" name="guests"     value="<?= e($guests) ?>">
    <button>Confirm booking</button>
    <a class="btn ghost" href="/">Change dates</a>
  </form>
</div>
</div>
