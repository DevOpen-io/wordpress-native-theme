<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function xx_fields( $lang ) {
	static $xx_cache = array();
	if ( function_exists( 'xx_content_fields' ) ) {
		return xx_content_fields( $lang );
	}
	if ( ! isset( $xx_cache[ $lang ] ) ) {
		$xx_file = get_theme_file_path( 'parts/' . $lang . '/fields.json' );
		$xx_data = is_readable( $xx_file ) ? json_decode( (string) file_get_contents( $xx_file ), true ) : null;

		$xx_cache[ $lang ] = is_array( $xx_data ) && isset( $xx_data['sections'], $xx_data['fields'] ) ? $xx_data : array(
			'sections' => array(),
			'fields'   => array(),
		);
	}
	return $xx_cache[ $lang ];
}

function xx_apply_sections( $html, $lang ) {
	$xx_saved = (array) get_option( 'xx_sections', array() );
	$xx_hide  = ' hidden style="display:none!important"';
	$xx_slots = array();
	foreach ( xx_fields( $lang )['sections'] as $xx_section ) {
		if ( empty( $xx_section['toggle'] ) ) {
			continue;
		}
		$xx_id     = $lang . '-' . $xx_section['id'];
		$xx_hidden = isset( $xx_saved[ $xx_id ] ) && '0' === (string) $xx_saved[ $xx_id ];

		$xx_slots[ '{{XX_S:' . $xx_section['id'] . '}}' ] = $xx_hidden ? $xx_hide : '';
		if ( $xx_hidden ) {
			foreach ( $xx_section['anchors'] as $xx_anchor ) {
				$html = (string) preg_replace( '/<a\b(?=[^>]*\shref="#' . preg_quote( $xx_anchor, '/' ) . '")/', '<a' . $xx_hide, $html );
			}
		}
	}
	return strtr( $html, $xx_slots );
}

function xx_logo( $svg, $url ) {
	if ( ! preg_match( '/^<svg\b[^>]*>/', $svg, $xx_m ) ) {
		return $svg;
	}
	$xx_tag       = $xx_m[0];
	$xx_box       = preg_match( '/\sviewBox="([^"]+)"/', $xx_tag, $xx_m ) ? preg_split( '/[\s,]+/', trim( $xx_m[1] ) ) : array();
	$xx_meta_data = wp_get_attachment_metadata( attachment_url_to_postid( $url ) );
	if ( ! empty( $xx_meta_data['width'] ) && ! empty( $xx_meta_data['height'] ) ) {
		$xx_box = array( 0, 0, (int) $xx_meta_data['width'], (int) $xx_meta_data['height'] );
	}
	if ( 4 !== count( $xx_box ) ) {
		return $svg;
	}
	$xx_box = array_map( 'floatval', $xx_box );
	$xx_tag = preg_replace( '/\sviewBox="[^"]*"/', '', $xx_tag );
	if ( $xx_box[3] > 0 && preg_match( '/\sheight="([\d.]+)(?:px)?"/', $xx_tag, $xx_m ) ) {
		$xx_tag = preg_replace( '/\swidth="[^"]*"/', ' width="' . round( (float) $xx_m[1] * $xx_box[2] / $xx_box[3], 2 ) . '"', $xx_tag );
	}
	$xx_tag = substr( $xx_tag, 0, -1 ) . ' viewBox="' . implode( ' ', $xx_box ) . '">';
	return $xx_tag . sprintf( '<image href="%s" x="%s" y="%s" width="%s" height="%s"/></svg>', esc_url( $url ), $xx_box[0], $xx_box[1], $xx_box[2], $xx_box[3] );
}

