<?php
/**
 * Settings screen.
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', 'coc_admin_menu' );
add_action( 'admin_enqueue_scripts', 'coc_admin_assets' );
add_filter( 'plugin_action_links_' . plugin_basename( COC_FILE ), 'coc_action_links' );

/**
 * Add Settings > Cabinetry Online.
 */
function coc_admin_menu() {
	add_options_page(
		__( 'Cabinetry Online', 'cabinetry-online-connect' ),
		__( 'Cabinetry Online', 'cabinetry-online-connect' ),
		'manage_options',
		'cabinetry-online-connect',
		'coc_settings_page'
	);
}

/**
 * Add a Settings link on the Plugins screen.
 *
 * @param string[] $links Links.
 * @return string[]
 */
function coc_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=cabinetry-online-connect' ) ),
			esc_html__( 'Settings', 'cabinetry-online-connect' )
		)
	);

	return $links;
}

/**
 * Print the container the settings app renders into.
 */
function coc_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Cabinetry Online', 'cabinetry-online-connect' ) . '</h1>';
	if ( ! is_readable( plugin_dir_path( COC_FILE ) . 'build/index.asset.php' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'The settings page has not been built. Run "npm install" and "npm run build" in the plugin folder.', 'cabinetry-online-connect' ) . '</p></div>';
	}
	echo '<div id="coc-settings"></div>';
	echo '<noscript><p>' . esc_html__( 'This page needs JavaScript.', 'cabinetry-online-connect' ) . '</p></noscript></div>';
}

/**
 * Load the settings app on its own screen only.
 *
 * @param string $hook Current screen hook.
 */
function coc_admin_assets( $hook ) {
	$asset_file = plugin_dir_path( COC_FILE ) . 'build/index.asset.php';
	if ( 'settings_page_cabinetry-online-connect' !== $hook || ! is_readable( $asset_file ) ) {
		return;
	}

	$asset = require $asset_file;
	wp_enqueue_script( 'coc-settings', plugins_url( 'build/index.js', COC_FILE ), $asset['dependencies'], $asset['version'], true );
	wp_set_script_translations( 'coc-settings', 'cabinetry-online-connect' );
	wp_enqueue_style( 'coc-settings', plugins_url( 'build/index.css', COC_FILE ), array( 'wp-components' ), $asset['version'] );
	wp_style_add_data( 'coc-settings', 'rtl', 'replace' );

	$state             = coc_admin_state();
	$state['tourSeen'] = (bool) get_user_meta( get_current_user_id(), COC_TOUR_META, true );
	wp_add_inline_script(
		'coc-settings',
		'window.cocSettings = ' . wp_json_encode( $state, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
		'before'
	);
}
