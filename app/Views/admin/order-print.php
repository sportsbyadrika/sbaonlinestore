<!doctype html>
<html lang="en"><head><?= partial('head', ['title' => 'Invoice ' . $order['order_number']]) ?></head>
<body class="bg-white p-8 text-sm">
<button type="button" data-print class="btn mb-6 print:hidden">Print</button>
<div class="mx-auto max-w-3xl">
    <header class="flex justify-between gap-8 border-b-2 border-ink pb-4"><div><h1 class="text-xl font-bold"><?= e(setting('company_name') ?: setting('store_name')) ?></h1><p><?= nl2br(e(setting('contact_address'))) ?></p><p><?= e(implode(', ', array_filter([setting('contact_phone'), setting('contact_email')]))) ?></p><?php foreach (['GSTIN' => 'company_gstin', 'FSSAI' => 'company_fssai'] as $l => $k): ?><?php if (setting($k) !== ''): ?><p><?= $l ?>: <?= e(setting($k)) ?></p><?php endif; ?><?php endforeach; ?></div>
        <div class="text-right"><p class="text-lg font-bold">Invoice</p><p><?= e($order['order_number']) ?></p><p><?= e(format_date($order['created_at'], false)) ?></p></div></header>
    <section class="my-5"><h2 class="mb-1 font-bold">Deliver to</h2><?= partial('ship-to', ['order' => $order]) ?></section>
    <table class="table"><thead><tr><th>Item</th><th>SKU</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr></thead><tbody><?php foreach ($order['items'] as $i): ?><tr><td><?= e($i['product_name']) ?> <?= e($i['variant_label']) ?></td><td><?= e($i['sku']) ?></td><td class="num"><?= (int) $i['quantity'] ?></td><td class="num"><?= e(money($i['unit_price'])) ?></td><td class="num"><?= e(money($i['line_total'])) ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="mt-4 ml-auto max-w-64"><?= partial('totals', ['cart' => ['subtotal' => $order['subtotal'], 'shipping' => $order['shipping'], 'total' => $order['total']]]) ?></div>
    <p class="mt-6 border border-ink p-3 text-center text-base font-bold"><?= ['pending' => 'Cash on delivery: collect ' . e(money($order['total'])), 'paid' => 'Paid'][$order['payment_status']] ?? 'Nothing to collect' ?></p>
    <p class="mt-3 text-xs">Prices include all taxes.</p>
</div></body></html>
