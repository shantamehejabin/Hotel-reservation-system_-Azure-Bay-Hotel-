<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator, Audit, Session};
use App\Models\{Reservation, Payment, User};

/**
 * AccountController – customer's own reservations, profile, and password.
 */
class AccountController
{
    /** GET /account – list this customer's reservations. */
    public function index(array $params): void
    {
        Auth::require();
        $reservations = Reservation::findByUser(Auth::id());

        // Attach payment info to each reservation for status display
        foreach ($reservations as &$res) {
            $paid              = Payment::totalPaid($res['id']);
            $res['paid']       = $paid;
            $res['balance']    = max(0.0, (float)$res['total_amount'] - $paid);
            $res['pay_status'] = Payment::statusLabel($paid, (float)$res['total_amount']);
        }
        unset($res);

        View::render('account.index', compact('reservations'));
    }

    /** GET /account/profile – view and edit profile + password. */
    public function profile(array $params): void
    {
        Auth::require();
        $profile = User::findById(Auth::id());
        View::render('account.profile', compact('profile'));
    }

    /** POST /account/profile – update full name and phone number. */
    public function updateProfile(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $v = new Validator($_POST);
        $v->required('name', 'Full name')->name('name')
          ->required('phone', 'Phone')->phone('phone');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/account/profile');
        }

        $name  = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        User::updateProfile(Auth::id(), $name, $phone);

        // Keep session display name in sync
        $sessionUser = Auth::user();
        if ($sessionUser) {
            $sessionUser['name'] = $name;
            Session::set('_user', $sessionUser);
        }

        Audit::log('profile_update', 'user', Auth::id());
        Flash::success('Profile updated.');
        redirect('/account/profile');
    }

    /** POST /account/password – change password after verifying current password. */
    public function changePassword(array $params): void
    {
        Auth::require();
        Csrf::verify();

        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $user = User::findById(Auth::id());
        if (!$user || !password_verify($current, $user['password_hash'])) {
            Flash::error('Current password is incorrect.');
            redirect('/account/profile');
        }

        if ($newPass !== $confirm) {
            Flash::error('New password and confirmation do not match.');
            redirect('/account/profile');
        }

        $v = new Validator(['password' => $newPass]);
        $v->required('password', 'New password')->password('password');
        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/account/profile');
        }

        User::updatePassword(Auth::id(), $newPass);
        Audit::log('password_change', 'user', Auth::id());
        Flash::success('Password updated successfully.');
        redirect('/account/profile');
    }
}
