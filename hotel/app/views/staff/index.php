<div class="page-body">
<h1>Front desk</h1>

<!-- Dashboard stat cards -->
<div class="stats">
  <div>
    <b><?= e($stats['occupied']) ?>/<?= e($stats['totalRooms']) ?></b>
    rooms occupied
  </div>
  <div>
    <b><?= e($stats['arrivalsToday']) ?></b>
    arrivals today
  </div>
  <div>
    <b><?= e($stats['departuresToday']) ?></b>
    departures today
  </div>
  <div>
    <b><?= money((float)$stats['monthRevenue']) ?></b>
    revenue this month
  </div>
  <div>
    <b><?= e($stats['pending']) ?></b>
    confirmed (pending check-in)
  </div>
</div>

<div class="scroll">
  <table>
    <thead>
      <tr>
        <th>Ref</th><th>Guest</th><th>Room</th>
        <th>Dates</th><th>Status</th><th>Payment</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($reservations as $res): ?>
    <tr>
      <td><a href="/reservations/<?= $res['id'] ?>"><?= e($res['booking_ref']) ?></a></td>
      <td><?= e($res['guest_name']) ?></td>
      <td><?= e($res['room_number']) ?></td>
      <td><?= e($res['check_in']) ?> → <?= e($res['check_out']) ?></td>
      <td><span class="tag tag--<?= e($res['status']) ?>"><?= e($res['status']) ?></span></td>
      <td>
        <span class="tag tag--<?= e($res['pay_status']) ?>"><?= e($res['pay_status']) ?></span>
        <?= money((float)$res['paid']) ?>/<?= money((float)$res['total_amount']) ?>
      </td>
      <td class="acts">

        <?php if ($res['status'] === 'confirmed'): ?>
        <!-- Check in -->
        <form method="post" action="/staff/checkin" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id"     value="<?= $res['id'] ?>">
          <input type="hidden" name="action" value="in">
          <button>Check in</button>
        </form>
        <!-- No-show -->
        <form method="post" action="/staff/checkin" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id"     value="<?= $res['id'] ?>">
          <input type="hidden" name="action" value="noshow">
          <button class="ghost">No-show</button>
        </form>
        <?php endif; ?>

        <?php if ($res['status'] === 'checked_in'): ?>
        <!-- Check out -->
        <form method="post" action="/staff/checkin" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id"     value="<?= $res['id'] ?>">
          <input type="hidden" name="action" value="out">
          <button>Check out</button>
        </form>
        <?php endif; ?>

        <?php if (!in_array($res['status'], ['cancelled','no_show','checked_out'], true)
                   && $res['pay_status'] !== 'paid'): ?>
        <!-- Record payment -->
        <form method="post" action="/staff/pay" class="inline-form pay-form">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="id" value="<?= $res['id'] ?>">
          <input name="amount" type="number" step="0.01" min="0.01"
                 max="<?= round((float)$res['total_amount'] - (float)$res['paid'], 2) ?>"
                 placeholder="Amount" required>
          <select name="method">
            <option value="cash">Cash</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank transfer</option>
          </select>
          <button class="ghost">Pay</button>
        </form>
        <?php endif; ?>

        <?php if (in_array($res['status'], ['pending','confirmed'], true)): ?>
        <!-- Cancel -->
        <form method="post" action="/reservations/<?= $res['id'] ?>/cancel" class="inline-form">
          <?= \App\Core\Csrf::field() ?>
          <button class="ghost danger">Cancel</button>
        </form>
        <?php endif; ?>

        <!-- Invoice -->
        <a href="/staff/invoice/<?= $res['id'] ?>" class="btn ghost small">Invoice</a>

      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
</div>
