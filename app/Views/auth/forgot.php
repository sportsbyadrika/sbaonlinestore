<div class="card mx-auto max-w-md">
    <h1 class="mb-2 text-2xl font-semibold">Forgot password</h1>
    <p class="mb-4 text-sm">Enter your account email and we will send you a code.</p>
    <form method="post" action="<?= e(url('/forgot-password')) ?>" class="space-y-4"><?= csrf_field() ?>
        <div><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" required><?= field_error('email') ?></div>
        <button class="btn btn-brand w-full">Send code</button>
    </form>
</div>
