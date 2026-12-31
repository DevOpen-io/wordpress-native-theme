<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const XX_LANGS = array( 'en', 'tr' );

require_once get_template_directory() . '/customizer.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
	}
);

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

function xx_placeholders() {
	$xx_uploads = wp_get_upload_dir();
	$xx_en      = function_exists( 'pll_home_url' ) ? pll_home_url( 'en' ) : home_url( '/' );
	$xx_tr      = function_exists( 'pll_home_url' ) ? pll_home_url( 'tr' ) : home_url( '/tr/' );
	return array(
		'{{XX_UPLOADS}}' => untrailingslashit( set_url_scheme( $xx_uploads['baseurl'] ) ),
		'{{XX_EN}}'      => esc_url( $xx_en ),
		'{{XX_TR}}'      => esc_url( $xx_tr ),
		'{{XX_REST}}'    => esc_url( rest_url( 'xx/v1/submit' ) ),
		'{{XX_THEME}}'   => esc_url( get_template_directory_uri() ),
	);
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

function xx_page_links( $html ) {
	return (string) preg_replace_callback(
		'~\{\{XX_PAGE:([\w/-]+)\}\}~',
		function ( $xx_m ) {
			$xx_page = get_page_by_path( $xx_m[1] );
			return esc_url( $xx_page && 'publish' === $xx_page->post_status ? get_permalink( $xx_page ) : home_url( '/' . $xx_m[1] . '/' ) );
		},
		$html
	);
}

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'xx/v1',
			'/submit',
			array(
				'methods'             => 'POST',
				'callback'            => 'xx_submit',
				'permission_callback' => '__return_true',
			)
		);
	}
);

function xx_rate_limit( $key, $limit, $window ) {
	$xx_state = get_transient( $key );
	if ( ! is_array( $xx_state ) || $xx_state[1] <= time() ) {
		$xx_state = array( 0, time() + $window );
	}
	if ( $xx_state[0] >= $limit ) {
		return false;
	}
	++$xx_state[0];
	set_transient( $key, $xx_state, max( 1, $xx_state[1] - time() ) );
	return true;
}

