<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserError;

final class Orders
{
    public const LABELS = [
        'pending' => 'Order placed',
        'confirmed' => 'Confirmed',
        'packed' => 'Packed',
        'dispatched' => 'Dispatched',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ];

    /** The normal journey, in order. */
    public const JOURNEY = ['pending', 'confirmed', 'packed', 'dispatched', 'out_for_delivery', 'delivered'];

    private const NEXT = [
        'pending' => ['confirmed', 'cancelled'],
        'confirmed' => ['packed', 'cancelled'],
        'packed' => ['dispatched', 'cancelled'],
        'dispatched' => ['out_for_delivery', 'delivered', 'returned'],
        'out_for_delivery' => ['delivered', 'returned'],
        'delivered' => ['returned'],
        'cancelled' => [],
        'returned' => [],
    ];

    /** @return list<string> */
    public static function nextStatuses(string $status): array
    {
        return self::NEXT[$status] ?? [];
    }

    public static function customerCanCancel(string $status): bool
    {
        return in_array($status, ['pending', 'confirmed'], true);
    }

    /**
     * Turns the cart into an order. The total the customer saw is checked again, so a price
     * change while they were on the page is never charged silently.
     */
    public static function place(array $user, array $address, string $note, int $seenTotal): array
    {
        $order = Database::transaction(static function () use ($user, $address, $note, $seenTotal): array {
            // Locking the user makes a double-click on "Place order" wait, then find an empty cart.
            Database::value('SELECT id FROM users WHERE id = ? FOR UPDATE', [$user['id']]);
            $ids = Database::column('SELECT variant_id FROM cart_items WHERE user_id = ? ORDER BY variant_id', [$user['id']]);
            foreach ($ids as $id) {
                Database::value('SELECT id FROM product_variants WHERE id = ? FOR UPDATE', [$id]);
            }
            $cart = Cart::contents((int) $user['id']);
            if ($cart['items'] === []) {
                throw new UserError('Your cart is empty.');
            }
            if (!$cart['ready']) {
                throw new UserError('Some items in your cart need attention before you can order.');
            }
            if ($cart['total'] !== $seenTotal) {
                throw new UserError('Prices or delivery charges have changed. Please review the new total and place your order again.');
            }
            $number = setting('order_prefix') . date('ymd') . '-' . self::randomCode();
            $orderId = Database::insert('orders', [
                'order_number' => $number,
                'user_id' => $user['id'],
                'subtotal' => $cart['subtotal'],
                'shipping' => $cart['shipping'],
                'total' => $cart['total'],
                'ship_name' => $address['name'],
                'ship_mobile' => $address['mobile'],
                'ship_line1' => $address['line1'],
                'ship_line2' => $address['line2'],
                'ship_city' => $address['city'],
                'ship_state' => $address['state'],
                'ship_postcode' => $address['postcode'],
                'customer_note' => $note,
            ]);
            $items = $cart['items'];
            usort($items, static fn (array $a, array $b): int => $a['variant_id'] <=> $b['variant_id']);
            foreach ($items as $item) {
                Database::insert('order_items', [
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'variant_id' => $item['variant_id'],
                    'product_name' => $item['name'],
                    'variant_label' => variant_label($item),
                    'sku' => $item['sku'],
                    'category_name' => $item['category_name'],
                    'unit_price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['line_total'],
                ]);
                Stock::change((int) $item['variant_id'], -(int) $item['quantity'], "Order $number", (int) $user['id']);
            }
            Database::insert('order_history', ['order_id' => $orderId, 'status' => 'pending', 'user_id' => $user['id']]);
            Database::run('DELETE FROM cart_items WHERE user_id = ?', [$user['id']]);
            return ['order_number' => $number, 'total' => $cart['total']];
        });
        Messenger::tryEmail(
            $user['email'],
            "Order {$order['order_number']} received",
            "Hello {$user['name']},\n\nThank you. We have received your order {$order['order_number']} for " . money($order['total'])
            . ", to be paid in cash on delivery.\n\nTrack it here: " . absolute_url('/account/orders/' . $order['order_number'])
        );
        if (setting('contact_email') !== '') {
            Messenger::tryEmail(setting('contact_email'), "New order {$order['order_number']}", 'A new order for ' . money($order['total']) . " is waiting to be confirmed.\n\n" . absolute_url('/admin/orders'));
        }
        return $order;
    }

