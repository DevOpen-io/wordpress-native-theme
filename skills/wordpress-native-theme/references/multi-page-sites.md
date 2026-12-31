# Several HTML pages, printed exactly

This is the harder of two ways to several pages: every page of the design stays character for character. If the client is to manage the pages, or the design may be rebuilt in templates, §23 is shorter and has a menu, posts and a post list from the start.

## §21. Extending to several pages [Tested: blog project (5 pages, blog), migration project (6 pages + posts); locally]

The setup so far is for a single page, and so is the shipped code: `xx_page_type()`, `xx_part()`, `customizer.php` and `build.py` know one page per language. Everything in this section is written in the project, starting from those files. For a static site with several pages, this is the arrangement that worked in two projects:

**Parts:**
- `parts/_shared/` (header, footer, shared definitions; once) and `parts/<key>/head.html`, `body.html` per page type.
- **The shared part is placed in the body with a marker:** `{{XX_HEADER}}`, `{{XX_FOOTER}}` (or, under one name, `{{XX_PART:defs|header|footer}}`). The order "index.php prints shared top + body + shared bottom" did not hold: the skip link and the intro layer came before the header, and on the home page the header was inside a wrapper.
- **The shared part is not exactly the same everywhere; normalise it first.** The header and footer carry addresses that change per page: the brand link (`#top` on the home page, the home page on the others), the menu (`#section` / `../index.html#section`), the blog link, the target of "back to top". These become placeholders (`{{XX_BRAND}}`, `{{XX_HOME_ANCHOR}}`, `{{XX_BLOG}}`, `{{XX_TOP}}`); the build takes their values from the source and writes them to `pages.json`. Then build.py compares the copies on every page and stops if they differ. A small element that differs only in whitespace ("Skip to content", for example) is not taken into the shared part.
- **`xx_part()` reads one folder per page or shared part,** and so does `build.py`. Placeholders such as `{{XX_HEADER}}` are not in the shipped list that build.py accepts; add them there. `fields.py` leaves a text that is only a placeholder alone.
- **Customizer:** run `fields.py` once per folder, and give each folder its own panel. Field keys can repeat between pages, so the option id needs the folder name in front (`about-…`, `header-…`).
- **Hiding a section and its menu link:** `fields.py` looks for `#…` links in the same file. With the menu in a shared header it finds none and the link stays on the page. Record the `id`s of every page's sections, and hide the links on the page once it has been put together, not in each part.
- **The 404 and the text pages** need the shared header and footer too: `text-page.php` prints the same two parts instead of its own.
- **On the home page section links stay a bare `#…`.** The design's script may move the focus only for addresses that start with `#`; with a full address the focus is lost when going from the menu to a section. `{{XX_HOME_ANCHOR}}` is empty on the home page.

**Routing by query type, slug mapping only when needed:**
- `xx_page_type()`: front page / the page whose path is `blog` / single post / other page / 404. `pages.json` holds the settings per page type. If there are several independently designed pages (Contact, About) they are matched by type + slug.
- A published page or post without a match falls to `text-page.php`, not to a 404: a new post does not break the site.

**The `<body>` class comes from `pages.json`;** WordPress's `body_class()` is not used (its `blog` and `home` classes collide with the design's section classes).

**External CSS and ES modules:** if a `style.css` + modules with relative imports arrive instead of a single file, the source tree is copied as it is into a versioned folder (`site-<version>/`). `?ver` does not reach imported modules; the cache is broken by the folder name. Relative `url()`s in the CSS work unchanged. A library from a CDN (Lottie, cdnjs) is replaced at build time with a copy in the theme, and SHA-256 checks that it equals the CDN's **[Tested: blog project]**.

**Photos can be kept in the theme:** if the source is a static package and photos rarely change, `assets/photos/` instead of the media library. The gain: one package for local and live, no media upload to the live site. The price: the package grows (5.8 MB in the blog project) and every photo change is a theme release. If photos will change often, the library (§8.1).

**Dynamic content (blog):**
- Posts stay WordPress posts: address, SEO data, sitemap and order are WordPress's.
- **Getting the design's posts and pages into WordPress:** with a REST password, `POST /wp/v2/pages` and `/wp/v2/posts` with title, slug, date, excerpt and content, as drafts first, found again by slug so that a second run makes no copies. Without one, a WXR file the client imports under Tools → Import → WordPress; `importWxr` in Playground read such a file **[Tested: Playground]**, the admin screen was not tried **[Unverified]**. Then the home page under Settings → Reading and the permalinks have to be set; write these steps into the delivery.
- **Titles and descriptions of the inner pages** have no fallback in the theme; enter them in the SEO plugin, and list them in the delivery (§7).
- The body of posts that exist in the source is printed from data taken out of the source. The template is taken from the source and **tested backwards**: template + data = source, character by character. New posts use the same template with WordPress data **[Tested: blog project]**.
- For lists `{{XX_LIST:<context>}}` + a card template; differences that depend on a card's position (featured/secondary, the `--i` delay, `loading`) are rules in PHP.
- If the list is left as a static part of the source, a new post opens but does not show in the list; if posts will be added regularly the list is made with `WP_Query`.
- If the first release has no pagination, add it when the number of posts grows. If no excerpt is entered the first words of the body are used; writing one is better.

**Turkish:** on a one-language site the two-letter language is printed as a constant. Dates and capitals follow their own rule in PHP: if the site language is English `wp_date` gives "October", and `mb_strtoupper('i')` gives "I" ("EKIM" instead of "EKİM") **[Tested: blog project]**.

**Fonts:** the source's WOFFs can be converted to woff2 subsets with fontTools (`--layout-features=*`); measured metric difference 0. All weight declarations stay and the browser downloads only what is used **[Tested: migration project]**.

**Media and measuring:** media.py collects the files of all pages; the measure, states and dom scripts run per page; the health check goes through every page's address.

If the content will change often and the client will run it (many pages, products, layout from the admin), a page builder or ACF may suit better.
