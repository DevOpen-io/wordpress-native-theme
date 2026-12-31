<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const XX_FORMS = array(
	'contact' => array(
		'label'  => 'Contact',
		'fields' => array(
			'name'    => array(
				'label'    => 'Name',
				'type'     => 'name',
				'max'      => 100,
				'required' => true,
			),
			'email'   => array(
				'label'    => 'Email',
				'type'     => 'email',
				'max'      => 150,
				'required' => true,
			),
			'phone'   => array(
				'label' => 'Phone',
				'type'  => 'phone',
				'max'   => 40,
			),
			'message' => array(
				'label'    => 'Message',
				'type'     => 'textarea',
				'max'      => 3000,
				'required' => true,
			),
		),
	),
);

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

function xx_form_value( $field, $raw ) {
	$xx_value = is_string( $raw ) ? trim( $raw ) : '';
	if ( '' === $xx_value ) {
		return empty( $field['required'] ) ? '' : false;
	}
	if ( mb_strlen( $xx_value ) > ( $field['max'] ?? 200 ) ) {
		return false;
	}
	if ( isset( $field['options'] ) ) {
		return in_array( $xx_value, $field['options'], true ) ? $xx_value : false;
	}
	if ( 'email' === $field['type'] ) {
		return is_email( $xx_value ) ? sanitize_email( $xx_value ) : false;
	}
	if ( 'phone' === $field['type'] && ! preg_match( '/^[0-9+()\s.\-]*$/', $xx_value ) ) {
		return false;
	}
	$xx_value = 'textarea' === $field['type'] ? sanitize_textarea_field( $xx_value ) : sanitize_text_field( $xx_value );
	return '' === $xx_value ? false : $xx_value;
}

function xx_submit( WP_REST_Request $request ) {
	$xx_data = $request->get_json_params();
	$xx_no   = new WP_REST_Response( array( 'ok' => false ), 400 );
	$xx_form = is_array( $xx_data ) && isset( $xx_data['form'] ) && is_string( $xx_data['form'] ) ? $xx_data['form'] : '';
	if ( ! isset( XX_FORMS[ $xx_form ] ) || 1 !== (int) ( $xx_data['consent'] ?? 0 ) ) {
		return $xx_no;
	}
	$xx_lang = isset( $xx_data['lang'] ) && is_string( $xx_data['lang'] ) ? $xx_data['lang'] : '';
	if ( '' === $xx_lang && 1 === count( XX_LANGS ) ) {
		$xx_lang = XX_LANGS[0];
	}
	if ( ! in_array( $xx_lang, XX_LANGS, true ) ) {
		return $xx_no;
	}
	$xx_values = array();
	$xx_count  = array();
	$xx_name   = '';
	$xx_email  = '';
	foreach ( XX_FORMS[ $xx_form ]['fields'] as $xx_k => $xx_field ) {
		$xx_value = xx_form_value( $xx_field, $xx_data[ $xx_k ] ?? '' );
		if ( false === $xx_value ) {
			return $xx_no;
		}
		$xx_type = in_array( $xx_field['type'], array( 'name', 'email', 'phone', 'textarea' ), true ) ? $xx_field['type'] : 'text';

		$xx_count[ $xx_type ] = ( $xx_count[ $xx_type ] ?? 0 ) + 1;

		$xx_values[ $xx_type . '-' . $xx_count[ $xx_type ] ] = array( $xx_field['label'], $xx_value );

		$xx_name  = 'name' === $xx_type && '' === $xx_name ? $xx_value : $xx_name;
		$xx_email = 'email' === $xx_type && '' === $xx_email ? $xx_value : $xx_email;
	}
	$xx_next = $xx_count['text'] ?? 0;

	$xx_values[ 'text-' . ( $xx_next + 1 ) ] = array( 'Language', strtoupper( $xx_lang ) );
	$xx_values[ 'text-' . ( $xx_next + 2 ) ] = array( 'Contact and privacy consent', 'Yes' );

	$xx_ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$xx_visitor = 'xx_sub_' . md5( wp_salt( 'nonce' ) . $xx_ip );
	if ( ! xx_rate_limit( $xx_visitor, 5, 10 * MINUTE_IN_SECONDS ) || ! xx_rate_limit( 'xx_sub_hour', 60, HOUR_IN_SECONDS ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 429 );
	}

	$xx_label = XX_FORMS[ $xx_form ]['label'];
	$xx_saved = false;
	if ( class_exists( 'Forminator_API' ) ) {
		$xx_form_id = xx_forminator_form( $xx_form, $xx_label, $xx_values );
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

	$xx_lines = array( 'Form: ' . $xx_label );
	foreach ( $xx_values as $xx_field ) {
		$xx_lines[] = $xx_field[0] . ': ' . ( '' === $xx_field[1] ? '-' : $xx_field[1] );
	}
	$xx_lines[] = 'Date: ' . wp_date( 'Y-m-d H:i' );
	$xx_mailed  = false;
	if ( function_exists( 'mail' ) || has_action( 'phpmailer_init' ) ) {
		$xx_mailed = wp_mail(
			apply_filters( 'xx_submission_email', get_option( 'admin_email' ), $xx_form ),
			'[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '] ' . $xx_label . ( '' === $xx_name ? '' : ': ' . $xx_name ),
			implode( "\n", $xx_lines ),
			'' === $xx_email ? array() : array( 'Reply-To: ' . $xx_email )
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
