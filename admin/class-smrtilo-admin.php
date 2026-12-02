<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @package Internal_Linking_Optimizer
 */

/**
 * Admin class.
 */
class SMRTILO_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @var string
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Initialize the class.
	 *
	 * @param string $plugin_name The name of this plugin.
	 * @param string $version     The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @param string $hook The current admin page.
	 */
	public function enqueue_styles( $hook ) {
		// Check if we're on our plugin pages.
		// Hook can be: toplevel_page_smart-internal-linking-optimizer or similar.
		if ( strpos( $hook, $this->plugin_name ) === false ) {
			return;
		}

		wp_enqueue_style(
			$this->plugin_name,
			SMRTILO_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			$this->version,
			'all'
		);
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @param string $hook The current admin page.
	 */
	public function enqueue_scripts( $hook ) {
		// Check if we're on our plugin pages.
		if ( strpos( $hook, $this->plugin_name ) === false ) {
			return;
		}

		wp_enqueue_script(
			$this->plugin_name,
			SMRTILO_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			$this->version,
			true
		);

		// Localize script with nonce and AJAX URL.
		wp_localize_script(
			$this->plugin_name,
			'smrtiloAjax',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'smrtilo_ajax_nonce' ),
			)
		);
	}

	/**
	 * Register the administration menu.
	 */
	public function add_plugin_admin_menu() {
		add_menu_page(
			__( 'Smart Internal Linking Optimizer', 'smart-internal-linking-optimizer' ),
			__( 'Link Optimizer', 'smart-internal-linking-optimizer' ),
			'manage_options',
			$this->plugin_name,
			array( $this, 'display_dashboard_page' ),
			'dashicons-admin-links',
			30
		);

		add_submenu_page(
			$this->plugin_name,
			__( 'Dashboard', 'smart-internal-linking-optimizer' ),
			__( 'Dashboard', 'smart-internal-linking-optimizer' ),
			'manage_options',
			$this->plugin_name,
			array( $this, 'display_dashboard_page' )
		);

		add_submenu_page(
			$this->plugin_name,
			__( 'Settings', 'smart-internal-linking-optimizer' ),
			__( 'Settings', 'smart-internal-linking-optimizer' ),
			'manage_options',
			$this->plugin_name . '-settings',
			array( $this, 'display_settings_page' )
		);
	}

	/**
	 * Render the dashboard page.
	 */
	public function display_dashboard_page() {
		require_once SMRTILO_PLUGIN_DIR . 'admin/partials/dashboard.php';
	}

	/**
	 * Render the settings page.
	 */
	public function display_settings_page() {
		require_once SMRTILO_PLUGIN_DIR . 'admin/partials/settings.php';
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		register_setting(
			'smrtilo_settings_group',
			'smrtilo_settings',
			array( $this, 'sanitize_settings' )
		);

		add_settings_section(
			'smrtilo_general_section',
			__( 'General Settings', 'smart-internal-linking-optimizer' ),
			array( $this, 'general_section_callback' ),
			'smrtilo-settings'
		);

		add_settings_field(
			'scan_post_types',
			__( 'Post Types to Scan', 'smart-internal-linking-optimizer' ),
			array( $this, 'post_types_field_callback' ),
			'smrtilo-settings',
			'smrtilo_general_section'
		);

		add_settings_field(
			'min_internal_links',
			__( 'Minimum Internal Links', 'smart-internal-linking-optimizer' ),
			array( $this, 'min_links_field_callback' ),
			'smrtilo-settings',
			'smrtilo_general_section'
		);
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array $input Settings input.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		if ( isset( $input['scan_post_types'] ) && is_array( $input['scan_post_types'] ) ) {
			$sanitized['scan_post_types'] = array_map( 'sanitize_text_field', $input['scan_post_types'] );
		} else {
			$sanitized['scan_post_types'] = array( 'post' );
		}

		$sanitized['min_internal_links'] = isset( $input['min_internal_links'] ) ? absint( $input['min_internal_links'] ) : 3;

		// Clear cache when settings change.
		delete_transient( 'smrtilo_orphaned_posts' );

		return $sanitized;
	}

	/**
	 * General section description.
	 */
	public function general_section_callback() {
		echo '<p>' . esc_html__( 'Configure how Smart Internal Linking Optimizer scans your content.', 'smart-internal-linking-optimizer' ) . '</p>';
	}

	/**
	 * Post types field callback.
	 */
	public function post_types_field_callback() {
		$options    = get_option( 'smrtilo_settings', array() );
		$post_types = isset( $options['scan_post_types'] ) ? $options['scan_post_types'] : array( 'post', 'page' );

		$available_post_types = get_post_types( array( 'public' => true ), 'objects' );

		foreach ( $available_post_types as $post_type ) {
			$checked = in_array( $post_type->name, $post_types, true ) ? 'checked' : '';
			printf(
				'<label><input type="checkbox" name="smrtilo_settings[scan_post_types][]" value="%s" %s> %s</label><br>',
				esc_attr( $post_type->name ),
				esc_attr( $checked ),
				esc_html( $post_type->label )
			);
		}
	}

	/**
	 * Minimum links field callback.
	 */
	public function min_links_field_callback() {
		$options   = get_option( 'smrtilo_settings', array() );
		$min_links = isset( $options['min_internal_links'] ) ? $options['min_internal_links'] : 3;

		printf(
			'<input type="number" name="smrtilo_settings[min_internal_links]" value="%d" min="1" max="20">',
			esc_attr( $min_links )
		);
		echo '<p class="description">' . esc_html__( 'Posts with fewer than this many internal links will be flagged as orphaned.', 'smart-internal-linking-optimizer' ) . '</p>';
	}

	/**
	 * Display admin notices.
	 */
	public function admin_notices() {
		// Activation redirect.
		if ( get_transient( 'smrtilo_activation_redirect' ) ) {
			delete_transient( 'smrtilo_activation_redirect' );
			?>
			<div class="notice notice-success is-dismissible">
				<p><?php esc_html_e( 'Smart Internal Linking Optimizer activated successfully! Go to Link Optimizer to start scanning.', 'smart-internal-linking-optimizer' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * AJAX handler for scanning orphaned posts.
	 */
	public function ajax_scan_orphaned_posts() {
		check_ajax_referer( 'smrtilo_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$options    = get_option( 'smrtilo_settings', array() );
		$post_types = isset( $options['scan_post_types'] ) ? $options['scan_post_types'] : array( 'post', 'page' );
		$min_links  = isset( $options['min_internal_links'] ) ? $options['min_internal_links'] : 3;

		$orphaned_by_type = SMRTILO_Scanner::get_orphaned_posts( $post_types, $min_links );

		// Calculate total count.
		$total_count = 0;
		foreach ( $orphaned_by_type as $posts ) {
			$total_count += count( $posts );
		}

		wp_send_json_success(
			array(
				'posts_by_type' => $orphaned_by_type,
				'total_count'   => $total_count,
			)
		);
	}

	/**
	 * AJAX handler for getting link suggestions.
	 */
	public function ajax_get_link_suggestions() {
		check_ajax_referer( 'smrtilo_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

		if ( ! $post_id ) {
			wp_send_json_error( array( 'message' => 'Invalid post ID' ) );
		}

		$options         = get_option( 'smrtilo_settings', array() );
		$post_types      = isset( $options['scan_post_types'] ) ? $options['scan_post_types'] : array( 'post', 'page' );
		$max_per_keyword = 4; // Fixed at 4 suggestions per keyword.

		$result = SMRTILO_Suggestions::get_suggestions_for_post( $post_id, $post_types, $max_per_keyword );

		// Count total suggestions.
		$total_suggestions = 0;
		if ( isset( $result['suggestions'] ) ) {
			foreach ( $result['suggestions'] as $keyword_group ) {
				$total_suggestions += count( $keyword_group['posts'] );
			}
		}

		wp_send_json_success(
			array(
				'current_post'      => $result['current_post'],
				'suggestions'       => $result['suggestions'],
				'total_suggestions' => $total_suggestions,
				'keyword_count'     => count( $result['suggestions'] ),
			)
		);
	}

	/**
	 * AJAX handler for clearing cache.
	 */
	public function ajax_clear_cache() {
		check_ajax_referer( 'smrtilo_ajax_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		global $wpdb;

		// Delete all ILO transients with proper prepare.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} 
				WHERE option_name LIKE %s 
				OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_smrtilo_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_smrtilo_' ) . '%'
			)
		);

		wp_send_json_success(
			array(
				'message' => 'Cache cleared successfully!',
				'deleted' => $deleted,
			)
		);
	}
}
