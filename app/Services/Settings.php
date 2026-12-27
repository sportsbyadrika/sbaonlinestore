<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database;

final class Settings
{
    public const DEFAULTS = [
        // Store
        'store_name' => 'My Store',
        'store_title' => 'My Store - Online Shopping',
        'store_description' => 'Shop online with cash on delivery.',
        'store_logo' => '',
        'theme' => 'leaf',
        'currency_symbol' => '₹',
        'country_code' => '91',
        'order_prefix' => 'ORD',
        // Home page and labels
        'announcement' => '',
        'hero_title' => 'Welcome to our store',
        'hero_text' => 'Browse the full range and pay when it arrives.',
        'hero_button' => 'Shop now',
        'hero_image' => '',
        'label_search' => 'Search products',
        'label_all' => 'All products',
        'label_featured' => 'Featured products',
        'label_new' => 'New arrivals',
        'label_cart' => 'Cart',
        'label_add_to_cart' => 'Add to cart',
        'label_buy_now' => 'Buy now',
        'label_size' => 'Size',
        'label_colour' => 'Colour',
        'label_epayment' => 'Online payment (UPI, cards, net banking)',
        // Contact and company
        'contact_email' => '',
        'contact_phone' => '',
        'contact_whatsapp' => '',
        'contact_hours' => '',
        'contact_address' => '',
        'company_name' => '',
        'company_registration' => '',
        'company_gstin' => '',
        'company_fssai' => '',
        // Footer
        'footer_about_title' => 'Get to know us',
        'footer_help_title' => 'Let us help you',
        'footer_about' => '',
        'footer_copyright' => 'All rights reserved.',
        'social_facebook' => '',
        'social_instagram' => '',
        'social_youtube' => '',
        // Delivery
        'shipping_fee' => '5000',
        'free_shipping_from' => '99900',
        'max_quantity' => '10',
        'delivery_note' => '',
        // Messages
        'mobile_otp_enabled' => '0',
        'sms_url' => '',
        'sms_method' => 'POST',
        'sms_format' => 'json',
        'sms_headers' => '',
        'sms_body' => '',
        'sms_success_text' => '',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_security' => 'tls',
        'smtp_username' => '',
        'smtp_password' => '',
        'mail_from' => '',
    ];

    /** Stored encrypted, and never sent back to the browser. */
    public const SECRET = ['smtp_password', 'sms_headers', 'sms_body', 'sms_url'];

    public const THEMES = ['amber' => 'Amber', 'chilli' => 'Chilli red', 'leaf' => 'Leaf green', 'rose' => 'Rose', 'indigo' => 'Indigo'];

    /** @var array<string,string>|null */
    private static ?array $cache = null;

    public static function get(string $name): string
    {
        if (self::$cache === null) {
            self::$cache = Database::run('SELECT name, value FROM settings')->fetchAll(\PDO::FETCH_KEY_PAIR);
        }
        $value = self::$cache[$name] ?? null;
        if ($value === null) {
            return self::DEFAULTS[$name] ?? '';
        }
        return in_array($name, self::SECRET, true) && $value !== '' ? Crypto::decrypt($value) : $value;
    }

    public static function bool(string $name): bool
    {
        return self::get($name) === '1';
    }

    public static function int(string $name): int
    {
        return (int) self::get($name);
    }

    /** @param array<string,string> $values */
    public static function save(array $values): void
    {
        // Encrypt everything first, so a problem with the key never leaves settings half-saved.
        $rows = [];
        foreach ($values as $name => $value) {
            if (!array_key_exists($name, self::DEFAULTS)) {
                continue;
            }
            if (in_array($name, self::SECRET, true) && $value !== '') {
                $value = Crypto::encrypt($value);
            }
            $rows[$name] = $value;
        }
        foreach ($rows as $name => $value) {
            Database::run('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $value]);
        }
        self::$cache = null;
    }

    public static function mobileOtpEnabled(): bool
    {
        return self::bool('mobile_otp_enabled');
    }
}
