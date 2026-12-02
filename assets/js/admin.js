jQuery(document).ready(function($) {
	'use strict';

	/**
	 * Tab switching functionality
	 */
	$('.smrtilo-tab-button').on('click', function() {
		const tabName = $(this).data('tab');
		
		// Update button states
		$('.smrtilo-tab-button').removeClass('active');
		$(this).addClass('active');
		
		// Update tab content
		$('.smrtilo-tab-content').removeClass('active');
		$('#' + tabName + '-tab').addClass('active');
	});

	/**
	 * Scan for orphaned posts
	 */
	$('#scan-orphaned').on('click', function() {
		const $button = $(this);
		const $loading = $('#orphaned-loading');
		const $results = $('#orphaned-results');

		// Show loading state
		$button.prop('disabled', true);
		$loading.show();
		$results.html('');

		// Make AJAX request
		$.ajax({
			url: smrtiloAjax.ajax_url,
			type: 'POST',
			data: {
				action: 'smrtilo_scan_orphaned_posts',
				nonce: smrtiloAjax.nonce
			},
			success: function(response) {
				console.log('Scan response:', response);
				
				if (response.success) {
					console.log('Posts by type:', response.data.posts_by_type);
					console.log('Total count:', response.data.total_count);
					displayOrphanedResults(response.data.posts_by_type, response.data.total_count);
				} else {
					showError('Failed to scan posts. Please try again.');
				}
			},
			error: function() {
				showError('An error occurred. Please try again.');
			},
			complete: function() {
				$button.prop('disabled', false);
				$loading.hide();
			}
		});
	});

	/**
	 * Live search for post selection
	 */
	const $searchInput = $('#post-search-input');
	const $dropdown = $('#suggestion-post-select');
	const $allOptions = $dropdown.find('option');
	const $helperText = $('#search-helper-text');

	// Store original options
	const originalOptions = $allOptions.clone();

	$searchInput.on('input', function() {
		const searchTerm = $(this).val().toLowerCase().trim();
		
		// If empty, restore all options
		if (!searchTerm) {
			$dropdown.html(originalOptions.clone());
			$dropdown.val(''); // Deselect
			$helperText.html('Type to filter posts, or enter post ID (e.g., "124"). Press Enter or click "Get Suggestions" button.');
			$helperText.css('color', '#646970');
			$searchInput.removeClass('has-results no-results');
			return;
		}

		// Filter options
		const $filteredOptions = originalOptions.filter(function() {
			const $option = $(this);
			
			// Don't filter the placeholder
			if (!$option.val()) return true;
			
			const title = $option.data('title') || '';
			const type = $option.data('type') || '';
			const id = String($option.data('id') || '');
			const optionText = $option.text().toLowerCase();
			
			// Check if search term matches:
			// 1. Post ID (exact or partial)
			// 2. Title (contains)
			// 3. Post type
			// 4. Full option text
			return id.includes(searchTerm) ||
				   title.includes(searchTerm) ||
				   type.includes(searchTerm) ||
				   optionText.includes(searchTerm);
		});

		// Update dropdown with filtered options
		$dropdown.html($filteredOptions.clone());
		
		// Count results (excluding placeholder)
		const resultCount = $filteredOptions.filter(function() {
			return $(this).val() !== '';
		}).length;
		
		// Update helper text with result count (already declared above)
		
		if (resultCount === 0) {
			$dropdown.html('<option value="">No matches found</option>');
			$helperText.html('❌ No posts found matching "' + searchTerm + '"');
			$helperText.css('color', '#d63638');
			$searchInput.removeClass('has-results').addClass('no-results');
		} else if (resultCount === 1) {
			// Auto-select if only one result
			const $firstOption = $filteredOptions.filter(function() {
				return $(this).val() !== '';
			}).first();
			$dropdown.val($firstOption.val());
			$helperText.html('✅ Found 1 post - Auto-selected! Press Enter or click "Get Suggestions"');
			$helperText.css('color', '#00a32a');
			$searchInput.removeClass('no-results').addClass('has-results');
		} else {
			// Multiple results - select first one automatically
			const $firstOption = $filteredOptions.filter(function() {
				return $(this).val() !== '';
			}).first();
			$dropdown.val($firstOption.val());
			$helperText.html('✅ Found ' + resultCount + ' posts - First one selected. Press Enter or click "Get Suggestions"');
			$helperText.css('color', '#007cba');
			$searchInput.removeClass('no-results').addClass('has-results');
		}
	});

	// Clear search when dropdown is manually changed
	$dropdown.on('change', function() {
		if ($(this).val() && $searchInput.val()) {
			// User manually selected, clear search to show all options again
			// But keep the selection
			const selectedVal = $(this).val();
			$searchInput.val('');
			$dropdown.html(originalOptions.clone());
			$dropdown.val(selectedVal);
		}
	});

	// Allow pressing Enter in search to trigger Get Suggestions
	$searchInput.on('keypress', function(e) {
		if (e.which === 13) { // Enter key
			e.preventDefault();
			$('#get-suggestions').click();
		}
	});

	/**
	 * Get link suggestions for selected post
	 */
	$('#get-suggestions').on('click', function() {
		let postId = $('#suggestion-post-select').val();
		
		// If no selection, check if search has a value and try to find matching post
		if (!postId && $searchInput.val()) {
			const searchTerm = $searchInput.val().trim();
			
			// Try to find post by ID
			const $matchingOption = originalOptions.filter(function() {
				const id = String($(this).data('id') || '');
				return id === searchTerm;
			}).first();
			
			if ($matchingOption.length && $matchingOption.val()) {
				postId = $matchingOption.val();
				$dropdown.val(postId); // Select it in dropdown
			}
		}
		
		if (!postId) {
			const searchValue = $searchInput.val();
			if (searchValue) {
				alert('No post found with ID "' + searchValue + '". Please check the ID and try again.');
			} else {
				alert('Please select a post or enter a post ID in the search box.');
			}
			return;
		}

		const $button = $(this);
		const $loading = $('#suggestions-loading');
		const $results = $('#suggestions-results');

		// Show loading state
		$button.prop('disabled', true);
		$loading.show();
		$results.html('');

		// Make AJAX request
		$.ajax({
			url: smrtiloAjax.ajax_url,
			type: 'POST',
			data: {
				action: 'smrtilo_get_link_suggestions',
				nonce: smrtiloAjax.nonce,
				post_id: postId
			},
			success: function(response) {
				if (response.success) {
					displaySuggestions(response.data);
				} else {
					showError('Failed to get suggestions. Please try again.');
				}
			},
			error: function() {
				showError('An error occurred. Please try again.');
			},
			complete: function() {
				$button.prop('disabled', false);
				$loading.hide();
			}
		});
	});

	/**
	 * Clear cache button
	 */
	$('#clear-cache').on('click', function() {
		const $button = $(this);
		const $message = $('#cache-message');

		$button.prop('disabled', true);
		$message.html('<span class="spinner is-active" style="float:none;"></span>');

		$.ajax({
			url: smrtiloAjax.ajax_url,
			type: 'POST',
			data: {
				action: 'smrtilo_clear_cache',
				nonce: smrtiloAjax.nonce
			},
			success: function(response) {
				if (response.success) {
					$message.html('<div class="notice notice-success inline"><p>' + response.data.message + '</p></div>');
				} else {
					$message.html('<div class="notice notice-error inline"><p>Failed to clear cache.</p></div>');
				}
			},
			error: function() {
				$message.html('<div class="notice notice-error inline"><p>An error occurred.</p></div>');
			},
			complete: function() {
				$button.prop('disabled', false);
				setTimeout(function() {
					$message.html('');
				}, 3000);
			}
		});
	});

	/**
	 * Display orphaned posts results
	 */
	function displayOrphanedResults(postsByType, totalCount) {
		const $results = $('#orphaned-results');

		// Debug logging
		console.log('displayOrphanedResults called with:', {postsByType, totalCount});

		// Validate inputs
		if (!postsByType || typeof postsByType !== 'object') {
			console.error('Invalid postsByType:', postsByType);
			$results.html(`
				<div class="smrtilo-alert error">
					<p><strong>Error:</strong> Invalid data received. Please clear cache and try again.</p>
					<button id="retry-scan" class="button">Clear Cache & Retry</button>
				</div>
			`);
			
			$('#retry-scan').on('click', function() {
				clearCacheAndRetry();
			});
			return;
		}

		if (totalCount === 0 || Object.keys(postsByType).length === 0) {
			$results.html(`
				<div class="smrtilo-empty-state">
					<span class="dashicons dashicons-yes-alt"></span>
					<h3>Great Job!</h3>
					<p>No orphaned posts found. Your internal linking is in good shape.</p>
				</div>
			`);
			return;
		}

		// Calculate stats by post type
		const postCount = postsByType.post ? postsByType.post.length : 0;
		const pageCount = postsByType.page ? postsByType.page.length : 0;
		
		let html = `
			<div class="smrtilo-stats">
				<div class="smrtilo-stat-box smrtilo-stat-total">
					<span class="smrtilo-stat-number">${totalCount}</span>
					<span class="smrtilo-stat-label">Total Orphaned</span>
				</div>
				<div class="smrtilo-stat-box smrtilo-stat-posts">
					<span class="smrtilo-stat-number">${postCount}</span>
					<span class="smrtilo-stat-label">Posts</span>
				</div>
				<div class="smrtilo-stat-box smrtilo-stat-pages">
					<span class="smrtilo-stat-number">${pageCount}</span>
					<span class="smrtilo-stat-label">Pages</span>
				</div>
			</div>
		`;

		// Display each post type separately
		for (const [postType, posts] of Object.entries(postsByType)) {
			const typeLabel = postType.charAt(0).toUpperCase() + postType.slice(1) + 's';
			
			html += `
				<div class="smrtilo-post-type-section">
					<h3 class="smrtilo-section-title">
						${escapeHtml(typeLabel)} <span class="smrtilo-count-badge">${posts.length}</span>
					</h3>
					<table class="smrtilo-results-table">
						<thead>
							<tr>
								<th>Title</th>
								<th>Links</th>
								<th>Words</th>
								<th>Date</th>
								<th>Actions</th>
							</tr>
						</thead>
						<tbody>
			`;

			posts.forEach(function(post) {
				const linkClass = post.internal_links === 0 ? 'low' : 
								 post.internal_links === 1 ? 'medium' : 'low';
				
				html += `
					<tr>
						<td>
							<a href="${post.url}" target="_blank" class="smrtilo-post-title">${escapeHtml(post.title)}</a>
						</td>
						<td>
							<span class="smrtilo-link-count ${linkClass}">${post.internal_links}</span>
						</td>
						<td>${post.words}</td>
						<td>${formatDate(post.date)}</td>
						<td>
							<a href="${post.edit_url}" class="button button-small">Edit</a>
						</td>
					</tr>
				`;
			});

			html += '</tbody></table></div>';
		}

		$results.html(html);
	}

	/**
	 * Display link suggestions
	 */
	function displaySuggestions(data) {
		const $results = $('#suggestions-results');
		const currentPost = data.current_post;
		const suggestions = data.suggestions;
		const totalSuggestions = data.total_suggestions;
		const keywordCount = data.keyword_count;

		if (totalSuggestions === 0) {
			$results.html(`
				<div class="smrtilo-alert info">
					<p><strong>No suggestions found.</strong> Try selecting a different post or ensure the post has sufficient content.</p>
				</div>
			`);
			return;
		}

		let html = `
			<div class="smrtilo-current-post">
				<h3>Analyzing: ${escapeHtml(currentPost.title)}</h3>
				<p class="smrtilo-excerpt">${escapeHtml(currentPost.excerpt)}</p>
			</div>
			<div class="smrtilo-alert success">
				<p><strong>Found ${totalSuggestions} linking opportunities across ${keywordCount} keywords!</strong></p>
			</div>
		`;

		suggestions.forEach(function(keywordGroup) {
			const keywordType = keywordGroup.is_longtail ? 'Long-tail Keyword' : 'Keyword';
			
			html += `
				<div class="smrtilo-keyword-section">
					<div class="smrtilo-keyword-header">
						<span class="smrtilo-keyword-badge ${keywordGroup.is_longtail ? 'longtail' : 'single'}">
							${keywordType}
						</span>
						<span class="smrtilo-keyword-text">"${escapeHtml(keywordGroup.keyword)}"</span>
						<span class="smrtilo-match-count">${keywordGroup.posts.length} ${keywordGroup.posts.length === 1 ? 'match' : 'matches'}</span>
					</div>
					<div class="smrtilo-keyword-suggestions">
			`;

			keywordGroup.posts.forEach(function(post) {
				html += `
					<div class="smrtilo-suggestion-item">
						<div class="smrtilo-suggestion-header">
							<a href="${post.url}" target="_blank" class="smrtilo-suggestion-title">
								${escapeHtml(post.title)}
							</a>
							<span class="smrtilo-score-badge">Score: ${post.score}</span>
						</div>
						<div class="smrtilo-suggestion-excerpt">
							${escapeHtml(post.excerpt)}
						</div>
						<div class="smrtilo-suggestion-footer">
							<span><strong>Type:</strong> ${escapeHtml(post.type)}</span>
							<span><strong>Date:</strong> ${formatDate(post.date)}</span>
							<a href="${post.edit_url}" class="smrtilo-edit-link">Edit Post</a>
							<button class="button button-small smrtilo-copy-url" data-url="${post.url}">Copy URL</button>
						</div>
					</div>
				`;
			});

			html += `
					</div>
				</div>
			`;
		});

		$results.html(html);

		// Add click handlers for copy URL buttons
		$('.smrtilo-copy-url').on('click', function() {
			const url = $(this).data('url');
			copyToClipboard(url);
			$(this).text('Copied!').prop('disabled', true);
			setTimeout(() => {
				$(this).text('Copy URL').prop('disabled', false);
			}, 2000);
		});
	}

	/**
	 * Show error message
	 */
	function showError(message) {
		const html = `
			<div class="smrtilo-alert error">
				<p><strong>Error:</strong> ${escapeHtml(message)}</p>
			</div>
		`;
		$('#orphaned-results, #suggestions-results').html(html);
	}

	/**
	 * Escape HTML to prevent XSS
	 */
	function escapeHtml(text) {
		const map = {
			'&': '&amp;',
			'<': '&lt;',
			'>': '&gt;',
			'"': '&quot;',
			"'": '&#039;'
		};
		return text.replace(/[&<>"']/g, function(m) { return map[m]; });
	}

	/**
	 * Format date string
	 */
	function formatDate(dateString) {
		const date = new Date(dateString);
		const options = { year: 'numeric', month: 'short', day: 'numeric' };
		return date.toLocaleDateString(undefined, options);
	}

	/**
	 * Copy text to clipboard
	 */
	function copyToClipboard(text) {
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(text);
		} else {
			// Fallback for older browsers
			const textarea = document.createElement('textarea');
			textarea.value = text;
			textarea.style.position = 'fixed';
			textarea.style.opacity = '0';
			document.body.appendChild(textarea);
			textarea.select();
			document.execCommand('copy');
			document.body.removeChild(textarea);
		}
	}

	/**
	 * Clear cache and retry scan
	 */
	function clearCacheAndRetry() {
		console.log('Clearing cache...');
		
		$.ajax({
			url: smrtiloAjax.ajax_url,
			type: 'POST',
			data: {
				action: 'smrtilo_clear_cache',
				nonce: smrtiloAjax.nonce
			},
			success: function(response) {
				console.log('Cache cleared:', response);
				// Automatically trigger scan again
				$('#scan-orphaned').click();
			},
			error: function(xhr, status, error) {
				console.error('Cache clear failed:', error);
				alert('Failed to clear cache. Please refresh the page and try again.');
			}
		});
	}

});
