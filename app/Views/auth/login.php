<div class="card mx-auto max-w-md">
    <h1 class="mb-4 text-2xl font-semibold"><?= $admin ? 'Admin sign in' : 'Sign in' ?></h1>
    <form method="post" action="<?= e(url('/login')) ?>" class="space-y-4">
        <?= csrf_field() ?><?php if ($admin): ?><input type="hidden" name="admin" value="1"><?php endif; ?>
        <div><label class="label" for="login">Email or mobile number</label><input class="field" id="login" name="login" value="<?= e(old('login')) ?>" autocomplete="username" maxlength="190" required><?= field_error('login') ?></div>
        <div><div class="flex justify-between"><label class="label" for="password">Password</label><a class="link text-sm" href="<?= e(url('/forgot-password')) ?>">Forgot password?</a></div><input class="field" id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn-brand w-full">Sign in</button>
    </form>
    <?php if (!$admin): ?><p class="mt-6 border-t border-neutral-200 pt-4 text-center text-sm">New here?</p><a class="btn mt-2 w-full" href="<?= e(url('/register')) ?>">Create your account</a><?php endif; ?>
</div>
