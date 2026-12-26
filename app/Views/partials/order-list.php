<?php if (!$orders): ?><p class="text-sm">No orders found.</p><?php endif; ?>
<ul class="divide-y divide-neutral-200">
    <?php foreach ($orders as $o): ?>
        <li class="py-3"><a class="group block text-sm" href="<?= e(url('/account/orders/' . $o['order_number'])) ?>">
            <span class="flex flex-wrap items-center justify-between gap-2"><strong class="group-hover:text-link group-hover:underline"><?= e($o['order_number']) ?></strong><?= partial('status', ['status' => $o['status']]) ?></span>
            <span class="mt-1 block text-neutral-700"><?= e(str_limit((string) $o['item_names'], 120)) ?></span>
            <span class="mt-1 block text-neutral-600"><?= e(format_date($o['created_at'])) ?>, <?= e(money($o['total'])) ?></span>
        </a></li>
    <?php endforeach; ?>
</ul>
