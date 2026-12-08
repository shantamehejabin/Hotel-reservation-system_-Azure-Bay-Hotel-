<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Invoice <?= e($res['booking_ref']) ?> &middot; <?= e(APP_NAME) ?></title>
  <style>
    body { font: 14px/1.5 Georgia, serif; color: #111; max-width: 700px; margin: 40px auto; padding: 0 20px; }
    h1 { font-size: 1.8rem; border-bottom: 2px solid #0e5160; padding-bottom: 8px; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0; }
    th, td { padding: 8px 10px; border: 1px solid #ccc; text-align: left; }
    th { background: #e4efee; }
    .total { font-weight: bold; font-size: 1.1rem; }
    .status { display: inline-block; padding: 2px 10px; border-radius: 10px; background: #e4efee; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>

<h1><?= e(APP_NAME) ?> – Invoice</h1>

<p>
  <strong>Booking reference:</strong> <?= e($res['booking_ref']) ?><br>
  <strong>Guest:</strong> <?= e($res['guest_name']) ?><br>
  <strong>Email:</strong> <?= e($res['guest_email']) ?><br>
  <strong>Phone:</strong> <?= e($res['guest_phone']) ?>
</p>

<table>
  <tr><th>Room</th>  <td><?= e($res['room_number']) ?> – <?= e($res['type_name']) ?></td></tr>
  <tr><th>Check-in</th>  <td><?= e($res['check_in']) ?></td></tr>
  <tr><th>Check-out</th> <td><?= e($res['check_out']) ?></td></tr>
  <tr><th>Nights</th>    <td><?= $nights ?></td></tr>
  <tr><th>Guests</th>    <td><?= e($res['guests']) ?></td></tr>
  <tr><th>Status</th>    <td><span class="status"><?= e($res['status']) ?></span></td></tr>
</table>

<h2>Charges</h2>
<table>
  <tr>
    <th>Description</th><th>Amount</th>
  </tr>
  <tr>
    <td><?= $nights ?> night<?= $nights === 1 ? '' : 's' ?> × <?= money((float)$res['base_price']) ?></td>
    <td><?= money($baseAmount) ?></td>
  </tr>
  <tr>
    <td>Tax (<?= (int)(TAX_RATE * 100) ?>%)</td>
    <td><?= money($taxAmount) ?></td>
  </tr>
  <tr class="total">
    <td>Total</td>
    <td><?= money((float)$res['total_amount']) ?></td>
  </tr>
</table>

<h2>Payments</h2>
<?php if (!$payments): ?>
  <p>No payments recorded.</p>
<?php else: ?>
<table>
  <tr><th>Date</th><th>Method</th><th>Reference</th><th>Amount</th><th>Recorded by</th></tr>
  <?php foreach ($payments as $p): ?>
  <tr>
    <td><?= e($p['paid_at']) ?></td>
    <td><?= e($p['method']) ?></td>
    <td><?= e($p['reference'] ?? '—') ?></td>
    <td><?= money((float)$p['amount']) ?></td>
    <td><?= e($p['recorded_by_name'] ?? '—') ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>

<table>
  <tr class="total">
    <td>Total paid</td>
    <td><?= money($paid) ?></td>
  </tr>
  <tr class="total">
    <td>Balance due</td>
    <td><?= money($balance) ?></td>
  </tr>
  <tr>
    <td>Payment status</td>
    <td><span class="status"><?= e($payStatus) ?></span></td>
  </tr>
</table>

<div class="no-print" style="margin-top:24px">
  <button onclick="window.print()">Print / Save PDF</button>
  <?php if (\App\Core\Auth::role() === 'customer'): ?>
    <a href="/reservations/<?= $res['id'] ?>" style="margin-left:12px">← Back to reservation</a>
  <?php else: ?>
    <a href="/staff" style="margin-left:12px">← Back to front desk</a>
  <?php endif; ?>
</div>

</body>
</html>
