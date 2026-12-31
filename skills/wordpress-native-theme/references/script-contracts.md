# Script contracts

The scripts in this file do not ship with the skill, except `build.py`, which covers a page in one HTML file. A theme written in templates (§23) needs none of them. The others depend on the HTML structure of the design, so they are written in each project. The tables say what each one must do and what it must check; the details are in the section named. One rule for all: if a script cannot find the structure it relies on, it stops; it never produces broken output silently (§2).

Paths are relative to the `wp/` folder (§3).

## Build chain

| Script | Input → output | Must check | Details |
|---|---|---|---|
| `transform/transform.py` | The client's HTML → `source/<version>-<lang>/index.html` | Is every structure it relies on in place: language button, menu, footer, consent box | §5.1 |
| `transform/extra.css`, `extra.js` | Client requests and fixes | A date and a reason on every block | §5.1 |
| `theme/tools/strip_comments.py`, `strip-comments.mjs` | Removes comments from HTML, CSS and inline JS | CSS tokens and the JS syntax tree the same before and after | §5.4 |
| `theme/build.py` (ships) | Source → `theme/<theme>/parts/<lang>/`, `parts/fonts.css`, `assets/site-<version>/` | No leftover file address, fixed site address, unknown `{{XX_…}}` or `<!--` | §5.2, §8 |

## Scripts that write to WordPress

All of them work over REST through `setup/wp.py` and write to the live site; they are not run without the user's approval (§22).

| Script | Job | Details |
|---|---|---|
| `setup/media.py` | Uploads the design's files to the library and writes `{id, url, alt, md5}` to `setup/media.json`; skips when the md5 is the same | §8.1 |
| `setup/snippet.py` + `setup/php/*.php` | Runs a one-off PHP snippet through Code Snippets and reads its result from a draft report post | §6.1, §7, §19 |
| `setup/save-username.sh` | Changes only the username in the credential file | §16 |
| `pages/upload.py` | Finds legal pages by slug, creates or updates them; draft first | §10 |

## Measuring and health

The form endpoint is intercepted in tests against a server; no real entry or email is created (§13).

| Script | Job | Details |
|---|---|---|
| `.tests/pure_source.py` | Writes the client's file without any addition as the comparison target | §13.3 |
| `.tests/dom.py` | Compares the element tree of the first HTML from the server with the source | §13.3 |
| `.tests/measure.py`, `states.py` | Measure position, size, type style and interaction states on both sides | §13.3 |
| `.tests/free_scroll.py`, `stop_buttons.py` | Try free scrolling and the stop buttons on phones | §5.5 |
| `.tests/speed/` | Transferred bytes, LCP candidate, video delay while scrolling | §11, §13.4, §13.5 |
| `.tests/playground/` | Blueprint, test mu-plugins, form endpoint test (`form_test.py`) | §13.2 |
| `.tests/health.py` | Checks public pages after a release, exit code 0/1 | §13.7 |
| `setup/match_media.py` | Matches files in the library with the source by md5 (migration) | §20.2 |

## Video

`video/encode` and `video/frame` are small tools that call macOS VideoToolbox (§8.3). On another system the same can be done with ffmpeg **[Unverified]**; the goal stays the same: two sources, HEVC (`hvc1`) and H.264, and a webp poster from the first frame.
