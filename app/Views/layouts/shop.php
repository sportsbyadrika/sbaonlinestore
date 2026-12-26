<?php
use App\Services\Auth;
use App\Services\Cart;
use App\Services\Catalog;

$me = Auth::user();
$menu = Catalog::menu();
$footerPages = App\Core\Database::all("SELECT title, slug, footer_column FROM pages WHERE footer_column <> 'none' ORDER BY sort_order, title");
$currentCategory = $category['parent_slug'] ?? $category['slug'] ?? '';
$phone = setting('contact_phone');
?>
<!doctype html>
<html lang="en" data-theme="<?= e(setting('theme')) ?>">
<head>
    <?= partial('head', array_filter(['title' => $title ?? null])) ?>
    <meta name="description" content="<?= e(($metaDescription ?? '') ?: setting('store_description')) ?>">
</head>
<body class="flex min-h-screen flex-col">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-3">Skip to content</a>
<?php if (setting('announcement') !== ''): ?>
    <p class="bg-brand px-4 py-1.5 text-center text-sm font-medium text-brand-ink"><?= e(setting('announcement')) ?></p>
<?php endif; ?>
<header class="bg-top text-white">
    <div class="mx-auto flex max-w-[1500px] flex-wrap items-center gap-x-4 gap-y-2 px-3 py-2 lg:flex-nowrap">
        <a href="<?= e(url('/')) ?>" class="mr-auto rounded px-2 py-1.5 text-xl font-bold tracking-tight hover:ring-1 hover:ring-white lg:mr-0">
            <?php if (setting('store_logo') !== ''): ?>
                <img src="<?= e(image_url(setting('store_logo'))) ?>" alt="<?= e(setting('store_name')) ?>" class="h-9 w-auto">
            <?php else: ?>
                <?= e(setting('store_name')) ?>
            <?php endif; ?>
        </a>
        <form action="<?= e(url('/products')) ?>" method="get" role="search" class="relative order-last flex w-full rounded-md bg-white text-ink focus-within:ring-3 focus-within:ring-brand lg:order-none lg:flex-1">
            <label class="sr-only" for="search-category">Search in</label>
            <select id="search-category" name="category" class="hidden max-w-44 rounded-l-md border-r border-neutral-300 bg-neutral-100 px-2 text-xs sm:block">
                <option value="">All</option>
                <?php foreach ($menu as $item): ?>
                    <option value="<?= e($item['slug']) ?>" <?= $currentCategory === $item['slug'] ? 'selected' : '' ?>><?= e($item['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="search"><?= e(setting('label_search')) ?></label>
            <input id="search" name="q" type="search" value="<?= e(input('q')) ?>" placeholder="<?= e(setting('label_search')) ?>" maxlength="100" autocomplete="off" data-suggest="<?= e(url('/search/suggest')) ?>" class="min-w-0 flex-1 rounded-l-md px-3 py-2.5 text-base outline-none sm:rounded-none sm:text-sm">
            <button class="rounded-r-md bg-brand px-4 text-brand-ink hover:bg-brand-strong" aria-label="Search">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
            </button>
            <div id="suggestions" class="absolute top-full right-0 left-0 z-40 mt-1 hidden overflow-hidden rounded-md border border-neutral-300 bg-white shadow-lg"></div>
        </form>
        <a href="<?= e(url($me ? '/account' : '/login')) ?>" class="rounded px-2 py-1 text-sm leading-tight hover:ring-1 hover:ring-white">
            <span class="block text-xs text-neutral-300">Hello, <?= $me ? e(str_limit(explode(' ', $me['name'])[0], 14)) : 'sign in' ?></span>
            <span class="font-bold">Account</span>
        </a>
        <a href="<?= e(url('/account/orders')) ?>" class="hidden rounded px-2 py-1 text-sm leading-tight hover:ring-1 hover:ring-white sm:block">
            <span class="block text-xs text-neutral-300">Track</span>
            <span class="font-bold">Orders</span>
        </a>
        <a href="<?= e(url('/cart')) ?>" class="flex items-end gap-1 rounded px-2 py-1 text-sm font-bold hover:ring-1 hover:ring-white">
            <span class="relative">
                <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 4h3l2.4 11h11L21 7.5H6"/><circle cx="9" cy="19" r="1.5"/><circle cx="17" cy="19" r="1.5"/></svg>
                <?php $count = $me ? Cart::count((int) $me['id']) : 0; ?>
                <?php if ($count): ?><span class="absolute -top-1 -right-1 rounded-full bg-brand px-1.5 text-xs text-brand-ink"><?= $count ?></span><?php endif; ?>
            </span>
            <?= e(setting('label_cart')) ?>
        </a>
    </div>
    <nav class="bg-bar" aria-label="Categories">
        <div class="mx-auto flex max-w-[1500px] items-center gap-1 overflow-x-auto px-3 py-1 text-sm whitespace-nowrap">
            <a href="<?= e(url('/products')) ?>" class="rounded px-2 py-1.5 font-bold hover:ring-1 hover:ring-white hover:ring-inset"><?= e(setting('label_all')) ?></a>
            <?php foreach ($menu as $item): ?>
                <a href="<?= e(url('/category/' . $item['slug'])) ?>" class="rounded px-2 py-1.5 hover:ring-1 hover:ring-white hover:ring-inset <?= $currentCategory === $item['slug'] ? 'bg-white/15 font-semibold' : '' ?>"><?= e($item['name']) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('/contact')) ?>" class="rounded px-2 py-1.5 hover:ring-1 hover:ring-white hover:ring-inset">Contact us</a>
            <?php if (Auth::isStaff()): ?>
                <a href="<?= e(url('/admin')) ?>" class="ml-auto rounded px-2 py-1.5 font-semibold hover:ring-1 hover:ring-white hover:ring-inset">Admin panel</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main id="main" class="mx-auto w-full max-w-[1500px] flex-1 px-3 py-4">
    <?= partial('flash') ?>
    <?= $content ?>
</main>
<footer class="mt-8 bg-bar text-sm text-neutral-200">
    <a href="#main" class="block bg-[#37475a] py-3 text-center text-white hover:bg-[#485769]">Back to top</a>
    <div class="mx-auto grid max-w-6xl gap-8 px-6 py-10 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <h2 class="mb-2 text-base font-bold text-white"><?= e(setting('store_name')) ?></h2>
            <p class="leading-relaxed"><?= nl2br(e(setting('footer_about') ?: setting('store_description'))) ?></p>
        </div>
        <?php foreach (['about' => 'footer_about_title', 'help' => 'footer_help_title'] as $column => $heading): ?>
            <div>
                <h2 class="mb-2 text-base font-bold text-white"><?= e(setting($heading)) ?></h2>
                <ul class="space-y-2">
                    <?php foreach ($footerPages as $link): ?>
                        <?php if ($link['footer_column'] === $column): ?><li><a class="hover:underline" href="<?= e(url('/page/' . $link['slug'])) ?>"><?= e($link['title']) ?></a></li><?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($column === 'help'): ?>
                        <li><a class="hover:underline" href="<?= e(url('/account')) ?>">Your account</a></li>
                        <li><a class="hover:underline" href="<?= e(url('/account/orders')) ?>">Track your order</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endforeach; ?>
        <div>
            <h2 class="mb-2 text-base font-bold text-white">Contact</h2>
            <address class="space-y-2 not-italic">
                <?php if (setting('contact_address') !== ''): ?><p><?= nl2br(e(setting('contact_address'))) ?></p><?php endif; ?>
                <?php if ($phone !== ''): ?><p><a class="hover:underline" href="tel:<?= e(preg_replace('/[^\d+]/', '', $phone)) ?>"><?= e($phone) ?></a></p><?php endif; ?>
                <?php if (setting('contact_email') !== ''): ?><p><a class="hover:underline" href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a></p><?php endif; ?>
                <p class="flex gap-4">
                    <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $name): ?>
                        <?php if (setting("social_$key") !== ''): ?><a class="underline" rel="noopener" target="_blank" href="<?= e(setting("social_$key")) ?>"><?= $name ?></a><?php endif; ?>
                    <?php endforeach; ?>
                </p>
            </address>
        </div>
    </div>
    <div class="bg-top px-6 py-5 text-center text-xs text-neutral-300">
        <p>&copy; <?= date('Y') ?> <?= e(setting('company_name') ?: setting('store_name')) ?>. <?= e(setting('footer_copyright')) ?></p>
        <?php $legal = array_filter(['GSTIN' => setting('company_gstin'), 'FSSAI' => setting('company_fssai'), 'Reg. no.' => setting('company_registration')]); ?>
        <?php if ($legal): ?><p class="mt-1"><?= e(implode('  |  ', array_map(static fn ($k, $v) => "$k $v", array_keys($legal), $legal))) ?></p><?php endif; ?>
    </div>
</footer>
</body>
</html>
