<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\UserError;
use PHPMailer\PHPMailer\PHPMailer;

/** Sends email through SMTP and SMS through whichever HTTP API the admin configured. */
final class Messenger
{
    public static function email(string $to, string $subject, string $body): void
    {
        if (Env::logsMessages()) {
            self::log('EMAIL', $to, "$subject\n$body");
            return;
        }
        if (setting('smtp_host') === '' || setting('mail_from') === '') {
            throw new \RuntimeException('SMTP is not configured in Admin > Settings > Messages.');
        }
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = setting('smtp_host');
        $mail->Port = Settings::int('smtp_port');
        $mail->SMTPAuth = setting('smtp_username') !== '';
        $mail->Username = setting('smtp_username');
        $mail->Password = setting('smtp_password');
        $mail->SMTPSecure = setting('smtp_security') === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 12;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom(setting('mail_from'), setting('store_name'));
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body = $body . "\n\n--\n" . setting('store_name') . "\n" . Env::get('APP_URL');
        $mail->send();
    }

    /** For notices that must never break the action that triggered them. */
    public static function tryEmail(string $to, string $subject, string $body): void
    {
        try {
            self::email($to, $subject, $body);
        } catch (\Throwable $e) {
            error_log('Email not sent: ' . $e->getMessage());
        }
    }

    public static function smsCode(string $mobile, string $code): void
    {
        if (Env::logsMessages()) {
            self::log('SMS', $mobile, "Your code is $code");
            return;
        }
        $url = setting('sms_url');
        if (!str_starts_with($url, 'https://')) {
            throw new \RuntimeException('The SMS API is not configured in Admin > Settings > Messages.');
        }
        $values = ['mobile' => ltrim($mobile, '+'), 'otp' => $code, 'store' => setting('store_name')];
        $isPost = setting('sms_method') !== 'GET';
        $json = setting('sms_format') === 'json';
        $url = self::fill($url, $values, 'rawurlencode');
        $headers = array_values(array_filter(array_map('trim', preg_split('/\R/', setting('sms_headers')) ?: [])));
        $handle = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_PROTOCOLS_STR => 'https',
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if ($isPost) {
            $headers[] = 'Content-Type: ' . ($json ? 'application/json' : 'application/x-www-form-urlencoded');
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = self::fill(
                setting('sms_body'),
                $values,
                $json ? static fn (string $v): string => substr((string) json_encode($v, JSON_UNESCAPED_UNICODE), 1, -1) : 'rawurlencode'
            );
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($handle, $options);
        $response = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        if ($response === false || $status < 200 || $status >= 300) {
            throw new \RuntimeException("SMS API failed (HTTP $status) " . curl_error($handle));
        }
        $expected = setting('sms_success_text');
        if ($expected !== '' && !str_contains((string) $response, $expected)) {
            throw new \RuntimeException('The SMS API answered, but without the expected success text.');
        }
    }

    /** Turns a delivery failure into something a visitor can act on; the cause goes to the log. */
    public static function orFail(callable $send): void
    {
        try {
            $send();
        } catch (\Throwable $e) {
            error_log('Message not sent: ' . $e->getMessage());
            throw new UserError('We could not send the verification code just now. Please try again later or contact us.');
        }
    }

    private static function fill(string $template, array $values, callable $escape): string
    {
        $pairs = [];
        foreach ($values as $name => $value) {
            $pairs['{' . $name . '}'] = $escape($value);
        }
        return strtr($template, $pairs);
    }

    private static function log(string $type, string $to, string $text): void
    {
        file_put_contents(BASE_PATH . '/storage/logs/messages.log', sprintf("[%s] %s to %s\n%s\n\n", date('c'), $type, $to, $text), FILE_APPEND | LOCK_EX);
    }
}
