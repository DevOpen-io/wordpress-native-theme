<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const XX_LANGS = array( 'en', 'tr' );

require_once get_template_directory() . '/common.php';
require_once get_template_directory() . '/customizer.php';
if ( is_readable( get_template_directory() . '/form.php' ) ) {
	require_once get_template_directory() . '/form.php';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'pll-language-switcher', 'pll-navigation-language-switcher', 'safe-svg-svg-icon-style' ) as $xx_handle ) {
			wp_dequeue_style( $xx_handle );
			wp_deregister_style( $xx_handle );
		}
	},
	100
);
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );

function xx_page_type() {
	if ( is_front_page() ) {
		return 'site';
	}
	if ( is_singular( 'post' ) ) {
		return 'text';
	}
	if ( ! is_page() ) {
		return '404';
	}
	if ( 1 === count( XX_LANGS ) ) {
		return 'text';
	}
	$xx_front = (int) get_option( 'page_on_front' );
	if ( ! $xx_front || ! function_exists( 'pll_get_post_translations' ) ) {
		return 'site';
	}
	$xx_home_ids   = array_map( 'intval', array_values( (array) pll_get_post_translations( $xx_front ) ) );
	$xx_home_ids[] = $xx_front;
	return in_array( (int) get_queried_object_id(), $xx_home_ids, true ) ? 'site' : 'text';
}

function xx_part( $lang, $name ) {
	if ( ! in_array( $lang, XX_LANGS, true ) || ! in_array( $name, array( 'head', 'body' ), true ) ) {
		return '';
	}
	$xx_file = get_theme_file_path( 'parts/' . $lang . '/' . $name . '.html' );
	if ( ! is_readable( $xx_file ) ) {
		return '';
	}
	$xx_html = (string) file_get_contents( $xx_file );
	$xx_base = xx_placeholders();
	if ( 'body' === $name ) {
		$xx_html  = xx_apply_sections( $xx_html, $lang );
		$xx_base += xx_field_values( $lang, $xx_base );
	}
	return xx_page_links( strtr( $xx_html, $xx_base ) );
}
