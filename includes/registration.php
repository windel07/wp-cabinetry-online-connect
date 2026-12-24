<?php
/**
 * Registration form handling.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_coc_register', 'coc_handle_register' );
add_action( 'admin_post_nopriv_coc_register', 'coc_handle_register' );

/**
 * Australian state codes.
 *
 * @return string[]
 */
function coc_states() {
	return array( 'ACT', 'NSW', 'NT', 'QLD', 'SA', 'TAS', 'VIC', 'WA' );
}

/**
 * Count an action for this IP and report whether it is over the hourly limit.
 *
 * @param string $prefix Transient prefix.
 * @param int    $max    Allowed per hour.
 * @return bool
 */
function coc_over_limit( $prefix, $max ) {
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$name = $prefix . md5( $ip );
	$hits = get_transient( $name );
	if ( ! is_array( $hits ) || $hits['until'] <= time() ) {
		$hits = array(
			'count' => 0,
			'until' => time() + HOUR_IN_SECONDS,
		);
	}
	if ( $hits['count'] >= $max ) {
		return true;
	}
	++$hits['count'];
	set_transient( $name, $hits, $hits['until'] - time() );

	return false;
}

/**
 * Handle a submitted registration.
 */
function coc_handle_register() {
	$nonce = isset( $_POST['coc_nonce'] ) && is_string( $_POST['coc_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['coc_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'coc_register' ) ) {
		coc_finish( 'expired' );
	}
	if ( ! empty( $_POST['coc_website'] ) ) {
		coc_finish( 'received' );
	}

	$f     = array();
	$valid = true;
	foreach ( array( 'name', 'email', 'phone', 'street', 'suburb', 'state', 'postcode' ) as $field ) {
		$key         = 'coc_' . $field;
		$f[ $field ] = isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
		if ( '' === $f[ $field ] || strlen( $f[ $field ] ) > 200 ) {
			$f[ $field ] = '';
			$valid       = false;
		}
	}
	if ( ! $valid
		|| ! is_email( $f['email'] )
		|| ! in_array( $f['state'], coc_states(), true )
		|| ! preg_match( '/^\d{4}$/D', $f['postcode'] )
		|| ! preg_match( '/^[0-9+() .-]{6,30}$/D', $f['phone'] )
	) {
		coc_finish( 'invalid', $f );
	}
	if ( coc_over_limit( 'coc_rl_', 5 ) ) {
		coc_finish( 'limit', $f );
	}

	$settings = coc_settings();
	$error    = '';
	if ( $settings['auto_create'] ) {
		$error = '' === coc_api_key()
			? __( 'No readable private API key is saved.', 'cabinetry-online-connect' )
			: coc_create_customer( $f, $settings['label'] );
		if ( '' === $error ) {
			coc_finish( 'created' );
		}
	}

	if ( coc_email_registration( $f, $error ) ) {
		coc_finish( 'received' );
	}
	coc_finish( 'failed', $f );
}

/**
 * Email a registration to the site owner.
 *
 * @param array  $f     Validated fields.
 * @param string $error API error, if any.
 * @return bool Whether WordPress handed the email over for sending.
 */
function coc_email_registration( $f, $error ) {
	$to = coc_settings()['notify'];
	if ( ! is_email( $to ) ) {
		$to = get_option( 'admin_email' );
	}

	$lines = array(
		__( 'New registration from your website. Create this customer in your Cabinetry.Online portal.', 'cabinetry-online-connect' ),
		'',
		__( 'Name:', 'cabinetry-online-connect' ) . ' ' . $f['name'],
		__( 'Email:', 'cabinetry-online-connect' ) . ' ' . $f['email'],
		__( 'Phone:', 'cabinetry-online-connect' ) . ' ' . $f['phone'],
		__( 'Address:', 'cabinetry-online-connect' ) . ' ' . $f['street'] . ', ' . $f['suburb'] . ' ' . $f['state'] . ' ' . $f['postcode'],
	);
	if ( '' !== $error ) {
		$lines[] = '';
		$lines[] = __( 'Automatic account creation failed:', 'cabinetry-online-connect' ) . ' ' . $error;
	}

	return wp_mail(
		$to,
		__( 'New Cabinetry Online registration', 'cabinetry-online-connect' ),
		implode( "\n", $lines ),
		array( 'Reply-To: ' . $f['email'] )
	);
}

/**
 * Redirect back to the form and stop.
 *
 * @param string $status Result shown to the visitor.
 * @param array  $values Field values to refill, if any.
 */
function coc_finish( $status, $values = array() ) {
	$args = array( 'coc' => $status );
	// Capped per IP so failed submissions cannot flood the database.
	if ( $values && ! coc_over_limit( 'coc_fc_', 20 ) ) {
		$args['coc_form'] = bin2hex( random_bytes( 16 ) );
		set_transient( 'coc_form_' . $args['coc_form'], $values, 10 * MINUTE_IN_SECONDS );
	}

	$back = wp_get_referer();
	$back = remove_query_arg( array( 'coc', 'coc_form' ), $back ? $back : home_url( '/' ) );
	nocache_headers();
	wp_safe_redirect( add_query_arg( $args, $back ) . '#coc-register', 303 );
	exit;
}

/**
 * Values from a failed submission. Deleted on first read.
 *
 * @return array
 */
function coc_read_form_values() {
	static $values = null;
	if ( null === $values ) {
		$values = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Random one-time token, format checked below.
		$token = isset( $_GET['coc_form'] ) && is_string( $_GET['coc_form'] ) ? sanitize_key( wp_unslash( $_GET['coc_form'] ) ) : '';
		if ( preg_match( '/^[a-f0-9]{32}$/D', $token ) ) {
			$saved  = get_transient( 'coc_form_' . $token );
			$values = is_array( $saved ) ? $saved : array();
			delete_transient( 'coc_form_' . $token );
		}
	}

	return $values;
}
