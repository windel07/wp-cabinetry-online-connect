<?php
/**
 * Remove everything the plugin stored, including the encrypted API key.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean up the current site.
 */
function coc_uninstall_site() {
	global $wpdb;

	delete_option( 'coc_settings' );
	delete_option( 'coc_api_key' );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- No API lists transients by prefix.
	$names = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_coc_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_coc_' ) . '%'
		)
	);
	array_map( 'delete_option', $names );
}

if ( is_multisite() ) {
	$coc_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $coc_sites as $coc_site ) {
		switch_to_blog( $coc_site );
		coc_uninstall_site();
		restore_current_blog();
	}
} else {
	coc_uninstall_site();
}

delete_metadata( 'user', 0, 'coc_tour_seen', '', true );
