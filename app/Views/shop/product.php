<?php
$variants = $product['variants'];
$selected = null;
foreach ($variants as $v) {
    if ($v['stock'] > 0) {
        $selected = $v;
        break;
    }
}
$selected ??= $variants[0] ?? null;
$off = static fn (array $v): int => $v['mrp'] > $v['price'] ? (int) round(100 - $v['price'] * 100 / $v['mrp']) : 0;
$limit = max(1, App\Services\Settings::int('max_quantity'));
$images = $product['images'] ?: ['assets/no-image.svg'];
$optionLabel = implode(' / ', array_filter([array_filter(array_column($variants, 'size')) ? setting('label_size') : '', array_filter(array_column($variants, 'colour')) ? setting('label_colour') : '']));
?>
<nav class="mb-3 text-sm text-neutral-600" aria-label="Breadcrumb">
    <?php if ($product['parent_name']): ?><a class="link" href="<?= e(url('/category/' . $product['parent_slug'])) ?>"><?= e($product['parent_name']) ?></a> &rsaquo;<?php endif; ?>
    <a class="link" href="<?= e(url('/category/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a>
</nav>
<form method="post" action="<?= e(url('/cart/add')) ?>" data-buy-form class="grid gap-6 rounded-lg bg-white p-4 sm:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,5fr)_280px]">
    <?= csrf_field() ?>
    <div class="flex flex-col-reverse gap-3 sm:flex-row">
        <?php if (count($images) > 1): ?>
            <div class="flex gap-2 overflow-x-auto sm:flex-col">
                <?php foreach ($images as $i => $image): ?>
                    <button type="button" data-thumb="<?= e(image_url($image)) ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>" aria-label="Show image <?= $i + 1 ?>" class="size-14 shrink-0 overflow-hidden rounded border border-neutral-300 aria-[current=true]:ring-2 aria-[current=true]:ring-link"><img src="<?= e(image_url($image)) ?>" alt="" class="size-full object-contain"></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <img data-main-image src="<?= e(image_url($images[0])) ?>" alt="<?= e($product['name']) ?>" class="aspect-square w-full min-w-0 flex-1 rounded object-contain">
    </div>
    <div>
        <h1 class="text-xl font-semibold sm:text-2xl"><?= e($product['name']) ?></h1>
        <?php if ($product['brand'] !== ''): ?><p class="mt-1 text-sm"><a class="link" href="<?= e(url('/products', ['brand' => [$product['brand']]])) ?>"><?= e($product['brand']) ?></a></p><?php endif; ?>
        <?php if ($selected): ?>
            <p class="mt-3 border-t border-neutral-200 pt-3 text-3xl font-medium" data-price><?= e(money($selected['price'])) ?></p>
            <p class="text-sm text-neutral-600 <?= $off($selected) ? '' : 'hidden' ?>" data-mrp-row>M.R.P. <s data-mrp><?= e(money($selected['mrp'])) ?></s> <span class="font-semibold text-red-700" data-off><?= $off($selected) ?>% off</span></p>
            <p class="text-xs text-neutral-600">Inclusive of all taxes</p>
            <fieldset class="mt-4 <?= $optionLabel === '' ? 'hidden' : '' ?>">
                <legend class="mb-2 text-sm font-bold"><?= e($optionLabel) ?></legend>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($variants as $v): ?>
                        <label class="cursor-pointer rounded-md border border-neutral-400 px-3 py-2 text-sm has-checked:border-link has-checked:bg-cyan-50 has-checked:ring-1 has-checked:ring-link has-focus-visible:outline-2 has-focus-visible:outline-sky-600">
                            <input type="radio" name="variant_id" value="<?= (int) $v['id'] ?>" class="sr-only" required <?= $v['id'] === $selected['id'] ? 'checked' : '' ?>
                                data-stock="<?= (int) $v['stock'] ?>" data-price-text="<?= e(money($v['price'])) ?>" data-mrp-text="<?= $off($v) ? e(money($v['mrp'])) : '' ?>" data-off="<?= $off($v) ?>% off">
                            <span class="block font-semibold <?= $v['stock'] < 1 ? 'text-neutral-500 line-through' : '' ?>"><?= e(variant_label($v) ?: 'Standard') ?></span>
                            <span class="block text-xs text-neutral-600"><?= e(money($v['price'])) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
        <?php endif; ?>
        <?php if ($product['summary'] !== ''): ?><p class="mt-4 text-sm leading-relaxed"><?= e($product['summary']) ?></p><?php endif; ?>
        <?php if ($product['attributes']): ?>
            <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 border-t border-neutral-200 pt-3 text-sm">
                <?php foreach ($product['attributes'] as $a): ?><dt class="font-semibold"><?= e($a['name']) ?></dt><dd><?= e($a['value']) ?></dd><?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </div>
    <div class="h-fit rounded-lg border border-neutral-300 p-4">
        <?php if ($selected): ?>
            <p class="text-xl font-medium" data-price><?= e(money($selected['price'])) ?></p>
            <p class="mt-2 text-sm">Cash on delivery available</p>
            <?php if (setting('delivery_note') !== ''): ?><p class="mt-1 text-sm"><?= e(setting('delivery_note')) ?></p><?php endif; ?>
            <p class="mt-3 text-lg font-medium <?= $selected['stock'] > 5 ? 'text-green-700' : 'text-red-700' ?>" data-stock-text role="status"><?= $selected['stock'] < 1 ? 'Out of stock' : ($selected['stock'] <= 5 ? 'Only ' . (int) $selected['stock'] . ' left' : 'In stock') ?></p>
            <label class="mt-3 flex items-center gap-2 text-sm">Quantity
                <select name="quantity" data-limit="<?= $limit ?>" class="field w-auto py-1.5"><?php for ($i = 1; $i <= min($limit, max(1, $selected['stock'])); $i++): ?><option><?= $i ?></option><?php endfor; ?></select>
            </label>
            <button class="btn btn-brand mt-4 w-full" <?= $selected['stock'] < 1 ? 'disabled' : '' ?>><?= e(setting('label_add_to_cart')) ?></button>
            <button name="buy_now" value="1" class="btn btn-dark mt-2 w-full" <?= $selected['stock'] < 1 ? 'disabled' : '' ?>><?= e(setting('label_buy_now')) ?></button>
        <?php else: ?>
            <p class="font-semibold text-red-700">Currently unavailable</p>
        <?php endif; ?>
    </div>
</form>
<?php if ($product['description'] !== ''): ?>
    <section class="card mt-4"><h2 class="mb-2 text-lg font-bold">About this item</h2><div class="prose-text max-w-3xl text-sm"><?= rich_text($product['description']) ?></div></section>
<?php endif; ?>
<?php if ($related): ?>
    <section class="mt-6">
        <h2 class="mb-3 text-xl font-bold">You may also like</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6"><?php foreach ($related as $p): ?><?= partial('product-card', ['p' => $p]) ?><?php endforeach; ?></div>
    </section>
<?php endif; ?>
