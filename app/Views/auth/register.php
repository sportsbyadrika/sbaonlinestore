<div class="card mx-auto max-w-md">
    <h1 class="mb-4 text-2xl font-semibold">Create account</h1>
    <form method="post" action="<?= e(url('/register')) ?>" class="space-y-4">
        <?= csrf_field() ?>
        <div><label class="label" for="name">Your name</label><input class="field" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" maxlength="100" required><?= field_error('name') ?></div>
        <div><label class="label" for="email">Email</label><input class="field" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" maxlength="190" required><p class="hint">We will send a code to this address.</p><?= field_error('email') ?></div>
        <div><label class="label" for="mobile">Mobile number</label><input class="field" id="mobile" name="mobile" type="tel" value="<?= e(old('mobile')) ?>" autocomplete="tel" maxlength="20" required><?php if (App\Services\Settings::mobileOtpEnabled()): ?><p class="hint">We will also send a code by SMS.</p><?php endif; ?><?= field_error('mobile') ?></div>
        <div><label class="label" for="password">Password</label><input class="field" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><p class="hint">At least 8 characters, with a number or symbol.</p><?= field_error('password') ?></div>
        <button class="btn btn-brand w-full">Continue</button>
    </form>
    <p class="mt-5 border-t border-neutral-200 pt-4 text-sm">Already have an account? <a class="link" href="<?= e(url('/login')) ?>">Sign in</a></p>
</div>
