# Workflows: a new version from the client, a new project from scratch

## §17. When the client sends a new version [Tested]

1. Unpack the package into `source/<version>/` and put a copy of the zip beside it. Read the client's own note or setup guide (requests such as "the preview sentence must go" may be in there).
2. Update `source/current.json` (`version`, `package`, and `hero_film` if needed).
3. Compare the old and new packages: what was added to the CSS, what changed in the script, which texts and icons changed in the HTML. Are the structures the chain relies on (language button, menu, footer, consent boxes) still there?
4. `transform.py`: if the structure changed the `assert`s stop it; adjust the script to the new structure, do not touch the source.
5. **Take out of our additions whatever the client has now solved.** Example: the client made the mobile logo fixed in the new version; our "hide/show the top bar on mobile" addition was removed (its code is in `transform/old/`).
6. `media.py`: new and changed files (md5) are uploaded, old ones stay.
7. If there is a new film: encode it (§8.3), upload it, `media-video.json` and the film mapping in build.py.
8. `build.py` → preload, font and placeholder checks; go through its `CHECK` lines. It runs `fields.py` at the end; if that prints "LOST FIELD", show it to the user (§4.6).
9. Measure against the pure source (§13.3): the only differences are deliberate ones.
10. Lint + Playground → raise the version → package → upload → health check.
11. Texts waiting for the client's approval (visitor numbers, slogan, address) go through untouched and are listed in PROJECT.md.

## §19. A new project with a finished design: the order

For a design that becomes WordPress pages see §23; steps 2–4 and 9–14 are the same there. For a single page that needs only the zip, steps 3–6 fall away: no login is needed.

1. **Folder and PROJECT.md** (§3). The client's package in `source/<version>/`, `current.json`.
2. **WordPress** first in a subfolder or a test subdomain, closed to search engines. Moved to the main domain later (§15.3) **[Tested]**.
3. **REST credentials:** the user creates a password under Profile → Application Passwords and runs `bash setup/save-credentials.sh <project>` in their own terminal; the site address is written to `~/.wp-<project>-url`. Check: `GET /wp/v2/users/me?context=edit` → administrator.
4. **Plugins** (with the user's approval; REST `POST /wp/v2/plugins {"slug": "…", "status": "active"}` works **[Tested]**): Polylang, Rank Math, Forminator, LiteSpeed Cache, Loginizer, UpdraftPlus. Temporary: Code Snippets (for the snippets).
5. **Home pages:** EN "Home" and TR "Ana sayfa" (REST, empty content). One page on a one-language site; the Polylang steps (4 and 6) are skipped and `XX_LANGS` has one value (§6). Under Settings → Reading the home page is a static page, under Settings → Permalinks the structure is "Post name", and WordPress's sample page and sample post are deleted.
6. **One-off snippets** (with the user's approval, they run PHP on the live site): `python -I setup/snippet.py setup/php/<file>.php EN=<id> TR=<id>`. The snippet is added as `single-use`, a request goes to the front end, and it writes its result as JSON to a draft "report" post; the script reads and prints it. Order: Polylang setup (§6.1) → Rank Math settings + "configured" (§7).
7. **Chain:** `transform.py` → `media.py` → `build.py`, which runs `fields.py` (§5.2, §4.6).
8. **Checks:** lint (§13.1), Playground (§13.2), measurement against the pure source (§13.3), local Lighthouse (§13.4).
9. **Package** → the user uploads and activates it → LiteSpeed purge.
10. **Legal pages** from draft to published (§10); page titles and descriptions in Rank Math (the client's text, in `meta.json` for the home page); the recipient of the form notifications (§9); site icon.
11. **Health check**, first run (baseline record of the plugin versions).
12. **PageSpeed** (test copy or live).
13. **Clearing up:** Code Snippets and setup leftovers are removed, the report draft is deleted; the security list goes to the user (§16); automatic updates (§15.1).
14. **Opening the site:** the search engine block is lifted under Settings → Reading and the sitemap is submitted to Search Console **[Known behaviour]**.
