---
name: wordpress-native-theme
description: Use when publishing a finished HTML design (single-file site, artifact or ChatGPT export, designer package) on WordPress as a small custom PHP theme without a page builder. Also use for migrating an Elementor site to a native theme, a bilingual site with Polylang, Rank Math canonical problems, a form wired to a theme REST endpoint and Forminator, a full-screen hero video, PageSpeed NO_LCP, LiteSpeed cache, making a coded theme's texts, images and sections editable in the Customizer, testing a theme in Playground, and theme packaging or rollback - even if the user only says "move this HTML to WordPress".
---

# Native PHP theme for WordPress

Moves a finished HTML design to WordPress as it is: the design is built into theme parts, the theme prints them, and language, SEO and form storage are left to plugins. The design is not rewritten and the source file is not touched.

## Where to start

| Job | Read |
|---|---|
| New site from scratch | [workflows.md](references/workflows.md) §19, then the others as you reach them |
| The client sent a new version of the design | [workflows.md](references/workflows.md) §17 |
| Migrating an existing Elementor site | [migrating-from-elementor.md](references/migrating-from-elementor.md) §20 |
| Several pages or a blog | [multi-page-sites.md](references/multi-page-sites.md) §21 |
| Folder layout, theme files, build, Customizer fields | [theme-and-build.md](references/theme-and-build.md) §3–5 |
| Polylang, Rank Math | [languages-and-seo.md](references/languages-and-seo.md) §6–7 |
| Images, fonts, hero video | [media-and-video.md](references/media-and-video.md) §8 |
| Form endpoint, legal pages, 404 | [forms-and-legal.md](references/forms-and-legal.md) §9–10 |
| LCP, video preloading, contrast, touch targets | [performance-and-accessibility.md](references/performance-and-accessibility.md) §11–12 |
| Lint, Playground, fidelity measurement, health check | [testing.md](references/testing.md) §13 |
| Packages, rollback, updates, backups, security | [release-and-maintenance.md](references/release-and-maintenance.md) §14–16 |
| There is a symptom and no known cause | [troubleshooting.md](references/troubleshooting.md) §18 |
| A script named in the text has to be written | [script-contracts.md](references/script-contracts.md) |

Section numbers (§) are shared by all files; when the text says "see §14.4", find its file in the table above.

## What ships with the skill

| File | Place in the project |
|---|---|
| [assets/theme/](assets/theme/) (`functions.php`, `customizer.php`, `index.php`, `text-page.php`, `style.css`, `assets/customizer-*.js`) | `wp/theme/<theme>/` |
| [scripts/rename.py](scripts/rename.py) (gives the theme its own prefix) | `wp/theme/` |
| [scripts/build.py](scripts/build.py) (one HTML page → theme parts, files, fonts) | `wp/theme/` (§5.2) |
| [scripts/fields.py](scripts/fields.py) (turns texts and images into Customizer fields; build.py runs it) | `wp/theme/` (§4.6) |
| [scripts/package.sh](scripts/package.sh) (macOS), [scripts/package.py](scripts/package.py) (Windows, Linux) | `wp/theme/` (§5.3) |
| [scripts/wp.py](scripts/wp.py), [scripts/save-credentials.sh](scripts/save-credentials.sh) | `wp/setup/` |

