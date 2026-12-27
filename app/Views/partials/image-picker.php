<div data-image-picker>
    <input class="field" id="<?= e($id) ?>" name="<?= e($name) ?>" type="file" accept="image/jpeg,image/png,image/webp" <?= $multiple ? 'multiple' : '' ?>>
    <?php if (!empty($saved)): ?><button type="button" class="btn btn-sm mt-2" data-crop-saved="<?= e($saved) ?>">Crop saved image</button><?php endif; ?>
    <ul data-chosen class="mt-3 hidden flex-wrap gap-3" aria-label="Images ready to save"></ul>
    <p data-chosen-hint class="hint hidden font-semibold">Not saved yet. Press the save button to keep <?= $multiple ? 'these images' : 'this image' ?>.</p>
    <p data-picker-error class="mt-1 hidden text-sm text-red-700" role="alert"></p>
</div>
