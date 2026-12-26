<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Cart;
use App\Services\Otp;
use App\Services\Settings;

final class AuthController
{
    public function registerForm(): void
    {
        $this->guestsOnly();
        View::show('auth/register', ['title' => 'Create account']);
    }

    /** Nothing is saved to the users table until the codes are confirmed. */
    public function register(): void
    {
        $this->guestsOnly();
        RateLimiter::hit('register', client_ip(), 20, 3600);
        $name = input('name');
        $email = mb_strtolower(input('email'));
        $mobile = normalise_mobile(input('mobile'));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (Database::value('SELECT 1 FROM users WHERE email = ?', [$email])) {
            $errors['email'] = 'This email already has an account. Sign in or reset your password.';
        }
        if ($mobile === null) {
            $errors['mobile'] = 'Enter a valid mobile number.';
        } elseif (Database::value('SELECT 1 FROM users WHERE mobile = ?', [$mobile])) {
            $errors['mobile'] = 'This mobile number already has an account.';
        }
        if ($error = Auth::passwordError($password)) {
            $errors['password'] = $error;
        }
        if ($errors) {
            back_with_errors('/register', $errors);
        }
        Session::set('signup', [
            'name' => $name, 'email' => $email, 'mobile' => $mobile,
            'password_hash' => Auth::hash($password), 'needs_mobile' => Settings::mobileOtpEnabled(),
        ]);
        $this->sendSignupCodes();
        redirect('/verify');
    }

    public function verifyForm(): void
    {
        $this->guestsOnly();
        $signup = Session::get('signup') ?? redirect('/register');
        View::show('auth/verify', ['signup' => $signup, 'title' => 'Verify your details']);
    }

    public function verify(): void
    {
        $this->guestsOnly();
        $signup = Session::get('signup') ?? redirect('/register');
        RateLimiter::hit('verify', client_ip(), 40, 3600);
        $errors = [];
        // A code that was accepted stays accepted while the other one is being corrected.
        if (empty($signup['email_ok']) && !($signup['email_ok'] = Otp::verify('signup', $signup['email'], input('email_code')))) {
            $errors['email_code'] = 'That email code is wrong or has expired.';
        }
        if ($signup['needs_mobile'] && empty($signup['mobile_ok']) && !($signup['mobile_ok'] = Otp::verify('signup', $signup['mobile'], input('mobile_code')))) {
            $errors['mobile_code'] = 'That mobile code is wrong or has expired.';
        }
        Session::set('signup', $signup);
        if ($errors) {
            back_with_errors('/verify', $errors);
        }
        try {
            $id = Database::insert('users', [
                'name' => $signup['name'],
                'email' => $signup['email'],
                'mobile' => $signup['mobile'],
                'password_hash' => $signup['password_hash'],
                'email_verified_at' => date('Y-m-d H:i:s'),
                'mobile_verified_at' => $signup['needs_mobile'] ? date('Y-m-d H:i:s') : null,
            ]);
        } catch (\PDOException $e) {
            if (!Database::isDuplicate($e)) {
                throw $e;
            }
            Session::pull('signup');
            Session::flash('error', 'That email or mobile number was registered in the meantime. Please sign in.');
            redirect('/login');
        }
        Otp::forget('signup', $signup['email']);
        Otp::forget('signup', $signup['mobile']);
        Session::pull('signup');
        $this->finishLogin($id, 'Welcome, ' . $signup['name'] . '. Your account is ready.');
    }

    public function resend(): void
    {
        $this->guestsOnly();
        if (!Session::get('signup')) {
            redirect('/register');
        }
        $this->sendSignupCodes();
        Session::flash('success', 'We have sent a new code.');
        redirect('/verify');
    }

    public function loginForm(): void
    {
        $this->guestsOnly();
        $admin = current_path() === '/admin/login';
        View::show('auth/login', ['admin' => $admin, 'title' => $admin ? 'Admin sign in' : 'Sign in']);
    }

