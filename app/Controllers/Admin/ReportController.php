<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\View;
use App\Services\Audit;
use App\Services\Orders;
use App\Services\Reports;

final class ReportController
{
    public function index(): void
    {
        [$from, $to] = $this->range();
        View::show('admin/reports', [
            'from' => $from,
            'to' => $to,
            'summary' => Reports::summary($from, $to),
            'daily' => Reports::daily($from, $to),
            'products' => Reports::products($from, $to, 20),
            'categories' => Reports::categories($from, $to),
            'title' => 'Sales reports',
        ], 'admin');
    }

    public function export(): void
    {
        [$from, $to] = $this->range();
        $type = input('type');
        [$header, $rows] = match ($type) {
            'daily' => [['Date', 'Orders', 'Sales'], array_map(static fn (array $r): array => [$r['day'], $r['orders'], money_input($r['sales'])], Reports::daily($from, $to))],
            'products' => [['Product', 'Option', 'SKU', 'Quantity', 'Sales'], array_map(static fn (array $r): array => [$r['product_name'], $r['variant_label'], $r['sku'], $r['quantity'], money_input($r['sales'])], Reports::products($from, $to, 100000))],
            'orders' => [
                ['Order', 'Date', 'Customer', 'Email', 'Mobile', 'City', 'Status', 'Payment', 'Items', 'Delivery', 'Total'],
                array_map(static fn (array $r): array => [
                    $r['order_number'], $r['created_at'], $r['customer'], $r['email'], $r['ship_mobile'], $r['ship_city'],
                    Orders::LABELS[$r['status']], $r['payment_status'], money_input($r['subtotal']), money_input($r['shipping']), money_input($r['total']),
                ], Reports::orders($from, $to)),
            ],
            default => throw new HttpException(404),
        };
        Audit::log('Report exported', "$type, $from to $to");
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"$type-$from-to-$to.csv\"");
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel recognise UTF-8
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map(self::csvSafe(...), $row), ',', '"', '');
        }
        fclose($out);
    }

    /** Stops spreadsheet programs from running text typed by customers as a formula. */
    private static function csvSafe(string|int $value): string
    {
        $value = (string) $value;
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'" . $value : $value;
    }

    /** @return array{string,string} */
    private function range(): array
    {
        $read = static function (string $name, string $default): string {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', input($name));
            return $date && $date->format('Y-m-d') === input($name) ? input($name) : $default;
        };
        $to = $read('to', date('Y-m-d'));
        $from = $read('from', date('Y-m-d', strtotime('-29 days', (int) strtotime($to))));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        // Keep one report to about a year.
        $from = max($from, date('Y-m-d', strtotime('-366 days', (int) strtotime($to))));
        return [$from, $to];
    }
}
