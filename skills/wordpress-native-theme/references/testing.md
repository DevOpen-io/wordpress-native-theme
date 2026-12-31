# The test ladder

## §13. The test ladder

Each rung catches what the one before cannot. For every package that goes live, do at least 13.1, 13.2 and 13.7.

**The rule that never changes:** in tests that run against the live site or the test copy on the server, the form endpoint is always intercepted and answers a fake 200 (Playwright `page.route("**/wp-json/xx/v1/submit", …fulfill(status=200, body='{"ok":true}'))`). A real entry and email only with the user's approval. The endpoint itself is only really called in Playground (§13.2): the database is local, and email is stopped with the `pre_wp_mail` filter in the test mu-plugin. Security paths (xmlrpc, author scans, admin paths) are not probed: a host's firewall blocked the user's IP.

### 13.1 PHP syntax [Tested]

If the machine has no PHP: `npm i @php-wasm/cli@3.1.64` → `node_modules/.bin/php-wasm-cli -l <file>` (the file must be inside the package's folder). On Windows this tool crashes on every file because of its `ca-bundle.crt` path; there, use Playground's PHP **[Tested: Git Bash]**:

```
MSYS_NO_PATHCONV=1 node_modules/.bin/wp-playground-cli php --wordpress-install-mode=do-not-attempt-installing \
  --skip-sqlite-setup --mount-dir <theme folder> /t -- -l /t/functions.php
```

`<theme folder>` is a Windows path (`C:/…`); a Git Bash path (`/c/…`) is not found, `cygpath -m <folder>` converts it. See it fail once on a broken file; after that every theme file is checked before packaging.

### 13.2 Local WordPress: Playground [Tested]

A real WordPress without installing PHP or MySQL. **`python -I wp/theme/preview.py wp/theme/<theme>`** writes the blueprint and a test mu-plugin and prints the command; it takes care of the traps below (404s, permalinks, sample content, Polylang, the Customizer login `/?preview_login=1`, stopped email). `npx` fetches the tool on first use. With a `.zip` instead of the folder it installs the finished package in an empty WordPress. By hand: `npm i @wp-playground/cli@3.1.64`, then

```
node_modules/.bin/wp-playground-cli server --port=9411 --blueprint=bp.json \
  --mount=<project>/wp/theme/<theme>:/wordpress/wp-content/themes/<theme> \
  --mount=$PWD/mu:/wordpress/wp-content/mu-plugins
```

- On Windows `--mount=C:/…:/…` gives `Invalid mount format` because of the colon; write `--mount-dir C:/… /wordpress/…` instead (two separate arguments), and in Git Bash put `MSYS_NO_PATHCONV=1` before the command **[Tested]**.
- **PHP version:** set it in the blueprint (`"preferredVersions": {"php": "8.5", "wp": "latest"}`); the `--php` option had no effect alongside a blueprint. Read the `x-powered-by` header to see which version really runs **[Tested]**.
- `bp.json` installs plugins (`installPlugin`, Forminator for example) and activates the theme (`activateTheme`).
- Test endpoints go into `mu/`: Forminator form ids, states and entries (`test/v1/status`); switching themes (`test/v1/theme?name=<folder>`, `switch_theme`).
- Form endpoint: valid request 200 + entry, 6 kinds of invalid request 400, the 6th submission 429 (`form_test.py`).

There is no media in Playground; media 404s in the console are expected. To work with the media names of the live site, mount the folder: `--mount=<local>/uploads/2026/10:/wordpress/wp-content/uploads/2026/10`.

Playground CLI 3.1.64 traps **[Tested: blog and migration projects]**:
- **The 404 test misleads.** `$_SERVER['PHP_SELF']` carries the request path; WordPress sends an unmatched address at the root to the home page or answers 301 instead of 404. Put `$_SERVER['PHP_SELF'] = '/index.php';` in the test mu-plugin (only for requests whose path does not end in `.php` and is not under `/wp-admin`; otherwise the Customizer crashes with `changeset_post_id() on null`), and also try a 404 on a sub-path (`/blog/missing/`).
- **Permalinks cannot be set with `update_option`.** `$wp_rewrite->set_permalink_structure()`, `set_category_base()`, `create_initial_taxonomies()`, then `flush_rewrite_rules()`.
- **Site language and permalinks must match the live site** (blueprint `setSiteLanguage: tr_TR`). Otherwise date and address differences look real.
- **The first request is a 302 and wants a cookie;** curl and scripts need a cookie jar.
- **The server answers before the blueprint has finished.** Do not open the site before the line `Ready! WordPress is running on …`: a 200 can still come from the default theme, and a visit during the setup can undo Polylang's settings (§6.1).
- **Lighthouse is meaninglessly low in Playground:** PHP-wasm adds 0.6–1 s to the first byte of every page. Save the HTML WordPress produces and measure it as a static page (like a cached one); every measurement at least twice.
- **Headless Chrome with `--window-size=390` does not give a real mobile width;** take screenshots with CDP device emulation.
- **To try the Customizer preview** use an auto-login mu-plugin that only works from 127.0.0.1 (`?xx_test_login=1`). Never upload it to a live site.

### 13.3 Fidelity: measuring against the pure source [Tested]

Goal: the page in WordPress is the same as the client's file; the only differences are deliberate ones.

**First compare the element tree [Tested: blog project]:** `.tests/dom.py <url>` checks, without running scripts, whether the first HTML the server sends has the same tags, attributes and text as the source; addresses are compared by meaning (library address ↔ `assets/…`). WordPress's own additions (head links, the `speculationrules` script before `</body>` since WP 6.8) are on the list of deliberate differences. It is faster than measuring and catches an attribute or text difference for certain; measuring comes after it.

- `.tests/pure_source.py` writes the client's file without any of our additions to `source/pure-en|tr` (TR: the client's own translation code).
- `.tests/measure.py <url> <folder>`: on 11 screens (width **and** height: 1440×900 … 360×640) the top and height of every section, and the position, size and type style of every text leaf; also the fixed layers. For the source, `SOURCE_PATH=source/pure-xx/index.html LANG=xx`.
- `.tests/states.py <url> <folder>`: interaction states (menu, dialogs, form steps and thank-you, counter and gallery stops, playing videos, console errors) with the same steps on both sides.
- When a font loads late, or an entrance animation is still running, a one-off deviation can appear; let the page settle and measure again on the same screen. Compare the design with itself first: that difference is the noise of the measurement.
- **A design without `<!DOCTYPE html>`** (common in chat exports) is shown in quirks mode, while the theme prints a DOCTYPE, so sizes can differ. Measure against a copy that starts with `<!DOCTYPE html>` and put this on the list of deliberate differences.
- The report says "0 differences" or "only these differences: …".
- Give the measuring scripts a timeout (one hung forever). Choose the scroll position as an absolute value, not as a share of the page height; otherwise two pages of different heights show false shifts. In the menu test, clicking a link goes to another page and spoils the measurement.

