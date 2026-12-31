# Migrating an existing (Elementor) site

## §20. Moving an existing site to this setup

Written after two real migrations (the blog project and the migration project, both Elementor V4). Producing the theme and trying it locally **[Tested]**; the live migration steps have not been done yet **[Unverified]**.

### 20.1 Where the source HTML comes from

**Rule:** the theme is produced only from a source file. The builder's live output is not a source; it is read only for the inventory of differences.

| Situation | Source |
|---|---|
| The designer or client supplied an HTML package | That package |
| We made the static or artifact version of the site | Our own source folder (`site/`); if it has several pages, §21 **[Tested: blog project]** |
| A builder site, but the source from before the builder (export, artifact) still exists | That source. No new static build is needed **[Tested: migration project]** |
| A builder site, no source | First the design is rebuilt as static HTML and approved. The saved HTML of the live page cannot be the source: it has the builder's classes, scripts and plugin styles in it |

The source often does not work as it is. Exports from ChatGPT and similar tools in particular need assembling: `<base>`, embedded CSS constants, the order of the scripts, an undefined global variable, a function that is never called. This assembly is done by a script (it produces `source/pure/`) and is also the **measuring target** **[Tested: migration project]**.

Whatever was added on the live site during the builder's time (a legal page, a text correction, alt text) is read and written into the transform script as a **deliberate difference**; it is not worked into the source by hand.

### 20.2 Inventory

Before the migration these tables go into `PROJECT.md`:

| Inventory | Why |
|---|---|
| All addresses (sitemap, Search Console, SEO plugin) + the **page template** of each page (`_wp_page_template`) | Pages with the `elementor_header_footer` template bypass the theme while the builder is on (§20.3) |
| Head tags: title, description, robots, canonical, OG, JSON-LD types | After the migration `health.py` compares them; it makes "the Rank Math data stays" measurable |
| Redirects (Rank Math, the host, the old domain) | The chain is checked after the migration |
| Code Snippets: **what each snippet is for** | One that repeats what the theme does is switched off; one that belongs to the builder is switched off with it; SEO and hosting fixes stay **[Tested: locally]** |
| Builder Pro: Theme Builder templates and conditions, Custom Code | They are printed regardless of the theme (§20.3) |
| Forms and where they go; whether `mail()` works on the host | Theme endpoint + Forminator (§9) |
| Media: files the builder uploaded to the library | Downloaded from the public address and compared with the source by md5; not uploaded again if equal (`match_media.py`). SVGs pass through cleaners such as Safe SVG and may not match; they are served from the theme **[Tested: migration project]** |
| The old site's PageSpeed and Search Console clicks | Before/after comparison |

If the live site cannot be reached, the inventory is taken from the records of the earlier setup and marked "not verified again"; do not keep probing (risk of an IP block by the host).

Data tied to posts from the builder's time (custom fields, categories, slugs) is read in the theme with the same keys, so no content has to be written to the live site **[Tested: blog project, locally]**.

### 20.3 The builder does not step back by itself when the theme changes

**Rule:** "activate the new theme while the builder is on" is not enough. Elementor, even the free version, takes over the theme's template through `template_include` on pages with the `elementor_header_footer` template. Elementor Pro's Theme Builder conditions (single post, 404, header/footer) and Custom Code are also printed regardless of the theme. The kit CSS and front-end styles may load **[Tested: Hello + free Elementor in Playground; Pro not verified]**.

Two ways:

| Way | What | When |
|---|---|---|
| **Switch the builder off** (recommended) | As soon as the theme is activated, Elementor and Elementor Pro are **deactivated** (not deleted). Snippets that belong to the builder are switched off too | A theme that comes from source code does not need the builder; the simplest way. The price: in the live preview (Customizer) the new theme does not look right while Elementor is on; preview on the test copy |
| **A shield in the theme** | The theme takes `template_include` back with priority `PHP_INT_MAX`, finds and removes hooks that come from Elementor's plugin files, and takes its assets out of the queue | If a Customizer preview on the live site with the builder on is a must. It was written in the migration project (`xx_elementor_mu`, `xx_remove_elementor_hooks`, `xx_remove_elementor_assets`; the code does not ship with this skill); going back was one click **[Tested: Playground, free Elementor]**. Pro **[Unverified]**. Once Elementor is off the shield has nothing to do and is harmless |

The alternative, setting the pages' template to "Default", means writing to live content; it is not needed.

### 20.4 Migration steps [Unverified: not done live yet]

Each step with the user's approval, in order:

0. **Backup:** a full backup from the hosting panel (files + database) or UpdraftPlus; an export of the builder's data. A record of the old PageSpeed.
1. **Required plugins first:** for the form, Forminator must be installed and active before the theme is activated (otherwise the endpoint cannot write entries). No form is created in Forminator; the theme makes it itself as a draft on the first submission.
2. **Upload the theme** (uploading does not activate it). Check that the theme files (CSS, fonts) return 200.
3. **Snippets:** those that repeat what the theme does are switched off (inventory).
4. **Activate**, and at the same moment **deactivate Elementor + Pro** (§20.3). Hello Elementor stays installed.
5. **Cache:** LiteSpeed → Purge all; if there is a separate cache in front of the host, that too.
6. **Health check** (`health.py`): all pages 200, head tags equal to the inventory, no trace of the builder, theme files 200, 404 (at the root and on a sub-path), sitemap and robots the same, the redirect chain.
7. **A real form submission** only with the user's approval; Forminator → Submissions.
8. **A look on phone and desktop;** PageSpeed compared with step 0.
9. If the addresses did not change the sitemap does not have to be submitted again; a URL inspection of the home page is optional.

**Rollback (minutes):** activate Hello Elementor, switch Elementor + Pro on, switch the snippets and template conditions back on, clear the cache. The builder's data was not touched, so the old site comes back as it was.

**Later (after 1–2 weeks without problems, with separate approval):** Elementor, Elementor Pro and the snippets from the builder's time can be removed; removing Code Snippets goes on the security list (§16).
