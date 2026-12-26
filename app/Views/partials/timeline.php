<?php
use App\Services\Orders;

$ended = in_array($order['status'], ['cancelled', 'returned'], true);
$reached = array_column($order['history'], 'created_at', 'status');
$position = array_search($order['status'], Orders::JOURNEY, true);
$steps = $ended ? array_keys($reached) : Orders::JOURNEY;
?>
<ol class="grid gap-3 sm:auto-cols-fr sm:grid-flow-col">
    <?php foreach ($steps as $i => $step): $done = $ended || $i <= $position; ?>
        <li class="border-l-4 pl-3 text-sm sm:border-t-4 sm:border-l-0 sm:pt-2 sm:pl-0 <?= $done ? (in_array($step, ['cancelled', 'returned'], true) ? 'border-red-600' : 'border-green-600') : 'border-neutral-300 text-neutral-600' ?>">
            <span class="font-semibold"><?= e(Orders::LABELS[$step]) ?></span>
            <?php if (isset($reached[$step])): ?><span class="block text-xs text-neutral-600"><?= e(format_date($reached[$step])) ?></span><?php elseif (!$done): ?><span class="sr-only">not yet</span><?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>
