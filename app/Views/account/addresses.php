<?= partial('account-nav') ?>
<?php $input = static function (string $name, string $label, string $complete, int $max, bool $required = true) use ($editing): void { ?>
    <div><label class="label" for="<?= $name ?>"><?= e($label) ?></label><input class="field" id="<?= $name ?>" name="<?= $name ?>" value="<?= e(old($name, $editing[$name] ?? '')) ?>" autocomplete="<?= $complete ?>" maxlength="<?= $max ?>" <?= $required ? 'required' : '' ?>><?= field_error($name) ?></div>
<?php }; ?>
<div class="grid items-start gap-4 lg:grid-cols-2">
    <form method="post" action="<?= e(url('/account/addresses')) ?>" class="card space-y-3">
        <h1 class="text-xl font-semibold"><?= $editing ? 'Edit address' : 'Add an address' ?></h1>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>"><input type="hidden" name="next" value="<?= e($next) ?>">
        <?php $input('name', 'Receiver\'s name', 'name', 100); $input('mobile', 'Mobile number', 'tel', 20); $input('line1', 'House number and street', 'address-line1', 190); $input('line2', 'Area or landmark (optional)', 'address-line2', 190, false); ?>
        <div class="grid gap-3 sm:grid-cols-3"><?php $input('city', 'Town or city', 'address-level2', 100); $input('state', 'State', 'address-level1', 100); $input('postcode', 'PIN code', 'postal-code', 12); ?></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" class="size-4 accent-link" <?= !empty($editing['is_default']) ? 'checked' : '' ?>> Use as my default address</label>
        <button class="btn btn-brand">Save address</button>
    </form>
    <section class="space-y-3">
        <?php foreach ($addresses as $a): ?>
            <div class="card text-sm">
                <p><strong><?= e($a['name']) ?></strong> <?php if ($a['is_default']): ?><span class="badge bg-neutral-200">Default</span><?php endif; ?></p>
                <p><?= e(implode(', ', array_filter([$a['line1'], $a['line2'], $a['city'], $a['state'], $a['postcode']]))) ?></p><p><?= e($a['mobile']) ?></p>
                <div class="mt-2 flex gap-4"><a class="link" href="<?= e(url('/account/addresses/' . $a['id'])) ?>">Edit</a><form method="post" action="<?= e(url("/account/addresses/{$a['id']}/delete")) ?>" data-confirm="Delete this address?"><?= csrf_field() ?><button class="link">Delete</button></form></div>
            </div>
        <?php endforeach; ?>
        <?php if (!$addresses): ?><p class="card text-sm">You have no saved addresses yet.</p><?php endif; ?>
    </section>
</div>
