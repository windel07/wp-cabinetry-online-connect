<?php
/**
 * Calls to the Cabinetry.Online API.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Send a request with the private API key.
 *
 * Redirects are off so the key is never forwarded to another address.
 *
 * @param string $url  API URL.
 * @param array  $args Request arguments.
 * @return array|WP_Error
 */
function coc_api_request( $url, $args = array() ) {
	$args['headers']     = array(
		'X-GC-API-KEY' => coc_api_key(),
		'Accept'       => 'application/json',
		'Content-Type' => 'application/json',
	);
	$args['redirection'] = 0;
	$args['timeout']     = 15;

	return wp_remote_request( $url, $args );
}

/**
 * Create a customer on the portal.
 *
 * @param array  $f     Validated registration fields.
 * @param string $label Optional customer label.
 * @return string '' on success, or an error for the site owner.
 */
function coc_create_customer( $f, $label ) {
	$address = array(
		'street'       => array( $f['street'] ),
		'suburb'       => $f['suburb'],
		'state_code'   => $f['state'],
		'postcode'     => $f['postcode'],
		'country_code' => 'AU',
	);
	$body    = array(
		'name'             => $f['name'],
		'email'            => $f['email'],
		'phone'            => $f['phone'],
		'contact_address'  => $address,
		'delivery_address' => array(
			array_merge(
				$address,
				array(
					'name'    => 'Default',
					'default' => true,
				)
			),
		),
	);
	if ( '' !== $label ) {
		$body['customer_labels'] = array( $label );
	}

	$response = coc_api_request(
		COC_API_URL,
		array(
			'method' => 'POST',
			'body'   => wp_json_encode( $body ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response->get_error_message();
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 === $code && is_array( $data ) && ! empty( $data['success'] ) ) {
		return '';
	}

	$error = is_array( $data ) && isset( $data['error'] ) ? $data['error'] : '';
	if ( is_array( $error ) ) {
		$messages = isset( $error['messages'] ) ? (array) $error['messages'] : array();
		$error    = implode( '; ', array_filter( $messages, 'is_scalar' ) );
	}
	$error = sanitize_text_field( str_replace( coc_api_key(), '[key removed]', (string) $error ) );

	return sprintf( 'HTTP %d%s', $code, '' === $error ? '' : ': ' . $error );
}

/**
 * Check the private API key with a read-only request for one catalogue item.
 *
 * @return string valid, invalid or unknown.
 */
function coc_test_connection() {
	$url      = add_query_arg(
		array(
			'current_page' => 1,
			'page_size'    => 1,
		),
		COC_API_TEST_URL
	);
	$response = coc_api_request( $url, array( 'method' => 'GET' ) );
	$code     = (int) wp_remote_retrieve_response_code( $response );

	if ( 401 === $code ) {
		return 'invalid';
	}
	$data = json_decode( wp_remote_retrieve_body( $response ), true );

	return 200 === $code && is_array( $data ) && ! empty( $data['success'] ) ? 'valid' : 'unknown';
}
