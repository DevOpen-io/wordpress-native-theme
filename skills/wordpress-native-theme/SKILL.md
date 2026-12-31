---
name: wordpress-native-theme
description: Use when someone wants a native WordPress theme (small custom PHP theme, no page builder) from a finished design - an HTML file, Claude artifact, ChatGPT export or designer package to put on WordPress - or from an Elementor site to migrate. Also use for creating pages, posts and menus over the WordPress REST API, a bilingual site with Polylang, Rank Math canonical problems, a form wired to a theme REST endpoint and Forminator, a full-screen hero video, PageSpeed NO_LCP, LiteSpeed cache, making a coded theme's texts, images and sections editable in the Customizer, testing a theme in Playground, and theme packaging or rollback - even if the user only says "move this HTML to WordPress".
---

# Native WordPress themes

Turns a finished design into a small custom PHP theme, without a page builder. Language, SEO and form storage are left to plugins, and the client edits texts, pictures and sections in the Customizer.

## Two ways

| | **As it is** | **As WordPress pages** |
|---|---|---|
| What it does | Prints the design exactly, from one HTML file | Rebuilds the design in WordPress templates |
| Pages, posts, menus | The design is the home page; its views (`#shop`, `#blog`) are not in the admin's page list | Every page is a WordPress page, posts are posts, the menu is a WordPress menu; the client adds more without a new release |
| Login to the site | **None needed:** the result is a zip the user uploads | **REST login needed** (application password): the agent creates pages, posts and menus with `fill.py`; the user uploads the zip |
| Read | the rest of this file, then [workflows.md](references/workflows.md) §19 | [writing-the-theme.md](references/writing-the-theme.md) §23 |

**Which one:**
- The user named the way → that one.
- The design is a single page and the user did not say → as it is.
- It has several pages or views, a blog or a list that will grow, and the user did not say → ask in one sentence: "Exactly as designed, in one page and without a login, or as real pages you can manage in WordPress, for which I need a REST login?"

Both start from a finished design. This skill does not design: if there is none, say so and ask for one (an HTML file, an artifact, a designer's package).

In the second way the design is the model: its look is carried over into templates and compared by eye and by measuring, not byte for byte. If the user cannot give a login, the second way still works: the client creates the pages by hand, with the steps in §23.4.

## Where to start

| Job | Read |
|---|---|
| Pages and a blog the client manages | [writing-the-theme.md](references/writing-the-theme.md) §23 |
| A finished design goes to WordPress as it is | [workflows.md](references/workflows.md) §19, then the others as you reach them |
| The client sent a new version of the design | [workflows.md](references/workflows.md) §17 |
| Migrating an existing Elementor site | [migrating-from-elementor.md](references/migrating-from-elementor.md) §20 |
| A finished design with several HTML pages, printed exactly | [multi-page-sites.md](references/multi-page-sites.md) §21 |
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
| [scripts/start.py](scripts/start.py) (sets a theme up: files, prefix, name, languages; copies the scripts below beside it) | run from the skill |
| [assets/theme/](assets/theme/) (theme for "as it is"; `common.php`, `customizer.php` and `form.php` serve both ways) | `wp/theme/<theme>/`, by start.py |
| [assets/pages-theme/](assets/pages-theme/) (theme for "as WordPress pages") | `wp/theme/<theme>/`, by start.py |
| [scripts/build.py](scripts/build.py) (one HTML page → theme parts, files, fonts), [scripts/fields.py](scripts/fields.py) (its texts and images → Customizer fields) | `wp/theme/` (§5.2, §4.6) |
| [scripts/templates.py](scripts/templates.py) (a piece of the design's HTML → WordPress template and content fields) | `wp/theme/` (§23.1) |
| [scripts/fill.py](scripts/fill.py) (pages, posts, lists, pictures and menus over REST), [scripts/wp.py](scripts/wp.py) (REST helper) | `wp/theme/` (§23.4) |
| [scripts/preview.py](scripts/preview.py) (local WordPress for the theme or its zip), [scripts/check.mjs](scripts/check.mjs) (looks at every page in a browser), [scripts/fonts.py](scripts/fonts.py) (Google Fonts → files in the theme) | `wp/theme/` (§13.2, §13.8, §8.2) |
| [scripts/package.py](scripts/package.py) (Windows, Linux, macOS), [scripts/package.sh](scripts/package.sh) (macOS) | `wp/theme/` (§5.3) |
| [scripts/save-credentials.sh](scripts/save-credentials.sh) | `wp/setup/` |

From a finished single page to a theme package (`<skill>` is this skill's folder):

```
python -I <skill>/scripts/start.py wp/theme/<theme> --prefix ab --name "Brand" [--langs en,tr] [--no-form]
python -I wp/theme/build.py <page.html> wp/theme/<theme>     head, body, files, fonts, Customizer fields
python -I wp/theme/preview.py wp/theme/<theme>               prints the command that starts a local WordPress
python -I wp/theme/package.py <theme>                        <theme>-<version>.zip
```

`build.py` stops where the page would break on the site and prints `CHECK` lines for what a person has to decide; go through all of them. Then set by hand:

- **`form.php`:** the `XX_FORMS` list, one entry per form with exactly the fields the design has (§9). Notifications go to the site administrator's address; for another recipient use the `xx_submission_email` filter. If the design has no form, start with `--no-form`, so that no unused endpoint stays open.
- **`text-page.php`:** the colours and the typeface in its `<style>`, and a row in `$xx_table` for a language other than English and Turkish. The logo comes from the design's header on its own, or the site name if there is none.
- **`screenshot.jpg`** in the theme folder: the home page at 1200 × 900. Without it the theme is an empty card under Appearance → Themes.

**This theme is for one page** (in one or several languages) plus plain text pages. Posts and other pages open in the look of `text-page.php`.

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

**Rule:** if the look is designed once and the client works with content (texts, pictures, pages, posts, menus), use a custom theme; if the client will build page layouts in the admin, use a page builder or a block theme.

| Situation | Custom theme | Elementor / block theme |
|---|---|---|
| The design arrives as finished HTML (artifact, designer package) | Good fit: the file is printed as it is, exactly | Needs converting; exact fidelity is heavy work |
| Speed and Lighthouse matter | Good fit: only the design's own CSS/JS on the page | The builder's own CSS/JS load |
| Few plugins, small attack surface | Good fit | Builder + its plugins |
| The client will change text, images or links | Good fit: in the Customizer, by clicking in the preview; sections can be hidden too (§4.6) | Good fit |
| The client will add sections or change the layout | Not a fit: code + build + upload | Good fit |
| Blog, many pages, products | Blog and pages: good fit as WordPress pages (§23); not a product catalogue | Good fit (ACF, WooCommerce) |

**Say the cost plainly:** as it is, only existing texts, images and outbound links change in the admin, and sections can be hidden (§4.6); as WordPress pages, the client also adds pages, posts and menu items. Layout, colour or a new section is worked into the source, built, uploaded as a theme package, and the cache is cleared. Plain text pages such as the legal ones can be edited in the admin (see §10). Collect small changes and ship them in one release; uploading a package for every little thing is tiring and adds risk on a busy site (see §14).

## §2. Architecture of "as it is"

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
WordPress: index.php prints the parts on the front page, common.php fills the placeholders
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
- **Say what a login is for** before asking for one, and never ask when the way does not need it.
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
