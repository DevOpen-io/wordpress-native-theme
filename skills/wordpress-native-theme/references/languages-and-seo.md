# Languages (Polylang) and SEO (Rank Math)

## §6. Several languages: Polylang (free)

**Skip this section on a one-language site:** Polylang is not installed, set `XX_LANGS = array( 'en' )`, the parts are written under `parts/en/`, and the matching site language is chosen in WordPress **[Tested: Playground]**.

On a bilingual site the theme does not manage languages itself; it relies on Polylang **[Tested]**:
- `pll_current_language('slug')` → which part (EN/TR) to print.
- `pll_home_url()` → language buttons, the home link on the text page, the canonical fix.
- `pll_get_post_translations( page_on_front )` → the Turkish home page also counts as `site`.
- The `/tr/` address and the addresses of the Turkish legal pages are Polylang's.

If Polylang is switched off the site does not turn white, but everything falls back to EN. So Polylang stays; "language from the theme" would mean rewriting the `/tr/` addresses, hreflang and the management of the Turkish pages.

### 6.1 Setup: a one-off snippet [Tested]

Free Polylang has no REST settings. It is set up with a one-off (`single-use`) Code Snippets snippet (§19 step 6, `setup/snippet.py`). While there is no language `PLL()` is not set up on the front end; the model is created by hand: `new PLL_Admin_Model( new \WP_Syntex\Polylang\Options\Options() )`.

| Setting | Value | Why |
|---|---|---|
| Languages | `en_US` (default) + `tr_TR` | `$m->languages->add()`, `update_default('en')` |
| `hide_default` | true | No language code in the EN address (`/`), TR is `/tr/` |
| `force_lang` | 1 | Language from the address path |
| `rewrite` | true | No `/language/` prefix |
| `redirect_lang` | **true** | When off, the Turkish home page became `/tr/ana-sayfa/`; when on, `/tr/` |
| `browser` | false | No redirect by browser language |
| `media_support` | false | Media entries are not split by language |

Then: give the EN and TR home pages a language (`$m->post->set_language()`), link them (`save_translations()`), set content without a language to EN, `page_on_front` = the EN page. **When a setting changes, delete the `pll_languages_list` transient and the `rewrite_rules` option**; otherwise the old addresses and 301s stay.

Settings are written through the model, in two steps, because the `pll_…` functions only exist once there is a language **[Tested: Playground, in two `runPHP` steps]**:

```php
// step 1
$m = new PLL_Admin_Model( new \WP_Syntex\Polylang\Options\Options() );
$m->languages->add( array( 'name' => 'English', 'slug' => 'en', 'locale' => 'en_US', 'rtl' => 0, 'flag' => 'us', 'term_group' => 0 ) );
$m->languages->add( array( 'name' => 'Türkçe', 'slug' => 'tr', 'locale' => 'tr_TR', 'rtl' => 0, 'flag' => 'tr', 'term_group' => 1 ) );
$m->languages->update_default( 'en' );
foreach ( array( 'hide_default' => true, 'force_lang' => 1, 'rewrite' => true, 'redirect_lang' => true, 'browser' => false, 'media_support' => false ) as $k => $v ) {
	$m->options[ $k ] = $v;
}
$m->options->save_all();

// step 2, in a new request; $en and $tr are the ids of the two home pages
pll_set_post_language( $en, 'en' );
pll_set_post_language( $tr, 'tr' );
pll_save_post_translations( array( 'en' => $en, 'tr' => $tr ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $en );
delete_transient( 'pll_languages_list' );
delete_option( 'rewrite_rules' );
```

`languages->add()` returns a `WP_Error` when it fails; check it. **Read the settings back in a new request** (`get_option( 'polylang' )['redirect_lang']` must be true): right after Polylang is activated, a visit that is open at the same moment can write its own default settings over yours. It happened in Playground when a test polled the site during the setup, and the Turkish home page stayed at `/tr/ana-sayfa/` **[Tested: Playground]**.

### 6.2 Pages with a language over REST [Tested]

Free Polylang has no language field in REST, but `POST /wp/v2/pages?lang=tr` creates the page in Turkish (`permalink_template` comes back as `/tr/%pagename%/`). The EN↔TR translation link cannot be made over REST; it only affects hreflang, and if needed it is made with `save_translations()` in a snippet.

## §7. SEO: Rank Math [Tested]

- The theme declares `add_theme_support('title-tag')`; the build takes `<title>` and the description out of the parts and writes them to `meta.json`. Title and description are entered in Rank Math per page; Rank Math prints the 404 title too.
- **Without an SEO plugin** the theme prints the design's title and description on the home page itself, from `meta.json` or, in a theme written in templates, from the content file. As soon as Rank Math, Yoast, All in One SEO or SEOPress is active it stops, so nothing is printed twice **[Tested: Playground, Rank Math]**. The other pages have WordPress's own title and no description.
- **The "configured" flag:** until the setup wizard is completed, Rank Math's modules (titles, sitemap, schema) do not run on the front end. If the settings were written by a snippet, set `rank_math_is_configured`, `rank_math_registration_skip` and `rank_math_wizard_completed` to true (`setup/php/rankmath-configured.php`).
- **Canonical fix:** with Polylang, Rank Math 1.0.283 adds the language path to the home page canonical; on a subfolder install the path was written twice. The permanent fix is in the theme: the `rank_math/frontend/canonical` filter returns `pll_home_url()` on the home page (`common.php`).
- **The sitemap cache** is not cleared by saving settings: `\RankMath\Sitemap\Cache::invalidate_storage()`.
- The organisation fields (`rank-math-options-titles`: email, phone, address, logo PNG, social profiles) are filled in as well.
- **After moving from a subfolder to the root** `/robots.txt` gave a 404: the rewrite rules were left over from the old install. Delete `rewrite_rules`, and clear the Polylang language cache and the Rank Math sitemap cache (`setup/php/refresh-rules-root.php`).
