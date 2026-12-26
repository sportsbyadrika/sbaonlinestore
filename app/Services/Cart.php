<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;

final class Cart
{
    private const AVAILABLE = '(v.is_active = 1 AND p.is_active = 1 AND c.is_active = 1 AND (pc.id IS NULL OR pc.is_active = 1))';
    private const JOINS = 'JOIN products p ON p.id = v.product_id JOIN categories c ON c.id = p.category_id LEFT JOIN categories pc ON pc.id = c.parent_id';

    public static function count(int $userId): int
    {
        return (int) Database::value('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?', [$userId]);
    }

    /** @return array{items:list<array<string,mixed>>,subtotal:int,shipping:int,total:int,ready:bool} */
    public static function contents(int $userId): array
    {
        $items = Database::all(
            'SELECT ci.quantity, v.id AS variant_id, v.sku, v.size, v.colour, v.price, v.mrp, v.stock,
                    p.id AS product_id, p.name, p.slug, c.name AS category_name, ' . self::AVAILABLE . ' AS available,
                    (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image
             FROM cart_items ci JOIN product_variants v ON v.id = ci.variant_id ' . self::JOINS . '
             WHERE ci.user_id = ? ORDER BY ci.created_at, v.id',
            [$userId]
        );
        $subtotal = 0;
        $ready = $items !== [];
        foreach ($items as &$item) {
            $item['problem'] = match (true) {
                !$item['available'] => 'No longer available. Please remove it.',
                $item['stock'] < 1 => 'Out of stock. Please remove it.',
                $item['quantity'] > $item['stock'] => "Only {$item['stock']} left. Please reduce the quantity.",
                default => null,
            };
            $item['line_total'] = $item['price'] * $item['quantity'];
            if ($item['problem'] === null) {
                $subtotal += $item['line_total'];
            } else {
                $ready = false;
            }
        }
        unset($item);
        $free = Settings::int('free_shipping_from');
        $shipping = $subtotal === 0 || $free > 0 && $subtotal >= $free ? 0 : Settings::int('shipping_fee');
        return ['items' => $items, 'subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $subtotal + $shipping, 'ready' => $ready];
    }

    public static function add(int $userId, int $variantId, int $quantity): void
    {
        $current = (int) Database::value('SELECT quantity FROM cart_items WHERE user_id = ? AND variant_id = ?', [$userId, $variantId]);
        self::set($userId, $variantId, $current + max(1, $quantity));
    }

    public static function set(int $userId, int $variantId, int $quantity): void
    {
        if ($quantity < 1) {
            self::remove($userId, $variantId);
            return;
        }
        $stock = Database::value('SELECT v.stock FROM product_variants v ' . self::JOINS . ' WHERE v.id = ? AND ' . self::AVAILABLE, [$variantId]);
        if ($stock === null) {
            throw new UserError('That product is no longer available.');
        }
        if ((int) $stock < 1) {
            throw new UserError('Sorry, that item is out of stock.');
        }
        $limit = min((int) $stock, max(1, Settings::int('max_quantity')));
        if ($quantity > $limit) {
            throw new UserError("You can order up to $limit of this item.");
        }
        Database::run(
            'INSERT INTO cart_items (user_id, variant_id, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)',
            [$userId, $variantId, $quantity]
        );
    }

    public static function remove(int $userId, int $variantId): void
    {
        Database::run('DELETE FROM cart_items WHERE user_id = ? AND variant_id = ?', [$userId, $variantId]);
    }
}
