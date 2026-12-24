<?php
/**
 * Private API key storage.
 *
 * Encrypted, not hashed: the original key is sent to the vendor on every call.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether wp-config.php has its own salts.
 *
 * Without them wp_salt() falls back to values in the database, next to the
 * encrypted key, which would make the encryption pointless.
 *
 * @return bool
 */
function coc_has_secure_salts() {
	$values = array();
	foreach ( array( 'AUTH', 'SECURE_AUTH', 'LOGGED_IN', 'NONCE' ) as $scheme ) {
		foreach ( array( 'KEY', 'SALT' ) as $type ) {
			$name            = $scheme . '_' . $type;
			$values[ $name ] = defined( $name ) ? (string) constant( $name ) : '';
		}
	}
	$counts = array_count_values( $values );

	foreach ( array( 'AUTH_KEY', 'AUTH_SALT' ) as $name ) {
		$value = $values[ $name ];
		// Mirrors wp_salt(), which ignores placeholder and repeated values.
		if ( strlen( $value ) < 32 || false !== strpos( $value, 'put your unique phrase here' ) || $counts[ $value ] > 1 ) {
			return false;
		}
	}

	return true;
}

/**
 * Encryption key derived from the site's salts.
 *
 * @return string 32 raw bytes.
 */
function coc_encryption_key() {
	return hash_hkdf( 'sha256', wp_salt( 'auth' ), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'coc-api-key-v1' );
}

/**
 * Encrypt and store the private API key.
 *
 * @param string $key Sanitized key.
 * @return bool Whether the stored key can be read back.
 */
function coc_store_api_key( $key ) {
	if ( '' === $key || ! coc_has_secure_salts() ) {
		return false;
	}

	try {
		$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = sodium_crypto_secretbox( $key, $nonce, coc_encryption_key() );
	} catch ( Exception $e ) {
		return false;
	}

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Binary to text for storage.
	update_option( COC_KEY_OPTION, 'v1:' . base64_encode( $nonce . $cipher ), false );

	return hash_equals( $key, coc_stored_api_key() );
}

/**
 * Decrypt the stored key.
 *
 * @return string '' when nothing is stored or it cannot be decrypted.
 */
function coc_stored_api_key() {
	$stored = get_option( COC_KEY_OPTION, '' );
	if ( ! is_string( $stored ) || 0 !== strpos( $stored, 'v1:' ) ) {
		return '';
	}

	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Text back to binary.
	$data = base64_decode( substr( $stored, 3 ), true );
	if ( false === $data || strlen( $data ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return '';
	}

	try {
		$key = sodium_crypto_secretbox_open(
			substr( $data, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
			substr( $data, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ),
			coc_encryption_key()
		);
	} catch ( Exception $e ) {
		return '';
	}

	return false === $key ? '' : $key;
}

/**
 * Private API key. The wp-config.php constant wins over the database.
 *
 * Never print, log or email the return value.
 *
 * @return string
 */
function coc_api_key() {
	$constant = defined( 'CABINETRY_ONLINE_API_KEY' ) ? trim( (string) CABINETRY_ONLINE_API_KEY ) : '';

	return '' !== $constant ? $constant : coc_stored_api_key();
}

/**
 * Key status, which is all the browser is ever told about the key.
 *
 * @return string constant, saved, unreadable or missing.
 */
function coc_api_key_status() {
	if ( defined( 'CABINETRY_ONLINE_API_KEY' ) && '' !== trim( (string) CABINETRY_ONLINE_API_KEY ) ) {
		return 'constant';
	}
	if ( '' !== coc_stored_api_key() ) {
		return 'saved';
	}

	return get_option( COC_KEY_OPTION, '' ) ? 'unreadable' : 'missing';
}
