(() => {
  'use strict';
  const root = document.querySelector('[data-campaign-admin]');
  if (!root) return;
  const list = root.querySelector('[data-banner-list]');
  const template = root.querySelector('[data-banner-template]');
  const add = root.querySelector('[data-add-banner]');
  const count = root.querySelector('[data-banner-count]');
  const limit = Number(root.dataset.limit) || 6;
  if (!list || !template || !add || !count) return;
  const rows = () => Array.from(list.querySelectorAll('[data-banner]'));
  function refreshPreview(row) {
    const title = row.querySelector('[data-field="title"]').value.trim();
    const text = row.querySelector('[data-field="text"]').value.trim();
    const label = row.querySelector('[data-field="button"]').value.trim();
    const url = row.querySelector('[data-field="url"]').value.trim();
    row.querySelector('[data-preview-title]').textContent = title || 'Título da campanha';
    row.querySelector('[data-preview-text]').textContent = text;
    const button = row.querySelector('[data-preview-button]');
    button.textContent = label || 'Ver campanha';
    button.hidden = !url;
  }
  function refresh() {
    const items = rows();
    items.forEach((row, index) => {
      row.querySelector('[data-banner-title]').textContent = 'Banner ' + (index + 1);
      row.querySelectorAll('[data-field]').forEach(input => {
        input.name = 'varanda_campaigns[slides][' + index + '][' + input.dataset.field + ']';
      });
      row.querySelector('[data-move-up]').disabled = index === 0;
      row.querySelector('[data-move-down]').disabled = index === items.length - 1;
      refreshPreview(row);
    });
    add.disabled = items.length >= limit;
    count.textContent = items.length + ' de ' + limit + ' banners cadastrados';
  }
  function setMedia(box, id, url) {
    const input = box.querySelector('[data-media-id]');
    const photo = box.querySelector('[data-media-preview]');
    input.value = id || 0;
    if (url) photo.src = url;
    else photo.removeAttribute('src');
    photo.hidden = !url;
    box.querySelector('[data-media-empty]').hidden = Boolean(url);
    box.querySelector('[data-media-remove]').hidden = !url;
  }
  add.addEventListener('click', () => {
    if (rows().length >= limit) return;
    const row = template.content.cloneNode(true);
    list.appendChild(row);
    refresh();
    rows().at(-1).querySelector('[data-field="title"]').focus();
  });
  list.addEventListener('input', event => {
    const row = event.target.closest('[data-banner]');
    if (row) refreshPreview(row);
  });
  list.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const row = button.closest('[data-banner]');
    if (!row) return;
    if (button.matches('[data-remove-banner]')) {
      const neighbour = row.nextElementSibling || row.previousElementSibling;
      row.remove(); refresh();
      (neighbour ? neighbour.querySelector('[data-field="title"]') : add).focus();
    } else if (button.matches('[data-move-up]') && row.previousElementSibling) {
      list.insertBefore(row, row.previousElementSibling); refresh();
      (button.disabled ? row.querySelector('[data-move-down]') : button).focus();
    } else if (button.matches('[data-move-down]') && row.nextElementSibling) {
      list.insertBefore(row.nextElementSibling, row); refresh();
      (button.disabled ? row.querySelector('[data-move-up]') : button).focus();
    } else if (button.matches('[data-media-remove]')) {
      const box = button.closest('[data-media]');
      setMedia(box, 0, '');
      box.querySelector('[data-media-select]').focus();
    } else if (button.matches('[data-media-select]')) {
      if (!window.wp || !window.wp.media) return;
      const box = button.closest('[data-media]');
      const frame = window.wp.media({title:'Selecionar imagem do banner', button:{text:'Usar esta imagem'}, library:{type:'image'}, multiple:false});
      frame.on('select', () => {
        const attachment = frame.state().get('selection').first();
        if (!attachment) return;
        const media = attachment.toJSON();
        const preview = media.sizes && media.sizes.medium ? media.sizes.medium.url : media.url;
        setMedia(box, media.id, preview);
      });
      frame.open();
    }
  });
  refresh();
})();