function xx_submit( WP_REST_Request $request ) {
	$xx_data = $request->get_json_params();
	if ( ! is_array( $xx_data ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}
	$xx_get = function ( $k, $max ) use ( $xx_data ) {
		$xx_value = isset( $xx_data[ $k ] ) && is_string( $xx_data[ $k ] ) ? trim( $xx_data[ $k ] ) : '';
		return mb_strlen( $xx_value ) > $max ? false : $xx_value;
	};
	$xx_forms = array(
		'form-a' => 'Tour request',
		'form-b' => 'Information request',
	);
	$xx_form = $xx_get( 'form', 20 );
	$xx_lang = $xx_get( 'lang', 2 );
	if ( '' === $xx_lang && 1 === count( XX_LANGS ) ) {
		$xx_lang = XX_LANGS[0];
	}
	$xx_name     = $xx_get( 'name', 100 );
	$xx_company  = $xx_get( 'company', 150 );
	$xx_email    = $xx_get( 'email', 150 );
	$xx_phone    = $xx_get( 'phone', 40 );
	$xx_interest = $xx_get( 'interest', 40 );
	$xx_size     = $xx_get( 'size', 10 );
	$xx_valid    = isset( $xx_forms[ $xx_form ] )
		&& in_array( $xx_lang, XX_LANGS, true )
		&& false !== $xx_name && '' !== sanitize_text_field( $xx_name )
		&& false !== $xx_company
		&& false !== $xx_email && is_email( $xx_email )
		&& false !== $xx_phone && preg_match( '/^[0-9+()\s.\-]*$/', $xx_phone )
		&& in_array( $xx_interest, array( 'Option A', 'Option B', 'Option C' ), true )
		&& in_array( $xx_size, array( '', '4-10', '10-25', '25-50', '50+' ), true )
		&& isset( $xx_data['consent'] ) && 1 === (int) $xx_data['consent'];
	if ( ! $xx_valid ) {
		return new WP_REST_Response( array( 'ok' => false ), 400 );
	}

	$xx_ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$xx_visitor = 'xx_sub_' . md5( wp_salt( 'nonce' ) . $xx_ip );
	if ( ! xx_rate_limit( $xx_visitor, 5, 10 * MINUTE_IN_SECONDS ) || ! xx_rate_limit( 'xx_sub_hour', 60, HOUR_IN_SECONDS ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}

	$xx_values = array(
		'name-1'  => array( 'Name', sanitize_text_field( $xx_name ) ),
		'text-1'  => array( 'Company', sanitize_text_field( $xx_company ) ),
		'email-1' => array( 'Email', sanitize_email( $xx_email ) ),
		'phone-1' => array( 'Phone', sanitize_text_field( $xx_phone ) ),
		'text-2'  => array( 'Interest', $xx_interest ),
		'text-3'  => array( 'Team size', $xx_size ),
		'text-4'  => array( 'Language', strtoupper( $xx_lang ) ),
		'text-5'  => array( 'Contact and privacy consent', 'Yes' ),
	);

	$xx_saved = false;
	if ( class_exists( 'Forminator_API' ) ) {
		$xx_form_id = xx_forminator_form( $xx_form, $xx_forms[ $xx_form ], $xx_values );
		if ( $xx_form_id ) {
			$xx_meta = array();
			foreach ( $xx_values as $xx_k => $xx_field ) {
				$xx_meta[] = array(
					'name'  => $xx_k,
					'value' => $xx_field[1],
				);
			}
			$xx_saved = ! is_wp_error( Forminator_API::add_form_entry( $xx_form_id, $xx_meta ) );
		}
	}

	$xx_lines = array( 'Form: ' . $xx_forms[ $xx_form ] );
	foreach ( $xx_values as $xx_field ) {
		$xx_lines[] = $xx_field[0] . ': ' . ( '' === $xx_field[1] ? '-' : $xx_field[1] );
	}
	$xx_lines[] = 'Date: ' . wp_date( 'Y-m-d H:i' );
	$xx_mailed  = false;
	if ( function_exists( 'mail' ) || has_action( 'phpmailer_init' ) ) {
		$xx_mailed = wp_mail(
			apply_filters( 'xx_submission_email', get_option( 'admin_email' ) ),
			'[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $xx_forms[ $xx_form ] . ': ' . $xx_values['name-1'][1],
			implode( "\n", $xx_lines ),
			array( 'Reply-To: ' . $xx_values['email-1'][1] )
		);
	}
	if ( $xx_saved ) {
		do_action( 'xx_submission_saved', $xx_form, $xx_values );
	}

	return new WP_REST_Response( array( 'ok' => $xx_saved || $xx_mailed ), $xx_saved || $xx_mailed ? 200 : 500 );
}

function xx_forminator_form( $key, $name, $fields ) {
	$xx_ids = (array) get_option( 'xx_forminator_forms', array() );
	if ( ! empty( $xx_ids[ $key ] ) && ! is_wp_error( Forminator_API::get_module( (int) $xx_ids[ $key ] ) ) ) {
		return (int) $xx_ids[ $key ];
	}
	$xx_wrappers = array();
	foreach ( $fields as $xx_k => $xx_field ) {
		$xx_wrappers[] = array(
			'wrapper_id' => 'wrapper-xx-' . $xx_k,
			'fields'     => array(
				array(
					'element_id'  => $xx_k,
					'type'        => strtok( $xx_k, '-' ),
					'cols'        => '12',
					'required'    => false,
					'field_label' => $xx_field[0],
				),
			),
		);
	}
	$xx_id = Forminator_API::add_form( $name, $xx_wrappers, array( 'formName' => $name ), 'draft' );
	if ( is_wp_error( $xx_id ) || ! $xx_id ) {
		return 0;
	}
	$xx_ids[ $key ] = (int) $xx_id;
	update_option( 'xx_forminator_forms', $xx_ids, false );
	return (int) $xx_id;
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
