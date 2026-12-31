# Project folder, theme files, build chain

## §3. Project folder

```
<Brand>/
  PROJECT.md               single source: decisions, versions, what is live
  wp/
    source/
      current.json         the client's current package: {"version", "package", "hero_film"}; the whole chain reads from here
      <version>/           the client's package (a copy of the zip beside it), never changed
      <version>-en|tr/     output of transform.py (relative link to the assets folder)
      pure-en|tr/          the client's file without any of our additions (for comparison)
    transform/  transform.py, extra.css, extra.js, old/   (copies of additions that were removed)
    setup/      wp.py (REST), media.py, media.json, media-video.json, snippet.py, php/ (one-off snippets),
                save-credentials.sh, save-username.sh
    theme/      <theme>/ (the theme), build.py, fields.py, package.py|sh, tools/ (strip_comments.py), <theme>-<version>.zip
    pages/      legal page texts (*.html) + upload.py
    video/      encoding tools and source films
    .tests/     measurement and health scripts, speed/, playground/
```

`current.json` is the only thing that changes: when the client sends a new version only this file is updated, and `transform.py`, `media.py`, `build.py` and the tests read the new package **[Tested]**.

## §4. Theme files

The theme is five files, two small scripts and a folder of parts. The full code is in the skill's `assets/theme/` folder.

| File | Job |
|---|---|
| `style.css` | Only the header WordPress requires (Theme Name, Version, Text Domain…). No styles. The package script reads the version from here |
| `functions.php` | Head cleanup, language, page type, printing parts, form endpoint, Rank Math fix |
| `customizer.php`, `assets/customizer-*.js` | Text, image and link fields in the Customizer, live preview (§4.6) |
| `index.php` | The one template: prints the parts on the front page, hands every other address to `text-page.php` |
| `text-page.php` | Plain text pages (privacy, cookies) and the 404, in the site's typeface and colours |
| `parts/<lang>/head.html`, `body.html` | The built site; `parts/fonts.css` has the font declarations for the text page |

### 4.1 style.css

Author holds the brand's name; no agency signature in the delivery. The version goes up with every package. The version is kept only here.

### 4.2 functions.php: head cleanup [Tested]

The design uses no blocks, so the styles and scripts WordPress adds to the front end are removed: block library, global styles, classic theme styles, SVG filters, the emoji script, the `auto-sizes` CSS, the version tag (`wp_generator`). The Polylang language switcher and Safe SVG styles go too. What remains on the page is the design's own CSS and the SEO plugin's tags.

Two small but important fixes:
- **`<html lang>` is two letters.** WordPress prints `tr-TR`. If the design's CSS uses the selector `html[lang="tr"]` (Turkish heading line height, for example) it does not match; in the single-page project this caused 1,041 measured differences on the Turkish page. The `language_attributes` filter prints the page's own language code (`xx_lang()`), whatever the site language is.
- **An empty favicon when there is no site icon.** `<link rel="icon" href="data:,">` is printed, so the browser does not ask for `/favicon.ico` and get a 404.

### 4.3 Parts and placeholders [Tested]

`xx_part( $lang, 'head'|'body' )` reads the file with `get_theme_file_path()` (if a child theme has a part at the same path, that one is used) and fills the placeholders:

| Placeholder | Value | Why |
|---|---|---|
| `{{XX_UPLOADS}}` | `wp_get_upload_dir()['baseurl']` | Media addresses stay right when the site moves |
| `{{XX_EN}}`, `{{XX_TR}}` | `pll_home_url('en' / 'tr')` | Language buttons go to the real language address |
| `{{XX_REST}}` | `rest_url('xx/v1/submit')` | Form endpoint |
| `{{XX_THEME}}` | `get_template_directory_uri()` | Fonts inside the theme. Points at the parent theme even when a child theme is active; with two themes side by side each points at its own folder |

The build script stops if any `{{XX_…}}` other than these five is left in a part. `fields.py` adds the `{{XX_F:…}}` fields after that (§4.6).

### 4.4 Page type and routing [Tested]

`xx_page_type()` returns one of three values:
- `site`: the front page and its Polylang translations (EN home and TR home). `index.php` prints the parts.
- `text`: any other published page. `text-page.php` prints the page content in the site's look. No template has to be chosen.
- `404`: every address that is not a page (post, archive, missing path). `text-page.php` in 404 mode, with `status_header(404)` and `nocache_headers()`.

The languages are in the `XX_LANGS` constant at the top of `functions.php`; the first is the default. On a bilingual site, if Polylang is missing or no front page is set, every page counts as `site` (so the Turkish home page does not come up empty). On a one-language site (`XX_LANGS` has one value) Polylang is not looked for, and pages other than the front page are `text` **[Tested: Playground]**.

### 4.5 Child theme readiness [Unverified: a child theme was uploaded, never activated]

