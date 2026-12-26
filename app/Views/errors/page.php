<div class="card mx-auto my-10 max-w-xl text-center">
    <p class="text-sm font-semibold text-neutral-600"><?= (int) $status ?></p>
    <h1 class="mt-1 text-2xl font-bold"><?= e($title) ?></h1>
    <p class="mt-3"><?= e($message) ?></p>
    <a class="btn btn-brand mt-6" href="<?= e(url('/')) ?>">Go to the home page</a>
</div>
