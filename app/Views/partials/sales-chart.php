<?php
// One measure over time, so one colour and no legend. The same figures are in the table below it.
$count = max(1, count($days));
$max = max(1, ...array_column($days, 'sales'));
$unit = 10 ** floor(log10($max));
$top = (int) (ceil($max / $unit * 2) / 2 * $unit);
$left = 70;
$plot = 720;
$slot = $plot / $count;
$bar = min(24, max(1, $slot - 2));
$every = (int) ceil($count / 8);
?>
<figure data-chart>
    <p data-tip class="invisible min-h-5 text-sm font-semibold" aria-live="polite">&nbsp;</p>
    <svg viewBox="0 0 800 220" class="w-full" role="group" aria-label="Sales per day">
        <?php foreach ([0, 0.5, 1] as $part): $y = 185 - 170 * $part; ?>
            <line x1="<?= $left ?>" x2="790" y1="<?= $y ?>" y2="<?= $y ?>" stroke="<?= $part ? '#e5e5e5' : '#a3a3a3' ?>"/>
            <text x="<?= $left - 8 ?>" y="<?= $y + 4 ?>" text-anchor="end" font-size="11" fill="#525252"><?= e(preg_replace('/\.00$/', '', money((int) ($top * $part)))) ?></text>
        <?php endforeach; ?>
        <?php foreach ($days as $i => $d): $h = $d['sales'] / $top * 170; $x = $left + $i * $slot + ($slot - $bar) / 2; $r = min(4, $h, $bar / 2); ?>
            <?php if ($h > 0): ?><path fill="#2a78d6" d="M<?= round($x, 2) ?> 185V<?= round(185 - $h + $r, 2) ?>q0 <?= round(-$r, 2) ?> <?= round($r, 2) ?> <?= round(-$r, 2) ?>h<?= round($bar - 2 * $r, 2) ?>q<?= round($r, 2) ?> 0 <?= round($r, 2) ?> <?= round($r, 2) ?>V185z"/><?php endif; ?>
            <?php if ($i % $every === 0): ?><text x="<?= round($x + $bar / 2, 2) ?>" y="203" text-anchor="middle" font-size="11" fill="#525252"><?= e(date('j M', (int) strtotime($d['day']))) ?></text><?php endif; ?>
            <?php $label = date('j M Y', (int) strtotime($d['day'])) . ': ' . money($d['sales']) . ' from ' . $d['orders'] . ($d['orders'] === 1 ? ' order' : ' orders'); ?>
            <rect x="<?= round($left + $i * $slot, 2) ?>" y="15" width="<?= round($slot, 2) ?>" height="170" fill="transparent" class="hover:fill-sky-600/10" <?= $count <= 31 ? 'tabindex="0"' : '' ?> role="img" data-label="<?= e($label) ?>" aria-label="<?= e($label) ?>"/>
        <?php endforeach; ?>
    </svg>
</figure>
