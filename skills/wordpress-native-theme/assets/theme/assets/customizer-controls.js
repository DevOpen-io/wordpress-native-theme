(function (api, data) {
  const panels = Object.keys(data.pages);

  api.bind('ready', () => {
    document.addEventListener('focusin', (e) => {
      const m = (e.target.dataset.customizeSettingLink || '').match(/^xx_texts\[(.+)\]$/);
      if (m) api.previewer.send('xx-reveal', m[1]);
    });
    if (panels.length < 2) return;
    panels.forEach((id) => api.panel(id, (p) => p.expanded.bind((open) => {
      if (open) api.previewer.previewUrl.set(data.pages[id]);
    })));
  });
})(wp.customize, window.xxCustomizer);
