<?php
/**
 * Generate smart internal linking suggestions.
 *
 * @package Internal_Linking_Optimizer
 */

/**
 * Suggestions class.
 */
class SMRTILO_Suggestions {

	/**
	 * Get linking suggestions for a specific post.
	 *
	 * @param int   $post_id      The post ID to get suggestions for.
	 * @param array $post_types   Post types to search.
	 * @param int   $max_per_keyword Maximum suggestions per keyword.
	 * @return array Array with keywords and their suggested posts.
	 */
	public static function get_suggestions_for_post( $post_id, $post_types = array( 'post', 'page' ), $max_per_keyword = 3 ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return array();
		}

		// Get current post title and excerpt for display.
		$current_post_info = array(
			'title'   => $post->post_title,
			'excerpt' => wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 ),
		);

		// Extract keywords from the post.
		$single_keywords   = self::extract_keywords( $post->post_title . ' ' . $post->post_content );
		$longtail_keywords = self::extract_longtail_keywords( $post->post_title . ' ' . $post->post_content );

		// Combine and prioritize keywords.
		$all_keywords = array_merge( $longtail_keywords, array_slice( $single_keywords, 0, 10 ) );

		if ( empty( $all_keywords ) ) {
			return array(
				'current_post' => $current_post_info,
				'suggestions'  => array(),
			);
		}

		// Get suggestions grouped by keyword.
		$suggestions_by_keyword = array();

		foreach ( $all_keywords as $keyword ) {
			$matches = self::find_posts_by_keyword( $keyword, $post_types, $post_id, $max_per_keyword );

			if ( ! empty( $matches ) ) {
				$suggestions_by_keyword[] = array(
					'keyword'     => $keyword,
					'is_longtail' => str_word_count( $keyword ) > 1,
					'posts'       => $matches,
				);

				// Limit to top 5 keywords with results.
				if ( count( $suggestions_by_keyword ) >= 5 ) {
					break;
				}
			}
		}

		return array(
			'current_post' => $current_post_info,
			'suggestions'  => $suggestions_by_keyword,
		);
	}

	/**
	 * Extract keywords from text.
	 *
	 * @param string $text Text to extract keywords from.
	 * @return array Array of keywords.
	 */
	private static function extract_keywords( $text ) {
		// Remove HTML tags.
		$text = wp_strip_all_tags( $text );

		// Convert to lowercase.
		$text = strtolower( $text );

		// Remove special characters.
		$text = preg_replace( '/[^a-z0-9\s-]/', ' ', $text );

		// Split into words.
		$words = str_word_count( $text, 1 );

		// Remove common stop words.
		$stop_words = self::get_stop_words();
		$words      = array_diff( $words, $stop_words );

		// Get word frequency.
		$word_freq = array_count_values( $words );

		// Sort by frequency.
		arsort( $word_freq );

		// Get top keywords (minimum 4 characters).
		$keywords = array();
		foreach ( $word_freq as $word => $freq ) {
			if ( strlen( $word ) >= 4 && $freq >= 2 ) {
				$keywords[] = $word;
			}

			if ( count( $keywords ) >= 20 ) {
				break;
			}
		}

		return $keywords;
	}

	/**
	 * Extract long-tail keywords (2-3 word phrases).
	 *
	 * @param string $text Text to extract long-tail keywords from.
	 * @return array Array of long-tail keywords.
	 */
	private static function extract_longtail_keywords( $text ) {
		// Remove HTML tags.
		$text = wp_strip_all_tags( $text );

		// Convert to lowercase.
		$text = strtolower( $text );

		// Remove special characters but keep spaces.
		$text = preg_replace( '/[^a-z0-9\s]/', ' ', $text );

		// Clean up multiple spaces.
		$text = preg_replace( '/\s+/', ' ', trim( $text ) );

		// Split into words.
		$words = explode( ' ', $text );

		// Remove stop words.
		$stop_words = self::get_stop_words();
		$words      = array_diff( $words, $stop_words );
		$words      = array_values( $words ); // Re-index array.

		$longtail_phrases = array();

		// Extract 2-word phrases.
		$word_count = count( $words );
		for ( $i = 0; $i < $word_count - 1; $i++ ) {
			if ( strlen( $words[ $i ] ) >= 4 && strlen( $words[ $i + 1 ] ) >= 4 ) {
				$phrase             = $words[ $i ] . ' ' . $words[ $i + 1 ];
				$longtail_phrases[] = $phrase;
			}
		}

		// Extract 3-word phrases.
		for ( $i = 0; $i < $word_count - 2; $i++ ) {
			if ( strlen( $words[ $i ] ) >= 4 && strlen( $words[ $i + 1 ] ) >= 3 && strlen( $words[ $i + 2 ] ) >= 4 ) {
				$phrase             = $words[ $i ] . ' ' . $words[ $i + 1 ] . ' ' . $words[ $i + 2 ];
				$longtail_phrases[] = $phrase;
			}
		}

		// Get frequency and prioritize most common phrases.
		$phrase_freq = array_count_values( $longtail_phrases );
		arsort( $phrase_freq );

		// Return top 10 long-tail keywords.
		return array_slice( array_keys( $phrase_freq ), 0, 10 );
	}

	/**
	 * Find posts matching a specific keyword.
	 *
	 * @param string $keyword     Keyword to search for.
	 * @param array  $post_types  Post types to search.
	 * @param int    $exclude_id  Post ID to exclude.
	 * @param int    $max_results Maximum results.
	 * @return array Array of matching posts with title and excerpt only.
	 */
	private static function find_posts_by_keyword( $keyword, $post_types, $exclude_id, $max_results ) {
		global $wpdb;

		// Sanitize post types.
		$post_types    = array_map( 'sanitize_key', $post_types );
		$how_many      = count( $post_types );
		$keyword_lower = strtolower( $keyword );

		// OPTIMIZATION: Use LIKE query to pre-filter posts, then score them.
		// This is much faster than retrieving all posts and checking each one.
		$like_keyword = '%' . $wpdb->esc_like( $keyword_lower ) . '%';

		// Build IN clause with proper number of placeholders.
		$placeholders_str = implode( ', ', array_fill( 0, $how_many, '%s' ) );

		// Build query parameters array.
		$query_args = array_merge(
			$post_types,           // Post types (%s, %s, ...).
			array(
				'publish',         // Status (%s).
				$exclude_id,       // Excluded ID (%d).
				$like_keyword,     // LIKE for title (%s).
				$like_keyword,      // LIKE for content (%s).
			)
		);

		// Build the query string.
		$sql = "SELECT ID, post_title, post_content, post_type, post_date
			FROM {$wpdb->posts}
			WHERE post_type IN ({$placeholders_str})
			AND post_status = %s
			AND ID != %d
			AND (LOWER(post_title) LIKE %s OR LOWER(post_content) LIKE %s)
			ORDER BY post_date DESC
			LIMIT 50";

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$matching_posts = $wpdb->get_results( $wpdb->prepare( $sql, $query_args ) );

		if ( empty( $matching_posts ) ) {
			return array();
		}

		$scored_posts = array();

		foreach ( $matching_posts as $post ) {
			$title_lower   = strtolower( $post->post_title );
			$content_lower = strtolower( wp_strip_all_tags( $post->post_content ) );

			// Calculate score based on keyword matches.
			$score = 0;

			// Title matches are worth more.
			if ( strpos( $title_lower, $keyword_lower ) !== false ) {
				$score += 50;
				// Bonus for exact title match or title starting with keyword.
				if ( $title_lower === $keyword_lower ) {
					$score += 30;
				} elseif ( strpos( $title_lower, $keyword_lower ) === 0 ) {
					$score += 20;
				}
			}

			// Count content matches.
			$content_matches = substr_count( $content_lower, $keyword_lower );
			$score          += $content_matches * 5;

			if ( $score > 0 ) {
				$scored_posts[] = array(
					'id'       => $post->ID,
					'title'    => $post->post_title,
					'type'     => $post->post_type,
					'url'      => get_permalink( $post->ID ),
					'edit_url' => get_edit_post_link( $post->ID ),
					'score'    => $score,
					'excerpt'  => wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 ),
					'date'     => $post->post_date,
				);
			}
		}

		// Sort by score.
		usort(
			$scored_posts,
			function ( $a, $b ) {
				return $b['score'] - $a['score'];
			}
		);

		return array_slice( $scored_posts, 0, $max_results );
	}

	/**
	 * Get common English stop words.
	 *
	 * @return array Array of stop words.
	 */
	private static function get_stop_words() {
		return array(
			'a',
			'about',
			'above',
			'after',
			'again',
			'against',
			'all',
			'am',
			'an',
			'and',
			'any',
			'are',
			'as',
			'at',
			'be',
			'because',
			'been',
			'before',
			'being',
			'below',
			'between',
			'both',
			'but',
			'by',
			'can',
			'could',
			'did',
			'do',
			'does',
			'doing',
			'down',
			'during',
			'each',
			'few',
			'for',
			'from',
			'further',
			'had',
			'has',
			'have',
			'having',
			'he',
			'her',
			'here',
			'hers',
			'herself',
			'him',
			'himself',
			'his',
			'how',
			'i',
			'if',
			'in',
			'into',
			'is',
			'it',
			'its',
			'itself',
			'just',
			'me',
			'more',
			'most',
			'my',
			'myself',
			'no',
			'nor',
			'not',
			'now',
			'of',
			'off',
			'on',
			'once',
			'only',
			'or',
			'other',
			'ought',
			'our',
			'ours',
			'ourselves',
			'out',
			'over',
			'own',
			'same',
			'she',
			'should',
			'so',
			'some',
			'such',
			'than',
			'that',
			'the',
			'their',
			'theirs',
			'them',
			'themselves',
			'then',
			'there',
			'these',
			'they',
			'this',
			'those',
			'through',
			'to',
			'too',
			'under',
			'until',
			'up',
			'very',
			'was',
			'we',
			'were',
			'what',
			'when',
			'where',
			'which',
			'while',
			'who',
			'whom',
			'why',
			'will',
			'with',
			'would',
			'you',
			'your',
			'yours',
			'yourself',
			'yourselves',
		);
	}

	/**
	 * Get bulk suggestions for multiple posts.
	 *
	 * @param array $post_ids    Array of post IDs.
	 * @param array $post_types  Post types to search.
	 * @param int   $per_post    Suggestions per post.
	 * @return array Associative array of post_id => suggestions.
	 */
	public static function get_bulk_suggestions( $post_ids, $post_types = array( 'post', 'page' ), $per_post = 3 ) {
		$results = array();

		foreach ( $post_ids as $post_id ) {
			$results[ $post_id ] = self::get_suggestions_for_post( $post_id, $post_types, $per_post );
		}

		return $results;
	}
}
