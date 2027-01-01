# wordpress-native-theme

Native WordPress themes, built by your agent. Small custom PHP themes, without a page builder.

| | As it is | As WordPress pages |
|---|---|---|
| You bring | A finished design: HTML file, Claude artifact, ChatGPT export | The same |
| You get | A theme that prints the design exactly, on one page | The design rebuilt in WordPress templates, with real pages, posts and menus |
| Login to your site | Not needed, you upload a zip | A REST login (application password), so that the agent can create the pages |

In both, texts, pictures and sections are edited under Appearance → Customize. Languages are left to Polylang, SEO to Rank Math, form storage to Forminator. Tried with Claude so far.

## Example

[![The first screen of Corvane](.github/corvane.webp)](https://corvane.devopen.io/)

[corvane.devopen.io](https://corvane.devopen.io/) is a demo made with this skill: a finished HTML design of nine pages with an opening film, moved to a native theme. Lighthouse gives its home page 100 in all four categories, on a phone and on a desktop. The company is fictional.

## What it covers

- An exact WordPress theme from an HTML package, an artifact or a ChatGPT export
- The same design as real pages, a blog and menus the client manages
- Moving a live Elementor site to a native theme, with a way back
- Bilingual sites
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
  references/         one file per topic (writing a theme, exact copies, languages, media, forms, speed, testing, release, migration)
  assets/             two starter themes with shared Customizer and form code
  scripts/            theme setup, page builder, local preview, pages over REST, fonts, packaging
```

The other scripts named in the text depend on the design, so they are not included; `references/script-contracts.md` says what each one has to do.

## Landing page

It lives in `docs/` and needs no build. On GitHub choose Settings → Pages → Deploy from a branch → `main` and `/docs` to publish it. The install command, the GitHub links and the live star count follow `data-repo="owner/name"` in `docs/index.html`; change it there in a fork. While the repository is private GitHub gives no count, and the page shows the last known one from `data-stars`.

## How far to trust it

Every statement is marked **[Tested]**, **[Known behaviour]** or **[Unverified]**. The live steps of an Elementor migration and deployment over SSH have not been tried yet. `package.sh` is for macOS; `package.py` is for Windows and Linux (tested on Windows).

## Licence

[MIT](LICENSE). The landing page's sample is the home page of [Corvane](https://corvane.devopen.io/); the HTML5, WordPress and GitHub icons come from Simple Icons (CC0), the code font is Maple Mono (SIL Open Font License, `docs/fonts/OFL.txt`), and the WordPress mark is a trademark of the WordPress Foundation.
