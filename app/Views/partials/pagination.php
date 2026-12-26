<?php if ($result['pages'] > 1): ?>
<nav class="mt-5 flex items-center justify-center gap-3 text-sm" aria-label="Pages">
    <?php if ($result['page'] > 1): ?><a class="btn btn-sm" rel="prev" href="<?= e(query_with(['page' => $result['page'] - 1])) ?>">Previous</a><?php endif; ?>
    <span>Page <?= $result['page'] ?> of <?= $result['pages'] ?></span>
    <?php if ($result['page'] < $result['pages']): ?><a class="btn btn-sm" rel="next" href="<?= e(query_with(['page' => $result['page'] + 1])) ?>">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
