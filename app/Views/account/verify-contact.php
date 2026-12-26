<div class="card mx-auto max-w-md">
    <h1 class="mb-2 text-2xl font-semibold">Enter your code</h1>
    <p class="mb-4 text-sm">We sent a 6-digit code to <?= e($change['value']) ?>.</p>
    <form method="post" action="<?= e(url('/account/contact/verify')) ?>" class="space-y-4"><?= csrf_field() ?>
        <div><label class="label" for="code">Code</label><input class="field text-center text-lg tracking-[0.4em]" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required><?= field_error('code') ?></div>
        <button class="btn btn-brand w-full">Confirm</button>
    </form>
</div>
