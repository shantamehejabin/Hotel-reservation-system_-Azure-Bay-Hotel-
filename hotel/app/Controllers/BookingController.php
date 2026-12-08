<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator, Audit};
use App\Models\{Reservation, Room, Payment};

/**
 * BookingController – booking confirmation form and submission.
 */
class BookingController
{
    /**
     * GET /book?room=&check_in=&check_out=&guests=
     * Show the booking confirmation summary.
     */
    public function confirm(array $params): void
    {
        Auth::require(); // any logged-in user

        $roomId  = (int)($_GET['room']      ?? 0);
        $in      = trim($_GET['check_in']   ?? '');
        $out     = trim($_GET['check_out']  ?? '');
        $guests  = max(1, (int)($_GET['guests'] ?? 1));

        $room = Room::findById($roomId);
        if (!$room) {
            Flash::error('Room not found.');
            redirect('/');
        }

        // Validate dates
        $v = new Validator(['check_in' => $in, 'check_out' => $out, 'guests' => (string)$guests]);
        $v->required('check_in')->date('check_in', 'Check-in')
          ->required('check_out')->date('check_out', 'Check-out')
          ->dateRange('check_in', 'check_out')
          ->intRange('guests', 1, $room['capacity'], 'Guests');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/');
        }

        $nights = Reservation::nights($in, $out);
        $total  = Reservation::totalAmount($nights, (float)$room['base_price']);

