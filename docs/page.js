(() => {
  document.documentElement.classList.add('js'); /* on a slow load the timer in the head may have removed it */

  const $ = (s, k = document) => k.querySelector(s);
  const $$ = (s, k = document) => [...k.querySelectorAll(s)];

  /* repository: <html data-repo="owner/name">, or taken from the GitHub Pages address */
  const gh = location.hostname.match(/^([^.]+)\.github\.io$/i);
  const folder = location.pathname.split('/').filter(Boolean)[0];
  const repo = document.documentElement.dataset.repo || (gh && folder ? gh[1] + '/' + folder : '');
  if (repo) {
    $('#command').textContent = 'npx skills add ' + repo;
    const a = $('#repo');
    a.href = 'https://github.com/' + repo;
    a.hidden = false;
  }

  /* splitter */
  const TEXT = {
    counts: ['tags removed', 'comments cut', 'paths changed'],
    noHead: 'There is no <head> in this file.',
    noBody: 'The body is empty.',
    clean: 'No known traps in here.',
    copied: 'Copied',
    selected: 'Selected',
  };
  const SAMPLE = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Sample Studio</title>
<meta name="description" content="Pottery, made by hand.">
<!-- v3, approved by the client -->
<style>
/* opening */
@font-face {
  font-family: Studio;
  src: url(assets/fonts/studio.woff2);
}
html[lang="en"] h1 { line-height: 1.08 }
.hero h1 { animation: appear 1.2s both }
@keyframes appear {
  from { opacity: 0 }
  to { opacity: 1 }
}
</style>
</head>
<body>
<header class="hero">
  <img src="assets/photos/bench.webp" alt="Bowls drying on the bench">
  <h1>Sample Studio</h1>
</header>
<!-- form preview -->
<form id="book">
  <input name="name" placeholder="Your name">
  <input name="email" type="email">
  <button>Book a place</button>
</form>
<section id="hours">
  <h2>Studio hours</h2>
  <p>Saturday 10 am, eight people.</p>
  <p>Sunday 2 pm, six people.</p>
</section>
<section id="address">
  <h2>How to find us</h2>
  <img src="assets/photos/door.webp" alt="The studio door">
</section>
<footer>
  <a href="#book">Book a place</a>
</footer>
</body>
</html>`;

  const source = $('#source'), reset = $('#reset');
  const write = (el, text) => {
    el.textContent = '';
    text.split(/(\{\{XX_[A-Z]+\}\})/).forEach((p, i) => {
      if (i % 2) { const m = document.createElement('mark'); m.textContent = p; el.append(m); }
      else if (p) el.append(p);
    });
  };
  const before = [];
  const run = () => {
    const r = window.split(source.value);
    write($('#out-head'), r.head || TEXT.noHead);
    write($('#out-body'), r.body || TEXT.noBody);
    write($('#split-code'), r.body.split('\n').slice(0, 60).join('\n'));
    $('#counts').replaceChildren(...[r.removed.length, r.comments, r.paths].map((n, i) => {
      const d = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
      dt.textContent = TEXT.counts[i]; dd.textContent = n;
      if (i in before && before[i] !== n) dd.className = 'changed';
      before[i] = n;
      d.append(dt, dd);
      return d;
    }));
    const list = r.notes.map(([b, c]) => {
      const li = document.createElement('li'), bb = document.createElement('b');
      bb.textContent = b; li.append(bb, c);
      return li;
    });
    if (!list.length) {
      const li = document.createElement('li');
      li.className = 'ok'; li.textContent = TEXT.clean;
      list.push(li);
    }
    $('#notes').replaceChildren(...list);
    reset.hidden = source.value === SAMPLE;
  };
  let t;
  source.value = SAMPLE;
  source.addEventListener('input', () => { clearTimeout(t); t = setTimeout(run, 120); });
  reset.addEventListener('click', () => { source.value = SAMPLE; source.scrollTop = 0; run(); source.focus(); });
  run();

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

  /* steps: the files of the step being read light up */
  const light = (name) => $$('[data-group]').forEach((li) => li.classList.toggle('lit', li.dataset.group === name));
  light('source');
  if ('IntersectionObserver' in window) {
    const steps = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) light(e.target.dataset.step); }), { rootMargin: '-45% 0px -45% 0px' });
    $$('[data-step]').forEach((a) => steps.observe(a));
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
    try { await navigator.clipboard.writeText(m.textContent); copy.textContent = TEXT.copied; }
    catch { getSelection().selectAllChildren(m); copy.textContent = TEXT.selected; }
    setTimeout(() => { copy.textContent = label; }, 1800);
  });

  window.pageReady = true;
})();
