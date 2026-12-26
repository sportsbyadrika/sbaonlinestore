<?php
$facets = $result['facets'];
$group = static function (string $heading, string $field, array $options, array $selected): void {
    if (count($options) < 2 && !$selected) {
        return;
    } ?>
    <fieldset class="border-t border-neutral-200 pt-3">
        <legend class="float-left mb-1 w-full text-sm font-bold"><?= e($heading) ?></legend>
        <div class="clear-both max-h-56 space-y-1 overflow-y-auto">
            <?php foreach ($options as $option): ?>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="<?= e($field) ?>" value="<?= e($option['value']) ?>" data-autosubmit class="size-4 accent-link" <?= in_array($option['value'], $selected, true) ? 'checked' : '' ?>>
                    <span><?= e($option['value']) ?> <span class="text-neutral-600">(<?= (int) $option['n'] ?>)</span></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
<?php };
$first = $result['total'] ? ($result['page'] - 1) * $result['per_page'] + 1 : 0;
$clear = url(current_path(), array_filter(['q' => $filters['q'], 'category' => input('category')]));
?>
<?php if (!empty($category['parent_name'])): ?>
    <nav class="mb-2 text-sm" aria-label="Breadcrumb"><a class="link" href="<?= e(url('/category/' . $category['parent_slug'])) ?>"><?= e($category['parent_name']) ?></a> &rsaquo; <?= e($category['name']) ?></nav>
<?php endif; ?>
<div class="grid items-start gap-4 lg:grid-cols-[240px_1fr]">
    <aside>
        <button type="button" class="btn w-full lg:hidden" data-toggle="#filters">Filters</button>
        <form id="filters" method="get" action="<?= e(url(current_path())) ?>" class="card mt-3 hidden space-y-4 lg:mt-0 lg:block" aria-label="Filters">
            <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
            <?php if (input('category') !== ''): ?><input type="hidden" name="category" value="<?= e(input('category')) ?>"><?php endif; ?>
            <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>">
            <div>
                <h2 class="mb-1 text-sm font-bold">Category</h2>
                <ul class="space-y-1 text-sm">
                    <li><a class="hover:text-link hover:underline <?= $category === null ? 'font-semibold' : '' ?>" href="<?= e(url('/products')) ?>"><?= e(setting('label_all')) ?></a></li>
                    <?php foreach ($siblings ? [] : App\Services\Catalog::menu() as $item): ?>
                        <li><a class="hover:text-link hover:underline <?= ($category['id'] ?? 0) === $item['id'] ? 'font-semibold' : '' ?>" href="<?= e(url('/category/' . $item['slug'])) ?>"><?= e($item['name']) ?></a></li>
                    <?php endforeach; ?>
                    <?php foreach ($siblings as $item): ?>
                        <li class="pl-3"><a class="hover:text-link hover:underline <?= $category['id'] === $item['id'] ? 'font-semibold' : '' ?>" href="<?= e(url('/category/' . $item['slug'])) ?>"><?= e($item['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <fieldset class="border-t border-neutral-200 pt-3">
                <legend class="float-left mb-1 w-full text-sm font-bold">Price</legend>
                <div class="clear-both flex items-center gap-2">
                    <input name="min" inputmode="decimal" aria-label="Lowest price" placeholder="Min" value="<?= e(input('min')) ?>" class="field px-2 py-1">
                    <input name="max" inputmode="decimal" aria-label="Highest price" placeholder="Max" value="<?= e(input('max')) ?>" class="field px-2 py-1">
                    <button class="btn btn-sm">Go</button>
                </div>
            </fieldset>
            <label class="flex items-center gap-2 border-t border-neutral-200 pt-3 text-sm">
                <input type="checkbox" name="stock" value="1" data-autosubmit class="size-4 accent-link" <?= $filters['in_stock'] ? 'checked' : '' ?>> In stock only
            </label>
            <?php
            $group('Brand', 'brand[]', $facets['brands'], $filters['brands']);
            $group(setting('label_size'), 'size[]', $facets['sizes'], $filters['sizes']);
            $group(setting('label_colour'), 'colour[]', $facets['colours'], $filters['colours']);
            foreach ($facets['attributes'] as $name => $options) {
                $group((string) $name, "attr[$name][]", $options, $filters['attrs'][$name] ?? []);
            }
            ?>
            <a class="link block border-t border-neutral-200 pt-3 text-sm" href="<?= e($clear) ?>">Clear all filters</a>
        </form>
    </aside>
    <section>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-neutral-200 bg-white px-4 py-3">
            <div>
                <h1 class="text-lg font-bold"><?= e($title) ?></h1>
                <p class="text-sm text-neutral-600"><?= $result['total'] ? $first . '-' . ($first + count($result['rows']) - 1) . ' of ' . $result['total'] . ($result['total'] === 1 ? ' product' : ' products') : 'No products' ?></p>
            </div>
            <form method="get" action="<?= e(url(current_path())) ?>" class="flex items-center gap-2 text-sm">
                <?php foreach (explode('&', http_build_query(array_diff_key($_GET, ['sort' => 1, 'page' => 1]))) as $pair): ?>
                    <?php if ($pair !== ''): [$k, $v] = array_map('urldecode', array_pad(explode('=', $pair, 2), 2, '')); ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endif; ?>
                <?php endforeach; ?>
                <label for="sort">Sort by</label>
                <select id="sort" name="sort" data-autosubmit class="field w-auto py-1.5">
                    <?php foreach (App\Services\Catalog::SORTS as $key => [$label]): ?><option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
                <noscript><button class="btn btn-sm">Sort</button></noscript>
            </form>
        </div>
        <?php if ($result['rows']): ?>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4">
                <?php foreach ($result['rows'] as $p): ?><?= partial('product-card', ['p' => $p]) ?><?php endforeach; ?>
            </div>
            <?= partial('pagination', ['result' => $result]) ?>
        <?php else: ?>
            <div class="card py-12 text-center">
                <p class="font-semibold">Nothing matches.</p>
                <p class="mt-1 text-sm text-neutral-600">Try fewer filters or a different word.</p>
                <a class="btn mt-4" href="<?= e(url('/products')) ?>">See all products</a>
            </div>
        <?php endif; ?>
    </section>
</div>