        View::render('booking.confirm', compact('room', 'in', 'out', 'guests', 'nights', 'total'));
    }

    /**
     * POST /book – create the reservation inside a transaction.
     *
     * WHY transaction + FOR UPDATE: See Reservation::create() for the
     * full explanation of how we prevent double bookings.
     */
    public function store(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $roomId  = (int)($_POST['room']      ?? 0);
        $in      = trim($_POST['check_in']   ?? '');
        $out     = trim($_POST['check_out']  ?? '');
        $guests  = max(1, (int)($_POST['guests'] ?? 1));

        $room = Room::findById($roomId);
        if (!$room) {
            Flash::error('Room not found.');
            redirect('/');
        }

        $v = new Validator(['check_in' => $in, 'check_out' => $out, 'guests' => (string)$guests]);
        $v->required('check_in')->date('check_in')
          ->required('check_out')->date('check_out')
          ->dateRange('check_in', 'check_out')
          ->intRange('guests', 1, $room['capacity'], 'Guests');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/');
        }

        $nights = Reservation::nights($in, $out);
        $total  = Reservation::totalAmount($nights, (float)$room['base_price']);

        try {
            $id = Reservation::create([
                'user_id'      => Auth::id(),
                'room_id'      => $roomId,
                'check_in'     => $in,
                'check_out'    => $out,
                'guests'       => $guests,
                'total_amount' => $total,
                'created_by'   => Auth::id(),
            ]);
            Audit::log('booking', 'reservation', $id, 'room_id:' . $roomId);
            Flash::success('Booking confirmed! You can pay online below or pay at the front desk.');
            redirect('/reservations/' . $id);
        } catch (\RuntimeException $e) {
            // Double-booking detected
            Flash::error($e->getMessage());
            redirect('/');
        }
    }

    /** GET /reservations/{id} – show details for one reservation. */
    public function show(array $params): void
    {
        Auth::require();
        $res = Reservation::findById((int)$params['id']);

        if (!$res) {
            http_response_code(404);
            View::render('errors.404');
            return;
        }

        // Customers may only view their own reservations
        if (Auth::role() === 'customer' && $res['user_id'] !== Auth::id()) {
            http_response_code(403);
            View::render('errors.403');
            return;
        }

        $payments   = Payment::findByReservation($res['id']);
        $paid       = Payment::totalPaid($res['id']);
        $payStatus  = Payment::statusLabel($paid, (float)$res['total_amount']);
        $balance    = max(0.0, (float)$res['total_amount'] - $paid);

        View::render('booking.show', compact('res', 'payments', 'paid', 'payStatus', 'balance'));
    }

    /**
     * POST /reservations/{id}/cancel
     *
     * Customers: free cancellation until CANCEL_HOURS before check-in.
     * Staff: can cancel any reservation at any time.
     */
    public function cancel(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $res      = Reservation::findById((int)$params['id']);
        $isCustomer = Auth::role() === 'customer';

        if (!$res) {
            http_response_code(404);
            View::render('errors.404');
            return;
        }

        if ($isCustomer && $res['user_id'] !== Auth::id()) {
            http_response_code(403);
            View::render('errors.403');
            return;
        }

        if (!in_array($res['status'], ['pending', 'confirmed'], true)) {
            Flash::error('Only pending or confirmed reservations can be cancelled.');
            redirect($isCustomer ? '/account' : '/staff');
        }

        // Enforce cancellation policy for customers
        if ($isCustomer) {
            $hoursUntilCheckIn = (strtotime($res['check_in']) - time()) / 3600;
            if ($hoursUntilCheckIn < CANCEL_HOURS) {
                Flash::error('Free cancellation closes ' . CANCEL_HOURS . ' hours before check-in.');
                redirect('/account');
            }
        }

        Reservation::updateStatus($res['id'], 'cancelled');
        Audit::log('cancel', 'reservation', $res['id'], 'by role: ' . Auth::role());
        Flash::success('Reservation cancelled.');
        redirect($isCustomer ? '/account' : '/staff');
    }

    /**
     * POST /reservations/{id}/pay – customer (or staff) simulated online payment.
     */
    public function pay(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $id  = (int)$params['id'];
        $res = Reservation::findById($id);

        if (!$res) {
            http_response_code(404);
            View::render('errors.404');
            return;
        }

        if (Auth::role() === 'customer' && $res['user_id'] !== Auth::id()) {
            http_response_code(403);
            View::render('errors.403');
            return;
        }

        if (in_array($res['status'], ['cancelled', 'no_show'], true)) {
            Flash::error('Cannot pay for a cancelled or no-show reservation.');
            redirect('/reservations/' . $id);
        }

        $amount = $_POST['amount'] ?? '';
        $method = $_POST['method'] ?? '';
        $ref    = trim($_POST['reference'] ?? '');

        $v = new Validator(['amount' => $amount, 'method' => $method]);
        $v->required('amount', 'Amount')->positiveAmount('amount', 'Amount')
          ->required('method', 'Payment method')->inList('method', ['card', 'bank_transfer'], 'Payment method');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/reservations/' . $id);
        }

        try {
            Payment::create([
                'reservation_id' => $id,
                'amount'         => (float)$amount,
                'method'         => $method,
                'reference'      => $ref ?: ('ONLINE-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6))),
                'recorded_by'    => Auth::id(),
            ]);
            Audit::log('customer_payment', 'reservation', $id, "$method $amount");
            Flash::success('Payment of ' . money((float)$amount) . ' completed! Thank you.');
        } catch (\InvalidArgumentException $e) {
            Flash::error($e->getMessage());
        }

        redirect('/reservations/' . $id);
    }

    /** GET /reservations/{id}/invoice – printable receipt for owner or staff. */
    public function invoice(array $params): void
    {
        Auth::require();

        $res = Reservation::findById((int)$params['id']);
        if (!$res) {
            http_response_code(404);
            View::render('errors.404');
            return;
        }

        if (Auth::role() === 'customer' && $res['user_id'] !== Auth::id()) {
            http_response_code(403);
            View::render('errors.403');
            return;
        }

        $payments   = Payment::findByReservation($res['id']);
        $paid       = Payment::totalPaid($res['id']);
        $payStatus  = Payment::statusLabel($paid, (float)$res['total_amount']);
        $balance    = max(0.0, (float)$res['total_amount'] - $paid);
        $nights     = Reservation::nights($res['check_in'], $res['check_out']);
        $baseAmount = $nights * (float)$res['base_price'];
        $taxAmount  = round($baseAmount * TAX_RATE, 2);

        View::render('staff.invoice', compact(
            'res', 'payments', 'paid', 'payStatus', 'balance',
            'nights', 'baseAmount', 'taxAmount'
        ), false);
    }
}
