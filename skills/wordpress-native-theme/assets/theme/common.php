<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
	}
);

remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css', 1 );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

add_filter(
	'language_attributes',
	function ( $xx_attrs ) {
		return preg_replace( '/\blang="[^"]*"/', 'lang="' . xx_lang() . '"', $xx_attrs );
	},
	99
);

add_action(
	'wp_head',
	function () {
		if ( ! has_site_icon() ) {
			echo '<link rel="icon" href="data:,">' . "\n";
		}
	},
	2
);

function xx_seo_plugin() {
	return class_exists( 'RankMath' ) || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
}

function xx_meta( $lang, $key ) {
	if ( function_exists( 'xx_content_fields' ) ) {
		return isset( xx_content_fields( $lang )['fields'][ 'meta-' . $key ] ) ? wp_specialchars_decode( xx_attr( 'meta.' . $key ), ENT_QUOTES ) : '';
	}
	$xx_file = get_theme_file_path( 'parts/' . $lang . '/meta.json' );
	$xx_data = is_readable( $xx_file ) ? json_decode( (string) file_get_contents( $xx_file ), true ) : null;
	return is_array( $xx_data ) && isset( $xx_data[ $key ] ) && is_string( $xx_data[ $key ] ) ? $xx_data[ $key ] : '';
}

function xx_attributes( $lang, $tag ) {
	$xx_value = xx_meta( $lang, $tag );
	return '' === $xx_value ? '' : ' ' . strtr( $xx_value, xx_placeholders() );
}

add_filter(
	'pre_get_document_title',
	function ( $xx_title ) {
		$xx_own = '' === $xx_title && ! xx_seo_plugin() && 'site' === xx_page_type() ? xx_meta( xx_lang(), 'title' ) : '';
		return '' === $xx_own ? $xx_title : esc_html( $xx_own );
	}
);

add_action(
	'wp_head',
	function () {
		$xx_own = ! xx_seo_plugin() && 'site' === xx_page_type() ? xx_meta( xx_lang(), 'description' ) : '';
		if ( '' !== $xx_own ) {
			echo '<meta name="description" content="' . esc_attr( $xx_own ) . '">' . "\n";
		}
	},
	2
);

function xx_lang() {
	$xx_value = function_exists( 'pll_current_language' ) ? pll_current_language( 'slug' ) : '';
	return in_array( $xx_value, XX_LANGS, true ) ? $xx_value : XX_LANGS[0];
}

function xx_home( $lang = '' ) {
	$xx_code = '' === $lang ? xx_lang() : $lang;
	if ( function_exists( 'pll_home_url' ) ) {
		return pll_home_url( $xx_code );
	}
	return home_url( XX_LANGS[0] === $xx_code ? '/' : '/' . $xx_code . '/' );
}

function xx_page_url( $slug ) {
	$xx_page = get_page_by_path( $slug );
	return $xx_page && 'publish' === $xx_page->post_status ? get_permalink( $xx_page ) : home_url( '/' . $slug . '/' );
}

function xx_placeholders() {
	$xx_uploads = wp_get_upload_dir();
	$xx_out     = array(
		'{{XX_UPLOADS}}' => untrailingslashit( set_url_scheme( $xx_uploads['baseurl'] ) ),
		'{{XX_REST}}'    => esc_url( rest_url( 'xx/v1/submit' ) ),
		'{{XX_THEME}}'   => esc_url( get_template_directory_uri() ),
	);
	foreach ( XX_LANGS as $xx_code ) {
		$xx_out[ '{{XX_' . strtoupper( $xx_code ) . '}}' ] = esc_url( xx_home( $xx_code ) );
	}
	return $xx_out;
}

function xx_page_links( $html ) {
	return (string) preg_replace_callback(
		'~\{\{XX_PAGE:([\w/-]+)\}\}~',
		function ( $xx_m ) {
			return esc_url( xx_page_url( $xx_m[1] ) );
		},
		$html
	);
}

function xx_child_theme_style() {
	if ( ! is_child_theme() ) {
		return;
	}
	$xx_path = get_stylesheet_directory() . '/style.css';
	if ( ! is_readable( $xx_path ) ) {
		return;
	}
	$xx_css = preg_replace( '#/\*.*?\*/#s', '', (string) file_get_contents( $xx_path ) );
	if ( '' === trim( $xx_css ) ) {
		return;
	}
	printf(
		'<link rel="stylesheet" id="child-theme-css" href="%s" media="all">' . "\n",
		esc_url( add_query_arg( 'ver', (string) filemtime( $xx_path ), get_stylesheet_uri() ) )
	);
}

add_filter(
	'rank_math/frontend/canonical',
	function ( $xx_c ) {
		if ( function_exists( 'pll_home_url' ) && ( is_front_page() || is_home() ) && ! is_paged() ) {
			return pll_home_url();
		}
		return $xx_c;
	},
	20
);
