<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\View;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Orders;

final class OrderController
{
    public function index(): void
    {
        $q = mb_substr(input('q'), 0, 100);
        $status = isset(Orders::LABELS[input('status')]) ? input('status') : '';
        $from = 'FROM orders o JOIN users u ON u.id = o.user_id WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $from .= ' AND (o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR o.ship_mobile LIKE ? OR o.ship_city LIKE ? OR o.tracking_number LIKE ?)';
            array_push($params, ...array_fill(0, 6, Database::like($q)));
        }
        if ($status !== '') {
            $from .= ' AND o.status = ?';
            $params[] = $status;
        }
        View::show('admin/orders', [
            'result' => Database::paginate('o.*, u.name AS customer', $from, $params, 'o.id DESC', input_int('page', 1), 25),
            'counts' => Database::run('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(\PDO::FETCH_KEY_PAIR),
            'q' => $q,
            'status' => $status,
            'title' => 'Orders',
        ], 'admin');
    }

    public function show(int $id): void
    {
        View::show('admin/order', ['order' => $order = $this->find($id), 'title' => 'Order ' . $order['order_number']], 'admin');
    }

    public function printable(int $id): void
    {
        View::show('admin/order-print', ['order' => $this->find($id)], null);
    }

    public function status(int $id): void
    {
        $to = input('status');
        Orders::changeStatus($id, $to, mb_substr(input('note'), 0, 500), Auth::id(), [
            'courier' => mb_substr(input('courier'), 0, 100),
            'tracking_number' => mb_substr(input('tracking_number'), 0, 100),
        ], input('restock') === '1');
        Audit::log('Order status changed', "Order #$id to $to");
        Session::flash('success', 'Order updated: ' . Orders::LABELS[$to] . '.');
        redirect("/admin/orders/$id");
    }

    private function find(int $id): array
    {
        $order = Database::one('SELECT o.*, u.name AS customer, u.email, u.mobile FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$id]);
        return Orders::details($order ?? throw new HttpException(404));
    }
}
