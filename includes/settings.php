<?php
/**
 * Settings: defaults, sanitizing and validation.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings merged with defaults.
 *
 * @return array
 */
function coc_settings() {
	$defaults = array(
		'subdomain'    => '',
		'login_key'    => '',
		'register_url' => '',
		'auto_create'  => 0,
		'label'        => '',
		'notify'       => (string) get_option( 'admin_email' ),
	);
	$saved    = get_option( COC_OPTION, array() );

	return array_merge( $defaults, array_intersect_key( is_array( $saved ) ? $saved : array(), $defaults ) );
}

/**
 * Portal URL, or '' when the subdomain is not set.
 *
 * @param string $path Path on the portal.
 * @return string
 */
function coc_portal_url( $path = '' ) {
	$subdomain = coc_settings()['subdomain'];

	return '' === $subdomain ? '' : 'https://' . $subdomain . '.cabinetry.online/' . ltrim( $path, '/' );
}

/**
 * Reduce a subdomain or pasted portal URL to the subdomain. Returns '' if invalid.
 *
 * @param string $value Raw value.
 * @return string
 */
function coc_sanitize_subdomain( $value ) {
	$value = strtolower( trim( $value ) );
	$value = preg_replace( '#^https?://#', '', $value );
	$value = preg_replace( '#[/?\#].*$#s', '', $value );
	$value = preg_replace( '#\.cabinetry\.online$#', '', $value );

	return 'www' !== $value && preg_match( '/^[a-z0-9_]([a-z0-9_-]{0,61}[a-z0-9_])?$/D', $value ) ? $value : '';
}

/**
 * Trim a key and reject anything that is not printable ASCII without spaces.
 *
 * Keys are rejected, not altered, because a silently changed key would just fail.
 * This also keeps line breaks out of the API request header.
 *
 * @param string $value Raw value.
 * @return string
 */
function coc_sanitize_key_value( $value ) {
	$value = trim( $value );

	return preg_match( '/^[\x21-\x7E]{1,255}$/D', $value ) ? $value : '';
}

/**
 * Sanitize raw settings. Invalid values become ''.
 *
 * @param array $in Raw settings.
 * @return array
 */
function coc_sanitize( $in ) {
	$text = static function ( $key ) use ( $in ) {
		return isset( $in[ $key ] ) && is_string( $in[ $key ] ) ? $in[ $key ] : '';
	};

	return array(
		'subdomain'    => coc_sanitize_subdomain( $text( 'subdomain' ) ),
		'login_key'    => coc_sanitize_key_value( $text( 'login_key' ) ),
		'register_url' => esc_url_raw( trim( $text( 'register_url' ) ), array( 'http', 'https' ) ),
		'auto_create'  => empty( $in['auto_create'] ) ? 0 : 1,
		'label'        => sanitize_text_field( $text( 'label' ) ),
		'notify'       => sanitize_email( $text( 'notify' ) ),
	);
}

/**
 * Required settings that are still missing.
 *
 * @param array $settings Sanitized settings.
 * @param bool  $has_key  Whether a usable private API key exists.
 * @return string[] Field names.
 */
function coc_missing_settings( $settings, $has_key ) {
	$missing = array();

	if ( '' === $settings['subdomain'] ) {
		$missing[] = 'subdomain';
	}
	if ( ! is_email( $settings['notify'] ) ) {
		$missing[] = 'notify';
	}
	if ( $settings['auto_create'] && ! $has_key ) {
		$missing[] = 'api_key';
	}

	return $missing;
}

/**
 * Validate a save and return error messages by field name.
 *
 * @param array  $raw     Raw settings, as submitted.
 * @param array  $clean   Output of coc_sanitize().
 * @param string $new_key Raw private API key, or '' to keep the current one.
 * @return array
 */
function coc_setting_errors( $raw, $clean, $new_key ) {
	$errors    = array();
	$current   = coc_api_key();
	$clean_key = coc_sanitize_key_value( $new_key );

	if ( '' !== $new_key ) {
		if ( 'constant' === coc_api_key_status() ) {
			$errors['api_key'] = __( 'The key is set in wp-config.php. Change it there.', 'cabinetry-online-connect' );
		} elseif ( '' === $clean_key ) {
			$errors['api_key'] = __( 'This key contains spaces or characters that are not allowed. Copy it again from the portal.', 'cabinetry-online-connect' );
		} elseif ( ! coc_has_secure_salts() ) {
			$errors['api_key'] = __( 'The key cannot be stored securely because wp-config.php has no unique security keys and salts. Add them, then save again.', 'cabinetry-online-connect' );
		}
	}

	$messages = array(
		'subdomain' => __( 'Enter your portal subdomain, for example "yourcompany".', 'cabinetry-online-connect' ),
		'notify'    => __( 'Enter a valid email address.', 'cabinetry-online-connect' ),
		'api_key'   => __( 'Automatic account creation needs a private API key. Enter one, or turn it off.', 'cabinetry-online-connect' ),
	);
	foreach ( coc_missing_settings( $clean, '' !== $current || '' !== $clean_key ) as $field ) {
		if ( ! isset( $errors[ $field ] ) ) {
			$errors[ $field ] = $messages[ $field ];
		}
	}

	if ( '' !== trim( $raw['login_key'] ) && '' === $clean['login_key'] ) {
		$errors['login_key'] = __( 'This key contains spaces or characters that are not allowed.', 'cabinetry-online-connect' );
	}
	if ( '' !== trim( $raw['register_url'] ) && ! preg_match( '#^https?://[^/\s]+#i', $clean['register_url'] ) ) {
		$errors['register_url'] = __( 'Enter a full web address starting with https://', 'cabinetry-online-connect' );
	}

	// The login form key is printed in the page source, so it must never be the private key.
	foreach ( array_filter( array( $current, $clean_key ) ) as $private ) {
		if ( '' !== $clean['login_key'] && hash_equals( $private, $clean['login_key'] ) ) {
			$errors['login_key'] = __( 'This is your private API key, and the login form key is visible to every visitor. Leave this field empty to show a portal button instead.', 'cabinetry-online-connect' );
		}
	}

	return $errors;
}
