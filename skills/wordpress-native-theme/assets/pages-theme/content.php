<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function xx_content( $lang ) {
	static $xx_cache = array();
	if ( ! isset( $xx_cache[ $lang ] ) ) {
		$xx_file = get_theme_file_path( 'content/' . $lang . '.php' );
		$xx_data = is_readable( $xx_file ) ? include $xx_file : array();

		$xx_cache[ $lang ] = is_array( $xx_data ) ? $xx_data : array();
	}
	return $xx_cache[ $lang ];
}

function xx_content_fields( $lang ) {
	static $xx_cache = array();
	if ( isset( $xx_cache[ $lang ] ) ) {
		return $xx_cache[ $lang ];
	}
	$xx_out = array(
		'sections' => array(),
		'fields'   => array(),
	);
	foreach ( xx_content( $lang ) as $xx_id => $xx_section ) {
		if ( empty( $xx_section['fields'] ) ) {
			continue;
		}
		$xx_out['sections'][] = array(
			'id'      => $xx_id,
			'name'    => $xx_section['label'],
			'toggle'  => $xx_section['toggle'] ?? true,
			'anchors' => array( $xx_id ),
		);
		foreach ( $xx_section['fields'] as $xx_k => $xx_field ) {
			$xx_key   = $xx_id . '-' . $xx_k;
			$xx_type  = $xx_field[2] ?? 'text';
			$xx_value = $xx_field[1];
			if ( 'link' === $xx_type && 0 === strpos( $xx_value, 'page:' ) ) {
				$xx_value = xx_page_url( substr( $xx_value, 5 ) );
			} elseif ( 'image' === $xx_type && ! preg_match( '~^https?://~', $xx_value ) ) {
				$xx_value = '{{XX_THEME}}/assets/' . $xx_value;
			}
			$xx_out['fields'][ $xx_key ] = array(
				'type'    => $xx_type,
				'section' => $xx_id,
				'label'   => $xx_field[0],
				'default' => $xx_value,
				'raw'     => 'link' === $xx_type ? esc_url( $xx_value ) : esc_html( $xx_value ),
			);
			if ( 'image' === $xx_type ) {
				$xx_out['fields'][ $xx_key . '-alt' ] = array(
					'type'    => 'attr',
					'section' => $xx_id,
					'label'   => $xx_field[0] . ': description',
					'default' => $xx_field[3] ?? '',
					'raw'     => esc_attr( $xx_field[3] ?? '' ),
				);
			}
		}
	}
	$xx_cache[ $lang ] = $xx_out;
	return $xx_out;
}

function xx_field( $name ) {
	static $xx_cache = array();
	$xx_lang = xx_lang();
	if ( ! isset( $xx_cache[ $xx_lang ] ) ) {
		$xx_cache[ $xx_lang ] = xx_field_values( $xx_lang, xx_placeholders() );
	}
	$xx_key = '{{XX_F:' . str_replace( '.', '-', $name ) . '}}';
	if ( ! isset( $xx_cache[ $xx_lang ][ $xx_key ] ) ) {
		if ( WP_DEBUG ) {
			trigger_error( esc_html( 'content/' . $xx_lang . '.php has no field ' . $name ), E_USER_WARNING );
		}
		return '';
	}
	return $xx_cache[ $xx_lang ][ $xx_key ];
}

function xx_attr( $name ) {
	return preg_replace( '~<!--/?xx[^>]*-->~', '', xx_field( $name ) );
}

function xx_text( $name ) {
	echo xx_field( $name );
}

function xx_url( $name ) {
	echo xx_attr( $name );
}

