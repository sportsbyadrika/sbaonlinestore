<?= partial('account-nav') ?>
<section class="card">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Your orders</h1>
        <form method="get" class="flex gap-2" role="search"><label class="sr-only" for="q">Search your orders</label><input class="field" id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Product or order number"><button class="btn">Search</button></form>
    </div>
    <?= partial('order-list', ['orders' => $result['rows']]) ?>
    <?= partial('pagination', ['result' => $result]) ?>
</section>
