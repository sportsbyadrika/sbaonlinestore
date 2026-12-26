<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\View;
use App\Services\Auth;
use App\Services\Reports;

final class DashboardController
{
    public function index(): void
    {
        $from = date('Y-m-d', strtotime('-13 days'));
        $today = date('Y-m-d');
        View::show('admin/dashboard', [
            'counts' => Database::run('SELECT status, COUNT(*) FROM orders GROUP BY status')->fetchAll(\PDO::FETCH_KEY_PAIR),
            'sales' => Auth::isAdmin() ? ['today' => Reports::summary($today, $today), 'fortnight' => Reports::summary($from, $today), 'daily' => Reports::daily($from, $today)] : null,
            'orders' => Database::all('SELECT o.*, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 8'),
            'low' => Database::all(
                'SELECT v.*, p.name FROM product_variants v JOIN products p ON p.id = v.product_id
                 WHERE v.is_active = 1 AND p.is_active = 1 AND v.stock <= v.low_stock_at ORDER BY v.stock, p.name LIMIT 8'
            ),
            'customers' => (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
            'title' => 'Dashboard',
        ], 'admin');
    }

    /** One search box over products, orders and (for admins) customers. */
    public function search(): void
    {
        $q = mb_substr(input('q'), 0, 100);
        $like = Database::like($q);
        $found = ['products' => [], 'orders' => [], 'customers' => []];
        if ($q !== '') {
            $found['products'] = Database::all(
                'SELECT p.id, p.name, p.brand, p.is_active FROM products p WHERE p.name LIKE ? OR p.brand LIKE ?
                 OR EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.sku LIKE ?) ORDER BY p.name LIMIT 15',
                [$like, $like, $like]
            );
            $found['orders'] = Database::all(
                'SELECT o.id, o.order_number, o.status, o.total, o.created_at, u.name AS customer FROM orders o JOIN users u ON u.id = o.user_id
                 WHERE o.order_number LIKE ? OR u.name LIKE ? OR o.ship_name LIKE ? OR o.ship_mobile LIKE ? OR o.tracking_number LIKE ? ORDER BY o.id DESC LIMIT 15',
                [$like, $like, $like, $like, $like]
            );
            if (Auth::isAdmin()) {
                $found['customers'] = Database::all('SELECT id, name, email, mobile, role FROM users WHERE name LIKE ? OR email LIKE ? OR mobile LIKE ? ORDER BY name LIMIT 15', [$like, $like, $like]);
            }
        }
        View::show('admin/search', ['q' => $q, 'found' => $found, 'title' => 'Search'], 'admin');
    }

    public function activity(): void
    {
        View::show('admin/activity', [
            'result' => Database::paginate('a.*, u.name AS user_name', 'FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id', [], 'a.id DESC', input_int('page', 1), 50),
            'title' => 'Activity log',
        ], 'admin');
    }
}
