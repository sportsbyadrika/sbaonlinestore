<?php
use App\Services\Auth;

$links = ['/admin' => 'Dashboard', '/admin/orders' => 'Orders', '/admin/products' => 'Products', '/admin/categories' => 'Categories', '/admin/stock' => 'Stock'];
if (Auth::isAdmin()) {
    $links += ['/admin/reports' => 'Reports', '/admin/users' => 'Users', '/admin/pages' => 'Pages', '/admin/settings' => 'Settings', '/admin/activity' => 'Activity'];
}
$path = current_path();
?>
<!doctype html>
<html lang="en" data-theme="<?= e(setting('theme')) ?>">
<head><?= partial('head', ['title' => ($title ?? 'Admin') . ' | Admin']) ?><meta name="robots" content="noindex"></head>
<body class="min-h-screen">
<header class="bg-top text-white">
    <div class="mx-auto flex max-w-[1500px] flex-wrap items-center gap-3 px-4 py-2">
        <a href="<?= e(url('/admin')) ?>" class="text-lg font-bold"><?= e(setting('store_name')) ?> <span class="font-normal text-neutral-300">Admin</span></a>
        <form action="<?= e(url('/admin/search')) ?>" method="get" role="search" class="order-last flex w-full rounded-md bg-white text-ink md:order-none md:mx-4 md:w-auto md:max-w-xl md:flex-1">
            <label class="sr-only" for="admin-search">Search everything</label>
            <input id="admin-search" name="q" type="search" maxlength="100" value="<?= $path === '/admin/search' ? e(input('q')) : '' ?>" placeholder="Search products, orders<?= Auth::isAdmin() ? ', customers' : '' ?>" class="min-w-0 flex-1 px-3 py-2 text-base outline-none sm:text-sm">
            <button class="rounded-r-md bg-brand px-4 text-sm font-semibold text-brand-ink">Search</button>
        </form>
        <div class="ml-auto flex items-center gap-4 text-sm"><a class="hover:underline" href="<?= e(url('/')) ?>">View store</a><form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="hover:underline">Sign out</button></form></div>
    </div>
    <nav class="bg-bar" aria-label="Admin"><div class="mx-auto flex max-w-[1500px] gap-1 overflow-x-auto px-3 py-1 text-sm whitespace-nowrap">
        <?php foreach ($links as $href => $label): $on = $href === '/admin' ? $path === $href : str_starts_with($path, $href); ?>
            <a href="<?= e(url($href)) ?>" <?= $on ? 'aria-current="page"' : '' ?> class="rounded px-3 py-1.5 hover:bg-white/15 <?= $on ? 'bg-white/20 font-semibold' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div></nav>
</header>
<main class="mx-auto max-w-[1500px] px-4 py-5"><div class="sticky top-2 z-30"><?= partial('flash') ?></div><?= $content ?></main>
</body>
</html>