From a finished single page to a theme package, in this order (`<skill>` is this skill's folder; copy `package.py` to `wp/theme/` first):

```
cp -r <skill>/assets/theme wp/theme/<theme>          then fill in style.css (name, author, version)
python -I <skill>/scripts/rename.py wp/theme/<theme> ab           two letters for the brand
python -I <skill>/scripts/build.py <page.html> wp/theme/<theme>   head, body, files, fonts, Customizer fields
python -I wp/theme/package.py <theme>                             <theme>-<version>.zip
```

`build.py` stops where the page would break on the site and prints `CHECK` lines for what a person has to decide; go through all of them. After renaming, set by hand:

- **`functions.php`:** the `XX_LANGS` constant (a single value on a one-language site; the `{{XX_EN}}` / `{{XX_TR}}` lines can stay, they are only used if a part asks for them), the form names and the option lists. Remove fields the design's form does not have from both the validation and the saved values (§9). Notifications go to the site administrator's address; for another recipient use the `xx_submission_email` filter.
- **No form in the design:** delete the REST route, the functions `xx_rate_limit`, `xx_submit` and `xx_forminator_form`, and the `{{XX_REST}}` line in `xx_placeholders()`, so that no unused endpoint stays open.
- **`text-page.php`:** the colours and the typeface in its `<style>`. The logo comes from the design's header on its own, or the site name if there is none.
- **A language other than TR/EN, or a third one:** `XX_LANGS` is not enough; also adapt the `{{XX_EN}}` / `{{XX_TR}}` lines in `xx_placeholders()` and the `$xx_tr` texts in `text-page.php`.

**The shipped theme is for one page** (in one or two languages) plus plain text pages. Posts and other pages open in the look of `text-page.php`; a designed blog, a post list or several designed pages need the project code described in §21.

The other scripts named in the text (`transform.py`, `media.py`, `health.py`…) **do not ship with this skill**. Every design's HTML is different, so they are written per project; [script-contracts.md](references/script-contracts.md) says what each must do. A one-language page that needs no change can go straight to `build.py`.

## Placeholders

| Placeholder | Meaning |
|---|---|
| `<site>` | The site's domain |
| `<project>` | Name of the local credential files: `~/.wp-<project>` (user:application password), `~/.wp-<project>-url` (site address) |
| `<theme>` | Theme folder (slug). No theme with the same name may exist on wordpress.org (§14.4) |
| `xx_` / `xx-` | Prefix for PHP functions, options and hooks; prefix for CSS classes |
| `{{XX_…}}` | Placeholders in the theme parts, filled while the theme runs (§4.3) |
| `xx/v1/submit` | REST endpoint the forms post to |

## How sure each statement is

- **[Tested]**: done in a real project, result seen live or on a local WordPress.
- **[Known behaviour]**: how WordPress or the plugin is known to behave; not observed separately.
- **[Unverified]**: a proposal or a design; not tried. Verify it before applying it, and tell the user it has not been tried.

The projects behind this: the **single-page project** (bilingual, video-heavy; live), the **blog project** (5 pages + blog, static source; local) and the **migration project** (from a live Elementor site, 6 pages + posts + form; local).

Versions (December 2026): WordPress 6.x (the theme needs at least 6.5 and PHP 8.0), Polylang 3.9.2 (free), Rank Math 1.0.283, Forminator 1.58.6, LiteSpeed Cache 7.9.4, Loginizer 2.1.4, UpdraftPlus 1.26.16. Tools: Lighthouse 13.6.0, `@wp-playground/cli` 3.1.64, `@php-wasm/cli` 3.1.64. The theme was also tried in Playground with WordPress 7.2, PHP 8.5 and Forminator 1.59.1: four different designs built with the shipped scripts alone came out with 0 differing pixels at 1440 and 390 px. Newer versions may behave differently; check a plugin-specific setting before applying it.

## §1. When this route, and when not

**Rule:** if the design is finished and must be kept exactly, and its content changes rarely, use a custom theme; if the client will build page layouts in the admin, use a page builder or a block theme.

| Situation | Custom theme | Elementor / block theme |
|---|---|---|
| The design arrives as finished HTML (artifact, designer package) | Good fit: the file is printed as it is, exactly | Needs converting; exact fidelity is heavy work |
| Speed and Lighthouse matter | Good fit: only the design's own CSS/JS on the page | The builder's own CSS/JS load |
| Few plugins, small attack surface | Good fit | Builder + its plugins |
| The client will change text, images or links | Good fit: in the Customizer, by clicking in the preview; sections can be hidden too (§4.6) | Good fit |
| The client will add sections or change the layout | Not a fit: code + build + upload | Good fit |
| Blog, many pages, products | Blog and a few pages with the setup in §21 (tried locally; its code is written per project); not a product catalogue | Good fit (ACF, WooCommerce) |

**Say the cost plainly:** only existing texts, images and outbound links change in the admin, and sections can be hidden (§4.6). Layout, colour or a new section is worked into the source, built, uploaded as a theme package, and the cache is cleared. Plain text pages such as the legal ones can be edited in the admin (see §10). Collect small changes and ship them in one release; uploading a package for every little thing is tiring and adds risk on a busy site (see §14).

## §2. Architecture

```
the client's HTML (untouched)
   │  transform/transform.py   language versions, links, legal additions, extra.css + extra.js, comment removal
   ▼
source/<version>-en|tr/index.html
   │  setup/media.py           images and videos to the media library over REST (md5 recorded)
   │  theme/build.py           split head/body, media paths to library addresses, placeholders, fonts
   ▼
theme/<theme>/parts/<lang>/head.html + body.html
   │  theme/fields.py          Customizer fields (build.py runs it at the end)
   │  theme/package.py|sh      <theme>-<version>.zip
   ▼
WordPress: index.php prints the parts on the front page, functions.php fills the placeholders
```

Principles:
1. **The source file is never edited by hand.** Every change is a script step, or lives in `extra.css` / `extra.js`. When the client sends a new version the same chain runs again (§17).
2. **Every step checks itself.** If a script cannot find the structure it relies on (`assert`), it stops. It never produces broken output silently.
3. **No fixed addresses in the parts.** Site address, uploads folder, language home pages and theme folder are placeholders, filled while the theme runs. Moving the site from a subfolder to the root does not change the theme **[Tested]**.
4. **The theme does not crash without its plugins.** Polylang, Rank Math and Forminator calls are guarded with `function_exists` / `class_exists`. If a plugin is switched off its feature goes, the site does not turn white.
5. **No comments reach the site.** Notes stay in the sources and in PROJECT.md; there are none in the theme's PHP or in the parts (§5.4).
6. **Title, description, canonical and sitemap belong to the SEO plugin.** Only while there is none does the theme print the design's own title and description on the home page (§7).

## §22. Working rules

- **PROJECT.md is the single source.** For every release: date, request, difference, check results, what was seen live. A new session reads it first.
- **Do not touch the client's file.** A change is a script step that checks the structure it relies on.
- **Do not change the client's wording.** Contradictions and open approvals go back as a list; nothing is made up.
- **Anything that touches the live site needs approval:** installing plugins, running snippets, publishing pages, test submissions.
- **Credentials** stay in a file, never on screen or in the chat; no password, key or card is typed into any field.
- **Security:** paths are not probed; findings are listed, not acted on.
- **Collect small jobs** (§14.2).
- **No agency signature in the delivery** (the theme's Author is the brand).
- **Comments do not reach the site** (§5.4).
- **Personal data** (form entries, records from the old site) does not go to the screen, an artifact or an outside service.
- **Nothing untried is written up as working;** the report lists it separately as "not tried".
