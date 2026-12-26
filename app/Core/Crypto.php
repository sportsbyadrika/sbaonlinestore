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

    public static function encrypt(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key('settings')));
    }

    public static function decrypt(string $stored): string
    {
        $raw = base64_decode($stored, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return '';
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key('settings'));
        return $plain === false ? '' : $plain;
    }

    public static function hash(string $value, string $context): string
    {
        return hash_hmac('sha256', $value, self::key($context));
    }
}
