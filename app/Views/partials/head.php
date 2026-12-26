<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(isset($title) ? $title . ' | ' . setting('store_name') : setting('store_title')) ?></title>
<link rel="icon" href="<?= e(asset('assets/icon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
<script src="<?= e(asset('assets/app.js')) ?>" defer></script>
