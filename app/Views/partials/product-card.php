<?php $off = $p['mrp'] > $p['price'] ? (int) round(100 - $p['price'] * 100 / $p['mrp']) : 0; ?>
<article class="flex h-full flex-col rounded-lg border border-neutral-200 bg-white p-3">
    <a href="<?= e(url('/product/' . $p['slug'])) ?>" class="group flex flex-1 flex-col">
        <img src="<?= e(image_url($p['image'])) ?>" alt="" loading="lazy" width="300" height="300" class="mb-3 aspect-square w-full rounded bg-neutral-50 object-contain">
        <h3 class="line-clamp-2 text-sm leading-snug font-medium group-hover:text-link group-hover:underline"><?= e($p['name']) ?></h3>
        <?php if ($p['brand'] !== ''): ?><p class="mt-0.5 text-xs text-neutral-600"><?= e($p['brand']) ?></p><?php endif; ?>
        <p class="mt-auto pt-2">
            <?php if ($p['max_price'] > $p['price']): ?><span class="text-xs text-neutral-600">From</span><?php endif; ?>
            <span class="text-lg font-semibold"><?= e(money($p['price'])) ?></span>
            <?php if ($off): ?><span class="text-xs whitespace-nowrap text-neutral-600">M.R.P. <s><?= e(money($p['mrp'])) ?></s> <span class="font-semibold text-red-700"><?= $off ?>% off</span></span><?php endif; ?>
        </p>
        <?php if ($p['stock'] < 1): ?><p class="text-xs font-semibold text-red-700">Out of stock</p><?php endif; ?>
    </a>
</article>
