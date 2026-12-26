<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class Audit
{
    public static function log(string $action, string $detail = ''): void
    {
        Database::insert('audit_logs', [
            'user_id' => Auth::id() ?: null,
            'action' => $action,
            'detail' => mb_substr($detail, 0, 500),
            'ip' => client_ip(),
        ]);
    }
}
