<?php
/**
 * Fired when the plugin is uninstalled.
 *
 * @package Smart_Internal_Linking_Optimizer
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete plugin options.
 */
delete_option( 'smrtilo_settings' );

/**
 * Delete all transients.
 */
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_smrtilo_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_smrtilo_' ) . '%'
	)
);

/**
 * Clear scheduled hooks.
 */
wp_clear_scheduled_hook( 'smrtilo_daily_scan' );

/**
 * For multisite, delete options from all sites.
 */
if ( is_multisite() ) {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$smrtilo_blog_ids         = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
	$smrtilo_original_blog_id = get_current_blog_id();

	foreach ( $smrtilo_blog_ids as $smrtilo_blog_id ) {
		switch_to_blog( $smrtilo_blog_id );
		delete_option( 'smrtilo_settings' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_smrtilo_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_smrtilo_' ) . '%'
			)
		);
		wp_clear_scheduled_hook( 'smrtilo_daily_scan' );
	}

	switch_to_blog( $smrtilo_original_blog_id );
}
