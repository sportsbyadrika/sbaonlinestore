<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Crypto;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Images;
use App\Services\Messenger;
use App\Services\Settings;

final class SettingController
{
    /** tab => [title, intro, fields]; field => [label, type, help, choices] */
    public static function tabs(): array
    {
        return [
            'store' => ['Store', 'Name, logo and colours.', [
                'store_name' => ['Store name', 'text', 'Shown in the header and in emails.'],
                'store_title' => ['Browser title', 'text', 'Shown in the browser tab and in search results.'],
                'store_description' => ['Search description', 'text', 'One sentence for search engines.'],
                'store_logo' => ['Logo', 'image', 'Optional. Replaces the store name in the header.'],
                'theme' => ['Accent colour', 'select', '', Settings::THEMES],
                'currency_symbol' => ['Currency symbol', 'text', ''],
                'country_code' => ['Country calling code', 'digits', 'Added to 10-digit mobile numbers. 91 for India.'],
                'order_prefix' => ['Order number prefix', 'code', 'Up to 6 letters or numbers.'],
            ]],
            'home' => ['Home page and labels', 'Banner text and the wording of buttons.', [
                'announcement' => ['Announcement bar', 'text', 'Optional line at the very top.'],
                'hero_title' => ['Banner heading', 'text', ''],
                'hero_text' => ['Banner text', 'text', ''],
                'hero_button' => ['Banner button', 'text', ''],
                'hero_image' => ['Banner image', 'image', 'Optional.'],
                'label_search' => ['Search box hint', 'text', ''],
                'label_all' => ['"All products" label', 'text', ''],
                'label_featured' => ['"Featured" heading', 'text', ''],
                'label_new' => ['"New arrivals" heading', 'text', ''],
                'label_cart' => ['Cart label', 'text', ''],
                'label_add_to_cart' => ['"Add to cart" button', 'text', ''],
                'label_buy_now' => ['"Buy now" button', 'text', ''],
                'label_size' => ['Size label', 'text', 'For food use "Pack size", for clothing "Size".'],
                'label_colour' => ['Colour label', 'text', ''],
                'label_epayment' => ['Online payment label', 'text', 'Shown at checkout as "Coming soon".'],
            ]],
            'company' => ['Contact and company', 'Shown on the contact page, in the footer and on invoices.', [
                'contact_email' => ['Email', 'email', 'Also receives a notice for each new order.'],
                'contact_phone' => ['Phone', 'text', ''],
                'contact_whatsapp' => ['WhatsApp number', 'digits', 'With country code, digits only.'],
                'contact_hours' => ['Opening hours', 'text', ''],
                'contact_address' => ['Address', 'textarea', ''],
                'company_name' => ['Registered company name', 'text', ''],
                'company_registration' => ['Company registration number', 'text', ''],
                'company_gstin' => ['GSTIN', 'text', ''],
                'company_fssai' => ['FSSAI licence number', 'text', 'For food businesses.'],
            ]],
            'footer' => ['Footer', 'The links in each column come from Pages.', [
                'footer_about_title' => ['First column heading', 'text', ''],
                'footer_help_title' => ['Second column heading', 'text', ''],
                'footer_about' => ['Short text about the store', 'textarea', ''],
                'footer_copyright' => ['Copyright text', 'text', 'The year and company name are added for you.'],
                'social_facebook' => ['Facebook link', 'url', ''],
                'social_instagram' => ['Instagram link', 'url', ''],
                'social_youtube' => ['YouTube link', 'url', ''],
            ]],
            'delivery' => ['Delivery', 'Charges and limits.', [
                'shipping_fee' => ['Delivery charge', 'money', ''],
                'free_shipping_from' => ['Free delivery from', 'money', 'Order value. 0 means never free.'],
                'max_quantity' => ['Most of one item per order', 'number', ''],
                'delivery_note' => ['Delivery note', 'text', 'Shown on product pages, such as "Delivered in 3 to 5 days".'],
            ]],
            'messages' => ['Email and SMS', 'Email codes are always required at sign-up, so set up email first.', [
                'smtp_host' => ['SMTP server', 'text', ''],
                'smtp_port' => ['SMTP port', 'number', '587 for TLS, 465 for SSL.'],
                'smtp_security' => ['Security', 'select', '', ['tls' => 'TLS (STARTTLS)', 'ssl' => 'SSL']],
                'smtp_username' => ['SMTP username', 'text', ''],
                'smtp_password' => ['SMTP password', 'secret', ''],
                'mail_from' => ['Send emails from', 'email', ''],
                'mobile_otp_enabled' => ['Require a mobile code at sign-up', 'toggle', 'Turn this on once your SMS provider is set up below and tested.'],
                'sms_url' => ['SMS API address', 'secret', 'Must start with https://. You can use {mobile}, {otp} and {store}.'],
                'sms_method' => ['Method', 'select', '', ['POST' => 'POST', 'GET' => 'GET']],
                'sms_format' => ['Body format', 'select', '', ['json' => 'JSON', 'form' => 'Form']],
                'sms_headers' => ['Extra headers', 'secret-area', 'One per line, such as "authkey: abc123".'],
                'sms_body' => ['Body', 'secret-area', 'Such as {"mobile":"{mobile}","otp":"{otp}"}'],
                'sms_success_text' => ['Text that means success', 'text', 'Optional. Some providers report errors with a normal reply.'],
            ]],
        ];
    }

