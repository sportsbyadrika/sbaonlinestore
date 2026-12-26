<?php foreach (App\Core\Session::pull('flash', []) as $flash): ?>
    <?php $tone = ['error' => 'border-red-600 bg-red-50', 'success' => 'border-green-600 bg-green-50'][$flash['type']] ?? 'border-sky-600 bg-sky-50'; ?>
    <div class="mb-4 rounded-md border-l-4 px-4 py-3 text-sm <?= $tone ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