The parent theme is ready for a child theme: parts are read with `get_theme_file_path()`, `xx_child_theme_style()` prints the child theme's `style.css` **after** the design's styles (if the file has rules outside comments), and the `xx_head_end` hook runs before `</head>`. The child theme is only an empty `style.css` with a `Template: <theme>` header and a `functions.php`. Do not use one unless needed; the second-theme method (§14.3) is usually handier.

### 4.6 Text, images, links and hiding sections in the Customizer [Tested: Playground]

Every text, image, image description, form hint and outbound link in the design is a field under Appearance → Customize → "Page content". Sections come in page order and take their names from their own headings. Clicking a text, image or logo in the preview opens its field; texts and images change in the preview as you go.

**Show / hide sections:** every top-level `header`, `nav`, `section`, `article`, `aside` and `footer` has a switch, both together at the top of the panel and at the start of the section's own fields. `href="#…"` links that lead to a hidden section (menu, buttons) are hidden with it.

**Setting it up:** after `build.py`, once per language:

```
python theme/fields.py theme/<theme>/parts/en --prefix XX [--skip id1,id2]
```

- It writes `{{XX_F:key}}` into `body.html` and `{{XX_S:section}}` into the section tags, and a `fields.json` next to it. It only cuts: if filling the text back does not match the source byte for byte, it stops without writing. So as long as nothing has been changed in the admin, the page is exactly the design.
- When the chain runs again the old `fields.json` is left in place; the script lists fields that disappeared. The key comes from the original text: if the client changed a sentence in a new version, that field is renewed and an old edit made in the admin no longer shows. Show the list to the user. The versioned folder name (`site-1.2.0/`) is not part of the key, so a chosen image survives a new package version.
- **Logo:** an inline `<svg>` that stands alone in an `<a>`, or comes before the name in the first link of the header or footer, becomes an image field. The chosen file is placed inside the same `<svg>` box: the design's height is kept and the width follows the file's proportions. Uploading an SVG needs a plugin such as Safe SVG; PNG or WebP is enough.
- **`--skip`:** `id`s of elements that the design's script fills or reads. If a script changes a button's text for a moment ("Copied"), it must read the original text from the element instead of a fixed string; otherwise the edit made in the admin is wiped at the first click.
- **What does not become a field:** anything inside `script`, `style`, `pre`, `code`, `svg`, `select`, `textarea`; images with `srcset`, and videos (the script lists them). Form options are left out on purpose: the server compares them with a fixed list (§9).

**Behaviour:**
- A hidden section is not removed from the page; it is hidden with `hidden` and `display:none`, so that a design script looking for an element in it does not fail and break the whole page. Its content therefore stays in the page source; do not use this for information that must stay secret.
- Values live in the `xx_texts` and `xx_sections` options, not in `theme_mod`: they survive switching to a second theme (§14.3). Only changed fields are saved.
- Emptying a field brings the original text back. Removing a text completely is a design change.
- Text is plain text and never runs as HTML. A sentence with bold or a link inside is split into several fields.
- Saving calls `litespeed_purge_all`. If the host has its own cache, clear it by hand.
- The Customizer needs administrator rights (`edit_theme_options`); the Editor role does not see it.
- A long text can push a heading to three lines; tell the client to check with the preview's Mobile button.

**Checks:** pixel comparison with the design in the default state; change a text → preview → Publish → see it on the page while signed out → empty it → original state. Hide a section: its menu link must go too, no console error, and showing it again must bring back the first state. Type `<img src=x onerror=…>` into a field: it must appear on the page as plain text.

## §5. Build chain

### 5.1 Transform: `transform/transform.py`

Reads the client's file and writes `source/<version>-<lang>/index.html` per language. Every step, and the structure it relies on, is checked with `assert`:

1. **Language version.** If the design has its own single-page language switch (a translation dictionary + a function such as `setLanguage('tr')`), the Turkish source is produced by running the client's own translation code: the page is opened in headless Chrome with its scripts stopped by `type="text/plain"`, the design's language function is run, and the resulting DOM is taken. Text, attributes and number format come out exactly as the client would show them in the browser **[Tested]**. If a separate file per language is supplied this step is not needed.
2. **Language buttons become real links.** A button that switches language in the browser becomes a `{{XX_EN}}` / `{{XX_TR}}` link; the in-browser switch and the `localStorage` preference are turned off, and on the Turkish page the script's language variable is set to `tr`.
3. **`lang="en"` on brand names.** On the Turkish page `text-transform: uppercase` spoils an English name ("Mini" → "MİNİ"). If the designer already marked it, leave it.
4. **Legal additions.** Plain text such as "Privacy notice / Cookie policy" in the footer becomes page links; the privacy sentence required by law (KVKK in Turkey) and a link to the privacy page (in a new tab, so the form is not lost) are added to the consent line (§10).
5. **Preview leftovers.** Sentences such as "not sent in this preview" are removed; nothing is made up in their place.
6. **Video preloading.** Videos other than the hero film get `preload="none"` + `data-xx-preload="<old value>"` (§11.2).
7. **`extra.css` and `extra.js`.** Rules and scripts that are client requests or fixes; each block notes the date, the request and the reason. A removed addition is copied to `transform/old/`.
8. **Comment removal** (§5.4).

