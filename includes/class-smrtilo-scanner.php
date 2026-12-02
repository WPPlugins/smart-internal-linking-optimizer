<?php
/**
 * Scan posts for orphaned content and internal link analysis.
 *
 * @package Internal_Linking_Optimizer
 */

/**
 * Scanner class.
 */
class SMRTILO_Scanner {

	/**
	 * Get orphaned posts (posts with no internal links pointing to them).
	 * OPTIMIZED: Single-pass algorithm for much faster scanning.
	 *
	 * @param array $post_types Array of post types to scan.
	 * @param int   $min_links  Minimum number of internal links required.
	 * @return array Array of orphaned posts grouped by post type.
	 */
	public static function get_orphaned_posts( $post_types = array( 'post', 'page' ), $min_links = 3 ) {
		global $wpdb;

		// Check cache first.
		$cache_key     = 'smrtilo_orphaned_v2_' . md5( wp_json_encode( $post_types ) . $min_links );
		$cached_result = get_transient( $cache_key );

		if ( false !== $cached_result ) {
			return $cached_result;
		}

		// Sanitize post types.
		$post_types = array_map( 'sanitize_key', $post_types );
		$how_many   = count( $post_types );

		// Build IN clause with proper number of placeholders.
		$placeholders_str = implode( ', ', array_fill( 0, $how_many, '%s' ) );

		// Prepare query arguments.
		$query_args = array_merge( $post_types, array( 'publish' ) );

		// Build the query string.
		$sql = "SELECT ID, post_title, post_type, post_date, post_content, post_name
			FROM {$wpdb->posts}
			WHERE post_type IN ({$placeholders_str})
			AND post_status = %s
			ORDER BY post_date DESC";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$all_posts = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ) );

		if ( empty( $all_posts ) ) {
			return array();
		}

		// Build URL map for fast lookup.
		$url_map   = array();
		$post_data = array();
		$site_url  = get_site_url();

		foreach ( $all_posts as $post ) {
			$permalink            = get_permalink( $post->ID );
			$url_map[ $post->ID ] = array(
				'full_url' => $permalink,
				'path'     => str_replace( $site_url, '', $permalink ),
				'slug'     => $post->post_name,
			);

			$post_data[ $post->ID ] = array(
				'title' => $post->post_title,
				'type'  => $post->post_type,
				'date'  => $post->post_date,
				'words' => str_word_count( wp_strip_all_tags( $post->post_content ) ),
				'count' => 0, // Will increment as we find links.
			);
		}

		// Single pass: count all internal links.
		foreach ( $all_posts as $post ) {
			// Extract all links from this post's content.
			preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/i', $post->post_content, $matches );

			if ( empty( $matches[1] ) ) {
				continue;
			}

			// Check each link against all posts.
			foreach ( $matches[1] as $href ) {
				// Clean the href.
				$href = trim( $href );

				// Check against each post's URLs.
				foreach ( $url_map as $target_id => $urls ) {
					// Skip self-links.
					if ( $target_id === $post->ID ) {
						continue;
					}

					// Check if this href points to the target post.
					if ( $href === $urls['full_url'] ||
						$href === $urls['path'] ||
						strpos( $href, $urls['slug'] ) !== false ) {
						++$post_data[ $target_id ]['count'];
						break; // Found match, move to next link.
					}
				}
			}
		}

		// Group orphaned posts by type.
		$orphaned_by_type = array();

		foreach ( $post_data as $post_id => $data ) {
			if ( $data['count'] < $min_links ) {
				$post_type = $data['type'];

				if ( ! isset( $orphaned_by_type[ $post_type ] ) ) {
					$orphaned_by_type[ $post_type ] = array();
				}

				$orphaned_by_type[ $post_type ][] = array(
					'id'             => $post_id,
					'title'          => $data['title'],
					'type'           => $post_type,
					'date'           => $data['date'],
					'url'            => $url_map[ $post_id ]['full_url'],
					'edit_url'       => get_edit_post_link( $post_id ),
					'internal_links' => $data['count'],
					'words'          => $data['words'],
				);
			}
		}

		// Cache for 1 hour.
		set_transient( $cache_key, $orphaned_by_type, HOUR_IN_SECONDS );

		return $orphaned_by_type;
	}

	/**
	 * Get posts with no outbound internal links.
	 *
	 * @param array $post_types Array of post types to scan.
	 * @return array Array of posts with no outbound links.
	 */
	public static function get_posts_with_no_outbound_links( $post_types = array( 'post', 'page' ) ) {
		global $wpdb;

		// Sanitize post types and create placeholders.
		$post_types         = array_map( 'sanitize_key', $post_types );
		$how_many           = count( $post_types );
		$placeholders_array = array_fill( 0, $how_many, '%s' );
		$format             = implode( ', ', $placeholders_array );

		// Build query arguments.
		$query_args   = $post_types;
		$query_args[] = 'publish';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$query = $wpdb->prepare(
			"SELECT ID, post_title, post_type, post_content
			FROM {$wpdb->posts}
			WHERE post_type IN ($format)
			AND post_status = %s
			ORDER BY post_date DESC",
			...$query_args
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$posts = $wpdb->get_results( $query );

		$posts_no_links = array();
		$site_url       = get_site_url();

		foreach ( $posts as $post ) {
			// Check if post has any internal links.
			$has_internal_links = self::has_internal_links( $post->post_content, $site_url );

			if ( ! $has_internal_links ) {
				$posts_no_links[] = array(
					'id'       => $post->ID,
					'title'    => $post->post_title,
					'type'     => $post->post_type,
					'url'      => get_permalink( $post->ID ),
					'edit_url' => get_edit_post_link( $post->ID ),
				);
			}
		}

		return $posts_no_links;
	}

	/**
	 * Check if content has internal links.
	 *
	 * @param string $content  Post content to check.
	 * @param string $site_url Site URL to match against.
	 * @return bool True if internal links found.
	 */
	private static function has_internal_links( $content, $site_url ) {
		preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/i', $content, $matches );

		if ( ! empty( $matches[1] ) ) {
			foreach ( $matches[1] as $href ) {
				// Check if it's an internal link.
				if ( strpos( $href, $site_url ) !== false || ( '/' === substr( $href, 0, 1 ) && '//' !== substr( $href, 0, 2 ) ) ) {
					return true;
				}
			}
		}

		return false;
	}
}
