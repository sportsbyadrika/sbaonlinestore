<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    /** @var array<string,string> */
    private static array $values = [];

    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }
        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (strlen($value) >= 2 && $value[0] === '"' && $value[-1] === '"') {
                $value = stripcslashes(substr($value, 1, -1));
            }
            self::$values[trim($name)] = $value;
        }
    }

    public static function get(string $name, string $default = ''): string
    {
        $value = self::$values[$name] ?? getenv($name);
        return $value === false || $value === '' ? $default : $value;
    }

    public static function isLocal(): bool
    {
        return self::get('APP_ENV', 'production') === 'local';
    }

    /** Messages go to a log file instead of being sent. Never possible in production. */
    public static function logsMessages(): bool
    {
        return self::isLocal() && self::get('MESSAGE_DRIVER') === 'log';
    }

    public static function isHttps(): bool
    {
        return str_starts_with(self::get('APP_URL'), 'https://');
    }

    /** Path part of APP_URL, so the store also works from a sub-folder. */
    public static function basePath(): string
    {
        return rtrim((string) parse_url(self::get('APP_URL'), PHP_URL_PATH), '/');
    }
}
