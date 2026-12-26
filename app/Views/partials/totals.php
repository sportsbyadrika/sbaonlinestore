<dl class="grid grid-cols-[1fr_auto] gap-y-1 text-sm">
    <dt>Items</dt><dd class="num"><?= e(money($cart['subtotal'])) ?></dd>
    <dt>Delivery</dt><dd class="num"><?= $cart['shipping'] ? e(money($cart['shipping'])) : 'Free' ?></dd>
    <dt class="mt-2 border-t border-neutral-200 pt-2 text-lg font-bold">Total</dt><dd class="num mt-2 border-t border-neutral-200 pt-2 text-lg font-bold"><?= e(money($cart['total'])) ?></dd>
</dl>
<?php $from = App\Services\Settings::int('free_shipping_from'); ?>
<?php if (isset($cart['items']) && $cart['shipping'] && $from > $cart['subtotal']): ?><p class="mt-2 text-xs text-green-800">Add <?= e(money($from - $cart['subtotal'])) ?> more for free delivery.</p><?php endif; ?>
