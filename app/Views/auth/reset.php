<div class="card mx-auto max-w-md">
    <h1 class="mb-2 text-2xl font-semibold">Set a new password</h1>
    <p class="mb-4 text-sm">If <?= e($email) ?> has an account, a 6-digit code is on its way.</p>
    <form method="post" action="<?= e(url('/reset-password')) ?>" class="space-y-4"><?= csrf_field() ?>
        <div><label class="label" for="code">Code</label><input class="field text-center text-lg tracking-[0.4em]" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required><?= field_error('code') ?></div>
        <div><label class="label" for="password">New password</label><input class="field" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><p class="hint">At least 8 characters, with a number or symbol.</p><?= field_error('password') ?></div>
        <button class="btn btn-brand w-full">Change password</button>
    </form>
    <p class="mt-4 text-sm"><a class="link" href="<?= e(url('/forgot-password')) ?>">Send another code</a></p>
</div>
