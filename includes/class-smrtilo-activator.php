<?php
/**
 * Fired during plugin activation.
 *
 * @package Internal_Linking_Optimizer
 */

/**
 * Activator class.
 */
class SMRTILO_Activator {

	/**
	 * Activate the plugin.
	 *
	 * Set up default options and create necessary database tables.
	 *
	 * @since 1.0.0
	 */
	public static function activate() {
		// Set default options.
		$default_options = array(
			'scan_post_types'    => array( 'post', 'page' ),
			'min_internal_links' => 3,
			'exclude_post_ids'   => array(),
		);

		add_option( 'smrtilo_settings', $default_options );

		// Create a transient to trigger initial scan.
		set_transient( 'smrtilo_activation_redirect', true, 30 );

		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
