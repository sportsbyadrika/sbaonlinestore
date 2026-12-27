'use strict';

// Choosing, shrinking and cropping images before they are uploaded. Without JavaScript the plain
// file inputs still work; the server checks and re-encodes every image either way.
(() => {
  const MAX_SIDE = 1600;
  const dialog = document.getElementById('crop-dialog');
  const image = dialog.querySelector('[data-crop-image]');
  const ratios = [...dialog.querySelectorAll('[data-crop-ratio]')];

  const toFile = (canvas, name, jpeg) => new Promise((resolve, reject) => {
    canvas.toBlob((blob) => {
      if (!blob) { reject(new Error('The image could not be processed.')); return; }
      const extension = { 'image/jpeg': 'jpg', 'image/webp': 'webp' }[blob.type] || 'png';
      resolve(new File([blob], `${name.replace(/\.\w+$/, '')}.${extension}`, { type: blob.type }));
    }, jpeg ? 'image/jpeg' : 'image/webp', 0.92);
  });

  // Phone photos are often larger than a host's upload limit, so shrink them first.
  const shrink = async (file) => {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
    if (scale === 1 && file.size < 1000000) return file;
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    return toFile(canvas, file.name, file.type === 'image/jpeg');
  };

  /** Opens the editor. Resolves with the cropped file, or null if cancelled. */
  const crop = (source, name, jpeg, ratio) => new Promise((resolve, reject) => {
    let cropper;
    const setRatio = (value) => {
      cropper.setAspectRatio(value === 'free' ? NaN : Number(value));
      ratios.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.cropRatio === value)));
    };
    const finish = (result) => {
      dialog.onclick = null;
      dialog.oncancel = null;
      image.onload = null;
      image.onerror = null;
      cropper?.destroy();
      image.removeAttribute('src');
      dialog.close();
      resolve(result);
    };
    image.onload = () => {
      image.onload = null;
      cropper = new window.Cropper(image, { viewMode: 1, autoCropArea: 1, checkOrientation: false, background: false, ready: () => setRatio(ratio) });
    };
    image.onerror = () => { finish(null); reject(new Error('That image could not be opened.')); };
    dialog.oncancel = (event) => { event.preventDefault(); finish(null); };
    dialog.onclick = async (event) => {
      const button = event.target.closest('button');
      if (!button) return;
      if ('cropCancel' in button.dataset) { finish(null); return; }
      if (!cropper) return;
      if (button.dataset.cropRatio) setRatio(button.dataset.cropRatio);
      if (button.dataset.cropZoom) cropper.zoom(Number(button.dataset.cropZoom));
      if ('cropRotate' in button.dataset) cropper.rotate(90);
      if ('cropApply' in button.dataset) {
        const options = { maxWidth: MAX_SIDE, maxHeight: MAX_SIDE, imageSmoothingQuality: 'high' };
        // JPEG has no transparency, so fill any gap left by rotating or zooming out.
        if (jpeg) options.fillColor = '#ffffff';
        const canvas = cropper.getCroppedCanvas(options);
        try { finish(await toFile(canvas, name, jpeg)); } catch (error) { finish(null); reject(error); }
      }
    };
    dialog.showModal();
    image.src = source;
  });

  const cropFile = async (file, ratio) => {
    const address = URL.createObjectURL(file);
    try { return await crop(address, file.name, file.type === 'image/jpeg', ratio); } finally { URL.revokeObjectURL(address); }
  };

  document.querySelectorAll('[data-image-picker]').forEach((picker) => {
    const input = picker.querySelector('input[type="file"]');
    const list = picker.querySelector('[data-chosen]');
    const hint = picker.querySelector('[data-chosen-hint]');
    const problem = picker.querySelector('[data-picker-error]');
    const ratio = input.multiple ? '1' : 'free';
    let files = [];

    const report = (message) => { problem.textContent = message; problem.classList.toggle('hidden', !message); };
    const button = (text, label, action) => {
      const element = document.createElement('button');
      element.type = 'button';
      element.className = 'link text-xs';
      element.textContent = text;
      element.setAttribute('aria-label', label);
      element.addEventListener('click', action);
      return element;
    };
    const show = () => {
      const transfer = new DataTransfer();
      files.forEach((file) => transfer.items.add(file));
      input.files = transfer.files;
      list.querySelectorAll('img').forEach((old) => URL.revokeObjectURL(old.src));
      list.replaceChildren(...files.map((file, i) => {
        const item = document.createElement('li');
        item.className = 'w-28 rounded border border-neutral-300 bg-white p-2 text-center';
        const preview = document.createElement('img');
        preview.src = URL.createObjectURL(file);
        preview.alt = file.name;
        preview.className = 'mb-1 aspect-square w-full bg-neutral-200 object-contain';
        const actions = document.createElement('div');
        actions.className = 'flex justify-between';
        actions.append(
          button('Crop', `Crop ${file.name}`, () => edit(i)),
          button('Remove', `Remove ${file.name}`, () => { files.splice(i, 1); show(); }),
        );
        item.append(preview, actions);
        return item;
      }));
      list.classList.toggle('hidden', files.length === 0);
      list.classList.toggle('flex', files.length > 0);
      hint.classList.toggle('hidden', files.length === 0);
    };
    const edit = async (i) => {
      try {
        const result = await cropFile(files[i], ratio);
        if (result) { files[i] = result; show(); }
      } catch (error) { report(error.message); }
    };

    input.addEventListener('change', async () => {
      const chosen = [...input.files];
      if (chosen.length === 0) { show(); return; } // the browser clears the input when its picker is cancelled
      report('');
      const ready = [];
      for (const file of chosen) {
        try { ready.push(await shrink(file)); } catch { report(`${file.name} is not an image that can be used. Choose JPG, PNG or WebP.`); }
      }
      files = input.multiple ? [...files, ...ready] : ready.slice(0, 1);
      show();
      if (ready.length === 1) edit(files.length - 1);
    });

    picker.querySelector('[data-crop-saved]')?.addEventListener('click', async (event) => {
      try {
        const result = await crop(event.target.dataset.cropSaved, 'image.webp', false, ratio);
        if (result) { files = [result]; show(); input.form.dataset.dirty = '1'; }
      } catch (error) { report(error.message); }
    });
  });

  // Saved product images: crop, then upload straight away in place of the old one.
  document.querySelectorAll('form[data-recrop]').forEach((form) => {
    form.querySelector('button').addEventListener('click', async () => {
      try {
        const result = await crop(form.dataset.recrop, 'image.webp', false, '1');
        if (!result) return;
        const transfer = new DataTransfer();
        transfer.items.add(result);
        form.querySelector('input[type="file"]').files = transfer.files;
        form.requestSubmit();
      } catch (error) { window.alert(error.message); }
    });
  });
})();
