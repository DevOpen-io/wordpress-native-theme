# Performance and accessibility

## §11. Performance

Result (single-page project, PageSpeed mobile): before the fixes there was no performance score (NO_LCP) and desktop was 89; after the fixes below mobile was **100 / 100 / 100 / 100** **[Tested]**. The score can move by a point with the server's response.

### 11.1 LCP: an element that starts transparent does not count [Tested]

- Chrome **does not count a video or image that covers the screen as an LCP candidate** (it treats it as background). In an experiment the same film at 80% size became a candidate.
- **An element painted with `opacity: 0` is not a candidate either.** If the logo and tagline of the opening fade in from transparent, there is no LCP entry on the page at all; PageSpeed gives no mobile performance score (NO_LCP).
- **Fix:** the opening animations start at `opacity: .01` (looks the same). If the client's animation name is used elsewhere too, give only the opening elements a copy under a new name; duration, delay and easing stay the client's:
  ```css
  @keyframes xxRise { from { opacity: .01; transform: translateY(26px) scale(.985); } to { opacity: 1; transform: none; } }
  @keyframes xxFade { from { opacity: .01; } to { opacity: 1; } }
  .hero-logo, .hero-line { animation-name: xxRise; }
  .hero-line span { animation-name: xxFade; }
  ```
- Do not guess what counts as LCP, measure it: `.tests/speed/lcp_probe.py` injects CSS and reads the `largest-contentful-paint` entries.

### 11.2 Off-screen videos `preload="none"` [Tested]

Every video with `preload="metadata"` downloads a piece as soon as the page opens. With 21 videos the first mobile load was about 11 MB; some of them timed out in PageSpeed (console error → Best practices 96). Solution: transform.py sets `preload="none"` on off-screen videos and keeps the old value in `data-xx-preload`; `extra.js` puts the value back two screens before the video:

```js
(() => {
  const vs = document.querySelectorAll('video[data-xx-preload]');
  const load = (v) => { if (v.preload === 'none') v.preload = v.dataset.xxPreload; };
  if (!('IntersectionObserver' in window)) { vs.forEach(load); return; }
  const io = new IntersectionObserver((es) => es.forEach((e) => {
    if (!e.isIntersecting) return; load(e.target); io.unobserve(e.target);
  }), { rootMargin: '200% 0px' });
  vs.forEach((v) => io.observe(v));
})();
```

They all need a poster (the poster shows at once). Measured: first load ~12 → ~7 MB, video requests at the start 22 → 2. In the scrolling test (§13.5) it was not behind in any scenario; on a slow network 4/16 → 11/16 videos played on time.

### 11.3 The rest

- Head cleanup (§4.2) and local fonts (§8.2): no outside requests.
- **LiteSpeed Cache** serves the pages from cache (`x-litespeed-cache: hit`), media is cached for a year, HTTP/3 is on. After every theme upload LiteSpeed → Purge all **[Tested]**. In the LiteSpeed settings the REST cache must be off so that the form endpoint is not cached; the setting was not seen in the admin **[Unverified]**.
- Order of measuring: first local Lighthouse and byte count, then PageSpeed on the test copy, last the live site (§13).

## §12. Accessibility [Tested]

- **Contrast on the brand colour:** example: on a red ground full white is 4.89:1 and passes. The 90% / 85% opacity the designer had given brought it down to 4.1 and 3.74 (4.5 is needed). The text was made fully opaque. Always measure text "softened" with opacity.
- **Touch targets of at least 24 px** (WCAG 2.5.8): email and phone links stacked at 16–18 px high became `display: inline-block; line-height: 24px`.
- `<html lang>` in two letters (§4.2), `lang="en"` on English names on the Turkish page (§5.1).
- With the two footer fixes (contrast and touch target) accessibility went from 93/97 to 100; the `lang` fixes had been made earlier. Show the client a before/after image of any fix that changes the design.
