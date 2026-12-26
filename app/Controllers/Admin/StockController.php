<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;
use App\Core\UserError;
use App\Core\View;
use App\Services\Auth;
use App\Services\Stock;

final class StockController
{
    public function index(): void
    {
        $q = mb_substr(input('q'), 0, 100);
        $show = in_array(input('show'), ['low', 'out'], true) ? input('show') : '';
        $from = 'FROM product_variants v JOIN products p ON p.id = v.product_id WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $from .= ' AND (p.name LIKE ? OR v.sku LIKE ? OR v.size LIKE ? OR v.colour LIKE ?)';
            array_push($params, ...array_fill(0, 4, Database::like($q)));
        }
        $from .= match ($show) {
            'low' => ' AND v.is_active = 1 AND v.stock <= v.low_stock_at',
            'out' => ' AND v.is_active = 1 AND v.stock = 0',
            default => '',
        };
        View::show('admin/stock', [
            'result' => Database::paginate('v.*, p.name', $from, $params, 'p.name, v.sort_order, v.id', input_int('page', 1), 30),
            'q' => $q,
            'show' => $show,
            'title' => 'Stock',
        ], 'admin');
    }

    public function history(int $id): void
    {
        $variant = Database::one('SELECT v.*, p.name FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?', [$id]) ?? throw new HttpException(404);
        View::show('admin/stock-history', [
            'variant' => $variant,
            'result' => Database::paginate('m.*, u.name AS user_name', 'FROM stock_movements m LEFT JOIN users u ON u.id = m.user_id WHERE m.variant_id = ?', [$id], 'm.id DESC', input_int('page', 1), 30),
            'title' => 'Stock history',
        ], 'admin');
    }

    public function adjust(int $id): void
    {
        $change = input_int('change');
        $reason = input('reason');
        if ($change === 0 || abs($change) > 1000000) {
            throw new UserError('Enter how many to add, or a minus number to remove.');
        }
        if ($reason === '') {
            throw new UserError('Enter a reason for the stock change.');
        }
        $balance = Database::transaction(static fn (): int => Stock::change($id, $change, $reason, Auth::id()));
        Session::flash('success', "Stock updated. $balance now in stock.");
        $back = input('back');
        redirect(str_starts_with($back, '/admin/stock') ? $back : '/admin/stock');
    }
}
