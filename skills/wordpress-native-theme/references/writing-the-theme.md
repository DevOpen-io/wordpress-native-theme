# The design as WordPress pages

## §23. A theme written in WordPress templates [Tested: Playground, a six-page design with a journal: 0 differing pixels at 1440 and 390]

Used when the client wants to manage pages, posts and menus. The finished design is rebuilt in a classic PHP theme: its home page in `front-page.php`, its other pages or views as WordPress pages, and every change shows in a local WordPress at once.

```
start.py --pages  →  content/<lang>.php (texts)  →  templates + site.css  →  look, fix, show the user
                  →  site.json (pages, posts, menus), fill.py on the local site  →  package.py
                  →  the user uploads the zip and gives a REST login  →  fill.py on the real site
```

### 23.1 Before writing

Go through the design and write down three lists; show them to the user before the site goes public:
- **Pages:** every page or view of the design (`#about`, `about.html`) that becomes a WordPress page, with its slug.
- **What grows:** posts, and lists such as dishes, team or events (§23.5).
- **What the design leaves open:** texts for the 404, the search and the form's messages that you had to write, and contradictions you found. Nothing else is made up (§22).

**The design's own files stay as they are.** Copy its stylesheets, scripts and pictures into `assets/` with their folders, so that relative addresses keep working, and load them in `functions.php` in place of `site.css` and `site.js` (`wp_enqueue_script_module()` for `type="module"`). What only WordPress needs goes into a small stylesheet of its own. Then turn the markup of each page into its template with `templates.py`:

```
python -I wp/theme/templates.py about-main.html wp/theme/<theme>/page-about.php wp/theme/<theme>/content/en.php \
  --section about --label "About page" --page about --link index.html=home --link blog.html=journal
```

It keeps the markup character for character, puts `xx_text()`, `xx_attr()` and `xx_url()` where texts, pictures and outside links were, writes them into the content file, and gives every section with an id its show/hide switch. Header and footer go through it with `--no-switch`. Cut the lists out first: where the design has posts, shops or a menu, leave a marker such as `{{POSTS}}` in the piece and put the loop there afterwards.

Compare design and site at 1440 and 390 px: 0 differing pixels is reachable, because the markup and the CSS are the same.

**A design that switches its views with a script** (`#shops`, `#contact`; common in artifacts) becomes pages like this:
- Each view is one page with its own template, `page-<slug>.php`; header, menu, footer and dialogs go into `header.php` and `footer.php`.
- Links `#shops` become `xx_page_url( 'shops' )`. A setting the link carried in a `data-` attribute (a category, a floor) moves behind the `#` of the address, so that the client can use it in the menu too: `/shops/#cat-354`.
- The script loses its router and the parts that wrote pages, posts and menus. What stays has to accept that the other views' elements are not on the page.
- Lists in the script (shops, posts) become post types (§23.5) and come back to the script as one object from `wp_add_inline_script( …, 'before' )`.

Four places where WordPress changes the page:
- **The menu** is a list (`<ul class="menu"><li>`). If the design has bare links in its `<nav>`, `nav .menu, nav .menu li { display: contents; }` makes the list invisible to the layout.
- **The page title** in the admin is the `<h1>`. If the design's menu uses a shorter word, give the menu item its own title in `site.json`.
- **Quotes and dashes:** WordPress turns `'` into `’` in titles and posts, which changes the width of a line. The theme switches this off (`run_wptexturize`), so texts stay as they are typed.
- **Links to `#sections`** lead to the full address from other pages and stay a bare `#…` on the home page, as in the design.

### 23.2 Texts first: `content/<lang>.php`

All texts and pictures of the templates stand in one file per language. Each section is a block; each field is `array( label, value, type, picture description )`; the type is `text` when left out, or `image`, `link`, `attr`:

