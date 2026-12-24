<?php
/**
 * REST routes behind the settings page.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'coc_register_routes' );

/**
 * Register the admin routes.
 */
function coc_register_routes() {
	$text = array(
		'type'     => 'string',
		'required' => true,
	);

	register_rest_route(
		'coc/v1',
		'/settings',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'coc_admin_state',
				'permission_callback' => 'coc_rest_permission',
			),
			array(
				'methods'             => 'POST',
				'callback'            => 'coc_rest_save',
				'permission_callback' => 'coc_rest_permission',
				'args'                => array(
					'subdomain'    => $text,
					'login_key'    => $text,
					'register_url' => $text,
					'label'        => $text,
					'notify'       => $text,
					'auto_create'  => array(
						'type'     => 'boolean',
						'required' => true,
					),
					'api_key'      => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			),
		)
	);
	register_rest_route(
		'coc/v1',
		'/api-key',
		array(
			'methods'             => 'DELETE',
			'callback'            => 'coc_rest_delete_key',
			'permission_callback' => 'coc_rest_permission',
		)
	);
	register_rest_route(
		'coc/v1',
		'/test-connection',
		array(
			'methods'             => 'POST',
			'callback'            => 'coc_rest_test',
			'permission_callback' => 'coc_rest_permission',
		)
	);
	register_rest_route(
		'coc/v1',
		'/tour',
		array(
			'methods'             => 'POST',
			'callback'            => 'coc_rest_tour',
			'permission_callback' => 'coc_rest_permission',
		)
	);
}

/**
 * Require an administrator and a valid nonce.
 *
 * @param WP_REST_Request $request Request.
 * @return bool
 */
function coc_rest_permission( $request ) {
	return current_user_can( 'manage_options' )
		&& false !== wp_verify_nonce( (string) $request->get_header( 'X-WP-Nonce' ), 'wp_rest' );
}

/**
 * Everything the settings page needs. Contains the key's status, never the key.
 *
 * @return array
 */
function coc_admin_state() {
	$settings                = coc_settings();
	$settings['auto_create'] = (bool) $settings['auto_create'];

	return array(
		'settings'    => $settings,
		'keyStatus'   => coc_api_key_status(),
		'secureSalts' => coc_has_secure_salts(),
		'missing'     => coc_missing_settings( $settings, '' !== coc_api_key() ),
	);
}

/**
 * Save settings and, if one was entered, the private API key.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function coc_rest_save( $request ) {
	$raw = array();
	foreach ( array( 'subdomain', 'login_key', 'register_url', 'label', 'notify', 'auto_create' ) as $field ) {
		$raw[ $field ] = $request->get_param( $field );
	}
	$new_key = trim( (string) $request->get_param( 'api_key' ) );
	$clean   = coc_sanitize( $raw );
	$errors  = coc_setting_errors( $raw, $clean, $new_key );

	if ( ! $errors && '' !== $new_key && ! coc_store_api_key( $new_key ) ) {
		$errors['api_key'] = __( 'The key could not be stored. Nothing was saved.', 'cabinetry-online-connect' );
	}
	if ( $errors ) {
		return new WP_Error(
			'coc_invalid_settings',
			__( 'Nothing was saved. Fix the highlighted fields and try again.', 'cabinetry-online-connect' ),
			array(
				'status' => 400,
				'fields' => $errors,
			)
		);
	}

	update_option( COC_OPTION, $clean );

	return coc_admin_state();
}

/**
 * Remove the stored private API key.
 *
 * @return array
 */
function coc_rest_delete_key() {
	delete_option( COC_KEY_OPTION );

	return coc_admin_state();
}

/**
 * Test the private API key.
 *
 * @return array|WP_Error
 */
function coc_rest_test() {
	if ( '' === coc_api_key() ) {
		return new WP_Error( 'coc_no_key', __( 'Save a private API key first.', 'cabinetry-online-connect' ), array( 'status' => 400 ) );
	}

	return array( 'result' => coc_test_connection() );
}

/**
 * Remember that this user has seen the tour.
 *
 * @return array
 */
function coc_rest_tour() {
	update_user_meta( get_current_user_id(), COC_TOUR_META, 1 );

	return array( 'seen' => true );
}
