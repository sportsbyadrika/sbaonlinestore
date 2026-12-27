'use strict';

const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

// Show or hide something: <button data-toggle="#id">
$$('[data-toggle]').forEach((button) => {
  const target = document.querySelector(button.dataset.toggle);
  button.setAttribute('aria-expanded', 'false');
  button.addEventListener('click', () => {
    const hidden = target.classList.toggle('hidden');
    button.setAttribute('aria-expanded', String(!hidden));
  });
});

// Ask before destructive actions, and stop double submits.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
    event.preventDefault();
    return;
  }
  if (form.method === 'post') {
    if (form.dataset.busy) {
      event.preventDefault();
      return;
    }
    form.dataset.busy = '1';
  }
});
window.addEventListener('pageshow', () => $$('form[data-busy]').forEach((form) => delete form.dataset.busy));

// Selects and checkboxes that apply straight away.
$$('[data-autosubmit]').forEach((field) => field.addEventListener('change', () => field.form.requestSubmit()));

// Product page: gallery and option picker.
$$('[data-thumb]').forEach((thumb) => thumb.addEventListener('click', () => {
  document.querySelector('[data-main-image]').src = thumb.dataset.thumb;
  $$('[data-thumb]').forEach((other) => other.setAttribute('aria-current', String(other === thumb)));
}));

const buyForm = document.querySelector('[data-buy-form]');
if (buyForm) {
  const refresh = () => {
    const option = buyForm.querySelector('[name="variant_id"]:checked');
    if (!option) return;
    const stock = Number(option.dataset.stock);
    $$('[data-price]').forEach((el) => { el.textContent = option.dataset.priceText; });
    $$('[data-mrp-row]').forEach((el) => {
      el.classList.toggle('hidden', !option.dataset.mrpText);
      el.querySelector('[data-mrp]').textContent = option.dataset.mrpText;
      el.querySelector('[data-off]').textContent = option.dataset.off;
    });
    const label = buyForm.querySelector('[data-stock-text]');
    label.textContent = stock < 1 ? 'Out of stock' : stock <= 5 ? `Only ${stock} left` : 'In stock';
    label.classList.toggle('text-red-700', stock <= 5);
    label.classList.toggle('text-green-700', stock > 5);
    const quantity = buyForm.querySelector('[name="quantity"]');
    const limit = Math.max(1, Math.min(stock, Number(quantity.dataset.limit)));
    const chosen = Math.min(Number(quantity.value) || 1, limit);
    quantity.replaceChildren(...Array.from({ length: limit }, (_, i) => new Option(String(i + 1), String(i + 1), false, i + 1 === chosen)));
    $$('button', buyForm).forEach((button) => { button.disabled = stock < 1; });
  };
  buyForm.addEventListener('change', (event) => { if (event.target.name === 'variant_id') refresh(); });
  refresh();
}

// Search suggestions.
const search = document.querySelector('[data-suggest]');
if (search) {
  const list = document.getElementById('suggestions');
  let timer;
  let latest = 0;
  const close = () => { list.classList.add('hidden'); list.replaceChildren(); };
  search.addEventListener('input', () => {
    clearTimeout(timer);
    const q = search.value.trim();
    if (q.length < 2) { latest += 1; close(); return; }
    timer = setTimeout(async () => {
      const request = ++latest;
      try {
        const response = await fetch(`${search.dataset.suggest}?q=${encodeURIComponent(q)}`);
        const rows = await response.json();
        if (request !== latest) return;
        close();
        rows.forEach((row) => {
          const link = document.createElement('a');
          link.href = row.url;
          link.textContent = row.name;
          link.className = 'block px-3 py-2 text-sm hover:bg-neutral-100 focus:bg-neutral-100';
          list.append(link);
        });
        list.classList.toggle('hidden', rows.length === 0);
      } catch { close(); }
    }, 200);
  });
  document.addEventListener('click', (event) => { if (!list.contains(event.target)) close(); });
  search.form.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
}

// Admin product form: add an option row.
const addVariant = document.querySelector('[data-add-variant]');
if (addVariant) {
  const body = document.querySelector('[data-variants]');
  const template = document.getElementById('variant-row');
  let next = body.children.length;
  addVariant.addEventListener('click', () => {
    const row = template.content.cloneNode(true);
    $$('[name]', row).forEach((field) => { field.name = field.name.replace('__i__', String(next)); });
    next += 1;
    body.append(row);
    body.lastElementChild.querySelector('input:not([type="hidden"])').focus();
  });
}

// Admin order page: only show the fields the chosen status needs.
const status = document.querySelector('[data-order-status]');
if (status) {
  const sync = () => $$('[data-when]').forEach((el) => el.classList.toggle('hidden', el.dataset.when !== status.value));
  status.addEventListener('change', sync);
  sync();
}

// Bar chart tooltip.
$$('[data-chart]').forEach((chart) => {
  const tip = chart.querySelector('[data-tip]');
  const show = (bar) => { tip.textContent = bar.dataset.label; tip.classList.remove('invisible'); };
  $$('[data-label]', chart).forEach((bar) => {
    bar.addEventListener('pointerenter', () => show(bar));
    bar.addEventListener('focus', () => show(bar));
  });
  chart.addEventListener('pointerleave', () => tip.classList.add('invisible'));
});

$$('[data-print]').forEach((button) => button.addEventListener('click', () => window.print()));

// Pages with several save buttons: warn before saving one panel throws away edits in another.
const panels = $$('form[data-panel]');
if (panels.length) {
  panels.forEach((form) => {
    const mark = () => { form.dataset.dirty = '1'; };
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
  });
  document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || event.target.method !== 'post') return;
    const others = panels.filter((form) => form !== event.target && form.dataset.dirty).map((form) => form.dataset.panel);
    if (others.length && !window.confirm(`You have unsaved changes in: ${others.join(', ')}. Continue and lose them?`)) {
      event.preventDefault();
      delete event.target.dataset.busy;
    }
  });
}
