<?php [$heading, $intro, $fields] = $tabs[$tab]; ?>
<?php if (array_filter($fields, static fn (array $f): bool => $f[1] === 'image')): ?><?= partial('image-editor') ?><?php endif; ?>
<h1 class="mb-4 text-2xl font-semibold">Settings</h1>
<div class="grid items-start gap-4 lg:grid-cols-[220px_1fr]">
<nav class="card flex flex-wrap gap-1 p-2 text-sm lg:flex-col" aria-label="Settings"><?php foreach ($tabs as $key => $t): ?><a href="<?= e(url("/admin/settings/$key")) ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?> class="rounded px-3 py-2 hover:bg-neutral-100 <?= $key === $tab ? 'bg-neutral-200 font-semibold' : '' ?>"><?= e($t[0]) ?></a><?php endforeach; ?></nav>
<div class="max-w-2xl space-y-4">
<form method="post" action="<?= e(url("/admin/settings/$tab")) ?>" enctype="multipart/form-data" class="card space-y-5"><?= csrf_field() ?><div><h2 class="text-lg font-bold"><?= e($heading) ?></h2><p class="text-sm text-neutral-600"><?= e($intro) ?></p></div>
<?php foreach ($fields as $name => $f): [$label, $type, $help] = $f; $saved = setting($name); $secret = str_starts_with($type, 'secret'); $value = $secret ? '' : old($name, $type === 'money' ? money_input($saved) : $saved); ?>
<div>
<?php if ($type === 'toggle'): ?><label class="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" class="size-4" name="<?= $name ?>" value="1" <?= $saved === '1' ? 'checked' : '' ?>> <?= e($label) ?></label>
<?php else: ?><label class="label" for="<?= $name ?>"><?= e($label) ?></label>
<?php if ($type === 'select'): ?><select class="field" id="<?= $name ?>" name="<?= $name ?>"><?php foreach ($f[3] as $key => $text): ?><option value="<?= e($key) ?>" <?= $value === (string) $key ? 'selected' : '' ?>><?= e($text) ?></option><?php endforeach; ?></select>
<?php elseif ($type === 'textarea' || $type === 'secret-area'): ?><textarea class="field" id="<?= $name ?>" name="<?= $name ?>" rows="3" <?= $secret ? 'autocomplete="off" spellcheck="false"' : '' ?>><?= e($value) ?></textarea>
<?php elseif ($type === 'image'): ?><?php if ($saved !== ''): ?><img src="<?= e(image_url($saved)) ?>" data-current="<?= $name ?>" alt="Current image" class="mb-2 max-h-24 rounded bg-top p-2"><?php endif; ?><?= partial('image-picker', ['id' => $name, 'name' => $name, 'multiple' => false, 'saved' => $saved === '' ? '' : image_url($saved)]) ?>
<?php else: ?><input class="field" id="<?= $name ?>" name="<?= $name ?>" type="<?= ['email' => 'email', 'url' => 'url', 'secret' => 'password'][$type] ?? 'text' ?>" value="<?= e($value) ?>" maxlength="255" <?= $secret ? 'autocomplete="new-password"' : '' ?>><?php endif; ?>
<?php if ($saved !== '' && ($secret || $type === 'image')): ?><label class="mt-1 flex items-center gap-2 text-xs"><input type="checkbox" name="clear_<?= $name ?>" value="1"> Remove the saved <?= $secret ? 'value (it is set, and hidden here)' : 'image' ?></label><?php endif; ?>
<?php endif; ?>
<?php if ($help !== ''): ?><p class="hint"><?= e($help) ?></p><?php endif; ?><?= field_error($name) ?></div>
<?php endforeach; ?><button class="btn btn-brand">Save settings</button></form>
<?php if ($tab === 'messages'): ?><section class="card"><h2 class="font-bold">Test</h2><p class="mb-3 text-sm">Save first. The test goes to your own email or mobile number.</p><form method="post" action="<?= e(url('/admin/settings/test')) ?>" class="flex gap-2"><?= csrf_field() ?><button class="btn" name="type" value="email">Send test email</button><button class="btn" name="type" value="sms">Send test SMS</button></form></section><?php endif; ?>
</div></div>
