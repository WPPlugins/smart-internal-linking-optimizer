<?php
/**
 * Fired during plugin deactivation.
 *
 * @package Internal_Linking_Optimizer
 */

/**
 * Deactivator class.
 */
class SMRTILO_Deactivator {

	/**
	 * Deactivate the plugin.
	 *
	 * Clean up transients and scheduled events.
	 *
	 * @since 1.0.0
	 */
	public static function deactivate() {
		// Clear all transients - use wildcard pattern.
		global $wpdb;

		// Delete all SMRTILO transients with proper prepare.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_smrtilo_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_smrtilo_' ) . '%'
			)
		);

		// Clear scheduled hooks.
		wp_clear_scheduled_hook( 'smrtilo_daily_scan' );

		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
