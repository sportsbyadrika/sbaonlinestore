<?php $tone = ['pending' => 'bg-amber-100 text-amber-900', 'delivered' => 'bg-green-100 text-green-900', 'cancelled' => 'bg-red-100 text-red-900', 'returned' => 'bg-red-100 text-red-900'][$status] ?? 'bg-sky-100 text-sky-900'; ?>
<span class="badge <?= $tone ?>"><?= e(App\Services\Orders::LABELS[$status] ?? $status) ?></span>
