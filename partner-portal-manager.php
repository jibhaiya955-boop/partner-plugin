<?php
/**
 * Plugin Name:       Partner Portal Manager
 * Plugin URI:        https://yoursite.com/partner-portal-manager
 * Description:       A complete, secure B2B Partner & Reseller Portal for WordPress. Manages leads, customers, documents, invoices, purchase orders, and sales reports with strict role-based access control.
 * Version:           3.1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Govind
 * Author URI:        https://yoursite.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       partner-portal-manager
 * Domain Path:       /languages
 *
 * @package PartnerPortalManager
 */

// Prevent direct file access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Current plugin version.
 */
define( 'PPM_VERSION', '1.0.0' );

/**
 * Plugin base file path.
 */
define( 'PPM_PLUGIN_FILE', __FILE__ );

/**
 * Plugin directory path.
 */
define( 'PPM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Plugin directory URL.
 */
define( 'PPM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Plugin basename.
 */
define( 'PPM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Minimum PHP version required.
 */
define( 'PPM_MIN_PHP', '7.4' );

/**
 * Minimum WordPress version required.
 */
define( 'PPM_MIN_WP', '5.8' );

/**
 * Check PHP version compatibility before loading.
 */
if ( version_compare( PHP_VERSION, PPM_MIN_PHP, '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>' .
				sprintf(
					/* translators: 1: Required PHP version, 2: Current PHP version */
					esc_html__( 'Partner Portal Manager requires PHP %1$s or higher. You are running PHP %2$s.', 'partner-portal-manager' ),
					PPM_MIN_PHP,
					PHP_VERSION
				) .
				'</p></div>';
		}
	);
	return;
}

/**
 * Load the Activator class for the activation hook.
 */
require_once PPM_PLUGIN_DIR . 'includes/class-activator.php';

/**
 * Load the Deactivator class for the deactivation hook.
 */
require_once PPM_PLUGIN_DIR . 'includes/class-deactivator.php';

/**
 * Plugin activation hook.
 */
register_activation_hook( __FILE__, array( 'PPM_Activator', 'activate' ) );

/**
 * Plugin deactivation hook.
 */
register_deactivation_hook( __FILE__, array( 'PPM_Deactivator', 'deactivate' ) );

/**
 * Load the main plugin Loader class and kick things off.
 */
require_once PPM_PLUGIN_DIR . 'includes/class-loader.php';

/**
 * Begins execution of the plugin.
 *
 * @since 1.0.0
 * @return PPM_Loader
 */
function ppm_run() {
	$plugin = new PPM_Loader();
	$plugin->run();
	return $plugin;
}

ppm_run();
