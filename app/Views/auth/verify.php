<div class="card mx-auto max-w-md">
    <h1 class="mb-2 text-2xl font-semibold">Verify your details</h1>
    <p class="mb-4 text-sm">Enter the 6-digit <?= $signup['needs_mobile'] ? 'codes' : 'code' ?> we sent. Each code works for <?= App\Services\Otp::MINUTES ?> minutes.</p>
    <form method="post" action="<?= e(url('/verify')) ?>" class="space-y-4">
        <?= csrf_field() ?>
        <?php foreach (['email' => true, 'mobile' => $signup['needs_mobile']] as $kind => $needed): ?>
            <?php if (!$needed) { continue; } ?>
            <?php if (!empty($signup[$kind . '_ok'])): ?>
                <p class="text-sm font-semibold text-green-800"><?= e($signup[$kind]) ?> is verified.</p>
            <?php else: ?>
                <div><label class="label" for="<?= $kind ?>_code">Code sent to <?= e($signup[$kind]) ?></label><input class="field text-center text-lg tracking-[0.4em]" id="<?= $kind ?>_code" name="<?= $kind ?>_code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required><?= field_error($kind . '_code') ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <button class="btn btn-brand w-full">Create my account</button>
    </form>
    <div class="mt-5 flex justify-between border-t border-neutral-200 pt-4 text-sm">
        <form method="post" action="<?= e(url('/verify/resend')) ?>"><?= csrf_field() ?><button class="link">Send a new code</button></form>
        <a class="link" href="<?= e(url('/register')) ?>">Change details</a>
    </div>
</div>