function xx_image( $name, $attributes = array() ) {
	$xx_url  = xx_attr( $name );
	$xx_base = get_template_directory_uri();
	$xx_attr = array(
		'src' => $xx_url,
		'alt' => xx_attr( $name . '-alt' ),
	);
	$xx_size = array();
	if ( 0 === strpos( $xx_url, $xx_base . '/' ) ) {
		$xx_file = get_template_directory() . rawurldecode( substr( $xx_url, strlen( $xx_base ) ) );
		$xx_size = is_readable( $xx_file ) ? wp_getimagesize( $xx_file ) : false;
		if ( ! $xx_size && is_readable( $xx_file ) && preg_match( '/<svg\b[^>]*\swidth="([\d.]+)"[^>]*\sheight="([\d.]+)"/', (string) file_get_contents( $xx_file, false, null, 0, 2000 ), $xx_m ) ) {
			$xx_size = array( $xx_m[1], $xx_m[2] );
		}
	} else {
		$xx_id   = attachment_url_to_postid( $xx_url );
		$xx_meta = $xx_id ? wp_get_attachment_metadata( $xx_id ) : array();
		if ( ! empty( $xx_meta['width'] ) ) {
			$xx_size = array( $xx_meta['width'], $xx_meta['height'] );
		}
		if ( $xx_id && ! is_customize_preview() ) {
			$xx_attr['srcset'] = (string) wp_get_attachment_image_srcset( $xx_id, 'full' );
			$xx_attr['sizes']  = $attributes['sizes'] ?? '100vw';
		}
	}
	if ( $xx_size ) {
		$xx_attr['width']  = $xx_size[0];
		$xx_attr['height'] = $xx_size[1];
	}
	$xx_attr = array_merge( $xx_attr, array( 'loading' => 'lazy', 'decoding' => 'async' ), $attributes );
	if ( empty( $xx_attr['srcset'] ) ) {
		unset( $xx_attr['srcset'], $xx_attr['sizes'] );
	}
	$xx_out = '';
	foreach ( $xx_attr as $xx_k => $xx_value ) {
		$xx_out .= ' ' . $xx_k . '="' . ( in_array( $xx_k, array( 'src', 'alt' ), true ) ? $xx_value : esc_attr( $xx_value ) ) . '"';
	}
	echo '<img' . $xx_out . '>';
}

function xx_shows( $id ) {
	$xx_saved = (array) get_option( 'xx_sections', array() );
	return '0' !== (string) ( $xx_saved[ xx_lang() . '-' . $id ] ?? '1' );
}

function xx_menu( $place ) {
	if ( has_nav_menu( $place ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $place,
				'container'      => false,
				'menu_class'     => 'menu',
				'depth'          => 'primary' === $place ? 2 : 1,
			)
		);
		return;
	}
	$xx_links = array();
	foreach ( xx_content( xx_lang() ) as $xx_id => $xx_section ) {
		if ( ! empty( $xx_section['menu'] ) && xx_shows( $xx_id ) ) {
			$xx_links[] = array( ( is_front_page() ? '' : xx_home() ) . '#' . $xx_id, $xx_section['menu'] );
		}
	}
	$xx_blog = (int) get_option( 'page_for_posts' );
	if ( $xx_blog ) {
		$xx_blog    = function_exists( 'pll_get_post' ) && pll_get_post( $xx_blog ) ? pll_get_post( $xx_blog ) : $xx_blog;
		$xx_links[] = array( get_permalink( $xx_blog ), get_the_title( $xx_blog ) );
	}
	echo '<ul class="menu">';
	foreach ( $xx_links as $xx_link ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( $xx_link[0] ), esc_html( $xx_link[1] ) );
	}
	echo '</ul>';
}

add_filter(
	'wp_nav_menu_objects',
	function ( $xx_items ) {
		return array_filter(
			$xx_items,
			function ( $xx_item ) {
				$xx_id = (string) wp_parse_url( $xx_item->url, PHP_URL_FRAGMENT );
				if ( '' !== $xx_id ) {
					$xx_item->current = false;
					$xx_item->classes = array_diff( $xx_item->classes, array( 'current-menu-item', 'current_page_item', 'menu-item-home' ) );
					if ( is_front_page() && untrailingslashit( strtok( $xx_item->url, '#' ) ) === untrailingslashit( xx_home() ) ) {
						$xx_item->url = '#' . $xx_id;
					}
				}
				return '' === $xx_id || ! isset( xx_content( xx_lang() )[ $xx_id ] ) || xx_shows( $xx_id );
			}
		);
	}
);
