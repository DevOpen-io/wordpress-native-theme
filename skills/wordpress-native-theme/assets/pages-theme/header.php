<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( $args['class'] ?? '' ); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php xx_text( 'words.skip' ); ?></a>
<header class="site-header">
<?php if ( has_custom_logo() ) : ?>
<?php the_custom_logo(); ?>
<?php else : ?>
<a class="site-name" href="<?php echo esc_url( xx_home() ); ?>"><?php bloginfo( 'name' ); ?></a>
<?php endif; ?>
<button class="menu-button" type="button" aria-expanded="false" aria-controls="site-menu"><?php xx_text( 'words.menu' ); ?></button>
<nav class="site-menu" id="site-menu" aria-label="<?php echo xx_attr( 'words.menu' ); ?>"><?php xx_menu( 'primary' ); ?></nav>
<?php
if ( function_exists( 'pll_the_languages' ) && count( XX_LANGS ) > 1 ) {
	echo '<ul class="languages">';
	pll_the_languages( array( 'display_names_as' => 'slug', 'hide_current' => 1 ) );
	echo '</ul>';
}
?>
</header>
<main id="main" tabindex="-1">
