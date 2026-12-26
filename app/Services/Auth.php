<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Session;

final class Auth
{
    private const STAFF_IDLE_SECONDS = 3600;

    private static ?array $user = null;
    private static bool $loaded = false;

    /** Re-reads the account on every request, so blocking someone takes effect at once. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = Session::get('user_id');
        if ($id === null) {
            return null;
        }
        $user = Database::one('SELECT * FROM users WHERE id = ?', [$id]);
        $stale = $user === null || !$user['is_active'] || (int) $user['auth_version'] !== Session::get('auth_version');
        $idle = $user !== null && $user['role'] !== 'customer' && time() - (int) Session::get('last_seen', 0) > self::STAFF_IDLE_SECONDS;
        if ($stale || $idle) {
            Session::destroy();
            return null;
        }
        Session::set('last_seen', time());
        return self::$user = $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function isStaff(): bool
    {
        return in_array(self::user()['role'] ?? '', ['staff', 'admin'], true);
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    /** Checks an email-or-mobile login. Takes the same time whether or not the account exists. */
    public static function attempt(string $login, string $password): ?array
    {
        $mobile = str_contains($login, '@') ? null : normalise_mobile($login);
        $user = $mobile !== null
            ? Database::one('SELECT * FROM users WHERE mobile = ?', [$mobile])
            : Database::one('SELECT * FROM users WHERE email = ?', [mb_strtolower($login)]);
        $hash = $user['password_hash'] ?? '$2y$12$rrr4nSjvJuXHLh02.RQKIenIINpMu.zIX1ULcbq6lLFGiQk2AI6QW';
        $valid = password_verify($password, $hash);
        if (!$valid || $user === null || !$user['is_active']) {
            return null;
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT, self::hashOptions())) {
            Database::update('users', ['password_hash' => self::hash($password)], (int) $user['id']);
        }
        return $user;
    }

    public static function login(int $userId): void
    {
        $user = Database::one('SELECT id, auth_version FROM users WHERE id = ?', [$userId]);
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('auth_version', (int) $user['auth_version']);
        Session::set('last_seen', time());
        Database::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
        self::$loaded = false;
        self::$user = null;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$loaded = true;
        self::$user = null;
    }

    /** Sets a new password and signs out every session, then keeps this one if asked. */
    public static function setPassword(int $userId, string $password, bool $keepThisSession): void
    {
        Database::run('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?', [self::hash($password), $userId]);
        if ($keepThisSession) {
            self::login($userId);
        }
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT, self::hashOptions());
    }

    public static function passwordError(string $password): ?string
    {
        if (mb_strlen($password) < 8) {
            return 'Use at least 8 characters.';
        }
        // bcrypt silently ignores everything after 72 bytes.
        if (strlen($password) > 72) {
            return 'Use at most 72 characters.';
        }
        if (!preg_match('/\pL/u', $password) || !preg_match('/[\d\W_]/u', $password)) {
            return 'Use letters together with at least one number or symbol.';
        }
        return null;
    }

    private static function hashOptions(): array
    {
        return ['cost' => 12];
    }
}
