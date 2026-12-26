<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\View;
use App\Services\Auth;
use App\Services\Cart;
use App\Services\Messenger;
use App\Services\Orders;
use App\Services\Otp;
use App\Services\Settings;

final class AccountController
{
    public function profile(): void
    {
        View::show('account/profile', [
            'user' => Auth::user(),
            'cart' => Cart::contents(Auth::id()),
            'recent' => $this->orderList('', 1, 3)['rows'],
            'title' => 'Your account',
        ]);
    }

    public function saveName(): void
    {
        $name = input('name');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            back_with_errors('/account', ['name' => 'Enter your name.']);
        }
        Database::update('users', ['name' => $name], Auth::id());
        Session::flash('success', 'Your name has been updated.');
        redirect('/account');
    }

    public function savePassword(): void
    {
        $this->confirmPassword('current_password');
        $password = (string) ($_POST['password'] ?? '');
        if ($error = Auth::passwordError($password)) {
            back_with_errors('/account', ['password' => $error]);
        }
        Auth::setPassword(Auth::id(), $password, true);
        Session::flash('success', 'Password changed. Other devices have been signed out.');
        redirect('/account');
    }

    /** A new email or mobile only takes effect once its owner proves they can read the code. */
    public function changeContact(): void
    {
        $type = input('type') === 'mobile' ? 'mobile' : 'email';
        $this->confirmPassword('contact_password');
        $value = $type === 'email' ? mb_strtolower(input('value')) : (normalise_mobile(input('value')) ?? '');
        if ($value === '' || $type === 'email' && (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 190)) {
            back_with_errors('/account', ['value' => $type === 'email' ? 'Enter a valid email address.' : 'Enter a valid mobile number.']);
        }
        if (Database::value("SELECT 1 FROM users WHERE $type = ? AND id <> ?", [$value, Auth::id()])) {
            back_with_errors('/account', ['value' => 'That is already used by another account.']);
        }
        if ($type === 'mobile' && !Settings::mobileOtpEnabled()) {
            $this->applyContact('mobile', $value, false);
        }
        Session::set('contact_change', ['type' => $type, 'value' => $value]);
        $type === 'email' ? Otp::sendEmail('contact', $value) : Otp::sendSms('contact', $value);
        redirect('/account/contact/verify');
    }

    public function verifyContactForm(): void
    {
        $change = Session::get('contact_change') ?? redirect('/account');
        View::show('account/verify-contact', ['change' => $change, 'title' => 'Enter your code']);
    }

    public function verifyContact(): void
    {
        $change = Session::get('contact_change') ?? redirect('/account');
        RateLimiter::hit('verify', client_ip(), 40, 3600);
        if (!Otp::verify('contact', $change['value'], input('code'))) {
            back_with_errors('/account/contact/verify', ['code' => 'That code is wrong or has expired.']);
        }
        Otp::forget('contact', $change['value']);
        Session::pull('contact_change');
        $this->applyContact($change['type'], $change['value'], true);
    }

    public function orders(): void
    {
        $q = mb_substr(input('q'), 0, 100);
        View::show('account/orders', ['result' => $this->orderList($q, input_int('page', 1), 10), 'q' => $q, 'title' => 'Your orders']);
    }

    public function order(string $number): void
    {
        View::show('account/order', ['order' => Orders::details($this->findOrder($number)), 'title' => 'Order ' . $number]);
    }

    public function cancelOrder(string $number): void
    {
        $order = $this->findOrder($number);
        $reason = mb_substr(input('reason'), 0, 300);
        Orders::changeStatus((int) $order['id'], 'cancelled', 'Cancelled by customer' . ($reason !== '' ? ": $reason" : ''), Auth::id(), byCustomer: true);
        Session::flash('success', 'Your order has been cancelled.');
        redirect('/account/orders/' . $number);
    }

    public function addresses(): void
    {
        $this->addressPage(null);
    }

    public function editAddress(int $id): void
    {
        $this->addressPage(Database::one('SELECT * FROM addresses WHERE id = ? AND user_id = ?', [$id, Auth::id()]) ?? throw new HttpException(404));
    }

    public function saveAddress(): void
    {
        $id = input_int('id');
        $toCheckout = input('next') === 'checkout';
        $form = '/account/addresses' . ($id ? "/$id" : '') . ($toCheckout ? '?next=checkout' : '');
        $rules = ['name' => [100, 'Enter the receiver\'s name.'], 'line1' => [190, 'Enter the house and street.'], 'city' => [100, 'Enter the town or city.'], 'state' => [100, 'Enter the state.']];
        $data = ['line2' => mb_substr(input('line2'), 0, 190)];
        $errors = [];
        foreach ($rules as $field => [$max, $message]) {
            $data[$field] = input($field);
            if ($data[$field] === '' || mb_strlen($data[$field]) > $max) {
                $errors[$field] = $message;
            }
        }
        $data['mobile'] = normalise_mobile(input('mobile'));
        if ($data['mobile'] === null) {
            $errors['mobile'] = 'Enter a valid mobile number.';
        }
        $data['postcode'] = strtoupper(input('postcode'));
        if (!preg_match(setting('country_code') === '91' ? '/^[1-9]\d{5}$/' : '/^[A-Z0-9 \-]{3,12}$/', $data['postcode'])) {
            $errors['postcode'] = 'Enter a valid PIN code.';
        }
        if ($errors) {
            back_with_errors($form, $errors);
        }
        if ($id && !Database::value('SELECT 1 FROM addresses WHERE id = ? AND user_id = ?', [$id, Auth::id()])) {
            throw new HttpException(404);
        }
        $count = (int) Database::value('SELECT COUNT(*) FROM addresses WHERE user_id = ?', [Auth::id()]);
        if (!$id && $count >= 20) {
            back_with_errors($form, ['name' => 'You can save up to 20 addresses. Please delete one first.']);
        }
        Database::transaction(static function () use ($id, $data, $count): void {
            if ($count === 0 || input('is_default') === '1') {
                Database::run('UPDATE addresses SET is_default = 0 WHERE user_id = ?', [Auth::id()]);
                $data['is_default'] = 1;
            }
            $id ? Database::update('addresses', $data, $id) : Database::insert('addresses', $data + ['user_id' => Auth::id()]);
        });
        Session::flash('success', 'Address saved.');
        redirect($toCheckout ? '/checkout' : '/account/addresses');
    }

    public function deleteAddress(int $id): void
    {
        Database::run('DELETE FROM addresses WHERE id = ? AND user_id = ?', [$id, Auth::id()]);
        Session::flash('success', 'Address deleted.');
        redirect('/account/addresses');
    }

    private function addressPage(?array $address): void
    {
        View::show('account/addresses', [
            'addresses' => Database::all('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC', [Auth::id()]),
            'editing' => $address,
            'next' => input('next') === 'checkout' ? 'checkout' : '',
            'title' => 'Your addresses',
        ]);
    }

    private function orderList(string $q, int $page, int $perPage): array
    {
        $from = 'FROM orders o WHERE o.user_id = ?';
        $params = [Auth::id()];
        if ($q !== '') {
            $from .= ' AND (o.order_number LIKE ? OR EXISTS (SELECT 1 FROM order_items oi WHERE oi.order_id = o.id AND oi.product_name LIKE ?))';
            array_push($params, Database::like($q), Database::like($q));
        }
        return Database::paginate(
            "o.*, (SELECT GROUP_CONCAT(CONCAT(oi.product_name, ' x ', oi.quantity) ORDER BY oi.id SEPARATOR ', ') FROM order_items oi WHERE oi.order_id = o.id) AS item_names",
            $from,
            $params,
            'o.id DESC',
            $page,
            $perPage
        );
    }

    /** Looking up by owner as well as number means nobody can open someone else's order. */
    private function findOrder(string $number): array
    {
        return Database::one('SELECT * FROM orders WHERE order_number = ? AND user_id = ?', [$number, Auth::id()]) ?? throw new HttpException(404);
    }

    private function confirmPassword(string $field): void
    {
        RateLimiter::hit('confirm-password', (string) Auth::id(), 10, 900);
        if (!password_verify((string) ($_POST[$field] ?? ''), Auth::user()['password_hash'])) {
            back_with_errors('/account', [$field => 'That is not your current password.']);
        }
        RateLimiter::clear('confirm-password', (string) Auth::id());
    }

    private function applyContact(string $type, string $value, bool $verified): never
    {
        $user = Auth::user();
        try {
            Database::update('users', [$type => $value, "{$type}_verified_at" => $verified ? date('Y-m-d H:i:s') : null], Auth::id());
        } catch (\PDOException $e) {
            if (!Database::isDuplicate($e)) {
                throw $e;
            }
            back_with_errors('/account', ['value' => 'That is already used by another account.']);
        }
        Messenger::tryEmail($user['email'], 'Your account details were changed', "Hello {$user['name']},\n\nThe $type on your account was changed. If this was not you, contact us straight away.");
        Session::flash('success', $type === 'email' ? 'Your email has been updated.' : 'Your mobile number has been updated.');
        redirect('/account');
    }
}