function xx_field_values( $lang, $base ) {
	$xx_saved   = (array) get_option( 'xx_texts', array() );
	$xx_preview = is_customize_preview();
	$xx_out     = array();
	foreach ( xx_fields( $lang )['fields'] as $xx_k => $xx_field ) {
		$xx_id    = $lang . '-' . $xx_k;
		$xx_value = isset( $xx_saved[ $xx_id ] ) && is_string( $xx_saved[ $xx_id ] ) ? trim( $xx_saved[ $xx_id ] ) : '';
		if ( '' === $xx_value || strtr( $xx_field['default'], $base ) === $xx_value ) {
			$xx_output = strtr( $xx_field['raw'], $base );
		} elseif ( 'svg' === $xx_field['type'] ) {
			$xx_output = xx_logo( $xx_field['raw'], $xx_value );
		} elseif ( 'image' === $xx_field['type'] || 'link' === $xx_field['type'] ) {
			$xx_output = esc_url( $xx_value );
		} elseif ( 'attr' === $xx_field['type'] ) {
			$xx_output = esc_attr( $xx_value );
		} else {
			$xx_output = esc_html( $xx_value );
		}
		if ( $xx_preview && in_array( $xx_field['type'], array( 'text', 'svg' ), true ) ) {
			$xx_output = '<!--xx:' . $xx_id . '-->' . $xx_output . '<!--/xx-->';
		}
		$xx_out[ '{{XX_F:' . $xx_k . '}}' ] = $xx_output;
	}
	return $xx_out;
}

function xx_symbols( $svg, $lang ) {
	$xx_file = get_theme_file_path( 'parts/' . $lang . '/body.html' );
	if ( ! preg_match_all( '/<use\b[^>]*href="#([\w-]+)"/', $svg, $xx_m ) || ! is_readable( $xx_file ) ) {
		return '';
	}
	$xx_body = (string) file_get_contents( $xx_file );
	$xx_out  = '';
	foreach ( array_unique( $xx_m[1] ) as $xx_id ) {
		if ( preg_match( '~<symbol\b[^>]*\sid="' . preg_quote( $xx_id, '~' ) . '".*?</symbol>~s', $xx_body, $xx_symbol ) ) {
			$xx_out .= $xx_symbol[0];
		}
	}
	return '' === $xx_out ? '' : '<svg width="0" height="0" style="position:absolute" aria-hidden="true">' . $xx_out . '</svg>';
}

function xx_logo_html() {
	$xx_lang = xx_lang();
	foreach ( xx_fields( $xx_lang )['fields'] as $xx_k => $xx_field ) {
		if ( 'Logo' === $xx_field['label'] ) {
			$xx_value = preg_replace( '~<!--/?xx[^>]*-->~', '', xx_field_values( $xx_lang, xx_placeholders() )[ '{{XX_F:' . $xx_k . '}}' ] );
			return 'svg' === $xx_field['type'] ? xx_symbols( $xx_value, $xx_lang ) . $xx_value : '<img src="' . $xx_value . '" alt="">';
		}
	}
	return esc_html( get_bloginfo( 'name' ) );
}

function xx_sanitize_text( $value ) {
	return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', wp_check_invalid_utf8( (string) $value ) ) );
}

function xx_sanitize_url( $value ) {
	return esc_url_raw( trim( (string) $value ) );
}

function xx_field_js( $value, $setting ) {
	return '' === trim( (string) $value ) ? $setting->default : $value;
}

function xx_sanitize_toggle( $value ) {
	return in_array( $value, array( true, 1, '1' ), true ) ? '1' : '0';
}

function xx_toggle_js( $value ) {
	return '0' !== (string) $value;
}

