<div class="grid items-start gap-4 lg:grid-cols-[1fr_320px]">
    <section class="card">
        <h1 class="border-b border-neutral-200 pb-3 text-2xl font-semibold"><?= e(setting('label_cart')) ?></h1>
        <?php foreach ($cart['items'] as $item): ?>
            <div class="flex gap-4 border-b border-neutral-200 py-4">
                <a href="<?= e(url('/product/' . $item['slug'])) ?>" class="shrink-0"><img src="<?= e(image_url($item['image'])) ?>" alt="" class="size-24 rounded object-contain sm:size-32"></a>
                <div class="min-w-0 flex-1">
                    <div class="flex justify-between gap-4">
                        <a class="font-medium hover:text-link hover:underline" href="<?= e(url('/product/' . $item['slug'])) ?>"><?= e($item['name']) ?></a>
                        <strong class="whitespace-nowrap"><?= e(money($item['line_total'])) ?></strong>
                    </div>
                    <?php if ($label = variant_label($item)): ?><p class="text-sm text-neutral-600"><?= e($label) ?></p><?php endif; ?>
                    <p class="text-sm text-neutral-600"><?= e(money($item['price'])) ?> each</p>
                    <?php if ($item['problem']): ?><p class="mt-1 text-sm font-semibold text-red-700" role="alert"><?= e($item['problem']) ?></p><?php endif; ?>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <?php if ($item['available'] && $item['stock'] > 0): ?>
                            <form method="post" action="<?= e(url('/cart/update')) ?>" class="flex items-center gap-2 text-sm">
                                <?= csrf_field() ?><input type="hidden" name="variant_id" value="<?= (int) $item['variant_id'] ?>">
                                <?php $max = min((int) $item['stock'], max(1, App\Services\Settings::int('max_quantity'))); ?>
                                <label for="qty-<?= (int) $item['variant_id'] ?>">Qty</label>
                                <select id="qty-<?= (int) $item['variant_id'] ?>" name="quantity" data-autosubmit class="field w-auto py-1">
                                    <?php if ($item['quantity'] > $max): ?><option selected><?= (int) $item['quantity'] ?></option><?php endif; ?>
                                    <?php for ($i = 1; $i <= $max; $i++): ?><option <?= $i === (int) $item['quantity'] ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
                                </select>
                                <noscript><button class="btn btn-sm">Update</button></noscript>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('/cart/remove')) ?>"><?= csrf_field() ?><input type="hidden" name="variant_id" value="<?= (int) $item['variant_id'] ?>"><button class="link text-sm">Remove</button></form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$cart['items']): ?><div class="py-10 text-center"><p>Your cart is empty.</p><a class="btn btn-brand mt-4" href="<?= e(url('/products')) ?>">Start shopping</a></div><?php endif; ?>
    </section>
    <?php if ($cart['items']): ?>
        <aside class="card">
            <?= partial('totals', ['cart' => $cart]) ?>
            <?php if ($cart['ready']): ?><a class="btn btn-brand mt-4 w-full" href="<?= e(url('/checkout')) ?>">Proceed to checkout</a>
            <?php else: ?><p class="mt-4 text-sm text-red-700">Fix the marked items to continue.</p><?php endif; ?>
        </aside>
    <?php endif; ?>
</div>
