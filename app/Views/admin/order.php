<?php
use App\Services\Orders;

$next = Orders::nextStatuses($order['status']);
$actions = ['confirmed' => 'Confirm order', 'packed' => 'Mark as packed', 'dispatched' => 'Mark as dispatched', 'out_for_delivery' => 'Mark as out for delivery', 'delivered' => 'Mark as delivered and paid', 'cancelled' => 'Cancel order', 'returned' => 'Mark as returned'];
?>
<div class="mb-4 flex flex-wrap items-center gap-3"><h1 class="text-2xl font-semibold"><?= e($order['order_number']) ?></h1><?= partial('status', ['status' => $order['status']]) ?><a class="btn btn-sm ml-auto" target="_blank" href="<?= e(url("/admin/orders/{$order['id']}/print")) ?>">Print invoice and packing slip</a></div>
<section class="card mb-4"><?= partial('timeline', ['order' => $order]) ?></section>
<div class="grid items-start gap-4 lg:grid-cols-[1fr_360px]">
    <div class="space-y-4">
        <section class="card overflow-x-auto"><h2 class="mb-2 font-bold">Items to pack</h2>
            <table class="table"><thead><tr><th>Product</th><th>SKU</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead><tbody>
            <?php foreach ($order['items'] as $i): ?><tr><td><?= e($i['product_name']) ?><br><span class="text-neutral-600"><?= e($i['variant_label']) ?></span></td><td><?= e($i['sku']) ?></td><td class="num"><?= e(money($i['unit_price'])) ?></td><td class="num font-bold"><?= (int) $i['quantity'] ?></td><td class="num"><?= e(money($i['line_total'])) ?></td></tr><?php endforeach; ?>
            </tbody></table>
            <div class="mt-3 ml-auto max-w-60"><?= partial('totals', ['cart' => ['subtotal' => $order['subtotal'], 'shipping' => $order['shipping'], 'total' => $order['total']]]) ?></div>
            <?php if ($order['customer_note'] !== ''): ?><p class="mt-3 rounded bg-amber-50 p-3 text-sm"><strong>Customer note:</strong> <?= e($order['customer_note']) ?></p><?php endif; ?>
        </section>
        <section class="card"><h2 class="mb-2 font-bold">History</h2><ul class="space-y-2 text-sm"><?php foreach (array_reverse($order['history']) as $h): ?><li><strong><?= e(Orders::LABELS[$h['status']] ?? $h['status']) ?></strong>, <?= e(format_date($h['created_at'])) ?><?= $h['user_name'] ? ' by ' . e($h['user_name']) : '' ?><?php if ($h['note'] !== ''): ?><br><?= e($h['note']) ?><?php endif; ?></li><?php endforeach; ?></ul></section>
    </div>
    <div class="space-y-4">
        <?php if ($next): ?>
        <form method="post" action="<?= e(url("/admin/orders/{$order['id']}/status")) ?>" class="card space-y-3"><?= csrf_field() ?>
            <h2 class="font-bold">Update order</h2>
            <div><label class="label" for="status">Next step</label><select class="field" id="status" name="status" data-order-status><?php foreach ($next as $s): ?><option value="<?= $s ?>"><?= e($actions[$s]) ?></option><?php endforeach; ?></select></div>
            <?php if (in_array('dispatched', $next, true)): ?><div data-when="dispatched" class="space-y-3"><div><label class="label" for="courier">Courier</label><input class="field" id="courier" name="courier" maxlength="100"></div><div><label class="label" for="tracking_number">Tracking number</label><input class="field" id="tracking_number" name="tracking_number" maxlength="100"></div></div><?php endif; ?>
            <?php if (in_array('returned', $next, true)): ?><label data-when="returned" class="flex items-center gap-2 text-sm"><input type="checkbox" name="restock" value="1" class="size-4"> Put the items back in stock</label><?php endif; ?>
            <?php if (in_array('cancelled', $next, true)): ?><p data-when="cancelled" class="hint">The items go back in stock.</p><?php endif; ?>
            <div><label class="label" for="note">Note (optional)</label><textarea class="field" id="note" name="note" rows="2" maxlength="500"></textarea><p class="hint">The customer sees this and gets it by email.</p></div>
            <button class="btn btn-brand w-full">Update</button>
        </form>
        <?php endif; ?>
        <section class="card"><h2 class="mb-2 font-bold">Deliver to</h2><?= partial('ship-to', ['order' => $order]) ?></section>
        <section class="card text-sm"><h2 class="mb-2 font-bold">Customer</h2><p><?php if (App\Services\Auth::isAdmin()): ?><a class="link" href="<?= e(url('/admin/users/' . $order['user_id'])) ?>"><?= e($order['customer']) ?></a><?php else: ?><?= e($order['customer']) ?><?php endif; ?></p><p class="break-all"><?= e($order['email']) ?></p><p><?= e($order['mobile']) ?></p><p class="mt-2">Cash on delivery: <strong><?= e(ucfirst($order['payment_status'])) ?></strong></p><?php if ($order['courier'] !== '' || $order['tracking_number'] !== ''): ?><p>Courier: <?= e($order['courier']) ?> <?= e($order['tracking_number']) ?></p><?php endif; ?></section>
    </div>
</div>
