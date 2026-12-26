<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Sales figures by order date. Cancelled and returned orders are never counted as sales. */
final class Reports
{
    private const RANGE = "o.created_at >= ? AND o.created_at < ? + INTERVAL 1 DAY AND o.status NOT IN ('cancelled','returned')";

    public static function summary(string $from, string $to): array
    {
        $row = Database::one(
            "SELECT COUNT(*) AS orders, COALESCE(SUM(total), 0) AS sales, COALESCE(SUM(shipping), 0) AS shipping,
                    COALESCE(SUM(IF(payment_status = 'paid', total, 0)), 0) AS collected
             FROM orders o WHERE " . self::RANGE,
            [$from, $to]
        );
        $lost = Database::one(
            "SELECT COUNT(*) AS orders, COALESCE(SUM(total), 0) AS value FROM orders o
             WHERE o.created_at >= ? AND o.created_at < ? + INTERVAL 1 DAY AND o.status IN ('cancelled','returned')",
            [$from, $to]
        );
        $orders = (int) $row['orders'];
        return [
            'orders' => $orders,
            'sales' => (int) $row['sales'],
            'shipping' => (int) $row['shipping'],
            'collected' => (int) $row['collected'],
            'average' => $orders ? (int) round((int) $row['sales'] / $orders) : 0,
            'lost_orders' => (int) $lost['orders'],
            'lost_value' => (int) $lost['value'],
        ];
    }

    /** One row per day, including days without orders. */
    public static function daily(string $from, string $to): array
    {
        $found = [];
        foreach (Database::all('SELECT DATE(o.created_at) AS day, COUNT(*) AS orders, SUM(o.total) AS sales FROM orders o WHERE ' . self::RANGE . ' GROUP BY DATE(o.created_at)', [$from, $to]) as $row) {
            $found[$row['day']] = $row;
        }
        $days = [];
        for ($day = new \DateTimeImmutable($from), $end = new \DateTimeImmutable($to); $day <= $end; $day = $day->modify('+1 day')) {
            $key = $day->format('Y-m-d');
            $days[] = ['day' => $key, 'orders' => (int) ($found[$key]['orders'] ?? 0), 'sales' => (int) ($found[$key]['sales'] ?? 0)];
        }
        return $days;
    }

    public static function products(string $from, string $to, int $limit = 1000): array
    {
        return Database::all(
            'SELECT oi.product_name, oi.variant_label, oi.sku, SUM(oi.quantity) AS quantity, SUM(oi.line_total) AS sales
             FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE ' . self::RANGE . "
             GROUP BY oi.sku, oi.product_name, oi.variant_label ORDER BY sales DESC LIMIT $limit",
            [$from, $to]
        );
    }

    public static function categories(string $from, string $to): array
    {
        return Database::all(
            'SELECT oi.category_name, SUM(oi.quantity) AS quantity, SUM(oi.line_total) AS sales
             FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE ' . self::RANGE . ' GROUP BY oi.category_name ORDER BY sales DESC',
            [$from, $to]
        );
    }

    public static function orders(string $from, string $to): array
    {
        return Database::all(
            'SELECT o.order_number, o.created_at, u.name AS customer, u.email, o.ship_mobile, o.ship_city, o.status, o.payment_status, o.subtotal, o.shipping, o.total
             FROM orders o JOIN users u ON u.id = o.user_id WHERE o.created_at >= ? AND o.created_at < ? + INTERVAL 1 DAY ORDER BY o.id',
            [$from, $to]
        );
    }
}
