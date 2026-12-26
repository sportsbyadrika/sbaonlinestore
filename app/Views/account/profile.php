<?= partial('account-nav') ?>
<h1 class="mb-4 text-2xl font-semibold">Hello, <?= e($user['name']) ?></h1>
<div class="grid items-start gap-4 lg:grid-cols-2">
    <section class="card">
        <div class="mb-3 flex justify-between"><h2 class="text-lg font-bold">Recent orders</h2><a class="link text-sm" href="<?= e(url('/account/orders')) ?>">See all</a></div>
        <?= partial('order-list', ['orders' => $recent]) ?>
    </section>
    <section class="card">
        <div class="mb-3 flex justify-between"><h2 class="text-lg font-bold"><?= e(setting('label_cart')) ?></h2><a class="link text-sm" href="<?= e(url('/cart')) ?>">Open</a></div>
        <?php if ($cart['items']): ?>
            <ul class="divide-y divide-neutral-200 text-sm"><?php foreach ($cart['items'] as $item): ?><li class="flex justify-between gap-3 py-2"><span><?= e($item['name']) ?><?= ($l = variant_label($item)) ? ' (' . e($l) . ')' : '' ?> x <?= (int) $item['quantity'] ?></span><strong><?= e(money($item['line_total'])) ?></strong></li><?php endforeach; ?></ul>
        <?php else: ?><p class="text-sm">Your cart is empty.</p><?php endif; ?>
    </section>
    <section class="card">
        <h2 class="mb-3 text-lg font-bold">Your details</h2>
        <dl class="mb-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-1 text-sm">
            <dt class="font-semibold">Email</dt><dd class="break-all"><?= e($user['email']) ?></dd>
            <dt class="font-semibold">Mobile</dt><dd><?= e($user['mobile']) ?><?php if (App\Services\Settings::mobileOtpEnabled()): ?> <span class="text-neutral-600">(<?= $user['mobile_verified_at'] ? 'verified' : 'not verified' ?>)</span><?php endif; ?></dd>
        </dl>
        <form method="post" action="<?= e(url('/account')) ?>" class="flex items-end gap-2"><?= csrf_field() ?>
            <div class="flex-1"><label class="label" for="name">Name</label><input class="field" id="name" name="name" value="<?= e(old('name', $user['name'])) ?>" maxlength="100" required><?= field_error('name') ?></div><button class="btn">Save</button>
        </form>
        <details class="mt-4 border-t border-neutral-200 pt-3" <?= isset($_SESSION['errors']['value']) || isset($_SESSION['errors']['contact_password']) ? 'open' : '' ?>>
            <summary class="link text-sm">Change or verify email or mobile</summary>
            <form method="post" action="<?= e(url('/account/contact')) ?>" class="mt-3 space-y-3"><?= csrf_field() ?>
                <div><label class="label" for="type">Change</label><select class="field" id="type" name="type"><option value="email">Email</option><option value="mobile" <?= old('type') === 'mobile' ? 'selected' : '' ?>>Mobile number</option></select></div>
                <div><label class="label" for="value">New email or number</label><input class="field" id="value" name="value" value="<?= e(old('value')) ?>" maxlength="190" required><?= field_error('value') ?></div>
                <div><label class="label" for="contact_password">Current password</label><input class="field" id="contact_password" name="contact_password" type="password" autocomplete="current-password" required><?= field_error('contact_password') ?></div>
                <button class="btn">Continue</button>
            </form>
        </details>
    </section>
    <section class="card">
        <h2 class="mb-3 text-lg font-bold">Change password</h2>
        <form method="post" action="<?= e(url('/account/password')) ?>" class="space-y-3"><?= csrf_field() ?>
            <div><label class="label" for="current_password">Current password</label><input class="field" id="current_password" name="current_password" type="password" autocomplete="current-password" required><?= field_error('current_password') ?></div>
            <div><label class="label" for="password">New password</label><input class="field" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><?= field_error('password') ?></div>
            <button class="btn">Change password</button>
        </form>
    </section>
</div>
