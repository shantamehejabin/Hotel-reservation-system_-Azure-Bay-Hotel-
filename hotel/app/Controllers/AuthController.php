<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator};
use App\Models\{User};

/**
 * AuthController – register, login, logout.
 *
 * WHY thin controller: Validation lives in Validator, DB access in User,
 * session management in Auth.  The controller just wires them together
 * and decides which view to show.
 */
class AuthController
{
    /** GET /login  – show the login form. */
    public function loginForm(array $params): void
    {
        if (Auth::check()) redirect('/');
        View::render('auth.login');
    }

    /**
     * POST /login – verify credentials and start the session.
     *
     * WHY we check is_locked before password_verify:
     *   password_verify is intentionally slow (bcrypt).  Checking the
     *   lock first avoids doing expensive hash work for locked accounts.
     */
    public function loginPost(array $params): void
    {
        Csrf::verify();

        $email    = trim($_POST['email']    ?? '');
        $password = trim($_POST['password'] ?? '');

        $user = User::findByEmail($email);

        if (!$user) {
            // No such email – give a generic message to prevent user enumeration
            Flash::error('Email or password is incorrect.');
            redirect('/login');
        }

        // Check if the account is currently locked
        if ($user['is_locked']) {
            Flash::error('Too many failed attempts. Account locked for 10 minutes.');
            redirect('/login');
        }

        if (!$user['is_active']) {
            Flash::error('Your account has been deactivated. Please contact us.');
            redirect('/login');
        }

        if (!password_verify($password, $user['password_hash'])) {
            User::recordFailedLogin($user['id']);
            Flash::error('Email or password is incorrect.');
            redirect('/login');
        }

        // ── Successful login ──────────────────────────────────────────────────
        // Reset any leftover lock state from a previous window that has since expired
        User::recordSuccessfulLogin($user['id']);
        Auth::login($user);

        \App\Core\Audit::log('login', 'user', $user['id'], 'email: ' . $email);

        // Role-based redirect
        redirect(match($user['role']) {
            'admin', 'receptionist' => '/staff',
            default                 => '/account',
        });
    }

    /** GET /register – show the registration form. */
    public function registerForm(array $params): void
    {
        if (Auth::check()) redirect('/');
        View::render('auth.register', ['errors' => [], 'old' => []]);
    }

    /** POST /register – validate and create a new customer account. */
    public function registerPost(array $params): void
    {
        Csrf::verify();

        $v = new Validator($_POST);
        $v->required('name',     'Full name')->name('name')
          ->required('email',    'Email')->email('email')
          ->required('phone',    'Phone')->phone('phone')
          ->required('password', 'Password')->password('password');

        if ($v->fails()) {
            View::render('auth.register', ['errors' => $v->errors(), 'old' => $_POST]);
            return;
        }

        // Check for duplicate email before INSERT (gives a nicer message)
        if (User::findByEmail($_POST['email'])) {
            View::render('auth.register', [
                'errors' => ['email' => 'That email address is already registered.'],
                'old'    => $_POST,
            ]);
            return;
        }

        $id = User::create([
            'full_name' => trim($_POST['name']),
            'email'     => trim($_POST['email']),
            'phone'     => trim($_POST['phone']),
            'password'  => $_POST['password'],
            'role'      => 'customer',
        ]);

        \App\Core\Audit::log('register', 'user', $id, 'email: ' . $_POST['email']);
        Flash::success('Account created! You can now log in.');
        redirect('/login');
    }

    /**
     * POST /logout – destroy the session.
     *
     * WHY POST (not GET): A GET logout can be triggered by an attacker
     * embedding <img src="/logout"> on another page (CSRF logout).
     * Requiring a POST with a CSRF token prevents this.
     */
    public function logout(array $params): void
    {
        Csrf::verify();
        \App\Core\Audit::log('logout', 'user', Auth::id());
        Auth::logout();
        Flash::info('You have been logged out.');
        redirect('/');
    }
}
