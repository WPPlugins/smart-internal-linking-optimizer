<?php
/**
 * Dashboard page template.
 *
 * @package Smart_Internal_Linking_Optimizer
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$smrtilo_options   = get_option( 'smrtilo_settings', array() );
$smrtilo_min_links = isset( $smrtilo_options['min_internal_links'] ) ? $smrtilo_options['min_internal_links'] : 3;
?>

<div class="wrap smrtilo-dashboard">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

	<div class="smrtilo-dashboard-header">
		<p class="description">
			<?php esc_html_e( 'Discover orphaned posts and get smart internal linking suggestions to improve your SEO.', 'smart-internal-linking-optimizer' ); ?>
		</p>
	</div>

	<div class="smrtilo-tabs">
		<button class="smrtilo-tab-button active" data-tab="orphaned">
			<?php esc_html_e( 'Orphaned Posts', 'smart-internal-linking-optimizer' ); ?>
		</button>
		<button class="smrtilo-tab-button" data-tab="suggestions">
			<?php esc_html_e( 'Link Suggestions', 'smart-internal-linking-optimizer' ); ?>
		</button>
	</div>

	<!-- Orphaned Posts Tab -->
	<div id="orphaned-tab" class="smrtilo-tab-content active">
		<div class="smrtilo-card">
			<div class="smrtilo-card-header">
				<h2><?php esc_html_e( 'Orphaned Posts', 'smart-internal-linking-optimizer' ); ?></h2>
				<button id="scan-orphaned" class="button button-primary">
					<?php esc_html_e( 'Scan Now', 'smart-internal-linking-optimizer' ); ?>
				</button>
			</div>
			<div class="smrtilo-card-body">
				<p class="description">
					<?php
					printf(
						/* translators: %d: minimum number of internal links */
						esc_html__( 'Posts with fewer than %d internal links are considered orphaned.', 'smart-internal-linking-optimizer' ),
						esc_html( $smrtilo_min_links )
					);
					?>
				</p>

				<div id="orphaned-loading" class="smrtilo-loading" style="display: none;">
					<span class="spinner is-active"></span>
					<p><?php esc_html_e( 'Scanning your content with optimized algorithm...', 'smart-internal-linking-optimizer' ); ?></p>
					<p class="description"><?php esc_html_e( 'This should only take a few seconds, even for large sites.', 'smart-internal-linking-optimizer' ); ?></p>
				</div>

				<div id="orphaned-results" class="smrtilo-results"></div>
			</div>
		</div>
	</div>

	<!-- Link Suggestions Tab -->
	<div id="suggestions-tab" class="smrtilo-tab-content">
		<div class="smrtilo-card">
			<div class="smrtilo-card-header">
				<h2><?php esc_html_e( 'Link Suggestions', 'smart-internal-linking-optimizer' ); ?></h2>
			</div>
			<div class="smrtilo-card-body">
				<p class="description">
					<?php esc_html_e( 'Select a post to get smart internal linking suggestions based on keyword matching.', 'smart-internal-linking-optimizer' ); ?>
				</p>

				<!-- Search Box -->
				<div class="smrtilo-post-search-box">
					<label for="post-search-input">
						<?php esc_html_e( 'Search Posts:', 'smart-internal-linking-optimizer' ); ?>
					</label>
					<input 
						type="text" 
						id="post-search-input" 
						placeholder="<?php esc_attr_e( 'Search by title, post ID, or page ID...', 'smart-internal-linking-optimizer' ); ?>"
						autocomplete="off"
					/>
					<p class="smrtilo-post-search-helper" id="search-helper-text">
						<?php esc_html_e( 'Type to filter posts, or enter post ID (e.g., "124"). Press Enter or click "Get Suggestions" button.', 'smart-internal-linking-optimizer' ); ?>
					</p>
				</div>

				<div class="smrtilo-post-selector">
					<label for="suggestion-post-select">
						<?php esc_html_e( 'Or Select from Dropdown:', 'smart-internal-linking-optimizer' ); ?>
					</label>
					<select id="suggestion-post-select" class="smrtilo-select">
						<option value=""><?php esc_html_e( 'Choose a post...', 'smart-internal-linking-optimizer' ); ?></option>
						<?php
						$smrtilo_post_types = isset( $smrtilo_options['scan_post_types'] ) ? $smrtilo_options['scan_post_types'] : array( 'post', 'page' );
						$smrtilo_posts      = get_posts(
							array(
								'post_type'      => $smrtilo_post_types,
								'posts_per_page' => 100,
								'orderby'        => 'date',
								'order'          => 'DESC',
							)
						);

						foreach ( $smrtilo_posts as $smrtilo_post ) {
							printf(
								'<option value="%d" data-title="%s" data-type="%s" data-id="%d">[ID: %d] %s (%s)</option>',
								esc_attr( $smrtilo_post->ID ),
								esc_attr( strtolower( $smrtilo_post->post_title ) ),
								esc_attr( $smrtilo_post->post_type ),
								esc_attr( $smrtilo_post->ID ),
								esc_html( $smrtilo_post->ID ),
								esc_html( $smrtilo_post->post_title ),
								esc_html( $smrtilo_post->post_type )
							);
						}
						?>
					</select>
					<button id="get-suggestions" class="button button-primary">
						<?php esc_html_e( 'Get Suggestions', 'smart-internal-linking-optimizer' ); ?>
					</button>
				</div>

				<div id="suggestions-loading" class="smrtilo-loading" style="display: none;">
					<span class="spinner is-active"></span>
					<p><?php esc_html_e( 'Finding best linking opportunities...', 'smart-internal-linking-optimizer' ); ?></p>
				</div>

				<div id="suggestions-results" class="smrtilo-results"></div>
			</div>
		</div>
	</div>
</div>
