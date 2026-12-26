<h1 class="mb-4 text-2xl font-semibold">Orders</h1>
<div class="mb-3 flex flex-wrap gap-2">
    <a class="btn btn-sm <?= $status === '' ? 'btn-dark' : '' ?>" href="<?= e(url('/admin/orders', array_filter(['q' => $q]))) ?>">All (<?= array_sum($counts) ?>)</a>
    <?php foreach (App\Services\Orders::LABELS as $key => $label): ?><a class="btn btn-sm <?= $status === $key ? 'btn-dark' : '' ?>" href="<?= e(url('/admin/orders', array_filter(['q' => $q, 'status' => $key]))) ?>"><?= e($label) ?> (<?= (int) ($counts[$key] ?? 0) ?>)</a><?php endforeach; ?>
</div>
<form method="get" class="mb-3 flex max-w-xl gap-2" role="search"><?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?><label class="sr-only" for="q">Search orders</label><input class="field" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Order number, customer, mobile, city or tracking number"><button class="btn">Search</button></form>
<section class="card overflow-x-auto"><?= partial('admin-orders-table', ['orders' => $result['rows']]) ?><?= partial('pagination', ['result' => $result]) ?></section>
