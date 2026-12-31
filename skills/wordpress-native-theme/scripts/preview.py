"""Writes everything a local WordPress needs to show a theme (§13.2) and prints the command that starts it. Runs nothing itself.

python preview.py <theme folder> [--port 9400] [--plugins forminator,seo-by-rank-math]
python preview.py <theme>-<version>.zip [--port 9400]      the finished zip in an empty WordPress, as the client installs it

The site has clean addresses, no sample content and, with two languages, Polylang with its linked home pages (home, home-tr…).
Edit the theme and reload.
Customizer: /?preview_login=1. fill.py reaches it with WP_PROJECT=preview. Both work from this computer only.
"""
import argparse, json, pathlib, re, sys

sys.stdout.reconfigure(encoding="utf-8", errors="replace")
p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
p.add_argument("theme")
p.add_argument("--port", type=int, default=9400)
p.add_argument("--plugins", default="forminator", help="wordpress.org names, comma-separated; empty for none")
a = p.parse_args()
theme = pathlib.Path(a.theme).resolve()
zipped = theme.suffix == ".zip"
langs = ["en"] if zipped else re.findall(r"'(\w\w)'", re.search(r"_LANGS = array\(([^)]*)\)", (theme / "functions.php").read_text(encoding="utf-8"))[1])
out = theme.parent / ".preview" / theme.name.removesuffix(".zip")
(out / "mu").mkdir(parents=True, exist_ok=True)
(out / "mu/preview.php").write_text(r"""<?php
$preview_path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
if ( '' !== $preview_path && ! preg_match( '~\.php$~', $preview_path ) && 0 !== strpos( $preview_path, '/wp-admin' ) ) {
	$_SERVER['PHP_SELF'] = '/index.php';
}
$preview_local = in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true );
if ( $preview_local ) {
	add_filter(
		'determine_current_user',
		function ( $user ) {
			return 'admin' === ( $_SERVER['PHP_AUTH_USER'] ?? '' ) && 'preview' === ( $_SERVER['PHP_AUTH_PW'] ?? '' ) ? 1 : $user;
		},
		30
	);
	add_action(
		'init',
		function () {
			if ( isset( $_GET['preview_login'] ) ) {
				wp_set_current_user( 1 );
				wp_set_auth_cookie( 1 );
				wp_safe_redirect( admin_url( 'customize.php' ) );
				exit;
			}
		}
	);
}
add_filter( 'pre_wp_mail', '__return_true' );
""", encoding="utf-8", newline="\n")
(out.parent / ".wp-preview-url").write_text(f"http://127.0.0.1:{a.port}", encoding="utf-8")
(out.parent / ".wp-preview").write_text("admin:preview", encoding="utf-8")
load = "<?php\nrequire '/wordpress/wp-load.php';\n"
steps = [{"step": "defineWpConfigConsts", "consts": {"WP_DEBUG": True, "WP_DEBUG_DISPLAY": True}},
         {"step": "runPHP", "code": load + "global $wp_rewrite;\n$wp_rewrite->set_permalink_structure( '/%postname%/' );\nflush_rewrite_rules();\nforeach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {\n\twp_delete_post( $p->ID, true );\n}"}]
if zipped:
    steps, a.plugins = steps[:1], ""
plugins = [x for x in a.plugins.split(",") if x] + (["polylang"] if len(langs) > 1 else [])
steps += [{"step": "installPlugin", "pluginData": {"resource": "wordpress.org/plugins", "slug": x}, "options": {"activate": True}} for x in plugins]
if len(langs) > 1:
    names = {"en": ("English", "en_US", "us"), "tr": ("Türkçe", "tr_TR", "tr"), "de": ("Deutsch", "de_DE", "de"), "fr": ("Français", "fr_FR", "fr"), "es": ("Español", "es_ES", "es"), "it": ("Italiano", "it_IT", "it")}
    code = load + "$m = new PLL_Admin_Model( new \\WP_Syntex\\Polylang\\Options\\Options() );\n"
    for i, x in enumerate(langs):
        n = names.get(x, (x.upper(), f"{x}_{x.upper()}", x))
        code += f"$r = $m->languages->add( array( 'name' => '{n[0]}', 'slug' => '{x}', 'locale' => '{n[1]}', 'rtl' => 0, 'flag' => '{n[2]}', 'term_group' => {i} ) );\nif ( is_wp_error( $r ) ) {{ throw new Exception( $r->get_error_message() ); }}\n"
    code += f"$m->languages->update_default( '{langs[0]}' );\nforeach ( array( 'hide_default' => true, 'force_lang' => 1, 'rewrite' => true, 'redirect_lang' => true, 'browser' => false, 'media_support' => false ) as $k => $v ) {{ $m->options[ $k ] = $v; }}\n$m->options->save_all();\ndelete_transient( 'pll_languages_list' );\ndelete_option( 'rewrite_rules' );"
    steps.append({"step": "runPHP", "code": code})
    code = load + "$ids = array();\n"
    for x in langs:
        slug = "home" if x == langs[0] else "home-" + x
        code += f"$ids['{x}'] = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Home', 'post_name' => '{slug}' ) );\npll_set_post_language( $ids['{x}'], '{x}' );\n"
    code += f"pll_save_post_translations( $ids );\nupdate_option( 'show_on_front', 'page' );\nupdate_option( 'page_on_front', $ids['{langs[0]}'] );\ndelete_transient( 'pll_languages_list' );\ndelete_option( 'rewrite_rules' );"
    steps.append({"step": "runPHP", "code": code})
steps.append({"step": "installTheme", "themeData": {"resource": "vfs", "path": "/zip/" + theme.name}, "options": {"activate": True}} if zipped else {"step": "activateTheme", "themeFolderName": theme.name})
(out / "blueprint.json").write_text(json.dumps({"preferredVersions": {"php": "8.3", "wp": "latest"}, "steps": steps}, ensure_ascii=False, indent=1), encoding="utf-8", newline="\n")
mount = lambda host, inside: f'--mount-dir "{host.as_posix()}" /wordpress/wp-content/{inside}'
command = f'npx -y @wp-playground/cli@3.1.64 server --port={a.port} --blueprint="{(out / "blueprint.json").as_posix()}" {mount(out / "mu", "mu-plugins")} ' + (f'--mount-dir "{theme.parent.as_posix()}" /zip' if zipped else mount(theme, "themes/" + theme.name))
print("Start it in the background and wait for the line \"Ready!\" before opening the site:\n")
print(("MSYS_NO_PATHCONV=1 " if sys.platform == "win32" else "") + command)
if sys.platform == "win32":
    print("\n(Git Bash. In PowerShell leave out MSYS_NO_PATHCONV=1.)")
print(f"\nSite: http://127.0.0.1:{a.port}/   Customizer: http://127.0.0.1:{a.port}/?preview_login=1")
