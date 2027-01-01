(() => {
  document.documentElement.classList.add('js'); /* on a slow load the timer in the head may have removed it */

  const $ = (s, k = document) => k.querySelector(s);
  const $$ = (s, k = document) => [...k.querySelectorAll(s)];

  /* repository: <html data-repo="owner/name">, or taken from the GitHub Pages address */
  const gh = location.hostname.match(/^([^.]+)\.github\.io$/i);
  const folder = location.pathname.split('/').filter(Boolean)[0];
  const repo = document.documentElement.dataset.repo || (gh && folder ? gh[1] + '/' + folder : '');
  const stars = $('#stars'), count = $('#star-count');
  const showStars = (n) => {
    count.textContent = n < 1000 ? n : (n / 1000).toFixed(1).replace('.0', '') + 'k';
    count.hidden = false;
  };
  if (repo) {
    $('#command').textContent = 'npx skills add ' + repo;
    [stars, $('#repo')].forEach((a) => { a.href = 'https://github.com/' + repo; a.hidden = false; });
    /* live star count; kept for five minutes, because GitHub allows 60 requests an hour. Until it answers, or while the
       repository is private, the last known number in data-stars is shown */
    if (count.dataset.stars) showStars(+count.dataset.stars);
    let kept;
    try { kept = JSON.parse(sessionStorage.getItem('stars')); } catch {}
    if (kept && kept.repo === repo && Date.now() - kept.at < 300000) showStars(kept.n);
    else fetch('https://api.github.com/repos/' + repo).then((r) => (r.ok ? r.json() : null)).then((d) => {
      if (!d || !Number.isInteger(d.stargazers_count)) return;
      showStars(d.stargazers_count);
      try { sessionStorage.setItem('stars', JSON.stringify({ repo, n: d.stargazers_count, at: Date.now() })); } catch {}
    }).catch(() => {});
  }

  /* theme */
  const theme = $('#theme');
  const setTheme = (v) => {
    document.documentElement.dataset.theme = v;
    theme.setAttribute('aria-pressed', v === 'dark');
    $('meta[name="theme-color"]').content = v === 'dark' ? '#0a0a0a' : '#ffffff';
  };
  setTheme(document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
  theme.addEventListener('click', () => {
    const v = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    setTheme(v);
    try { localStorage.setItem('theme', v); } catch {}
  });

  /* the rings follow the numbers inside them */
  $$('.gauge').forEach((g) => g.style.setProperty('--v', parseInt(g.textContent, 10) || 0));

  /* sections appear as they are reached; loops stop off screen */
  if ('IntersectionObserver' in window) {
    const reveal = new IntersectionObserver((es) => es.forEach((e) => {
      if (!e.isIntersecting) return;
      e.target.classList.add('seen'); reveal.unobserve(e.target);
    }), { rootMargin: '0px 0px -8% 0px' });
    $$('[data-reveal]').forEach((el) => reveal.observe(el));
    const loops = new IntersectionObserver((es) => es.forEach((e) => e.target.classList.toggle('paused', !e.isIntersecting)));
    $$('.split, .transfer, .tile.wide').forEach((el) => loops.observe(el));
  } else $$('[data-reveal]').forEach((el) => el.classList.add('seen'));

  /* comparison: it runs by itself; dragging takes over and it starts again a few seconds later */
  const compare = $('#compare'), transfer = $('.transfer');
  let resume;
  compare.addEventListener('input', () => {
    transfer.classList.add('held');
    transfer.style.setProperty('--pos', compare.value + '%');
    clearTimeout(resume);
    resume = setTimeout(() => {
      transfer.classList.remove('held');
      transfer.style.removeProperty('--pos');
    }, 6000);
  });

  /* tabs */
  const tabs = $$('[role="tab"]');
  const select = (b, focus) => {
    tabs.forEach((x) => {
      const on = x === b, p = document.getElementById(x.getAttribute('aria-controls'));
      x.setAttribute('aria-selected', on); x.tabIndex = on ? 0 : -1;
      p.hidden = !on; p.classList.toggle('fresh', on);
    });
    if (focus) b.focus();
  };
  $$('[role="tabpanel"]').forEach((p) => $$('.band', p).forEach((b, i) => b.style.setProperty('--i', i)));
  tabs.forEach((b, i) => {
    b.addEventListener('click', () => select(b));
    b.addEventListener('keydown', (e) => {
      const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
      if (d) { e.preventDefault(); select(tabs[(i + d + tabs.length) % tabs.length], true); }
    });
  });

  /* copy */
  const copy = $('#copy'), label = copy.textContent;
  copy.addEventListener('click', async () => {
    const m = $('#command');
    try { await navigator.clipboard.writeText(m.textContent); copy.textContent = 'Copied'; }
    catch { getSelection().selectAllChildren(m); copy.textContent = 'Selected'; }
    setTimeout(() => { copy.textContent = label; }, 1800);
  });

  window.pageReady = true;
})();
