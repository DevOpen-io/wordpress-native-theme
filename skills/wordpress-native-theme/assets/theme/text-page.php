<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$xx_table   = array(
	'en' => array( 'Page not found', 'Back to home', 'Home' ),
	'tr' => array( 'Sayfa bulunamadı', 'Ana sayfaya dön', 'Ana sayfa' ),
);
$xx_words   = $xx_table[ xx_lang() ] ?? $xx_table['en'];
$xx_missing = 'text' !== xx_page_type();
$xx_home    = xx_home();
if ( $xx_missing ) {
	status_header( 404 );
	nocache_headers();
	add_filter(
		'document_title_parts',
		function ( $xx_parts ) use ( $xx_words ) {
			return array_merge( $xx_parts, array( 'title' => $xx_words[0] ) );
		}
	);
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php if ( is_readable( get_template_directory() . '/parts/fonts.css' ) ) : ?>
<link rel="stylesheet" href="<?php echo esc_url( add_query_arg( 'ver', (string) filemtime( get_template_directory() . '/parts/fonts.css' ), get_template_directory_uri() . '/parts/fonts.css' ) ); ?>">
<?php endif; ?>
<?php wp_head(); ?>
<style>
:root { --ink: #111; --paper: #fff; --accent: #c00; --on-accent: #fff; --f: "Brand Sans", Arial, sans-serif; --edge: clamp(20px, 5vw, 64px); }
*, *::before, *::after { box-sizing: border-box; }
body { margin: 0; min-height: 100svh; display: flex; flex-direction: column; background: var(--paper); color: var(--ink); font: 17px/1.6 var(--f); overflow-wrap: break-word; }
a { color: inherit; }
h1 { font-size: clamp(32px, 6vw, 64px); line-height: 1.1; margin: 0 0 32px; }
img { max-width: 100%; height: auto; }
.xx-header, .xx-footer { padding: 24px var(--edge); }
.xx-header a { display: inline-flex; align-items: center; min-height: 44px; font-weight: 700; text-decoration: none; }
.xx-header svg, .xx-header img { height: 40px; width: auto; }
.xx-text { flex: 1; width: 100%; max-width: calc(760px + 2 * var(--edge)); padding: 40px var(--edge) 96px; }
.xx-missing { flex: 1; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding: 40px var(--edge) 96px; }
.xx-404 { background: var(--ink); color: var(--paper); }
.xx-button { display: inline-block; padding: 14px 24px; background: var(--accent); color: var(--on-accent); text-decoration: none; }
.xx-footer { display: flex; flex-wrap: wrap; gap: 8px 32px; }
.xx-footer a { padding: 10px 0; }
</style>
<?php
xx_child_theme_style();
do_action( 'xx_head_end' );
?>
</head>
<body class="<?php echo $xx_missing ? 'xx-404' : 'xx-page'; ?>">
<?php wp_body_open(); ?>
<header class="xx-header"><a href="<?php echo esc_url( $xx_home ); ?>" aria-label="<?php echo esc_attr( $xx_words[2] ); ?>"><?php echo xx_logo_html(); ?></a></header>
<?php if ( $xx_missing ) : ?>
<main class="xx-missing">
<p class="xx-code">404</p>
<h1><?php echo esc_html( $xx_words[0] ); ?></h1>
<a class="xx-button" href="<?php echo esc_url( $xx_home ); ?>"><?php echo esc_html( $xx_words[1] ); ?></a>
</main>
<?php else : ?>
<main class="xx-text">
<?php
while ( have_posts() ) {
	the_post();
	echo '<h1>' . esc_html( get_the_title() ) . '</h1>';
	the_content();
}
?>
</main>
<?php endif; ?>
<footer class="xx-footer"><a href="<?php echo esc_url( $xx_home ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a><?php the_privacy_policy_link(); ?></footer>
<?php wp_footer(); ?>
</body>
</html>
