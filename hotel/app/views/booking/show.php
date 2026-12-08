<div class="page-body">
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px">
    <h1>Reservation <?= e($res['booking_ref']) ?></h1>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <a class="btn ghost" href="/reservations/<?= $res['id'] ?>/invoice" target="_blank">Print Receipt</a>
      <a class="btn ghost" href="/account">&larr; My bookings</a>
    </div>
  </div>

  <div class="card" style="margin-bottom:24px">
    <h3 style="margin-top:0;color:var(--sea)">Room <?= e($res['room_number']) ?> &ndash; <?= e($res['type_name']) ?></h3>
    <table class="summary-table">
      <tr><th>Guest</th>      <td><?= e($res['guest_name']) ?></td></tr>
      <tr><th>Check-in</th>   <td><?= e($res['check_in']) ?></td></tr>
      <tr><th>Check-out</th>  <td><?= e($res['check_out']) ?></td></tr>
      <tr><th>Guests</th>     <td><?= e($res['guests']) ?></td></tr>
      <tr><th>Total</th>      <td><?= money((float)$res['total_amount']) ?></td></tr>
      <tr><th>Paid</th>       <td><?= money($paid) ?></td></tr>
      <tr><th>Balance Due</th><td><strong><?= money($balance) ?></strong></td></tr>
      <tr><th>Payment</th>    <td><span class="tag tag--<?= e($payStatus) ?>"><?= e($payStatus) ?></span></td></tr>
      <tr><th>Status</th>     <td><span class="tag tag--<?= e($res['status']) ?>"><?= e($res['status']) ?></span></td></tr>
      <tr><th>Booked</th>     <td><?= e($res['created_at']) ?></td></tr>
    </table>
  </div>

  <?php if ($balance > 0 && !in_array($res['status'], ['cancelled', 'no_show'], true)): ?>
  <div class="card" id="pay" style="margin-bottom:24px;border-left:5px solid var(--brass)">
    <h2 style="margin-top:0;color:var(--sea)">Pay Online</h2>
    <p style="color:#4b6a70;margin-bottom:16px">
      Remaining balance: <strong><?= money($balance) ?></strong>. Pay in full or make a partial deposit.
    </p>
    <form method="post" action="/reservations/<?= $res['id'] ?>/pay" class="search" style="align-items:flex-end">
      <?= \App\Core\Csrf::field() ?>
      <label>
        Amount (<?= e(CURRENCY) ?>)
        <input type="number" name="amount" step="0.01" min="0.01"
               max="<?= number_format($balance, 2, '.', '') ?>"
               value="<?= number_format($balance, 2, '.', '') ?>" required>
      </label>
      <label>
        Payment method
        <select name="method" required>
          <option value="card">Credit / Debit Card</option>
          <option value="bank_transfer">Bank Transfer / Mobile Banking</option>
        </select>
      </label>
      <label>
        Card / Transaction Note (optional)
        <input type="text" name="reference" maxlength="40" placeholder="e.g. VISA-4242">
      </label>
      <button>Pay <?= money($balance) ?></button>
    </form>
  </div>
  <?php endif; ?>

  <?php if ($payments): ?>
  <h2>Payment History</h2>
  <div class="scroll">
    <table>
      <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th></tr></thead>
      <tbody>
      <?php foreach ($payments as $p): ?>
      <tr>
        <td><?= e($p['paid_at']) ?></td>
        <td><?= e(str_replace('_', ' ', $p['method'])) ?></td>
        <td><?= e($p['reference'] ?? '—') ?></td>
        <td><?= money((float)$p['amount']) ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
