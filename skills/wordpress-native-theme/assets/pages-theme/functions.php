<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const XX_LANGS = array( 'en', 'tr' );

require_once get_template_directory() . '/common.php';
require_once get_template_directory() . '/content.php';
require_once get_template_directory() . '/customizer.php';
if ( is_readable( get_template_directory() . '/form.php' ) ) {
	require_once get_template_directory() . '/form.php';
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 96,
				'width'       => 320,
				'flex-height' => true,
				'flex-width'  => true,
			)
		);
		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/fonts.css', 'assets/site.css' ) );
		register_nav_menus(
			array(
				'primary' => 'Main menu',
				'footer'  => 'Footer menu',
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'fonts', 'site' ) as $xx_name ) {
			$xx_file = '/assets/' . $xx_name . '.css';
			if ( is_readable( get_template_directory() . $xx_file ) ) {
				wp_enqueue_style( $xx_name, get_template_directory_uri() . $xx_file, array(), (string) filemtime( get_template_directory() . $xx_file ) );
			}
		}
		wp_enqueue_script( 'site', get_template_directory_uri() . '/assets/site.js', array(), (string) filemtime( get_template_directory() . '/assets/site.js' ), array( 'strategy' => 'defer' ) );
	}
);

add_action( 'wp_head', 'xx_child_theme_style', 99 );
add_filter( 'run_wptexturize', '__return_false' );

add_filter(
	'body_class',
	function ( $xx_classes, $xx_own ) {
		$xx_common = array( 'home', 'blog', 'page', 'single', 'archive', 'search', 'category', 'tag', 'author', 'date', 'error404', 'attachment' );
		return array_map(
			function ( $xx_class ) use ( $xx_common, $xx_own ) {
				return in_array( $xx_class, $xx_common, true ) && ! in_array( $xx_class, (array) $xx_own, true ) ? 'is-' . $xx_class : $xx_class;
			},
			$xx_classes
		);
	},
	10,
	2
);

function xx_page_type() {
	return is_front_page() ? 'site' : 'text';
}
