<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator, Audit};
use App\Models\{Reservation, Room, Payment};

/**
 * StaffController – front desk dashboard, check-in/out, payment recording, invoice.
 */
class StaffController
{
    /** GET /staff – front-desk dashboard with reservation list. */
    public function index(array $params): void
    {
        Auth::require('receptionist', 'admin');

        $stats        = Reservation::dashboardStats();
        $reservations = Reservation::findAll(50, 0);

        // Attach payment status to each reservation row
        foreach ($reservations as &$res) {
            $paid              = Payment::totalPaid($res['id']);
            $res['paid']       = $paid;
            $res['pay_status'] = Payment::statusLabel($paid, (float)$res['total_amount']);
        }
        unset($res);

        View::render('staff.index', compact('stats', 'reservations'));
    }

    /**
     * POST /staff/checkin – check a guest in or out.
     *
     * WHY date guard on check-in: Allowing early check-in would mark the
     * room as occupied before the guest's actual arrival date, blocking
     * other guests who have rooms until that date.
     */
    public function checkin(array $params): void
    {
        Auth::require('receptionist', 'admin');
        Csrf::verify();

        $id     = (int)($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';  // 'in' or 'out'
        $res    = Reservation::findById($id);

        if (!$res) {
            Flash::error('Reservation not found.');
            redirect('/staff');
        }

        if ($action === 'in' && $res['status'] === 'confirmed') {
            // Guard: check-in only on or after the reservation date
            if (date('Y-m-d') < $res['check_in']) {
                Flash::error('Cannot check in before the reservation date (' . $res['check_in'] . ').');
                redirect('/staff');
            }
            Reservation::updateStatus($id, 'checked_in');
            Room::updateStatus($res['room_id'], 'occupied');
            Audit::log('check_in', 'reservation', $id, 'room: ' . $res['room_number']);
            Flash::success('Guest checked in – room ' . $res['room_number'] . ' is now occupied.');

        } elseif ($action === 'out' && $res['status'] === 'checked_in') {
            Reservation::updateStatus($id, 'checked_out');
            Room::updateStatus($res['room_id'], 'available');
            Audit::log('check_out', 'reservation', $id, 'room: ' . $res['room_number']);
            Flash::success('Guest checked out – room ' . $res['room_number'] . ' is now available.');

        } elseif ($action === 'noshow' && $res['status'] === 'confirmed') {
            Reservation::updateStatus($id, 'no_show');
            Audit::log('no_show', 'reservation', $id);
            Flash::success('Reservation marked as no-show.');

        } else {
            Flash::error('Invalid action for the current reservation status.');
        }

        redirect('/staff');
    }

    /**
     * POST /staff/pay – record a payment for a reservation.
     *
     * WHY balance check is in the Model: Payment::create() compares the
     * submitted amount against the remaining balance and throws an
     * InvalidArgumentException if it would be exceeded.
     */
    public function pay(array $params): void
    {
        Auth::require('receptionist', 'admin');
        Csrf::verify();

        $id     = (int)($_POST['id']     ?? 0);
        $amount = $_POST['amount']       ?? '';
        $method = $_POST['method']       ?? '';
        $ref    = trim($_POST['ref']     ?? '');

        $v = new Validator(['amount' => $amount, 'method' => $method]);
        $v->required('amount')->positiveAmount('amount')
          ->required('method')->inList('method', ['cash', 'card', 'bank_transfer'], 'Payment method');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/staff');
        }

        try {
            $payId = Payment::create([
                'reservation_id' => $id,
                'amount'         => (float)$amount,
                'method'         => $method,
                'reference'      => $ref ?: null,
                'recorded_by'    => Auth::id(),
            ]);
            Audit::log('payment', 'reservation', $id, "$method $amount");
            Flash::success('Payment of ' . money((float)$amount) . ' recorded.');
        } catch (\InvalidArgumentException $e) {
            Flash::error($e->getMessage());
        }

        redirect('/staff');
    }

    /** GET /staff/invoice/{id} – printable invoice for a reservation. */
    public function invoice(array $params): void
    {
        Auth::require('receptionist', 'admin');

        $res = Reservation::findById((int)$params['id']);
        if (!$res) {
            http_response_code(404);
            View::render('errors.404');
            return;
        }

        $payments   = Payment::findByReservation($res['id']);
        $paid       = Payment::totalPaid($res['id']);
        $payStatus  = Payment::statusLabel($paid, (float)$res['total_amount']);
        $balance    = max(0.0, (float)$res['total_amount'] - $paid);
        $nights     = Reservation::nights($res['check_in'], $res['check_out']);
        $baseAmount = $nights * (float)$res['base_price'];
        $taxAmount  = round($baseAmount * TAX_RATE, 2);

        // The invoice is a standalone printable page – skip the layout
        View::render('staff.invoice', compact(
            'res', 'payments', 'paid', 'payStatus', 'balance',
            'nights', 'baseAmount', 'taxAmount'
        ), false);
    }
}
