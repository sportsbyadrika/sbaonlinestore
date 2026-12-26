<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;

final class Stock
{
    /** The only place stock changes. Call inside a transaction; the row lock prevents overselling. */
    public static function change(int $variantId, int $by, string $reason, ?int $userId): int
    {
        $variant = Database::one(
            'SELECT v.stock, p.name, v.size, v.colour FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.id = ? FOR UPDATE',
            [$variantId]
        );
        if ($variant === null) {
            throw new UserError('That item no longer exists.');
        }
        $balance = (int) $variant['stock'] + $by;
        if ($balance < 0) {
            throw new UserError("Only {$variant['stock']} of \"{$variant['name']}\" left in stock.");
        }
        Database::run('UPDATE product_variants SET stock = ? WHERE id = ?', [$balance, $variantId]);
        Database::insert('stock_movements', [
            'variant_id' => $variantId, 'change_qty' => $by, 'balance' => $balance,
            'reason' => mb_substr($reason, 0, 190), 'user_id' => $userId,
        ]);
        return $balance;
    }
}
