(function (api, data) {
  const fields = {};
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_COMMENT);
  let start = null;
  while (walker.nextNode()) {
    const n = walker.currentNode;
    if (n.data.startsWith('xx:')) start = n;
    else if (n.data === '/xx' && start) {
      fields[start.data.slice(3)] = [start, n];
      start = null;
    }
  }

  const setting = (id) => 'xx_texts[' + id + ']';

  Object.entries(fields).forEach(([id, [a, b]]) => id in data.texts && api(setting(id), (s) => s.bind((value) => {
    while (a.nextSibling && a.nextSibling !== b) a.nextSibling.remove();
    a.after(String(value).trim() || data.texts[id] || '');
  })));

  /* images are matched by address; the same picture used twice is matched in page order */
  const images = {};
  const left = [...document.images];
  Object.entries(data.images).forEach(([id, original]) => api(setting(id), (s) => {
    const url = new URL(s() || original, location.href).href;
    const i = left.findIndex((img) => new URL(img.getAttribute('src') || '', location.href).href === url);
    if (i < 0) return;
    images[id] = left.splice(i, 1)[0];
    s.bind((value) => { images[id].src = value || original; });
  }));

  const fieldAt = (x, y) => Object.keys(fields).find((id) => {
    const [a, b] = fields[id];
    const r = document.createRange();
    r.setStartAfter(a);
    r.setEndBefore(b);
    return [...r.getClientRects()].some((k) => x >= k.left && x <= k.right && y >= k.top && y <= k.bottom);
  });

  document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href]');
    const target = document.elementFromPoint(e.clientX, e.clientY);
    let id = fieldAt(e.clientX, e.clientY);
    if (id && !(target && target.contains(fields[id][0]))) id = target?.closest('svg') && fields[id][0].parentElement.contains(target) ? id : null;
    if (!id) {
      const img = document.elementsFromPoint(e.clientX, e.clientY).find((o) => o.tagName === 'IMG');
      id = img && Object.keys(images).find((k) => images[k] === img);
    }
    if (!id) return;
    if (link) {
      e.preventDefault();
      e.stopPropagation();
    }
    api.preview.send('focus-control-for-setting', setting(id));
  }, true);

  api.bind('preview-ready', () => api.preview.bind('xx-reveal', (id) => {
    const el = fields[id] ? fields[id][0].parentElement : images[id];
    if (!el) return;
    const panel = el.closest('[role="tabpanel"][hidden]');
    if (panel) document.querySelector('[aria-controls="' + panel.id + '"]')?.click();
    const closed = el.closest('details:not([open])');
    if (closed && !el.closest('summary')) closed.open = true;
    const k = el.getBoundingClientRect();
    if (k.top < 90 || k.bottom > innerHeight - 20) el.scrollIntoView({ block: 'center', behavior: 'instant' });
    el.animate([{ outline: '3px solid #2795a8', outlineOffset: '4px' }, { outline: '3px solid transparent', outlineOffset: '4px' }], 1400);
  }));
})(wp.customize, window.xxCustomizer);
