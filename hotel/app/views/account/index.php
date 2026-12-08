<div class="page-body">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <h1>My bookings</h1>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn ghost" href="/account/profile">My Profile</a>
      <a class="btn" href="/">Book Another Room</a>
    </div>
  </div>

  <?php if (!$reservations): ?>
    <p class="empty-msg">You haven't made any bookings yet. <a href="/">Search for a room</a>.</p>
  <?php else: ?>
  <div class="scroll">
    <table>
      <thead>
        <tr>
          <th>Reference</th><th>Room</th><th>Dates</th><th>Nights</th>
          <th>Total</th><th>Paid</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($reservations as $res): ?>
      <?php $nights = \App\Models\Reservation::nights($res['check_in'], $res['check_out']); ?>
      <tr>
        <td><a href="/reservations/<?= $res['id'] ?>"><strong><?= e($res['booking_ref']) ?></strong></a></td>
        <td><?= e($res['room_number']) ?> <small><?= e($res['type_name']) ?></small></td>
        <td><?= e($res['check_in']) ?> &rarr; <?= e($res['check_out']) ?></td>
        <td><?= $nights ?></td>
        <td><?= money((float)$res['total_amount']) ?></td>
        <td>
          <span class="tag tag--<?= e($res['pay_status']) ?>"><?= e($res['pay_status']) ?></span>
          <small style="display:block"><?= money((float)$res['paid']) ?> paid</small>
        </td>
        <td><span class="tag tag--<?= e($res['status']) ?>"><?= e($res['status']) ?></span></td>
        <td class="acts">
          <?php if ($res['balance'] > 0 && !in_array($res['status'], ['cancelled', 'no_show'], true)): ?>
            <a class="btn small" href="/reservations/<?= $res['id'] ?>#pay">Pay now</a>
          <?php endif; ?>
          <a class="btn ghost small" href="/reservations/<?= $res['id'] ?>/invoice" target="_blank">Receipt</a>
          <?php if (in_array($res['status'], ['pending','confirmed'], true)): ?>
          <form method="post" action="/reservations/<?= $res['id'] ?>/cancel"
                class="inline-form"
                onsubmit="return confirm('Cancel this reservation?')">
            <?= \App\Core\Csrf::field() ?>
            <button class="ghost small danger">Cancel</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
