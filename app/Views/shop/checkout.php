<h1 class="mb-4 text-2xl font-semibold">Checkout</h1>
<form method="post" action="<?= e(url('/checkout')) ?>" class="grid items-start gap-4 lg:grid-cols-[1fr_340px]">
    <?= csrf_field() ?><input type="hidden" name="total" value="<?= (int) $cart['total'] ?>">
    <div class="space-y-4">
        <fieldset class="card">
            <legend class="float-left mb-3 w-full text-lg font-bold">1. Delivery address</legend>
            <div class="clear-both space-y-2">
                <?php foreach ($addresses as $i => $a): ?>
                    <label class="flex gap-3 rounded-md border border-neutral-300 p-3 text-sm has-checked:border-link has-checked:bg-cyan-50">
                        <input type="radio" name="address_id" value="<?= (int) $a['id'] ?>" class="mt-1 size-4 accent-link" required <?= $i === 0 ? 'checked' : '' ?>>
                        <span><strong><?= e($a['name']) ?></strong>, <?= e(implode(', ', array_filter([$a['line1'], $a['line2'], $a['city'], $a['state'], $a['postcode']]))) ?><br><?= e($a['mobile']) ?></span>
                    </label>
                <?php endforeach; ?>
                <a class="<?= $addresses ? 'link text-sm' : 'btn btn-brand' ?>" href="<?= e(url('/account/addresses', ['next' => 'checkout'])) ?>">Add a delivery address</a>
            </div>
        </fieldset>
        <fieldset class="card">
            <legend class="float-left mb-3 w-full text-lg font-bold">2. Payment</legend>
            <div class="clear-both space-y-2 text-sm">
                <label class="flex items-center gap-3 rounded-md border border-link bg-cyan-50 p-3"><input type="radio" name="payment_method" value="cod" checked class="size-4 accent-link"><span><strong>Cash on delivery</strong><br>Pay when your order arrives.</span></label>
                <label class="flex items-center gap-3 rounded-md border border-neutral-300 p-3 text-neutral-600"><input type="radio" name="payment_method" value="epayment" disabled class="size-4"><span class="flex-1"><?= e(setting('label_epayment')) ?></span><span class="badge bg-neutral-200 text-neutral-800">Coming soon</span></label>
            </div>
        </fieldset>
        <section class="card">
            <h2 class="mb-3 text-lg font-bold">3. Review items</h2>
            <ul class="divide-y divide-neutral-200 text-sm">
                <?php foreach ($cart['items'] as $item): ?>
                    <li class="flex items-center gap-3 py-2"><img src="<?= e(image_url($item['image'])) ?>" alt="" class="size-14 object-contain"><span class="flex-1"><?= e($item['name']) ?><?= ($l = variant_label($item)) ? ' (' . e($l) . ')' : '' ?> x <?= (int) $item['quantity'] ?></span><strong><?= e(money($item['line_total'])) ?></strong></li>
                <?php endforeach; ?>
            </ul>
            <label class="label mt-4" for="note">Note for the seller (optional)</label>
            <textarea id="note" name="note" maxlength="500" rows="2" class="field"></textarea>
        </section>
    </div>
    <aside class="card lg:sticky lg:top-4">
        <?= partial('totals', ['cart' => $cart]) ?>
        <button class="btn btn-brand mt-4 w-full" <?= $addresses ? '' : 'disabled' ?>>Place your order</button>
        <?php if (!$addresses): ?><p class="hint">Add a delivery address first.</p><?php endif; ?>
    </aside>
</form>