### 5.2 Build: `theme/build.py`

1. `<html>` may only carry `lang` and `<body>` must have no attributes (the theme prints these itself); otherwise it stops. On a multi-page site inner pages do have `<body class="…">`: there the check becomes "save the class to `pages.json`" (§21).
2. The contents of `<head>` and `<body>` are separated. `<meta charset>` (printed by the theme), `<title>` and `<meta name="description">` (printed by the SEO plugin) are taken out. **In artifact exports** the title, description and `claude:` meta tags sit in the body; those are taken out too **[Tested]**. The removed title and description are not thrown away: they are written to PROJECT.md and entered in Rank Math (§7).
3. `assets/...` paths are replaced with the library addresses from `setup/media.json`; longest path first. If an unreplaced `assets/` path remains, it stops.
4. The site address becomes a placeholder; if a fixed site address remains in a part, it stops.
5. The hero film becomes a two-source `<video>`, and the image preload is matched to the film's poster (§8.3).
6. Fonts are copied into the theme and their addresses become `{{XX_THEME}}/assets/fonts/…`; `parts/fonts.css` is produced for the text page (§8.2).
7. Final check (`fields.py` runs after this): no `<!--`, unknown placeholder or old PDF link may remain in a part.

### 5.3 Package: `theme/package.py` or `theme/package.sh`

```
python theme/package.py <theme>                             → theme/<theme>-<version>.zip (root folder <theme>/)
python theme/package.py <theme> <theme>-video "Name Video"  → same code, separate folder and name: second theme (§14.3)
```

The version is read from `style.css` and `.DS_Store` stays out. `package.sh` is for macOS (it needs BSD `sed -i ''` and `zip`). On Windows and Linux use `package.py` with the same arguments **[Tested: Windows]**. Both are in the skill's `scripts/` folder.

### 5.4 Comments do not reach the site [Tested]

Notes in the source do not reach the site. `theme/tools/strip_comments.py` is the last step of transform.py and verifies every removal:
- **HTML:** the parser's comment nodes are removed.
- **CSS:** a string-aware reader removes comments; tinycss2 (`pip install tinycss2`) tokens (comments and whitespace aside) must be identical before and after, and `data:` addresses must stay the same.
- **Inline JS:** `node` + acorn 8.19.0 (`npm i acorn@8.19.0`, `strip-comments.mjs`); the syntax tree (positions aside) must be the same before and after.

If verification fails the build stops. The only comments left are the ones Rank Math and LiteSpeed print themselves (outside the theme).

### 5.5 Free scrolling on phones [Tested]

If the design uses scrolling that snaps to sections (`scroll-snap`), turn it off on phones. The page stays wherever the finger leaves it.

- **Why:** in the single-page project, snapping exactly to a section on every swipe was tried first. On phones it never sat quite right and the next section showed; it was switched to free scrolling.
- **Rule** (`extra.css`):
  ```css
  @media (max-width: 899px) { html { scroll-snap-type: none; } }
  ```
  The sections' `scroll-snap-align` rules stay in the design; with snapping off they do nothing. Desktop (≥900 px) does not change. A phone or tablet in landscape that passes 900 px keeps the desktop behaviour; the request was about phones.
- **Section heights stay `svh`, not `dvh`.** With free scrolling, sections that change with the viewport (`dvh`) make the page move as the address bar opens and closes. The `dvh` rules that had been added to force snapping were removed for this reason too.
- **Side effect: snapping was hiding some mistakes in the design.** In the single-page project the counter and gallery buttons went to `index × innerHeight`, while the stops were sized in `svh`. On a phone with the address bar hidden `innerHeight` is larger, so the third button went to the fourth stop and the fourth button went outside the box. The design's "snap if close" setting (proximity) was correcting that. The fix is in `extra.js`: on phones, after the design's own click, the button scrolls to the real stop element in the section. This code does not run on desktop.
- **Check:** after turning snapping off, try every button and link that calculates with `innerHeight`, with the address bar both shown and hidden.
- **Tests:**
  - `.tests/free_scroll.py <url>` makes a real touch drag (Chrome DevTools protocol, `synthesizeScrollGesture`). When the finger lifts, the page must stay where it was left, and after a flick it must not stick to the start of a section. It also checks that snapping still works at desktop size.
  - `.tests/stop_buttons.py <url>` imitates the address bar and checks that the buttons go to the right stop.
  - In the single-page project there were no errors in both languages at 360/390/430/768 px and in landscape at 844×390.
  - Known limit: if the address bar is larger than about 20% of the screen, the third counter button still shows the fourth stop. That comes from this design's own threshold; the pure design file does the same there.
