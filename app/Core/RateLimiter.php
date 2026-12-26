<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    /** Counts one hit and stops the request with a friendly message once over the limit. */
    public static function hit(string $action, string $subject, int $max, int $seconds): void
    {
        $id = self::id($action, $subject);
        Database::run(
            'INSERT INTO rate_limits (id, hits, resets_at) VALUES (?, 1, NOW() + INTERVAL ? SECOND)
             ON DUPLICATE KEY UPDATE
                hits = IF(resets_at <= NOW(), 1, hits + 1),
                resets_at = IF(resets_at <= NOW(), VALUES(resets_at), resets_at)',
            [$id, $seconds]
        );
        $row = Database::one('SELECT hits, TIMESTAMPDIFF(SECOND, NOW(), resets_at) AS wait FROM rate_limits WHERE id = ?', [$id]);
        if ($row && (int) $row['hits'] > $max) {
            $minutes = max(1, (int) ceil((int) $row['wait'] / 60));
            throw new UserError("Too many attempts. Please try again in $minutes minute" . ($minutes === 1 ? '' : 's') . '.');
        }
        if (random_int(1, 200) === 1) {
            Database::run('DELETE FROM rate_limits WHERE resets_at < NOW()');
        }
    }

    public static function clear(string $action, string $subject): void
    {
        Database::run('DELETE FROM rate_limits WHERE id = ?', [self::id($action, $subject)]);
    }

    private static function id(string $action, string $subject): string
    {
        return hash('sha256', $action . '|' . $subject);
    }
}
