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
    theme/      <theme>/ (the theme), build.py, fields.py, fonts.py, preview.py, package.py|sh, tools/ (strip_comments.py), <theme>-<version>.zip
    pages/      legal page texts (*.html) + upload.py
    video/      encoding tools and source films
    .tests/     measurement and health scripts, speed/, playground/
```

`current.json` is the only thing that changes: when the client sends a new version only this file is updated, and `transform.py`, `media.py`, `build.py` and the tests read the new package **[Tested]**.

## §4. Theme files of "as it is"

This section and §5 are about the theme that prints a finished design. The theme written in templates is in §23; `common.php`, `customizer.php` and `form.php` are the same in both.

The theme is seven files, two small scripts and a folder of parts. `start.py` sets it up. The full code is in the skill's `assets/theme/` folder.

| File | Job |
|---|---|
| `style.css` | Only the header WordPress requires (Theme Name, Version, Text Domain…). No styles. The package script reads the version from here |
| `functions.php` | The languages, page type, printing parts, removal of the block styles |
| `common.php` | Head cleanup, language, addresses, placeholders, title and description without an SEO plugin, Rank Math fix |
| `form.php` | The list of forms and the endpoint (§9) |
| `customizer.php`, `assets/customizer-*.js` | Text, image and link fields in the Customizer, live preview (§4.6) |
| `index.php` | The one template: prints the parts on the front page, hands every other address to `text-page.php` |
| `text-page.php` | Plain text pages (privacy, cookies) and the 404, in the site's typeface and colours |
| `parts/<lang>/head.html`, `body.html`, `meta.json` | The built site; `meta.json` has the title, the description, the attributes of `<html>` and `<body>`, and the list of files. `parts/fonts.css` has the font declarations for the text page |
| `assets/site-<version>/` | The files the page uses, copied by build.py. The version in the folder name breaks the cache |

### 4.1 style.css

Author holds the brand's name; no agency signature in the delivery. The version goes up with every package. The version is kept only here.

### 4.2 Head cleanup [Tested]

The design uses no blocks, so the styles and scripts WordPress adds to the front end are removed: block library, global styles, classic theme styles, SVG filters, the emoji script, the `auto-sizes` CSS, the version tag (`wp_generator`). The Polylang language switcher and Safe SVG styles go too. What remains is the design's own CSS, the SEO plugin's tags and a few links WordPress prints itself (REST address, RSD, shortlink, the `robots` tag); they draw nothing and are left in place.

Two small but important fixes:
- **`<html lang>` is two letters.** WordPress prints `tr-TR`. If the design's CSS uses the selector `html[lang="tr"]` (Turkish heading line height, for example) it does not match; in the single-page project this caused 1,041 measured differences on the Turkish page. The `language_attributes` filter prints the page's own language code (`xx_lang()`), whatever the site language is.
- **An empty favicon when there is no site icon.** `<link rel="icon" href="data:,">` is printed, so the browser does not ask for `/favicon.ico` and get a 404.

### 4.3 Parts and placeholders [Tested]

`xx_part( $lang, 'head'|'body' )` reads the file with `get_theme_file_path()` (if a child theme has a part at the same path, that one is used) and fills the placeholders:

| Placeholder | Value | Why |
|---|---|---|
| `{{XX_UPLOADS}}` | `wp_get_upload_dir()['baseurl']` | Media addresses stay right when the site moves |
| `{{XX_EN}}`, `{{XX_TR}}`… | `xx_home( 'en' )`, `xx_home( 'tr' )`: one for every language in `XX_LANGS` | Language buttons go to the real language address |
| `{{XX_REST}}` | `rest_url('xx/v1/submit')` | Form endpoint |
| `{{XX_THEME}}` | `get_template_directory_uri()` | Files and fonts inside the theme. Points at the parent theme even when a child theme is active; with two themes side by side each points at its own folder |
| `{{XX_PAGE:slug}}` | The address of the published page with that slug; `/slug/` if there is none yet | Links to the legal pages. With Polylang each language has its own slug, and the address comes out with the language path **[Tested: Playground]** |

The build script stops if any `{{XX_…}}` other than these is left in a part. `fields.py` adds the `{{XX_F:…}}` fields after that (§4.6).

### 4.4 Page type and routing [Tested]

`xx_page_type()` returns one of three values:
- `site`: the front page and its Polylang translations (EN home and TR home). `index.php` prints the parts.
- `text`: any other published page, and posts. `text-page.php` prints the content in the site's look. No template has to be chosen. A new WordPress has a sample page and a sample post; delete both.
- `404`: every other address (archive, missing path). `text-page.php` in 404 mode, with `status_header(404)` and `nocache_headers()`.

The languages are in the `XX_LANGS` constant at the top of `functions.php`; the first is the default. On a bilingual site, if Polylang is missing or no front page is set, every page counts as `site` (so the Turkish home page does not come up empty). On a one-language site (`XX_LANGS` has one value) Polylang is not looked for, and pages other than the front page are `text` **[Tested: Playground]**.

### 4.5 Child theme readiness [Unverified: a child theme was uploaded, never activated]

The parent theme is ready for a child theme: parts are read with `get_theme_file_path()`, `xx_child_theme_style()` prints the child theme's `style.css` **after** the design's styles (if the file has rules outside comments), and the `xx_head_end` hook runs before `</head>`. The child theme is only an empty `style.css` with a `Template: <theme>` header and a `functions.php`. Do not use one unless needed; the second-theme method (§14.3) is usually handier.

### 4.6 Text, images, links and hiding sections in the Customizer [Tested: Playground]

Every text, image, image description, form hint and outbound link in the design is a field under Appearance → Customize → "Page content". Sections come in page order and take their names from their own headings. Clicking a text, image or logo in the preview opens its field; texts and images change in the preview as you go.

**Show / hide sections:** every top-level `header`, `nav`, `section`, `article`, `aside` and `footer` has a switch, both together at the top of the panel and at the start of the section's own fields. `href="#…"` links that lead to a hidden section (menu, buttons) are hidden with it.

**Setting it up:** `build.py` runs `fields.py` at the end (`--skip` is passed on). After a build of your own, once per language:

```
python -I theme/fields.py theme/<theme>/parts/en [--skip id1,id2]
```

- It writes `{{XX_F:key}}` into `body.html` and `{{XX_S:section}}` into the section tags, and a `fields.json` next to it. It only cuts: if filling the text back does not match the source byte for byte, it stops without writing. So as long as nothing has been changed in the admin, the page is exactly the design.
- When the chain runs again the old `fields.json` is left in place; the script lists fields that disappeared. The key comes from the original text: if the client changed a sentence in a new version, that field is renewed and an old edit made in the admin no longer shows. Show the list to the user. The versioned folder name (`site-1.2.0/`) is not part of the key, so a chosen image survives a new package version.
- **Logo:** an inline `<svg>` that stands alone in an `<a>`, or comes before the name in the first link of the header or footer, becomes an image field. The chosen file is placed inside the same `<svg>`: the design's height is kept and the width follows the file's proportions, as long as the size stands in the `<svg>` tag's `width` and `height`. If the design's CSS fixes both, the logo is fitted into that box. A logo that is an `<img>` in the header is an image field. The text pages and the 404 show the same logo (`xx_logo_html()`), also when it is drawn with `<use href="#…">` from a symbol in the page. Uploading an SVG needs a plugin such as Safe SVG; PNG or WebP is enough.
- **`--skip`:** `id`s of elements that the design's script fills or reads (look for `textContent =` and `innerHTML =` in it): a field there would do nothing. Texts that only stand in the script, such as a list of shops or blog posts, are not fields either; tell the user. If a script changes a button's text for a moment ("Copied"), it must put back the text it found, not a fixed string; otherwise the edit made in the admin is wiped at the first click. Change that line in transform.py, for example `const old = b.textContent; b.textContent = 'Copied'; setTimeout(() => { b.textContent = old; }, 1500);`, and the button can stay a field.
- **What does not become a field:** anything inside `script`, `style`, `pre`, `code`, `svg`, `textarea`; images with `srcset`, and videos (the script lists them); images that CSS draws (`background: url(…)`): if the client is to change such a picture, make it an `<img>` in transform.py. An `<option>` becomes a field only if it has a `value`: without one the visible text is what the form sends, and the server compares that with a fixed list (§9).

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

Reads the client's file and writes `source/<version>-<lang>/index.html` per language. Every step, and the structure it relies on, is checked with `assert`.

**An artifact read from its claude.ai address** needs three things first **[Tested: live, a 9-view page with film and scroll animations]**:
- The served file starts with claude.ai's own frame code, up to `<!-- /frame-runtime -->`; it does not belong to the design. The design starts at its `<title>`.
- Right before it stands the frame's base style (`[hidden] { display: none !important }`, `body { margin: 0 }`, `img { max-width: 100% }`…). The page was made on top of it: put this `<style>` in front of the design, or hidden views show and spacing changes.
- Files the design asks for lie under the same address. Collect their names from the script's data as well, not only from the markup. If the script puts addresses together from a folder and a name, put `{{XX_THEME}}/assets/site-<version>/` in front of each of them and name the folders with `--include`.

Libraries from a CDN go into a folder beside the page, and the `<script src>` points there. A page that switches its views with `#…` addresses stays one page; it works in WordPress as it is.