```php
'visit' => array(
	'label'  => 'Visit us',
	'menu'   => 'Visit',
	'fields' => array(
		'title' => array( 'Heading', 'Open from seven, until the bread is gone.' ),
		'photo' => array( 'Photo', 'images/shop.webp', 'image', 'The shop window in the morning' ),
		'link'  => array( 'Link address', 'page:directions', 'link' ),
	),
),
```

- Every field appears under Appearance → Customize → Page content, in this order, with these labels; every section gets a show/hide switch (`'toggle' => false` leaves it out). There is nothing to build.
- `'menu' => 'Visit'` puts the section in the menu until the client makes a menu of their own.
- A picture path is relative to `assets/`. `page:slug` is the address of a page, whatever the site's folder or language; until that page exists the link leads to a 404, so the pages go in (§23.4) before anyone sees the site.
- `meta` holds the title and description of the home page for search engines; an SEO plugin takes over when there is one (§7). `words` holds the small texts of the menu, the lists and the 404.
- With several languages every file has the same keys. A key that is missing shows as a warning on the local site.
- A text field is one line of plain text. Longer texts with links and headings belong in a page or a post, in the editor.

### 23.3 Templates

| Function | Prints |
|---|---|
| `xx_text( 'visit.title' )` | The text, escaped; clickable in the Customizer preview |
| `xx_attr( 'visit.hint' )` | Returns it for an attribute: `placeholder="<?php echo xx_attr( … ); ?>"` |
| `xx_url( 'visit.link' )` | An address |
| `xx_image( 'visit.photo', array( 'class' => '…', 'sizes' => '50vw' ) )` | The whole `<img>` with width, height and lazy loading. For the first picture of the page add `'loading' => 'eager', 'fetchpriority' => 'high'` |
| `if ( xx_shows( 'visit' ) ) : … endif` | Around every section; a hidden section is not in the page at all |
| `xx_menu( 'primary' )`, `xx_menu( 'footer' )` | The client's menu, or the sections with `'menu'` |
| `xx_home()`, `xx_page_url( 'slug' )` | Addresses in the current language |

| File | Shows |
|---|---|
| `front-page.php` | The home page |
| `get_header( null, array( 'class' => 'about' ) )` | In any template: the class the design has on that page's `<body>`. WordPress's own `home`, `blog`, `page`, `single`… are printed as `is-home`, `is-blog`…, because designs use the same words for their sections |
| `singular.php` | Every page and post. A page with its own layout gets `page-<slug>.php`; its texts are more sections in the content file, or `the_content()` |
| `index.php`, `card.php` | The post list, archives and search; one post in a list |
| `header.php`, `footer.php`, `404.php`, `contact-form.php` | As named. The form's fields are in `form.php` (§9) |
| `assets/site.css`, `assets/site.js`, `theme.json` | The look; menu button and form; colours and widths for the editor |

The files that come with the skill are a working skeleton without a look of its own. Replace the sections, the order and the whole CSS with the design's; keep the functions, the skip link, the menu button's `aria-expanded`, the labels and the `:focus-visible` rule. Give `theme.json` the same colours as `site.css`, so that posts look the same in the editor. The block styles of WordPress stay on, because posts are written with blocks.

Typefaces: `python -I wp/theme/fonts.py wp/theme/<theme> "https://fonts.googleapis.com/css2?family=…"` puts the files into the theme; the name then goes into `--font`.

**The look** comes from the design, not from the skeleton. After each section, compare screenshots of both at 1440, 820 and 360 px and fix what differs.

### 23.4 Pages, posts and menus: `fill.py`

`site.json` lists what the site starts with; the format is at the top of the script. Page and post texts are editor blocks (`<!-- wp:paragraph --><p>…</p><!-- /wp:paragraph -->`), so that the client can edit them.

```
WP_PROJECT=preview   python -I wp/theme/fill.py site.json --publish     local site, no login
WP_PROJECT=<project> python -I wp/theme/fill.py site.json               real site: drafts only
WP_PROJECT=<project> python -I wp/theme/fill.py site.json --publish     real site: public, with menus and home page
```

