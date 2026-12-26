<?php
$whatsapp = setting('contact_whatsapp');
$rows = ['Phone' => setting('contact_phone'), 'Email' => setting('contact_email'), 'Hours' => setting('contact_hours'), 'Address' => setting('contact_address'), 'Company' => setting('company_name'), 'Registration' => setting('company_registration'), 'GSTIN' => setting('company_gstin'), 'FSSAI' => setting('company_fssai')];
?>
<article class="card mx-auto max-w-3xl">
    <h1 class="mb-4 text-2xl font-bold">Contact us</h1>
    <dl class="grid gap-x-8 gap-y-3 sm:grid-cols-[auto_1fr]">
        <?php foreach (array_filter($rows) as $label => $value): ?><dt class="font-semibold"><?= $label ?></dt><dd><?= nl2br(e($value)) ?></dd><?php endforeach; ?>
    </dl>
    <?php if (!array_filter($rows)): ?><p>Contact details will be added soon.</p><?php endif; ?>
    <?php if ($whatsapp !== ''): ?><a class="btn btn-brand mt-6" target="_blank" rel="noopener" href="https://wa.me/<?= e($whatsapp) ?>">Message us on WhatsApp</a><?php endif; ?>
</article>