The steps:

1. **Language version.** If the design has its own single-page language switch (a translation dictionary + a function such as `setLanguage('tr')`), the Turkish source is produced by running the client's own translation code: the page is opened in headless Chrome with its scripts stopped by `type="text/plain"`, the design's language function is run, and the resulting DOM is taken. A stopped script defines nothing: evaluate the text of the script that holds the dictionary and the function yourself (`page.evaluate`), then call the function. Text, attributes and number format come out exactly as the client would show them in the browser **[Tested]**. If a separate file per language is supplied this step is not needed.
2. **Language buttons become real links.** A button that switches language in the browser becomes a `{{XX_EN}}` / `{{XX_TR}}` link; the in-browser switch and the `localStorage` preference are turned off, and on the Turkish page the script's language variable is set to `tr`. A `<button>` that becomes an `<a>` loses the browser's button box (padding, border, font, centring); if the design relied on it, write those values in `extra.css`, or the bar around it changes height.
3. **`lang="en"` on brand names.** On the Turkish page `text-transform: uppercase` spoils an English name ("Mini" → "MİNİ"). If the designer already marked it, leave it.
4. **Legal additions.** Plain text such as "Privacy notice / Cookie policy" in the footer becomes page links (`href="{{XX_PAGE:privacy-notice}}"`, §4.3); the privacy sentence required by law (KVKK in Turkey) and a link to the privacy page (in a new tab, so the form is not lost) are added to the consent line (§10).
5. **Preview leftovers.** Sentences such as "not sent in this preview" are removed; nothing is made up in their place.
6. **Video preloading.** Videos other than the hero film get `preload="none"` + `data-xx-preload="<old value>"` (§11.2).
7. **`extra.css` and `extra.js`.** Rules and scripts that are client requests or fixes; each block notes the date, the request and the reason. A removed addition is copied to `transform/old/`.
8. **Comment removal** (§5.4).