### 13.4 Speed: local [Tested]

- Lighthouse: `npx -y lighthouse@13.6.0 <url> --chrome-path="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome" --chrome-flags="--headless=new"` (macOS Chrome path; mobile and `--preset=desktop`).
- Bytes really transferred: `.tests/speed/bytes.py` (CDP `encodedDataLength`). Do not add up `content-range` totals; the first measurement came out wrong at 42 MB, the truth was ~11 MB.
- A local measurement taken while a scan or another test runs is inflated; run it alone.

### 13.5 Scrolling and video [Tested]

The measure for "nothing should be missing when I scroll": `.tests/speed/scroll_video.py` scrolls the page step by step on a slowed network (4G 9 Mbit/s or slow 1.6 Mbit/s) and measures, for every video that stays on screen for at least 1.5 s, the time from entering the screen to playing. `scenarios.sh` runs two versions at the same time under the same network (reader / fast scroller, mobile / desktop). `jump.py` checks that every video plays within 2.5 s after a sudden jump to a section. A single "did not play" in a single run does not count until it is repeated.

### 13.6 A test copy on the server [Tested]

To try things under server conditions without touching the live site, keep a separate WordPress copy on the same server (in a subfolder or subdomain, closed to search engines). Note: the copy does not contain media uploaded after the day it was copied; upload new media to the copy as well, under the same names, over REST (`setup/wp.py` `request()` accepts a full address on the same host; it does not send credentials to another host). PageSpeed is measured here; the SEO score is low only because the copy is "closed to indexing". The PageSpeed API quota may be 0; then use pagespeed.web.dev in the browser.

### 13.7 After release: health check [Tested]

`python -I .tests/health.py` (~15 s, exit code 0/1). It looks only at public pages and does not touch security paths:
- EN/TR home page 200, `html lang`, title, the language button goes to the other language (Polylang), canonical is right (Rank Math), the parts are complete (no placeholder left, main sections present);
- the font file in the theme, the hero film sources and the poster 200;
- legal pages 200, a missing address 404 in both languages;
- an empty request to the form endpoint → 400 (no entry is created);
- if the credential file exists: active theme and version, plugin list; compared with the previous run ("updated: a → b"), and whether the required plugins are active.

Its limit: it does not test that the form really writes an entry to Forminator (so as not to create one); look at the number of submissions in the admin now and then. In a new project copy it and adapt the page names, placeholders and list of required plugins.

### 13.8 A quick look at every page: `check.mjs` [Tested: Playground, live]

```
npm i playwright-core
node wp/theme/check.mjs <site address> / /about/ /missing/=404 [--shots <folder>]
```

Opens each path signed out at 360, 820 and 1440 px in the installed Chrome and lists what needs a look: status, PHP messages, left-over placeholders, script errors, missing files, requests to other hosts, anything wider than the screen, headings, controls lower than 44 px. It only reads, so it may also run against a live site. It does not judge the look, does not send the form and does not replace the comparison with a finished design (§13.3).
