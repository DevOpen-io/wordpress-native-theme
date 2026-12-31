/* A small demonstration that splits HTML into theme parts. A simplified version of the skill's build rules (§5.2);
   it does not parse and rewrite the text, it only cuts and replaces. */
(function (root) {
  const MEDIA = /\.(?:avif|gif|jpe?g|mp4|png|svg|webm|webp)$/i;
  const FONT = /\.(?:woff2?|ttf|otf)$/i;

  function split(html, date = new Date()) {
    const removed = [], notes = [];
    let paths = 0, comments = 0;
    const month = date.getFullYear() + '/' + String(date.getMonth() + 1).padStart(2, '0');

    const bodyTag = html.match(/<body\b([^>]*)>/i);
    const headTag = html.match(/<head\b[^>]*>/i);
    let head = '', body = '';
    if (headTag) {
      const s = headTag.index + headTag[0].length;
      const e = html.slice(s).search(/<\/head\s*>/i);
      head = html.slice(s, e < 0 ? (bodyTag ? bodyTag.index : undefined) : s + e);
    }
    if (bodyTag) {
      const s = bodyTag.index + bodyTag[0].length;
      const e = html.slice(s).search(/<\/body\s*>/i);
      body = html.slice(s, e < 0 ? undefined : s + e);
    } else {
      body = html.replace(/<head\b[\s\S]*?<\/head\s*>/i, '').replace(/<!doctype[^>]*>|<\/?html\b[^>]*>/gi, '');
    }

    const address = (a) => {
      const t = a.trim();
      if (!t || /^(?:[a-z][a-z\d+.-]*:|\/\/|#|\{\{)/i.test(t)) return a;
      const p = t.replace(/[?#].*$/, '').replace(/^(?:\.{0,2}\/)+/, '');
      if (FONT.test(p)) { paths++; return '{{XX_THEME}}/assets/fonts/' + p.split('/').pop(); }
      if (!MEDIA.test(p)) return a;
      paths++;
      return '{{XX_UPLOADS}}/' + month + '/xx-' + p.split('/').filter((x) => x !== 'assets').slice(-2).join('-');
    };

    const process = (part) => {
      const note = (name) => () => { removed.push(name); return ''; };
      return part
        .split(/(<(script|style)\b[^>]*>[\s\S]*?<\/\2\s*>)/gi)
        .filter((_, i) => i % 3 !== 2)
        .map((x, i) => {
          if (i % 2) {
            if (!/^<style/i.test(x)) return x;
            return x
              .replace(/("(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*')|\/\*[\s\S]*?\*\//g, (m, string) => { if (string) return string; comments++; return ''; })
              .replace(/url\(\s*(["']?)([^"')]+)\1\s*\)/gi, (m, q, a) => 'url(' + q + address(a) + q + ')');
          }
          return x
            .replace(/<!--[\s\S]*?-->/g, () => { comments++; return ''; })
            .replace(/<title\b[^>]*>[\s\S]*?<\/title\s*>/i, note('title'))
            .replace(/<meta\b[^>]*\bname\s*=\s*["']?description\b[^>]*>/i, note('description'))
            .replace(/<meta\b[^>]*\bcharset\b[^>]*>/i, note('charset'))
            .replace(/(\s(?:src|href|poster)\s*=\s*)(["'])([^"']*)\2/gi, (m, o, q, a) => o + q + address(a) + q);
        })
        .join('')
        .replace(/^[ \t]*\n(?:[ \t]*\n)*/gm, '')
        .trim();
    };

    head = process(head);
    body = process(body);

    if (/@keyframes[^{]*\{\s*(?:from|0%)\s*\{[^}]*opacity\s*:\s*0(?:\.0+)?\s*[;}]/i.test(html))
      notes.push(['The opening fades in from opacity 0', 'Chrome won’t count it as LCP. Start at .01.']);
    if (/html\[lang=["']?[a-z]{2}["']?\]/i.test(html))
      notes.push(['The CSS looks for a two-letter language', 'WordPress prints en-US. The theme makes it en.']);
    if (/<form\b/i.test(body))
      notes.push(['There’s a form', 'It goes to the theme’s REST endpoint, without a nonce.']);
    if (/fonts\.(?:googleapis|gstatic)\.com/i.test(html))
      notes.push(['Google Fonts link', 'Bring the font files into the theme.']);
    if (/codecs=["']?hvc1\.\d/i.test(html))
      notes.push(['Long HEVC string', 'Some Android phones won’t play the film. Use the short hvc1.']);
    if ((html.match(/<video\b[^>]*preload\s*=\s*["']?(?:metadata|auto)/gi) || []).length)
      notes.push(['Video loads right away', 'Set preload="none" on the ones off screen.']);
    if (/scroll-snap-type/i.test(html))
      notes.push(['Scrolling snaps to sections', 'Turn it off on phones so the page stays where it’s left.']);
    if (bodyTag && bodyTag[1].trim())
      notes.push(['<body> has attributes', 'The theme prints <body> itself; carry the class over separately.']);

    return { head, body, removed, comments, paths, notes };
  }

  if (typeof module !== 'undefined') module.exports = { split };
  else root.split = split;
})(this);