### 5.2 Build: `theme/build.py`

Ships with the skill, for a page that lives in one HTML file **[Tested: Playground, four designs]**:

```
python -I theme/build.py <page.html> theme/<theme> [--lang en] [--root <folder>] [--media setup/media.json]
                         [--fetch-fonts] [--include "assets/photos/*"] [--skip id1,id2]
```

`--root` is the folder the page's addresses start from, when transform.py wrote the page somewhere else. On a two-language site run it once per language (`--lang en`, then `--lang tr`); both share the files folder.

1. The contents of `<head>` and `<body>` are separated. A chat export has neither tag: what may stand in a head goes there, the rest is the body. `<meta charset>`, `<title>`, the description, `claude:` meta tags, canonical and hreflang are taken out, because the theme, WordPress or the SEO plugin print them. Title, description and the attributes of `<html>` and `<body>` go to `parts/<lang>/meta.json`, and the theme prints them from there (§7).
2. **Files:** every address that points at a file beside the page (`src`, `srcset`, `poster`, `href`, `style`, `data-…`, CSS `url()`, a whole string in an inline script) is replaced. With `--media` a file that is in the library gets its library address (§8.1); every other file is copied to `assets/site-<version>/` and gets `{{XX_THEME}}/…`. A stylesheet or module is copied with everything it asks for. Files that nothing points to are not copied, only listed; `--include` adds the ones a script asks for.
3. **It stops** when a file is missing, an inline script puts a file address together from pieces, the page loads Google Fonts without `--fetch-fonts`, there is a `<base>` tag, the page's language is not `--lang`, or an unknown placeholder or a fixed `wp-content` address is left.
4. **It prints `CHECK`** for a page without a DOCTYPE or viewport tag, links to other `.html` pages, resources loaded from outside, `og:` tags, comments in inline scripts.
5. `parts/fonts.css` is produced for the text page (§8.2), then `fields.py` runs (§4.6).

What a project adds on top, in transform.py or in its own copy of build.py: the hero film as a two-source `<video>` with a matching poster preload (§8.3), old PDF links, comment removal inside scripts (§5.4), several pages (§21).

### 5.3 Package: `theme/package.py` or `theme/package.sh`

```
python -I theme/package.py <theme>                             → theme/<theme>-<version>.zip (root folder <theme>/)
python -I theme/package.py <theme> <theme>-video "Name Video"  → same code, separate folder and name: second theme (§14.3)
```

The version is read from `style.css` and `.DS_Store` stays out. The script reminds you when there is no `screenshot.jpg` (home page, 1200 × 900); without it the theme is an empty card under Appearance → Themes. `package.sh` is for macOS (it needs BSD `sed -i ''` and `zip`). On Windows and Linux use `package.py` with the same arguments **[Tested: Windows]**. Both are in the skill's `scripts/` folder. The examples write `python`; on macOS and many Linux systems the command is `python3`.

### 5.4 Comments do not reach the site [Tested]

Notes in the source do not reach the site. `theme/tools/strip_comments.py` is the last step of transform.py and verifies every removal:
- **HTML:** the parser's comment nodes are removed.
- **CSS:** a string-aware reader removes comments; tinycss2 (`pip install tinycss2`) tokens (comments and whitespace aside) must be identical before and after, and `data:` addresses must stay the same.
- **Inline JS:** `node` + acorn 8.19.0 (`npm i acorn@8.19.0`, `strip-comments.mjs`); the syntax tree (positions aside) must be the same before and after.

If verification fails the build stops. The only comments left are the ones Rank Math and LiteSpeed print themselves (outside the theme).

### 5.5 Free scrolling on phones [Tested]

If the design uses scrolling that snaps to sections (`scroll-snap`), propose turning it off on phones, so that the page stays wherever the finger leaves it. It is a change to the design: make it when the user agrees, and list it with the deliberate differences (§13.3).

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
