<?php

declare(strict_types=1);

use App\Core\Env;
use App\Core\Session;
use App\Core\View;
use App\Services\Settings;

/** Escapes for HTML text and quoted attributes. Every value printed in a view goes through this. */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/', array $query = []): string
{
    return Env::basePath() . '/' . ltrim($path, '/') . ($query ? '?' . http_build_query($query) : '');
}

function absolute_url(string $path): string
{
    return rtrim(Env::get('APP_URL'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/' . $path;
    return url($path) . '?v=' . (is_file($file) ? filemtime($file) : '0');
}

/** Request path relative to the store's root, e.g. "/cart". */
function current_path(bool $withQuery = false): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = rawurldecode((string) (parse_url('http://x' . $uri, PHP_URL_PATH) ?: '/'));
    $base = Env::basePath();
    if ($base !== '' && str_starts_with($path, $base . '/')) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . trim($path, '/');
    $query = $withQuery ? (string) parse_url('http://x' . $uri, PHP_URL_QUERY) : '';
    return $path . ($query === '' ? '' : '?' . $query);
}

/** Redirects within the store only. */
function redirect(string $path): never
{
    if (!preg_match('#^/(?![/\\\\])[^\r\n]*$#', $path)) {
        $path = '/';
    }
    header('Location: ' . url($path), true, 303);
    exit;
}

/** Text input from POST (or GET); arrays and invalid UTF-8 become ''. */
function input(string $name, string $default = ''): string
{
    $value = $_POST[$name] ?? $_GET[$name] ?? $default;
    return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim(str_replace("\0", '', $value)) : '';
}

function input_int(string $name, int $default = 0): int
{
    $value = filter_var(input($name), FILTER_VALIDATE_INT);
    return $value === false ? $default : $value;
}

/** @return list<string> */
function input_list(string $name): array
{
    $value = $_POST[$name] ?? $_GET[$name] ?? [];
    if (!is_array($value)) {
        return [];
    }
    return array_values(array_filter($value, static fn ($v): bool => is_string($v) && $v !== '' && mb_check_encoding($v, 'UTF-8')));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Session::csrf()) . '">';
}

function old(string $name, string|int|null $default = ''): string
{
    return (string) ($_SESSION['old'][$name] ?? $default);
}

/** Sends the visitor back to a form with their input and per-field errors. */
function back_with_errors(string $path, array $errors): never
{
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = array_filter(
        $_POST,
        static fn ($v, $k): bool => is_string($v) && !str_contains((string) $k, 'password') && !str_contains((string) $k, '_token') && !str_contains((string) $k, 'code'),
        ARRAY_FILTER_USE_BOTH
    );
    redirect($path);
}

function field_error(string $name): string
{
    $message = $_SESSION['errors'][$name] ?? null;
    return $message ? '<p class="mt-1 text-sm text-red-700" role="alert">' . e($message) . '</p>' : '';
}

function setting(string $name): string
{
    return Settings::get($name);
}

function money(int|string|null $minor): string
{
    $minor = (int) $minor;
    $amount = number_format(abs($minor) / 100, 2);
    // Indian digit grouping: 1,23,456.00
    if (setting('currency_symbol') === '₹' && abs($minor) >= 10000000) {
        [$whole, $fraction] = explode('.', str_replace(',', '', $amount));
        $amount = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($whole, 0, -3)) . ',' . substr($whole, -3) . '.' . $fraction;
    }
    return ($minor < 0 ? '-' : '') . setting('currency_symbol') . $amount;
}

/** "149.50" => 14950. Returns null when it isn't a sensible amount. */
function parse_money(string $value): ?int
{
    $value = str_replace([',', ' '], '', $value);
    if (!preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $value, $m)) {
        return null;
    }
    return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
}

function money_input(int|string|null $minor): string
{
    return number_format((int) $minor / 100, 2, '.', '');
}

function slugify(string $text): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: '';
    $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii)), '-');
    return $slug === '' ? 'item-' . bin2hex(random_bytes(3)) : substr($slug, 0, 100);
}

/** Normalises to +<country><number>, or null if it can't be a mobile number. */
function normalise_mobile(string $value): ?string
{
    $international = str_starts_with(trim($value), '+');
    $digits = (string) preg_replace('/\D/', '', $value);
    $country = setting('country_code');
    if (!$international) {
        $digits = ltrim($digits, '0');
        if (strlen($digits) === 10) {
            $digits = $country . $digits;
        }
    }
    if ($country === '91' && str_starts_with($digits, '91') && !preg_match('/^91[6-9]\d{9}$/', $digits)) {
        return null;
    }
    return preg_match('/^[1-9]\d{9,14}$/', $digits) ? '+' . $digits : null;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function format_date(?string $value, bool $time = true): string
{
    return $value ? date($time ? 'd M Y, g:i a' : 'd M Y', (int) strtotime($value)) : '';
}

function variant_label(array $variant): string
{
    return implode(' / ', array_filter([$variant['size'] ?? '', $variant['colour'] ?? ''], static fn ($v): bool => $v !== ''));
}

function image_url(?string $path): string
{
    return url($path ?: 'assets/no-image.svg');
}

/** Minimal safe formatting for admin-written text: "## " headings, "- " lists, blank-line paragraphs. */
function rich_text(string $text): string
{
    $html = '';
    foreach (preg_split('/\R{2,}/', trim($text)) ?: [] as $block) {
        if (str_starts_with($block, '## ')) {
            [$heading, $rest] = array_pad(preg_split('/\R/', substr($block, 3), 2) ?: [], 2, '');
            $html .= '<h2>' . e($heading) . '</h2>';
            $block = (string) $rest;
        }
        if (trim($block) === '') {
            continue;
        }
        $lines = preg_split('/\R/', $block) ?: [];
        if (array_filter($lines, static fn (string $l): bool => !str_starts_with($l, '- ')) === []) {
            $html .= '<ul>' . implode('', array_map(static fn (string $l): string => '<li>' . e(substr($l, 2)) . '</li>', $lines)) . '</ul>';
        } else {
            $html .= '<p>' . nl2br(e($block)) . '</p>';
        }
    }
    return $html;
}

function partial(string $template, array $data = []): string
{
    return View::partial('partials/' . $template, $data);
}

/** Current query string with some values replaced (null removes one). */
function query_with(array $changes): string
{
    $query = array_filter(array_replace($_GET, $changes), static fn ($v): bool => $v !== null && $v !== '');
    return url(current_path(), $query);
}

function str_limit(string $text, int $length): string
{
    return mb_strlen($text) > $length ? mb_substr($text, 0, $length - 1) . '…' : $text;
}
