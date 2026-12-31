# wordpress-native-theme

A Claude skill that takes a finished HTML design to WordPress as a small custom PHP theme, without a page builder.

The design stays as it is: it is built into theme parts and the theme prints them. Languages are left to Polylang, SEO to Rank Math, form storage to Forminator.

## What it covers

- An exact WordPress theme from an HTML package, an artifact or a ChatGPT export
- Moving a live Elementor site to a native theme, with a way back
- Bilingual sites, multi-page sites and blogs
- A form endpoint that works on cached pages
- LCP, video and accessibility fixes
- Editing texts, images, the logo and links under Appearance → Customize, and hiding sections
- Trying the theme on a local WordPress, and a health check after release

If the client is going to build page layouts in the admin, this is the wrong route; a page builder or a block theme suits them better.

## Install

```
npx skills add DevOpen-io/wordpress-native-theme
```

To install by hand, copy the `skills/wordpress-native-theme` folder into `~/.claude/skills/`.

## Use

In Claude Code, just ask:

> Move this HTML to WordPress without Elementor, in English and Turkish.

Or call it directly: `/wordpress-native-theme`

## What's inside

```
skills/wordpress-native-theme/
  SKILL.md            decision table, architecture, working rules, file index
  references/         one file per topic (theme, languages, media, forms, speed, testing, release, migration)
  assets/theme/       starter theme and Customizer panel
  scripts/            page builder, field generator, prefix change, packaging, REST helper, credential prompt
```

The shipped theme and `build.py` cover one page in one or two languages. Designed blogs and several designed pages need project code (`references/multi-page-sites.md`). The other scripts named in the text depend on the design, so they are not included; `references/script-contracts.md` says what each one has to do.

## Landing page

It lives in `docs/` and needs no build. On GitHub choose Settings → Pages → Deploy from a branch → `main` and `/docs` to publish it. The page finds the repository name for its install command from the `github.io` address; on your own domain, put `owner/name` in `data-repo=""` in `docs/index.html`.

## How far to trust it

Every statement is marked **[Tested]**, **[Known behaviour]** or **[Unverified]**. The live steps of an Elementor migration and deployment over SSH have not been tried yet. `package.sh` is for macOS; `package.py` is for Windows and Linux (tested on Windows).

## Licence

[MIT](LICENSE). The landing page's sample is the first screen of devopen.io; the HTML5 and WordPress icons come from Simple Icons (CC0), and the WordPress mark is a trademark of the WordPress Foundation.
