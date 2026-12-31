<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$xx_tr  = 'tr' === xx_lang();
$xx_missing = 'text' !== xx_page_type();
$xx_home = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
if ( $xx_missing ) {
	status_header( 404 );
	nocache_headers();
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
:root { --ink: #111; --paper: #fff; --accent: #c00; --f: "Brand Sans", Arial, sans-serif; }
body { margin: 0; background: var(--paper); color: var(--ink); font-family: var(--f); }
.xx-text { max-width: 760px; margin: 0 auto; padding: 96px 20px; }
.xx-404 { background: var(--ink); color: var(--paper); }
.xx-missing { display: flex; flex-direction: column; justify-content: center; min-height: 100svh; padding: 120px 20px 72px; }
</style>
<?php
xx_child_theme_style();
do_action( 'xx_head_end' );
?>
</head>
<body class="<?php echo $xx_missing ? 'xx-404' : 'xx-page'; ?>">
<?php wp_body_open(); ?>
<header class="xx-header"><a href="<?php echo esc_url( $xx_home ); ?>" aria-label="<?php echo esc_attr( $xx_tr ? 'Ana sayfa' : 'Home' ); ?>">LOGO</a></header>
<?php if ( $xx_missing ) : ?>
<main class="xx-missing">
<p class="xx-code">404</p>
<h1><?php echo esc_html( $xx_tr ? 'Sayfa bulunamadı' : 'Page not found' ); ?></h1>
<a class="xx-button" href="<?php echo esc_url( $xx_home ); ?>"><?php echo esc_html( $xx_tr ? 'Ana sayfaya dön' : 'Back to home' ); ?></a>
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
<?php wp_footer(); ?>
</body>
</html>
