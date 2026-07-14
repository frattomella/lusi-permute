<?php
/**
 * Plugin Name:       Lusi Permute
 * Plugin URI:        https://github.com/frattomella/lusi-permute
 * Description:       Gestione professionale delle richieste di valutazione, vendita e permuta veicoli.
 * Version:           1.0.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Lusi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lusi-permute
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'LUSI_PERMUTE_VERSION', '1.0.1' );
define( 'LUSI_PERMUTE_FILE', __FILE__ );
define( 'LUSI_PERMUTE_PATH', plugin_dir_path( __FILE__ ) );
define( 'LUSI_PERMUTE_URL', plugin_dir_url( __FILE__ ) );
define( 'LUSI_PERMUTE_BASENAME', plugin_basename( __FILE__ ) );

require_once LUSI_PERMUTE_PATH . 'includes/helpers.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-database.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-activator.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-deactivator.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-security.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-media-handler.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-notification-settings.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-email.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-whatsapp.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-notifications.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-pdf-generator.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-request-handler.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-frontend.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-admin.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-updater.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-privacy.php';
require_once LUSI_PERMUTE_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'LusiPermute\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'LusiPermute\\Deactivator', 'deactivate' ) );

function lusi_perm_run_plugin() {
	return \LusiPermute\Plugin::instance()->run();
}

lusi_perm_run_plugin();
