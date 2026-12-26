<?php
use App\Services\Orders;

$tile = static function (string $label, string $value, string $note = '', ?string $href = null): void { ?>
    <<?= $href ? 'a href="' . e($href) . '"' : 'div' ?> class="card block"><p class="text-sm text-neutral-600"><?= e($label) ?></p><p class="mt-1 text-2xl font-bold"><?= e($value) ?></p><?php if ($note !== ''): ?><p class="text-xs text-neutral-600"><?= e($note) ?></p><?php endif; ?></<?= $href ? 'a' : 'div' ?>>
<?php }; ?>
<h1 class="mb-4 text-2xl font-semibold">Dashboard</h1>
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <?php
    if ($sales) {
        $tile('Sales today', money($sales['today']['sales']), 'Orders: ' . $sales['today']['orders']);
        $tile('Sales, last 14 days', money($sales['fortnight']['sales']), 'Orders: ' . $sales['fortnight']['orders']);
    }
    $tile('Waiting to be confirmed', (string) ($counts['pending'] ?? 0), 'Open these orders', url('/admin/orders', ['status' => 'pending']));
    $tile('Customers', (string) $customers);
    ?>
</div>
<section class="card mb-4"><h2 class="mb-3 font-bold">Orders in progress</h2>
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-5"><?php foreach (array_slice(Orders::JOURNEY, 0, 5) as $s): ?><a class="rounded-md border border-neutral-300 p-3 hover:bg-neutral-50" href="<?= e(url('/admin/orders', ['status' => $s])) ?>"><span class="block text-xl font-bold"><?= (int) ($counts[$s] ?? 0) ?></span><span class="text-sm"><?= e(Orders::LABELS[$s]) ?></span></a><?php endforeach; ?></div>
</section>
<?php if ($sales): ?><section class="card mb-4"><div class="flex justify-between"><h2 class="font-bold">Sales per day, last 14 days</h2><a class="link text-sm" href="<?= e(url('/admin/reports')) ?>">Full report</a></div><?= partial('sales-chart', ['days' => $sales['daily']]) ?></section><?php endif; ?>
<div class="grid items-start gap-4 lg:grid-cols-[2fr_1fr]">
    <section class="card overflow-x-auto"><h2 class="mb-2 font-bold">Latest orders</h2><?= partial('admin-orders-table', ['orders' => $orders]) ?></section>
    <section class="card"><div class="mb-2 flex justify-between"><h2 class="font-bold">Low stock</h2><a class="link text-sm" href="<?= e(url('/admin/stock', ['show' => 'low'])) ?>">See all</a></div>
        <ul class="divide-y divide-neutral-200 text-sm"><?php foreach ($low as $v): ?><li class="flex justify-between gap-3 py-2"><span><?= e($v['name']) ?> <span class="text-neutral-600"><?= e(variant_label($v)) ?></span></span><strong class="<?= $v['stock'] ? '' : 'text-red-700' ?>"><?= (int) $v['stock'] ?></strong></li><?php endforeach; ?></ul>
        <?php if (!$low): ?><p class="text-sm">Nothing is running low.</p><?php endif; ?></section>
</div>
