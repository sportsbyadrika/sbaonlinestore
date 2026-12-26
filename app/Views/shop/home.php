<section class="mb-4 overflow-hidden rounded-lg bg-bar text-white">
    <div class="grid items-center md:grid-cols-2">
        <div class="px-6 py-10 sm:px-12 sm:py-16">
            <h1 class="text-3xl font-bold text-balance sm:text-4xl"><?= e(setting('hero_title')) ?></h1>
            <p class="mt-3 max-w-md text-neutral-200"><?= e(setting('hero_text')) ?></p>
            <a href="<?= e(url('/products')) ?>" class="btn btn-brand mt-6 px-7"><?= e(setting('hero_button')) ?></a>
        </div>
        <?php if (setting('hero_image') !== ''): ?>
            <img src="<?= e(image_url(setting('hero_image'))) ?>" alt="" class="h-full max-h-96 w-full object-cover">
        <?php elseif ($featured): ?>
            <div class="hidden grid-cols-3 gap-3 p-6 md:grid">
                <?php foreach (array_slice($featured, 0, 3) as $p): ?>
                    <a href="<?= e(url('/product/' . $p['slug'])) ?>" class="rounded-lg bg-white p-2"><img src="<?= e(image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" class="aspect-square w-full object-contain"></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php if ($categories): ?>
<section class="mb-4 grid grid-cols-2 gap-4 lg:grid-cols-4" aria-label="Shop by category">
    <?php foreach ($categories as $c): ?>
        <a href="<?= e(url('/category/' . $c['slug'])) ?>" class="card group">
            <h2 class="mb-3 text-base font-bold sm:text-xl"><?= e($c['name']) ?></h2>
            <img src="<?= e(image_url($c['image'])) ?>" alt="" loading="lazy" class="aspect-[4/3] w-full rounded bg-neutral-50 object-contain">
            <span class="link mt-3 block text-sm group-hover:underline">Shop now</span>
        </a>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php foreach ([['label_featured', $featured], ['label_new', $latest]] as [$label, $list]): ?>
    <?php if ($list): ?>
    <section class="mb-4">
        <h2 class="mb-3 text-xl font-bold"><?= e(setting($label)) ?></h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            <?php foreach ($list as $p): ?><?= partial('product-card', ['p' => $p]) ?><?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
<?php endforeach; ?>