    public function index(): void
    {
        redirect('/admin/settings/store');
    }

    public function show(string $tab): void
    {
        $tabs = self::tabs();
        if (!isset($tabs[$tab])) {
            throw new HttpException(404);
        }
        View::show('admin/settings', ['tabs' => $tabs, 'tab' => $tab, 'title' => 'Settings'], 'admin');
    }

    public function save(string $tab): void
    {
        $fields = self::tabs()[$tab][2] ?? throw new HttpException(404);
        $values = [];
        $errors = [];
        foreach ($fields as $name => $field) {
            [$label, $type] = $field;
            if ($type === 'image') {
                continue;
            }
            $value = input($name);
            // Secrets are never shown, so an empty box means "keep what is saved".
            if (str_starts_with($type, 'secret')) {
                if ($value !== '') {
                    $values[$name] = $value;
                } elseif (input("clear_$name") === '1') {
                    $values[$name] = '';
                }
                continue;
            }
            $ok = match ($type) {
                'text' => mb_strlen($value) <= 255,
                'textarea' => mb_strlen($value) <= 2000,
                'email' => $value === '' || filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
                'url' => $value === '' || preg_match('#^https://\S+$#i', $value) && filter_var($value, FILTER_VALIDATE_URL),
                'digits' => (bool) preg_match('/^\d{0,15}$/', $value),
                'number' => (bool) preg_match('/^\d{1,5}$/', $value),
                'code' => (bool) preg_match('/^[A-Za-z0-9]{0,6}$/', $value),
                'money' => parse_money($value) !== null,
                'select' => isset($field[3][$value]),
                'toggle' => true,
            };
            if (!$ok) {
                $errors[$name] = "$label is not valid.";
            }
            $values[$name] = match ($type) {
                'money' => (string) parse_money($value),
                'toggle' => $value === '1' ? '1' : '0',
                'code' => strtoupper($value),
                default => $value,
            };
        }
        if (isset($values['store_name']) && $values['store_name'] === '') {
            $errors['store_name'] = 'Enter the store name.';
        }
        if (isset($values['country_code']) && $values['country_code'] === '') {
            $errors['country_code'] = 'Enter the country calling code.';
        }
        if (isset($values['sms_url']) && $values['sms_url'] !== '' && !str_starts_with($values['sms_url'], 'https://')) {
            $errors['sms_url'] = 'The SMS API address must start with https://.';
        }
        if (($values['mobile_otp_enabled'] ?? '0') === '1' && ($values['sms_url'] ?? setting('sms_url')) === '') {
            $errors['mobile_otp_enabled'] = 'Add the SMS API address before turning this on.';
        }
        if ($errors) {
            back_with_errors("/admin/settings/$tab", $errors);
        }
        if (array_intersect_key($values, array_flip(Settings::SECRET))) {
            try {
                Crypto::key('settings');
            } catch (\RuntimeException) {
                throw new UserError('Not saved: APP_KEY in the .env file is missing or not valid, so passwords can\'t be stored safely. Set it to an empty value (APP_KEY=) and run bin/install.php, which creates one.');
            }
        }
        $replaced = [];
        foreach ($fields as $name => $field) {
            if ($field[1] !== 'image') {
                continue;
            }
            $upload = Images::uploaded($name)[0] ?? null;
            if ($upload || input("clear_$name") === '1') {
                $replaced[] = setting($name);
                $values[$name] = $upload ? Images::store($upload, $name === 'store_logo' ? 480 : 1600) : '';
            }
        }
        Settings::save($values);
        array_map(Images::delete(...), $replaced);
        Audit::log('Settings changed', $tab);
        Session::flash('success', 'Settings saved.');
        redirect("/admin/settings/$tab");
    }

    /** Sends a real message to the signed-in admin and shows the provider's actual error. */
    public function test(): void
    {
        RateLimiter::hit('settings-test', (string) Auth::id(), 10, 600);
        $user = Auth::user();
        $sms = input('type') === 'sms';
        try {
            $sms
                ? Messenger::smsCode($user['mobile'], str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT))
                : Messenger::email($user['email'], 'Test email', 'Your store can send email.');
        } catch (\Throwable $e) {
            throw new UserError('Test failed: ' . str_limit($e->getMessage(), 300));
        }
        Session::flash('success', 'Test sent to ' . ($sms ? $user['mobile'] : $user['email']) . '. Check that it arrives.');
        redirect('/admin/settings/messages');
    }
}
