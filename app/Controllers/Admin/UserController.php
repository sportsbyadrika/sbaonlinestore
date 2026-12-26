<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Audit;
use App\Services\Auth;

final class UserController
{
    public const ROLES = ['customer' => 'Customer', 'staff' => 'Staff', 'admin' => 'Admin'];

    public function index(): void
    {
        $q = mb_substr(input('q'), 0, 100);
        $role = isset(self::ROLES[input('role')]) ? input('role') : '';
        $from = 'FROM users u WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $from .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.mobile LIKE ?)';
            array_push($params, ...array_fill(0, 3, Database::like($q)));
        }
        if ($role !== '') {
            $from .= ' AND u.role = ?';
            $params[] = $role;
        }
        View::show('admin/users', [
            'result' => Database::paginate(
                "u.id, u.name, u.email, u.mobile, u.role, u.is_active, u.created_at,
                 (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders,
                 (SELECT COALESCE(SUM(total), 0) FROM orders o WHERE o.user_id = u.id AND o.status NOT IN ('cancelled','returned')) AS spent",
                $from,
                $params,
                'u.id DESC',
                input_int('page', 1),
                25
            ),
            'q' => $q,
            'role' => $role,
            'title' => 'Users',
        ], 'admin');
    }

    public function create(): void
    {
        View::show('admin/user-new', ['title' => 'Add user'], 'admin');
    }

    public function store(): void
    {
        $email = mb_strtolower(input('email'));
        $mobile = normalise_mobile(input('mobile'));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen(input('name')) < 2 || mb_strlen(input('name')) > 100) {
            $errors['name'] = 'Enter a name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($mobile === null) {
            $errors['mobile'] = 'Enter a valid mobile number.';
        }
        if ($error = Auth::passwordError($password)) {
            $errors['password'] = $error;
        }
        if (!isset(self::ROLES[input('role')])) {
            $errors['role'] = 'Choose a role.';
        }
        if ($errors) {
            back_with_errors('/admin/users/new', $errors);
        }
        try {
            $id = Database::insert('users', [
                'name' => input('name'), 'email' => $email, 'mobile' => $mobile, 'role' => input('role'),
                'password_hash' => Auth::hash($password),
            ]);
        } catch (\PDOException $e) {
            if (!Database::isDuplicate($e)) {
                throw $e;
            }
            back_with_errors('/admin/users/new', ['email' => 'That email or mobile number already has an account.']);
        }
        Audit::log('User created', "$email as " . input('role'));
        Session::flash('success', 'User added.');
        redirect("/admin/users/$id");
    }

    public function show(int $id): void
    {
        $user = $this->find($id);
        View::show('admin/user', [
            'user' => $user,
            'orders' => Database::all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$id]),
            'addresses' => Database::all('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', [$id]),
            'title' => $user['name'],
        ], 'admin');
    }

    public function update(int $id): void
    {
        $user = $this->find($id);
        // Prevents an admin from locking themselves out, so one active admin always remains.
        if ($id === Auth::id()) {
            throw new UserError('You can\'t change your own role or access. Ask another admin.');
        }
        $role = isset(self::ROLES[input('role')]) ? input('role') : $user['role'];
        $active = input('is_active') === '1' ? 1 : 0;
        Database::run('UPDATE users SET role = ?, is_active = ?, auth_version = auth_version + 1 WHERE id = ?', [$role, $active, $id]);
        Audit::log('User updated', "{$user['email']}: role $role, " . ($active ? 'active' : 'blocked'));
        Session::flash('success', 'User updated. They have been signed out everywhere.');
        redirect("/admin/users/$id");
    }

    private function find(int $id): array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]) ?? throw new HttpException(404);
    }
}
