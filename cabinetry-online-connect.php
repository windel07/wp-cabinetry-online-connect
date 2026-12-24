<?php
/**
 * Plugin Name:       Cabinetry Online Connect
 * Description:       Connects your site to your Cabinetry.Online portal with login, registration and portal link shortcodes. Unofficial; not endorsed by Cabinetry.Online.
 * Version:           1.1.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cabinetry-online-connect
 *
 * @package CabinetryOnlineConnect
 */

defined( 'ABSPATH' ) || exit;

define( 'COC_VERSION', '1.1.0' );
define( 'COC_FILE', __FILE__ );
define( 'COC_OPTION', 'coc_settings' );
define( 'COC_KEY_OPTION', 'coc_api_key' );
define( 'COC_TOUR_META', 'coc_tour_seen' );
define( 'COC_API_URL', 'https://cabinetry.online/api/admin/customers' );
define( 'COC_API_TEST_URL', 'https://cabinetry.online/api/product/edges' );

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/crypto.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/rest.php';
require_once __DIR__ . '/includes/shortcodes.php';
require_once __DIR__ . '/includes/registration.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
}
