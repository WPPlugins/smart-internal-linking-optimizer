<?php
/**
 * Settings page template.
 *
 * @package Smart_Internal_Linking_Optimizer
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="wrap smrtilo-settings">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<form method="post" action="options.php">
		<?php
		settings_fields( 'smrtilo_settings_group' );
		do_settings_sections( 'smrtilo-settings' );
		submit_button();
		?>
	</form>

	<div class="smrtilo-card">
		<div class="smrtilo-card-header">
			<h2><?php esc_html_e( 'Cache Management', 'smart-internal-linking-optimizer' ); ?></h2>
		</div>
		<div class="smrtilo-card-body">
			<p class="description">
				<?php esc_html_e( 'Clear cached scan results to force a fresh scan on next run.', 'smart-internal-linking-optimizer' ); ?>
			</p>
			<button id="clear-cache" class="button">
				<?php esc_html_e( 'Clear Cache', 'smart-internal-linking-optimizer' ); ?>
			</button>
			<div id="cache-message"></div>
		</div>
	</div>

	<div class="smrtilo-card">
		<div class="smrtilo-card-header">
			<h2><?php esc_html_e( 'About Smart Internal Linking Optimizer', 'smart-internal-linking-optimizer' ); ?></h2>
		</div>
		<div class="smrtilo-card-body">
			<p>
				<strong><?php esc_html_e( 'Version:', 'smart-internal-linking-optimizer' ); ?></strong> <?php echo esc_html( SMRTILO_VERSION ); ?>
			</p>
			<p>
				<?php esc_html_e( 'Smart Internal Linking Optimizer helps you improve your SEO by identifying orphaned content and suggesting relevant internal links.', 'smart-internal-linking-optimizer' ); ?>
			</p>
			<h3><?php esc_html_e( 'Features:', 'smart-internal-linking-optimizer' ); ?></h3>
			<ul>
				<li><?php esc_html_e( 'Automatic detection of orphaned posts', 'smart-internal-linking-optimizer' ); ?></li>
				<li><?php esc_html_e( 'Smart keyword-based linking suggestions', 'smart-internal-linking-optimizer' ); ?></li>
				<li><?php esc_html_e( 'Performance optimized with caching', 'smart-internal-linking-optimizer' ); ?></li>
				<li><?php esc_html_e( 'Support for multiple post types', 'smart-internal-linking-optimizer' ); ?></li>
			</ul>
		</div>
	</div>
</div>
