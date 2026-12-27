<?php
$id = (int) $product['id'];
$action = $id ? "/admin/products/$id" : '/admin/products/new';
$problems = static function (string $for) use ($errors, $panel): void {
    if (!$errors || $panel !== $for) {
        return;
    } ?>
    <div class="mb-4 rounded-md border-l-4 border-red-600 bg-red-50 px-4 py-3 text-sm" role="alert"><p class="font-semibold">Not saved. Please fix the following.</p><ul class="list-disc pl-5"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php };
$onSale = array_filter($variants, static fn (array $v): bool => !empty($v['id']) && $v['is_active']);
?>
<?php if ($id): ?><?= partial('image-editor') ?><?php endif; ?>
<h1 class="mb-1 text-2xl font-semibold"><?= $id ? e($product['name'] ?: $title) : 'New product' ?></h1>
<p class="mb-4 text-sm text-neutral-600"><?= $id ? 'Each panel has its own save button.' : 'Save the details first. You can then add images and prices.' ?></p>
<?php if ($id && !$onSale): ?><p class="mb-4 rounded-md border-l-4 border-amber-500 bg-amber-50 px-4 py-3 text-sm">Customers can't buy this yet. Add at least one price under Options and prices.</p><?php endif; ?>

<form method="post" action="<?= e(url($action)) ?>" data-panel="Details" class="card" id="details"><?= csrf_field() ?>
    <h2 class="mb-3 text-lg font-bold">Details</h2>
    <?php $problems('details'); ?>
    <div class="grid items-start gap-5 lg:grid-cols-[2fr_1fr]">
        <div class="space-y-4">
            <div><label class="label" for="name">Product name</label><input class="field" id="name" name="name" value="<?= e($product['name']) ?>" maxlength="190" required></div>
            <div><label class="label" for="summary">Short summary</label><textarea class="field" id="summary" name="summary" rows="2" maxlength="500"><?= e($product['summary']) ?></textarea></div>
            <div><label class="label" for="description">Description</label><textarea class="field" id="description" name="description" rows="7" maxlength="15000"><?= e($product['description']) ?></textarea><p class="hint">Leave a blank line between paragraphs. Start a line with "## " for a heading or "- " for a list.</p></div>
        </div>
        <div class="space-y-4">
            <div><label class="label" for="category_id">Category</label><select class="field" id="category_id" name="category_id" required><option value="">Choose</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select></div>
            <div><label class="label" for="brand">Brand</label><input class="field" id="brand" name="brand" value="<?= e($product['brand']) ?>" maxlength="100"></div>
            <div><label class="label" for="attributes">Specifications</label><textarea class="field" id="attributes" name="attributes" rows="4"><?= e($attributes) ?></textarea><p class="hint">One per line, such as "Spice level: Hot" or "Fabric: Cotton". Customers can filter by these.</p></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>> Show in the store</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> Feature on the home page</label>
        </div>
    </div>
    <button class="btn btn-brand mt-5 px-8"><?= $id ? 'Save details' : 'Save and continue' ?></button>
</form>

<?php if ($id): ?>
<section class="card mt-4 scroll-mt-4" id="images">
    <h2 class="text-lg font-bold">Images <span class="text-sm font-normal text-neutral-600"><?= count($images) ?> of <?= $maxImages ?></span></h2>
    <p class="hint mb-3">The main image is shown in lists. Customers can click through the rest on the product page.</p>
    <?php if ($images): ?>
        <ul class="mb-5 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4 xl:grid-cols-6">
            <?php foreach ($images as $i => $image): $to = url("/admin/products/$id/images/{$image['id']}"); ?>
                <li class="rounded border border-neutral-300 p-2">
                    <img src="<?= e(image_url($image['path'])) ?>" alt="Image <?= $i + 1 ?>" class="aspect-square w-full object-contain">
                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <?php if ($i === 0): ?><span class="badge bg-green-100 text-green-900">Main</span>
                        <?php else: ?><form method="post" action="<?= e($to) ?>"><?= csrf_field() ?><button class="link" name="action" value="main">Make main</button></form><?php endif; ?>
                        <?php if (!str_ends_with($image['path'], '.svg')): ?><form method="post" action="<?= e($to) ?>" enctype="multipart/form-data" data-recrop="<?= e(image_url($image['path'])) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="replace"><input type="file" name="image" class="hidden" tabindex="-1" aria-hidden="true"><button type="button" class="link">Crop</button></form><?php endif; ?>
                        <form method="post" action="<?= e($to) ?>" data-confirm="Remove this image?"><?= csrf_field() ?><button class="link" name="action" value="remove">Remove</button></form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if (count($images) < $maxImages): ?>
        <form method="post" action="<?= e(url("/admin/products/$id/images")) ?>" enctype="multipart/form-data" data-panel="Images" class="border-t border-neutral-200 pt-4"><?= csrf_field() ?>
            <label class="label" for="images-input">Add images</label>
            <?= partial('image-picker', ['id' => 'images-input', 'name' => 'images[]', 'multiple' => true]) ?>
            <p class="hint">Choose several at once if you like. JPG, PNG or WebP. Square images look best.</p>
            <button class="btn btn-brand mt-4 px-8">Save images</button>
        </form>
    <?php else: ?><p class="text-sm">This product has the most images allowed. Remove one to add another.</p><?php endif; ?>
</section>

<form method="post" action="<?= e(url("/admin/products/$id/options")) ?>" data-panel="Options and prices" class="card mt-4 scroll-mt-4" id="options"><?= csrf_field() ?>
    <h2 class="text-lg font-bold">Options and prices</h2><p class="hint mb-2">One row per pack size, or per size and colour. Untick "On sale" to retire a row. Change existing stock from the Stock page so there is a record.</p>
    <?php $problems('options'); ?>
    <div class="overflow-x-auto"><table class="table"><thead><tr><th><?= e(setting('label_size')) ?></th><th><?= e(setting('label_colour')) ?></th><th>SKU</th><th>Price</th><th>MRP</th><th>Stock</th><th>Warn at</th><th>On sale</th></tr></thead>
    <tbody data-variants><?php foreach ($variants ?: [[]] as $i => $v): ?><?= partial('variant-row', ['i' => $i, 'v' => $v]) ?><?php endforeach; ?></tbody></table></div>
    <template id="variant-row"><?= partial('variant-row', ['i' => '__i__', 'v' => []]) ?></template>
    <button type="button" class="btn btn-sm mt-3" data-add-variant>Add another option</button>
    <div><button class="btn btn-brand mt-4 px-8">Save options and prices</button></div>
</form>
<?php if (App\Services\Auth::isAdmin()): ?><form method="post" action="<?= e(url("/admin/products/$id/delete")) ?>" class="mt-6" data-confirm="Delete this product for good? To hide it instead, untick Show in the store."><?= csrf_field() ?><button class="btn btn-danger">Delete product</button></form><?php endif; ?>
<?php endif; ?>
