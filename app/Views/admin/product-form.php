<?php $action = $product['id'] ? '/admin/products/' . $product['id'] : '/admin/products/new'; ?>
<h1 class="mb-4 text-2xl font-semibold"><?= e($title) ?></h1>
<?php if ($errors): ?><div class="mb-4 rounded-md border-l-4 border-red-600 bg-red-50 px-4 py-3 text-sm" role="alert"><p class="font-semibold">Please fix the following. Choose any new images again.</p><ul class="list-disc pl-5"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" class="space-y-4"><?= csrf_field() ?>
    <div class="grid items-start gap-4 lg:grid-cols-[2fr_1fr]">
        <section class="card space-y-4">
            <div><label class="label" for="name">Product name</label><input class="field" id="name" name="name" value="<?= e($product['name']) ?>" maxlength="190" required></div>
            <div><label class="label" for="summary">Short summary</label><textarea class="field" id="summary" name="summary" rows="2" maxlength="500"><?= e($product['summary']) ?></textarea></div>
            <div><label class="label" for="description">Description</label><textarea class="field" id="description" name="description" rows="7" maxlength="15000"><?= e($product['description']) ?></textarea><p class="hint">Leave a blank line between paragraphs. Start a line with "## " for a heading or "- " for a list.</p></div>
            <div><label class="label" for="attributes">Specifications</label><textarea class="field" id="attributes" name="attributes" rows="4"><?= e($attributes) ?></textarea><p class="hint">One per line, such as "Spice level: Hot" or "Fabric: Cotton". Customers can filter by these.</p></div>
        </section>
        <section class="card space-y-4">
            <div><label class="label" for="category_id">Category</label><select class="field" id="category_id" name="category_id" required><option value="">Choose</option><?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $product['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['label']) ?></option><?php endforeach; ?></select></div>
            <div><label class="label" for="brand">Brand</label><input class="field" id="brand" name="brand" value="<?= e($product['brand']) ?>" maxlength="100"></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4" name="is_active" value="1" <?= $product['is_active'] ? 'checked' : '' ?>> Show in the store</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="size-4" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>> Feature on the home page</label>
            <div><label class="label" for="images">Add images</label><input class="field" id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple><p class="hint">JPG, PNG or WebP, up to 5 MB each, 8 in total.</p></div>
            <?php if ($images): ?><ul class="grid grid-cols-2 gap-3 text-xs"><?php foreach ($images as $i => $image): ?><li class="rounded border border-neutral-300 p-2"><img src="<?= e(image_url($image['path'])) ?>" alt="Image <?= $i + 1 ?>" class="aspect-square w-full object-contain"><label class="mt-1 flex items-center gap-1"><input type="radio" name="main_image" value="<?= (int) $image['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>> Main</label><label class="flex items-center gap-1"><input type="checkbox" name="remove_images[]" value="<?= (int) $image['id'] ?>"> Remove</label></li><?php endforeach; ?></ul><?php endif; ?>
        </section>
    </div>
    <section class="card overflow-x-auto"><h2 class="font-bold">Options and prices</h2><p class="hint mb-2">One row per pack size, or per size and colour. Untick "On sale" to retire a row. Change existing stock from the Stock page so there is a record.</p>
        <table class="table"><thead><tr><th><?= e(setting('label_size')) ?></th><th><?= e(setting('label_colour')) ?></th><th>SKU</th><th>Price</th><th>MRP</th><th>Stock</th><th>Warn at</th><th>On sale</th></tr></thead>
        <tbody data-variants><?php foreach ($variants ?: [[]] as $i => $v): ?><?= partial('variant-row', ['i' => $i, 'v' => $v]) ?><?php endforeach; ?></tbody></table>
        <template id="variant-row"><?= partial('variant-row', ['i' => '__i__', 'v' => []]) ?></template>
        <button type="button" class="btn btn-sm mt-3" data-add-variant>Add another option</button></section>
    <button class="btn btn-brand px-8">Save product</button>
</form>
<?php if ($product['id'] && App\Services\Auth::isAdmin()): ?><form method="post" action="<?= e(url("/admin/products/{$product['id']}/delete")) ?>" class="mt-6" data-confirm="Delete this product for good? To hide it instead, untick Show in the store."><?= csrf_field() ?><button class="btn btn-danger">Delete product</button></form><?php endif; ?>
