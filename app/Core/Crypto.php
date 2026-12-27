<?php

declare(strict_types=1);

namespace App\Core;

/** Encrypts secrets at rest and keys the hashes of one-time codes. */
final class Crypto
{
    public static function key(string $context): string
    {
        $hex = Env::get('APP_KEY');
        if (!preg_match('/^[0-9a-f]{64}$/i', $hex)) {
            throw new \RuntimeException('APP_KEY must be 64 hex characters. See .env.example.');
        }
        return hash_hmac('sha256', $context, (string) hex2bin($hex), true);
    }

    /** AES-256-GCM through OpenSSL, which every host has because HTTPS and SMTP need it too. */
    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(12);
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key('settings'), OPENSSL_RAW_DATA, $nonce, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('OpenSSL could not encrypt a setting.');
        }
        return 'v2:' . base64_encode($nonce . $tag . $cipher);
    }

    public static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, 'v2:')) {
            return self::decryptSodium($stored);
        }
        $raw = (string) base64_decode(substr($stored, 3), true);
        if (strlen($raw) < 28) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key('settings'), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? '' : $plain;
    }

    /** Reads values saved by the first version of the store. */
    private static function decryptSodium(string $stored): string
    {
        $raw = (string) base64_decode($stored, true);
        if (!function_exists('sodium_crypto_secretbox_open') || strlen($raw) <= 24) {
            return '';
        }
        $plain = sodium_crypto_secretbox_open(substr($raw, 24), substr($raw, 0, 24), self::key('settings'));
        return $plain === false ? '' : $plain;
    }

    public static function hash(string $value, string $context): string
    {
        return hash_hmac('sha256', $value, self::key($context));
    }
}
