<?php $payment = ['pending' => 'To be paid on delivery', 'paid' => 'Paid', 'refunded' => 'Refund due or made', 'void' => 'Nothing to pay'][$order['payment_status']]; ?>
<?= partial('account-nav') ?>
<div class="space-y-4">
    <section class="card">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><div><h1 class="text-xl font-semibold">Order <?= e($order['order_number']) ?></h1><p class="text-sm text-neutral-600">Placed <?= e(format_date($order['created_at'])) ?></p></div><?= partial('status', ['status' => $order['status']]) ?></div>
        <?= partial('timeline', ['order' => $order]) ?>
        <?php if ($order['courier'] !== '' || $order['tracking_number'] !== ''): ?><p class="mt-4 text-sm">Courier: <strong><?= e($order['courier'] ?: 'Not given') ?></strong><?php if ($order['tracking_number'] !== ''): ?>, tracking number <strong><?= e($order['tracking_number']) ?></strong><?php endif; ?></p><?php endif; ?>
    </section>
    <div class="grid items-start gap-4 lg:grid-cols-[1fr_320px]">
        <section class="card">
            <h2 class="mb-2 text-lg font-bold">Items</h2>
            <ul class="divide-y divide-neutral-200 text-sm">
                <?php foreach ($order['items'] as $item): ?>
                    <li class="flex items-center gap-3 py-3"><img src="<?= e(image_url($item['image'])) ?>" alt="" class="size-16 object-contain">
                        <span class="flex-1"><?php if ($item['slug']): ?><a class="link" href="<?= e(url('/product/' . $item['slug'])) ?>"><?= e($item['product_name']) ?></a><?php else: ?><?= e($item['product_name']) ?><?php endif; ?><br><span class="text-neutral-600"><?= e($item['variant_label']) ?> <?= e(money($item['unit_price'])) ?> x <?= (int) $item['quantity'] ?></span></span>
                        <strong><?= e(money($item['line_total'])) ?></strong></li>
                <?php endforeach; ?>
            </ul>
            <?php $notes = array_filter($order['history'], static fn (array $h): bool => $h['note'] !== ''); ?>
            <?php if ($notes): ?><h2 class="mt-4 mb-1 font-bold">Updates</h2><ul class="space-y-1 text-sm"><?php foreach ($notes as $h): ?><li><?= e(format_date($h['created_at'])) ?>: <?= e($h['note']) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
        <aside class="space-y-4">
            <div class="card"><?= partial('totals', ['cart' => ['subtotal' => $order['subtotal'], 'shipping' => $order['shipping'], 'total' => $order['total']]]) ?><p class="mt-3 text-sm">Cash on delivery: <?= $payment ?></p></div>
            <div class="card"><h2 class="mb-2 font-bold">Deliver to</h2><?= partial('ship-to', ['order' => $order]) ?></div>
            <?php if (App\Services\Orders::customerCanCancel($order['status'])): ?>
                <form method="post" action="<?= e(url("/account/orders/{$order['order_number']}/cancel")) ?>" class="card" data-confirm="Cancel this order?"><?= csrf_field() ?>
                    <label class="label" for="reason">Need to cancel? Reason (optional)</label><input class="field" id="reason" name="reason" maxlength="300"><button class="btn btn-danger mt-3 w-full">Cancel order</button>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</div>
