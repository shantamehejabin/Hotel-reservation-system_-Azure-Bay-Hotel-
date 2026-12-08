<?php
namespace App\Controllers;

use App\Core\{Auth, Csrf, Flash, View, Validator, Audit};
use App\Models\User;

/**
 * AdminUserController – manage staff and customer accounts.
 *
 * WHY this controller exists: The admin needs to create receptionist accounts
 * (staff cannot self-register – that would be a security hole) and to
 * activate/deactivate any user without deleting their data.
 */
class AdminUserController
{
    /** GET /admin/users – list all users */
    public function index(array $params): void
    {
        Auth::require('admin');
        $users = User::findAll();
        View::render('admin.users', compact('users'));
    }

    /** POST /admin/users – create a new staff user */
    public function store(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $v = new Validator($_POST);
        $v->required('name',     'Full name')->name('name')
          ->required('email',    'Email')->email('email')
          ->required('phone',    'Phone')->phone('phone')
          ->required('password', 'Password')->password('password')
          ->required('role',     'Role')->inList('role', ['receptionist', 'customer', 'admin'], 'Role');

        if ($v->fails()) {
            Flash::error(implode(' ', $v->allErrors()));
            redirect('/admin/users');
        }

        if (User::findByEmail($_POST['email'])) {
            Flash::error('That email is already registered.');
            redirect('/admin/users');
        }

        $id = User::create([
            'full_name' => trim($_POST['name']),
            'email'     => trim($_POST['email']),
            'phone'     => trim($_POST['phone']),
            'password'  => $_POST['password'],
            'role'      => $_POST['role'],
        ]);

        Audit::log('user_create', 'user', $id, 'role: ' . $_POST['role']);
        Flash::success('User account created.');
        redirect('/admin/users');
    }

    /** POST /admin/users/{id}/toggle – activate or deactivate an account */
    public function toggle(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $id   = (int)$params['id'];
        $user = User::findById($id);

        if (!$user) {
            Flash::error('User not found.');
            redirect('/admin/users');
        }

        // Prevent admins from deactivating their own account
        if ($id === Auth::id()) {
            Flash::error('You cannot deactivate your own account.');
            redirect('/admin/users');
        }

        $newState = $user['is_active'] ? 0 : 1;
        User::setActive($id, (bool)$newState);

        Audit::log(
            $newState ? 'user_activate' : 'user_deactivate',
            'user', $id,
            $user['email']
        );

        Flash::success('User ' . ($newState ? 'activated' : 'deactivated') . '.');
        redirect('/admin/users');
    }

    /** POST /admin/users/{id}/role – change a user's role */
    public function updateRole(array $params): void
    {
        Auth::require('admin');
        Csrf::verify();

        $id   = (int)$params['id'];
        $role = $_POST['role'] ?? '';

        $allowed = ['customer', 'receptionist', 'admin'];
        if (!in_array($role, $allowed, true)) {
            Flash::error('Invalid role.');
            redirect('/admin/users');
        }

        if ($id === Auth::id()) {
            Flash::error('You cannot change your own role.');
            redirect('/admin/users');
        }

        User::updateRole($id, $role);
        Audit::log('user_role_change', 'user', $id, 'role → ' . $role);
        Flash::success('User role updated.');
        redirect('/admin/users');
    }
}
