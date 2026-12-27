<link rel="stylesheet" href="<?= e(asset('assets/vendor/cropper.min.css')) ?>">
<script src="<?= e(asset('assets/vendor/cropper.min.js')) ?>" defer></script>
<script src="<?= e(asset('assets/image-editor.js')) ?>" defer></script>
<dialog id="crop-dialog" class="m-auto w-[min(94vw,760px)] rounded-lg p-4 backdrop:bg-black/60" aria-labelledby="crop-title">
    <h2 id="crop-title" class="mb-3 text-lg font-bold">Crop image</h2>
    <div class="h-[52vh] bg-neutral-200"><img data-crop-image alt="Image being cropped" class="block max-w-full"></div>
    <div class="mt-3 flex flex-wrap items-center gap-2" role="group" aria-label="Shape">
        <?php foreach (['free' => 'Free', '1' => 'Square', '1.3333' => '4:3', '3' => 'Wide 3:1'] as $ratio => $label): ?>
            <button type="button" class="btn btn-sm aria-pressed:bg-bar aria-pressed:text-white" data-crop-ratio="<?= e($ratio) ?>" aria-pressed="false"><?= $label ?></button>
        <?php endforeach; ?>
        <button type="button" class="btn btn-sm ml-auto" data-crop-zoom="-0.1" aria-label="Zoom out">&minus;</button>
        <button type="button" class="btn btn-sm" data-crop-zoom="0.1" aria-label="Zoom in">+</button>
        <button type="button" class="btn btn-sm" data-crop-rotate>Rotate</button>
    </div>
    <div class="mt-4 flex justify-end gap-2">
        <button type="button" class="btn" data-crop-cancel>Cancel</button>
        <button type="button" class="btn btn-brand" data-crop-apply>Use this crop</button>
    </div>
</dialog>