    public function login(): void
    {
        $this->guestsOnly();
        $login = mb_strtolower(input('login'));
        RateLimiter::hit('login-ip', client_ip(), 40, 900);
        RateLimiter::hit('login', $login . '|' . client_ip(), 8, 900);
        RateLimiter::hit('login-account', $login, 60, 3600);
        $user = Auth::attempt($login, (string) ($_POST['password'] ?? ''));
        $form = input('admin') === '1' ? '/admin/login' : '/login';
        if ($user === null) {
            back_with_errors($form, ['login' => 'Those details do not match an active account.']);
        }
        RateLimiter::clear('login', $login . '|' . client_ip());
        $this->finishLogin((int) $user['id'], null);
    }

    public function logout(): void
    {
        Auth::logout();
        Session::flash('success', 'You are signed out.');
        redirect('/');
    }

    public function forgotForm(): void
    {
        $this->guestsOnly();
        View::show('auth/forgot', ['title' => 'Forgot password']);
    }

    /** Gives the same answer whether or not the email has an account. */
    public function forgot(): void
    {
        $this->guestsOnly();
        $email = mb_strtolower(input('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            back_with_errors('/forgot-password', ['email' => 'Enter a valid email address.']);
        }
        RateLimiter::hit('forgot-ip', client_ip(), 15, 3600);
        RateLimiter::hit('forgot', $email, 4, 3600);
        if (Database::value('SELECT 1 FROM users WHERE email = ? AND is_active = 1', [$email])) {
            try {
                Otp::sendEmail('reset', $email);
            } catch (UserError) {
                // Already logged. Reporting it here would reveal that the account exists.
            }
        }
        Session::set('reset_email', $email);
        redirect('/reset-password');
    }

    public function resetForm(): void
    {
        $this->guestsOnly();
        $email = Session::get('reset_email') ?? redirect('/forgot-password');
        View::show('auth/reset', ['email' => $email, 'title' => 'Set a new password']);
    }

    public function reset(): void
    {
        $this->guestsOnly();
        $email = Session::get('reset_email') ?? redirect('/forgot-password');
        RateLimiter::hit('verify', client_ip(), 40, 3600);
        $password = (string) ($_POST['password'] ?? '');
        if ($error = Auth::passwordError($password)) {
            back_with_errors('/reset-password', ['password' => $error]);
        }
        $user = Database::one('SELECT id FROM users WHERE email = ? AND is_active = 1', [$email]);
        if (!Otp::verify('reset', $email, input('code')) || $user === null) {
            back_with_errors('/reset-password', ['code' => 'That code is wrong or has expired.']);
        }
        Otp::forget('reset', $email);
        Auth::setPassword((int) $user['id'], $password, false);
        Session::pull('reset_email');
        Session::flash('success', 'Your password has been changed. Please sign in.');
        redirect('/login');
    }

    private function sendSignupCodes(): void
    {
        $signup = Session::get('signup');
        if (empty($signup['email_ok'])) {
            Otp::sendEmail('signup', $signup['email']);
        }
        if ($signup['needs_mobile'] && empty($signup['mobile_ok'])) {
            Otp::sendSms('signup', $signup['mobile']);
        }
    }

    private function finishLogin(int $userId, ?string $welcome): never
    {
        $intended = Session::pull('intended');
        $pending = Session::pull('pending_cart');
        Auth::login($userId);
        if ($welcome !== null) {
            Session::flash('success', $welcome);
        }
        if (Auth::isStaff()) {
            Audit::log('Signed in');
        }
        if ($pending) {
            try {
                Cart::add($userId, $pending['variant_id'], $pending['quantity']);
                Session::flash('success', 'Your item is in the cart.');
            } catch (UserError $e) {
                Session::flash('error', $e->getMessage());
            }
            redirect($pending['buy_now'] ? '/checkout' : '/cart');
        }
        redirect($intended ?? (Auth::isStaff() ? '/admin' : '/'));
    }

    private function guestsOnly(): void
    {
        if (Auth::check()) {
            redirect(Auth::isStaff() ? '/admin' : '/account');
        }
    }
}
