# Common problems

## §18. Common problems

| Symptom | Cause | Fix |
|---|---|---|
| Hundreds of layout differences on the Turkish page | WordPress prints `lang="tr-TR"`, the design's CSS has `html[lang="tr"]` | `language_attributes` filter: two letters (§4.2) |
| A dotted capital İ in an English name on the Turkish page ("MİNİ") | Turkish capitalisation rule | `lang="en"` on the English name (§5.1) |
| The hero film does not play on Android | Full HEVC codecs string; Chrome says it can play it and cannot decode it | Short HEVC type `hvc1`, then H.264 (§8.3) |
| First frame black in a scrolling section (phone, Safari) | Most likely lazy loading starts late | Two screens before the section images `eager`, first video loads; not confirmed on an iPhone (§8.4) |
| No PageSpeed mobile performance score (NO_LCP) | The opening elements fade in from `opacity: 0`; the full-screen film is not a candidate | Start at `.01` (§11.1) |
| An unused poster downloads on the first visit | The image preload points at the old poster | build.py matches the preload to the poster (§8.3) |
| First mobile load very large, video timeouts in PageSpeed | Every video has `preload="metadata"` | `preload="none"` off screen + restored when close (§11.2) |
| `/robots.txt` 404 after moving from a subfolder to the root | Old rewrite rules | Delete `rewrite_rules`, clear the caches (§7) |
| The Turkish home page is `/tr/ana-sayfa/` | Polylang `redirect_lang` is off | Turn it on, delete `pll_languages_list` and `rewrite_rules` (§6.1) |
| The language setting changed but the addresses are old, 301 loop | Polylang's language list cache | Delete `pll_languages_list` |
| Rank Math prints no titles or sitemap | The wizard was not completed (`is_configured` false) | The three flag options (§7) |
| The path appears twice in the home page canonical | Rank Math + Polylang home page handling | The canonical filter in the theme (`assets/theme/functions.php`) |
| REST suddenly answers 401 | The host changed the administrator's username | `setup/save-username.sh` |
| The theme cannot be written over REST, no editor in the admin | A security measure (rightly so) | Upload a zip; the goal is SSH (§14) |
| A valid form is rejected on a cached page | The nonce went stale | An endpoint without nonce or cookies + field validation + a limit (§9) |
| The Forminator form gets submissions from outside | The form is published | The forms stay drafts (§9) |
| The site shows with a substitute font | The woff2 in the theme answers 403/404 | Do the font and `parts/fonts.css` return 200; file permissions (§8.2) |
| New images 404 on the test copy | The copy was made before the new media | Upload them to the copy under the same names (§13.6) |
| The byte measurement is unrealistically large | `content-range` totals were counted | CDP `encodedDataLength` (§13.4) |
| The client sent a different image under the same name | Same name, different content | md5 → new name with a version suffix (§8.1) |
| The page jumps on phones as the address bar opens and closes | Section height in `dvh` | Stay with the design's `svh` value |
| Accessibility 93 | Text lightened with opacity, small links | Opaque text, 24 px touch target (§12) |
| The new theme is active but the home page still has the old Elementor look | Page template `elementor_header_footer`; Elementor (the free one too) takes over `template_include` | Deactivate Elementor + Pro at the switch (§20.3) |
| Posts and the 404 are printed with an Elementor template | Elementor Pro Theme Builder conditions | Same: the builder is switched off (§20.3) |
| The form endpoint does not even return a 500, the page says "critical error" | `mail()` disabled, no SMTP, `wp_mail` fatal error | Conditional email (§9) |
| In Playground a missing address gives the home page instead of a 404 | `PHP_SELF` carries the request path | `PHP_SELF = '/index.php'` in the test mu-plugin (§13.2) |
| Focus is lost when going from the menu to a section on the home page | The section link was made a full address; the design's script only works with `#…` | Bare `#…` on the home page (§21) |
| The design's `.blog` section is broken | `body_class()` added WordPress's `blog` and `home` classes | `body_class()` is not used; the class comes from `pages.json` (§21) |
| A text edited in the admin went back to the old one after a new version | That sentence changed in the design and its field key was renewed | The LOST FIELD list of `fields.py`; enter the edit in the new field (§4.6) |
| A button text changed in the Customizer goes back when clicked | The design's script puts the text back from a fixed string | Read the original from the element, or `--skip` (§4.6) |
| "October" in a Turkish date, "EKIM" in a heading | The site language is English; `mb_strtoupper('i')` → "I" | Month names and capitals by the Turkish rule in the theme (§21) |
