<?php
/**
 * The core plugin class.
 *
 * @package Internal_Linking_Optimizer
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core plugin class.
 */
class SMRTILO_Core {

	/**
	 * The loader that's responsible for maintaining and registering all hooks.
	 *
	 * @var SMRTILO_Loader
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @var string
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @var string
	 */
	protected $version;

	/**
	 * Initialize the class and set its properties.
	 */
	public function __construct() {
		$this->version     = SMRTILO_VERSION;
		$this->plugin_name = 'smart-internal-linking-optimizer';

		$this->load_dependencies();
		$this->define_admin_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies() {
		// Core classes.
		require_once SMRTILO_PLUGIN_DIR . 'includes/class-smrtilo-loader.php';
		require_once SMRTILO_PLUGIN_DIR . 'includes/class-smrtilo-scanner.php';
		require_once SMRTILO_PLUGIN_DIR . 'includes/class-smrtilo-suggestions.php';

		// Admin classes.
		require_once SMRTILO_PLUGIN_DIR . 'admin/class-smrtilo-admin.php';

		$this->loader = new SMRTILO_Loader();
	}

	/**
	 * Register all hooks related to the admin area functionality.
	 */
	private function define_admin_hooks() {
		$plugin_admin = new SMRTILO_Admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'add_plugin_admin_menu' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'register_settings' );
		$this->loader->add_action( 'admin_notices', $plugin_admin, 'admin_notices' );

		// AJAX handlers.
		$this->loader->add_action( 'wp_ajax_smrtilo_scan_orphaned_posts', $plugin_admin, 'ajax_scan_orphaned_posts' );
		$this->loader->add_action( 'wp_ajax_smrtilo_get_link_suggestions', $plugin_admin, 'ajax_get_link_suggestions' );
		$this->loader->add_action( 'wp_ajax_smrtilo_clear_cache', $plugin_admin, 'ajax_clear_cache' );
	}

	/**
	 * Run the loader to execute all hooks.
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * Get the plugin name.
	 *
	 * @return string The plugin name.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * Get the loader.
	 *
	 * @return SMRTILO_Loader The loader.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Get the version number.
	 *
	 * @return string The version number.
	 */
	public function get_version() {
		return $this->version;
	}
}
