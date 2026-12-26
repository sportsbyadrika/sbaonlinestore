<nav class="mb-4 flex flex-wrap items-center gap-2 text-sm" aria-label="Your account">
    <?php foreach (['/account' => 'Profile', '/account/orders' => 'Orders', '/account/addresses' => 'Addresses', '/cart' => setting('label_cart')] as $path => $label): ?>
        <?php $on = current_path() === $path || $path !== '/account' && str_starts_with(current_path(), $path); ?>
        <a href="<?= e(url($path)) ?>" <?= $on ? 'aria-current="page"' : '' ?> class="btn btn-sm <?= $on ? 'btn-dark' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <form method="post" action="<?= e(url('/logout')) ?>" class="ml-auto"><?= csrf_field() ?><button class="link">Sign out</button></form>
</nav>
