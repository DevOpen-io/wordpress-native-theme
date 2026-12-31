# Release, rollback, maintenance, security

## §14. Release, versions, rollback

### 14.1 Uploading the package [Tested]

REST cannot upload a theme, theme files cannot be written over REST, and the admin's theme editor is closed as a security measure. The way:
1. `python theme/package.py <theme>` → `theme/<theme>-<version>.zip`. Before that, 13.1 and 13.2.
2. The user: Appearance → Themes → Add new → Upload theme → "Replace current with uploaded".
3. LiteSpeed → Purge all.
4. `health.py` + a look in the browser, both languages, mobile and desktop.
5. In PROJECT.md: version, difference, what was seen live.

**Installing without opening the admin [Tested: live, PHP 8.5]:** if Code Snippets is active and the user has approved it, the zip is uploaded to the media library over REST and a one-off snippet installs it with `Theme_Upgrader`. A safe order:
1. Learn the target PHP version and open the theme with that version in Playground (§13.2).
2. The snippet checks the zip's SHA-256, `wp_is_file_mod_allowed()` and that `get_filesystem_method()` is `direct`; if any of them fails it stops. If the site is closed to file changes, that is a security decision; do not work around it.
3. Install only, first; compare the files on the server with the zip. Activation is a separate snippet.
4. Read the report from the media entry's description, then delete the snippets and the zip. In Code Snippets 4.x the first `DELETE` moves a snippet to the trash, the second removes it.

For an update use `install( $path, array( 'overwrite_package' => true ) )`.

Earlier zips stay under `theme/`; rolling back means uploading the previous zip the same way.

### 14.2 Collect small jobs

Every package means an upload by hand and a cache purge; on a busy site, if the theme breaks the site is down. Do not package a small change that can wait on its own; if there is a temporary way in the admin, name it, and add the change to the next release that is needed anyway.

### 14.3 A second theme: instant switch and rollback [Tested]

To release a large change (a new film, performance fixes) as "let me try it and go back if I want", the same code is packaged as a separate theme: `python theme/package.py <theme> <theme>-video "<Brand> Video"`. The zip's root is the new folder; Theme Name and Text Domain change in `style.css`, the source folder is not touched. Uploading does not activate it; switching is Activate in the admin + a cache purge, and going back is activating the old theme.

For the two to be safe side by side, the theme must not contain the following (the single-page project met all of them, and `switch_theme` was tried in both directions in Playground):
- code tied to the theme's name or folder (fonts come from each theme's own folder through `{{XX_THEME}}`);
- theme settings (`theme_mod`) or Custom CSS (stored per theme, lost on switching);
- data of its own: Customizer texts and section switches (`xx_texts`, `xx_sections`) and form ids are in shared options (`xx_forminator_forms`), both themes write to the same forms; the REST endpoint is the same in both.

There is one source tree; the second theme only comes into being while packaging. Write in PROJECT.md which theme is frozen at which version.

### 14.4 The theme name must be unique [Tested]

If wordpress.org has a theme with the same slug, WordPress may say "update available", and the update writes that theme over ours. Check: `https://api.wordpress.org/themes/info/1.2/?action=theme_information&request[slug]=<theme>` → must answer "Theme not found".

### 14.5 Controlled deployment over SSH [Unverified]

Deployment with an SSH key instead of uploading a zip by hand for every release. The design:
1. The new version is uploaded to a new folder on the server (`<theme>-<version>`).
2. It is activated with WP-CLI and the cache is cleared.
3. `health.py` runs; on an error the previous theme is activated again automatically.

Try it on the test copy first. It assumes the host offers SSH and WP-CLI and that the user added the key; no credentials are written in the chat.

## §15. Maintenance

### 15.1 Automatic updates

- **Plugins:** turned on with WordPress's own "Enable auto-updates" links. Since WordPress 6.6 the site is checked after an automatic plugin update, a fatal error rolls back to the old version, and the result is emailed **[Known behaviour]**.
- **Softaculous auto-upgrade** is not turned on at the same time: two updaters can collide **[Known behaviour]**. If it is on, turn it off and use Softaculous for backups only.
- **Core:** minor versions automatic (the default). Major versions on the test copy first.
- **Paid plugins** (such as Loginizer Pro) by hand when a notice arrives.
- When an update email arrives run `health.py`; it lists new versions by comparing with the previous record.

### 15.2 Why compatibility cannot be guaranteed completely, and what protects it

1. The theme guards its plugin calls (§2 principle 4): a broken or inactive plugin does not turn the site white.
2. WordPress's automatic rollback catches fatal errors **[Known behaviour]**.
3. The theme name is unique (§14.4): no update writes over the theme.
4. The health check goes through language, canonical, media, legal pages, 404 and the form endpoint within minutes.
5. Blind spot: writing a real entry to Forminator (§13.7). Also a plugin changing the shape of its output (Rank Math printing the canonical differently, for example); the health check catches it but the fix needs code.

### 15.3 Backup

UpdraftPlus (plugin) + the host's weekly backup. The move (subfolder → root) was done with UpdraftPlus; the free version does not change addresses, so search and replace is separate (Better Search Replace or similar): the site address, and the SEO plugin's logo and share image fields **[Tested]**.

### 15.4 Cloudflare [Unverified: not turned on]

Measured (single-page project): connection 65–93 ms, first byte 210–250 ms, HTML from cache, HTTP/3 on, PageSpeed 100. The orange cloud does not slow the site down and may speed static files up a little, but it is not needed for speed. What it gives is protection: a shield against attacks and bots, hiding the server's IP, absorbing sudden traffic. If it is turned on:
- **All** of the DNS moves over, complete (including the email records MX, SPF, DKIM; one mistake stops the email).
- The visitor's real IP must reach WordPress; otherwise the login protection (Loginizer) and the form limit see Cloudflare's IPs and block people in bulk.
- SSL Full (strict); the LiteSpeed ↔ Cloudflare cache purge link; Rocket Loader off; a bot exception for `/wp-json`.
- On Free/Pro plans serving large video files from the cache is against the terms; videos either stay out of the cache or move to R2.
- Measure speed before and after; if there is a problem, pause Cloudflare.

## §16. Security list

Security findings are not acted on; a list is given and the user decides. What the single-page project had, and suggestions:

| Topic | State / suggestion |
|---|---|
| HTTPS + HSTS | Should be there |
| Username leak | `/wp/v2/users` answers 403 to everyone (host setting) |
| REST credentials | One application password, its name says what it is for; can be revoked when the job is done |
| Credential file | `~/.wp-<project>` (chmod 600), written by the user in their own terminal with `setup/save-credentials.sh`; its content never goes to the screen or the chat |
| Host security measures | Admin name change, xmlrpc and author scans closed, no PHP in uploads, bot protection. When the admin name changes REST answers 401 → `setup/save-username.sh` (name only, same password) |
| Setup tools | Code Snippets, Safe SVG, unused builders and themes are removed when setup is done; snippet report drafts are deleted |
| Headers | At the top of `.htaccess` X-Frame-Options SAMEORIGIN, Referrer-Policy, Permissions-Policy; X-Powered-By removed (the user adds them) |
| Login | Loginizer (+Pro, 2FA recommended); Wordfence was not needed |
| File editing | The admin's theme/plugin editor stays closed |
| Probing | Security paths are not tried (an IP block happened); public pages only |
