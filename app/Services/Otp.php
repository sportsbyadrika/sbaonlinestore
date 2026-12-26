<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;
use App\Core\RateLimiter;

/** One-time codes. Only a keyed hash is stored; each code allows 5 tries and lasts 10 minutes. */
final class Otp
{
    public const MINUTES = 10;
    private const MAX_ATTEMPTS = 5;

    public static function sendEmail(string $purpose, string $email): void
    {
        $code = self::issue($purpose, $email);
        Messenger::orFail(static fn () => Messenger::email(
            $email,
            $code . ' is your ' . setting('store_name') . ' verification code',
            "Your verification code is $code\n\nIt is valid for " . self::MINUTES . " minutes. Never share this code with anyone.\nIf you did not ask for it, you can ignore this email."
        ));
    }

    public static function sendSms(string $purpose, string $mobile): void
    {
        $code = self::issue($purpose, $mobile);
        Messenger::orFail(static fn () => Messenger::smsCode($mobile, $code));
    }

    /** Counts the try before comparing, so parallel guesses can't get extra attempts. */
    public static function verify(string $purpose, string $destination, string $code): bool
    {
        $counted = Database::run(
            'UPDATE otp_codes SET attempts = attempts + 1 WHERE purpose = ? AND destination = ? AND attempts < ? AND expires_at > NOW()',
            [$purpose, $destination, self::MAX_ATTEMPTS]
        );
        if ($counted->rowCount() !== 1) {
            return false;
        }
        $hash = (string) Database::value('SELECT code_hash FROM otp_codes WHERE purpose = ? AND destination = ?', [$purpose, $destination]);
        return hash_equals($hash, self::hash($purpose, $destination, $code));
    }

    public static function forget(string $purpose, string $destination): void
    {
        Database::run('DELETE FROM otp_codes WHERE purpose = ? AND destination = ?', [$purpose, $destination]);
    }

    private static function issue(string $purpose, string $destination): string
    {
        RateLimiter::hit('otp-send', $destination, 5, 3600);
        RateLimiter::hit('otp-send-ip', client_ip(), 20, 3600);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Database::run(
            'INSERT INTO otp_codes (purpose, destination, code_hash, expires_at) VALUES (?, ?, ?, NOW() + INTERVAL ? MINUTE)
             ON DUPLICATE KEY UPDATE code_hash = VALUES(code_hash), attempts = 0, expires_at = VALUES(expires_at)',
            [$purpose, $destination, self::hash($purpose, $destination, $code), self::MINUTES]
        );
        Database::run('DELETE FROM otp_codes WHERE expires_at < NOW() - INTERVAL 1 DAY');
        return $code;
    }

    private static function hash(string $purpose, string $destination, string $code): string
    {
        return Crypto::hash("$purpose|$destination|$code", 'otp');
    }
}
