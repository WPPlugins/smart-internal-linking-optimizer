<?php
/**
 * Plugin Name:       Smart Internal Linking Optimizer
 * Plugin URI:        https://navneet.cloud/plugins/smart-internal-linking-optimizer/
 * Description:       Automatically detect orphaned posts and get smart internal linking suggestions to boost your SEO.
 * Version:           1.1.5
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Navneet Kumar Kashyap
 * Author URI:        https://navneet.cloud
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smart-internal-linking-optimizer
 *
 * @package Smart_Internal_Linking_Optimizer
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Current plugin version.
 */
define( 'SMRTILO_VERSION', '1.1.5' );
define( 'SMRTILO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMRTILO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SMRTILO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * The code that runs during plugin activation.
 */
function smrtilo_activate_plugin() {
	require_once SMRTILO_PLUGIN_DIR . 'includes/class-smrtilo-activator.php';
	SMRTILO_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 */
function smrtilo_deactivate_plugin() {
	require_once SMRTILO_PLUGIN_DIR . 'includes/class-smrtilo-deactivator.php';
	SMRTILO_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'smrtilo_activate_plugin' );
register_deactivation_hook( __FILE__, 'smrtilo_deactivate_plugin' );

/**
 * The core plugin class.
 */
require SMRTILO_PLUGIN_DIR . 'includes/class-smrtilo-core.php';

/**
 * Begins execution of the plugin.
 */
function smrtilo_run_plugin() {
	$plugin = new SMRTILO_Core();
	$plugin->run();
}
smrtilo_run_plugin();