- **Order on the real site:** the user uploads and activates the zip (REST cannot upload a theme), sets Settings → Permalinks to "Post name", creates an application password and saves it with `save-credentials.sh` (§19, step 3). Then drafts, the user looks at them, then `--publish` with their approval (§22).
- **It is safe to run again.** What exists keeps its text and its settings, because the client may have edited it; drafts of the list go public with `--publish`. A page that should change is changed in the admin.
- The privacy page cannot be chosen over REST; the script reminds you.
- **Two languages:** the home pages are made and linked with the snippet in §6.1 first (`preview.py` does this locally: `home`, `home-tr`). Other pages take `"lang": "tr"`. REST cannot link translations of pages, and menus per language are assigned in the admin.
- **No login:** the zip alone shows the home page, without the inner pages, posts, lists and menus. Write the steps for the client, with your slugs: install and activate the zip; Permalinks "Post name"; create the pages; Settings → Reading (home page, posts page) and Settings → Privacy; Appearance → Menus; the entries of each list; delete "Hello world!" and "Sample Page". Page texts are pasted in the editor's code view.

### 23.5 Lists the client adds to

A list that grows (dishes, team, events, projects) is a post type, not a row of fields. In `functions.php`:

```php
add_action(
	'init',
	function () {
		register_post_type(
			'xx_dish',
			array(
				'labels'       => array(
					'name'          => 'Dishes',
					'singular_name' => 'Dish',
					'add_new_item'  => 'Add new dish',
					'edit_item'     => 'Edit dish',
					'not_found'     => 'No dishes yet',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'rest_base'    => 'dishes',
				'menu_icon'    => 'dashicons-food',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			)
		);
	}
);
```

The list itself, in its own file `dishes.php`, so that the home page and a page of its own (`page-dishes.php`) both print it with `get_template_part( 'dishes' )`:

```php
<?php
$xx_dishes = new WP_Query( array( 'post_type' => 'xx_dish', 'posts_per_page' => 100, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
?>
<ul class="dishes">
<?php while ( $xx_dishes->have_posts() ) : $xx_dishes->the_post(); ?>
<li>
<?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?>
<h3><?php the_title(); ?></h3>
<p><?php echo esc_html( get_the_excerpt() ); ?></p>
</li>
<?php endwhile; wp_reset_postdata(); ?>
</ul>
```

In `site.json`: `"types": {"dishes": [{"slug": "…", "title": "…", "excerpt": "…", "menu_order": 1}]}`. An entry may also have `"image"`, `"terms"` (a taxonomy with `show_in_rest`) and `"meta"` (fields registered with `register_post_meta()` and `show_in_rest`; the type then needs `custom-fields` in `supports`). A field the client fills in needs a box in the admin (`add_meta_box()`), with a nonce and `current_user_can()` when it is saved. With `'public' => false` the entries have no pages of their own; set it to `true` if they should. Tell the client that this list belongs to the theme: under another theme the entries stay in the database but are not shown.

### 23.6 Checks before the package

`check.mjs` (§13.8) opens every address on a phone, a tablet and a desktop and reports status, PHP messages, script errors, outside requests, width, headings and small controls:

```
node wp/theme/check.mjs http://127.0.0.1:9400/ / /about/ /journal/ /a-post/ /?s=word /missing/=404 --shots shots
```

Give it the home page, every page, a post with columns, a button and a wide picture, a search with and without results, and a missing address. The second page of the post list needs more posts than Settings → Reading shows on one page. Then by hand, signed out:
- The menu made by `fill.py` shows; the menu button opens and closes with the keyboard. Menu, buttons and form fields are at least 44 px high (the floor for everything else is 24 px, §12).
- The form: a valid message shows the thank-you text, a wrong one does not get through (§9).
- Customizer: change a text, hide a section, publish, look signed out, change it back.
- Every section has its heading; contrast and focus (§12).
- `screenshot.jpg` (1200 × 900) is in the theme folder. Then `package.py`, and once `preview.py <theme>-<version>.zip`: the finished zip in an empty WordPress, as the client will install it.