add_action(
	'customize_register',
	function ( $xx_c ) {
		$xx_base = xx_placeholders();
		foreach ( XX_LANGS as $xx_lang ) {
			$xx_data = xx_fields( $xx_lang );
			if ( ! $xx_data['fields'] ) {
				continue;
			}
			$xx_panel = 'xx_content_' . $xx_lang;
			$xx_c->add_panel(
				$xx_panel,
				array(
					'title'       => 1 === count( XX_LANGS ) ? 'Page content' : 'Page content (' . strtoupper( $xx_lang ) . ')',
					'description' => 'Click any text, image or logo in the preview and its field opens here. Empty a field to bring the original back. Nothing goes live until you press Publish.',
					'priority'    => 1,
				)
			);
			$xx_c->add_section(
				$xx_panel . '__visibility',
				array(
					'title'       => 'Show / hide sections',
					'description' => 'Untick a section to take it off the page. Menu links that lead to it disappear too. Its content is kept.',
					'panel'       => $xx_panel,
					'priority'    => 1,
				)
			);
			foreach ( $xx_data['sections'] as $xx_i => $xx_section ) {
				$xx_c->add_section(
					$xx_panel . '_' . $xx_section['id'],
					array(
						'title'    => $xx_section['name'],
						'panel'    => $xx_panel,
						'priority' => 10 + $xx_i,
					)
				);
				if ( empty( $xx_section['toggle'] ) ) {
					continue;
				}
				$xx_id = 'xx_sections[' . $xx_lang . '-' . $xx_section['id'] . ']';
				$xx_c->add_setting(
					$xx_id,
					array(
						'type'                 => 'option',
						'default'              => '1',
						'sanitize_callback'    => 'xx_sanitize_toggle',
						'sanitize_js_callback' => 'xx_toggle_js',
					)
				);
				foreach ( array(
					'__visibility' => $xx_section['name'],
					'_' . $xx_section['id']   => 'Show this section',
				) as $xx_place => $xx_label ) {
					$xx_c->add_control(
						$xx_id . $xx_place,
						array(
							'label'    => $xx_label,
							'section'  => $xx_panel . $xx_place,
							'settings' => $xx_id,
							'type'     => 'checkbox',
							'priority' => 1 + $xx_i,
						)
					);
				}
			}
			foreach ( $xx_data['fields'] as $xx_k => $xx_field ) {
				$xx_id       = 'xx_texts[' . $xx_lang . '-' . $xx_k . ']';
				$xx_is_image = 'image' === $xx_field['type'] || 'svg' === $xx_field['type'];
				$xx_is_url   = $xx_is_image || 'link' === $xx_field['type'];
				$xx_c->add_setting(
					$xx_id,
					array(
						'type'                 => 'option',
						'default'              => strtr( $xx_field['default'], $xx_base ),
						'transport'            => in_array( $xx_field['type'], array( 'text', 'image' ), true ) ? 'postMessage' : 'refresh',
						'sanitize_callback'    => $xx_is_url ? 'xx_sanitize_url' : 'xx_sanitize_text',
						'sanitize_js_callback' => 'xx_field_js',
					)
				);
				$xx_args = array(
					'label'   => $xx_field['label'],
					'section' => $xx_panel . '_' . $xx_field['section'],
				);
				if ( 'svg' === $xx_field['type'] ) {
					$xx_args['description'] = 'Leave empty to keep the logo from the design. Pick a transparent PNG or WebP.';
				} elseif ( isset( $xx_field['note'] ) ) {
					$xx_args['description'] = $xx_field['note'];
				}
				if ( $xx_is_image ) {
					$xx_c->add_control( new WP_Customize_Image_Control( $xx_c, $xx_id, $xx_args ) );
				} else {
					$xx_args['type'] = mb_strlen( $xx_field['default'] ) > 40 ? 'textarea' : 'text';
					$xx_c->add_control( $xx_id, $xx_args );
				}
			}
		}
	}
);

function xx_customizer_data() {
	$xx_base = xx_placeholders();
	$xx_data = array(
		'texts'  => array(),
		'images' => array(),
		'pages'  => array(),
	);
	foreach ( XX_LANGS as $xx_lang ) {
		$xx_data['pages'][ 'xx_content_' . $xx_lang ] = xx_home( $xx_lang );
		foreach ( xx_fields( $xx_lang )['fields'] as $xx_k => $xx_field ) {
			if ( 'text' === $xx_field['type'] || 'image' === $xx_field['type'] ) {
				$xx_data[ 'text' === $xx_field['type'] ? 'texts' : 'images' ][ $xx_lang . '-' . $xx_k ] = strtr( $xx_field['default'], $xx_base );
			}
		}
	}
	return $xx_data;
}

function xx_customizer_script( $name, $deps ) {
	$xx_path = '/assets/' . $name . '.js';
	wp_enqueue_script( $name, get_template_directory_uri() . $xx_path, $deps, (string) filemtime( get_template_directory() . $xx_path ), true );
	wp_add_inline_script( $name, 'window.xxCustomizer = ' . wp_json_encode( xx_customizer_data(), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
}

add_action(
	'customize_preview_init',
	function () {
		xx_customizer_script( 'customizer-preview', array( 'customize-preview' ) );
	}
);

add_action(
	'customize_controls_enqueue_scripts',
	function () {
		xx_customizer_script( 'customizer-controls', array( 'customize-controls' ) );
	}
);

add_action(
	'customize_save_after',
	function () {
		do_action( 'litespeed_purge_all' );
	}
);