    /** Moves an order one step, refusing jumps that make no sense and putting stock back where due. */
    public static function changeStatus(int $orderId, string $to, string $note, int $byUser, array $courier = [], bool $restockReturn = false, bool $byCustomer = false): void
    {
        $order = Database::transaction(static function () use ($orderId, $to, $note, $byUser, $courier, $restockReturn, $byCustomer): array {
            $order = Database::one('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if ($order === null) {
                throw new UserError('That order no longer exists.');
            }
            if (!in_array($to, self::nextStatuses($order['status']), true) || $byCustomer && !self::customerCanCancel($order['status'])) {
                throw new UserError('This order is already "' . self::LABELS[$order['status']] . '" and can\'t be changed that way.');
            }
            $data = ['status' => $to];
            if ($to === 'dispatched') {
                $data += ['courier' => $courier['courier'] ?? '', 'tracking_number' => $courier['tracking_number'] ?? ''];
            }
            if ($to === 'delivered') {
                $data += ['payment_status' => 'paid', 'delivered_at' => date('Y-m-d H:i:s')];
            }
            if ($to === 'cancelled' || $to === 'returned') {
                $data['payment_status'] = $order['payment_status'] === 'paid' ? 'refunded' : 'void';
            }
            Database::update('orders', $data, $orderId);
            if ($to === 'cancelled' || $to === 'returned' && $restockReturn) {
                $items = Database::all('SELECT variant_id, quantity FROM order_items WHERE order_id = ? AND variant_id IS NOT NULL ORDER BY variant_id', [$orderId]);
                foreach ($items as $item) {
                    Stock::change((int) $item['variant_id'], (int) $item['quantity'], self::LABELS[$to] . ' order ' . $order['order_number'], $byUser);
                }
            }
            Database::insert('order_history', ['order_id' => $orderId, 'status' => $to, 'note' => $note, 'user_id' => $byUser]);
            return $data + $order;
        });
        $customer = Database::one('SELECT name, email FROM users WHERE id = ?', [$order['user_id']]);
        $tracking = $to === 'dispatched' && $order['courier'] !== '' ? "\nCourier: {$order['courier']} {$order['tracking_number']}" : '';
        Messenger::tryEmail(
            $customer['email'],
            "Order {$order['order_number']}: " . self::LABELS[$to],
            "Hello {$customer['name']},\n\nYour order {$order['order_number']} is now: " . self::LABELS[$to] . '.' . $tracking
            . ($note !== '' ? "\n\n$note" : '') . "\n\nDetails: " . absolute_url('/account/orders/' . $order['order_number'])
        );
    }

    /** Loads an order with its items and timeline. */
    public static function details(array $order): array
    {
        $order['items'] = Database::all(
            'SELECT oi.*, p.slug, (SELECT path FROM product_images i WHERE i.product_id = oi.product_id ORDER BY i.sort_order, i.id LIMIT 1) AS image
             FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id AND p.is_active = 1 WHERE oi.order_id = ? ORDER BY oi.id',
            [$order['id']]
        );
        $order['history'] = Database::all(
            'SELECT h.*, u.name AS user_name FROM order_history h LEFT JOIN users u ON u.id = h.user_id WHERE h.order_id = ? ORDER BY h.id',
            [$order['id']]
        );
        return $order;
    }

    private static function randomCode(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, 31)];
        }
        return $code;
    }
}
