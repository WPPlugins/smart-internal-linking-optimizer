=== Smart Internal Linking Optimizer ===
Contributors: navneetkrkashyap
Tags: seo, internal linking, orphaned posts, content optimization, links
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Automatically detect orphaned posts and get smart internal linking suggestions to boost your SEO.

== Description ==

Smart Internal Linking Optimizer helps you improve your WordPress site's SEO by:

* **Detecting Orphaned Posts** - Quickly identify posts with few or no internal links pointing to them
* **Smart Link Suggestions** - Get recommendations for relevant internal links based on keyword matching
* **Performance Optimized** - Uses caching to ensure fast scans even on large sites
* **Multi Post Type Support** - Works with posts, pages, and custom post types
* **Easy to Use** - Clean, intuitive admin interface

= Why Internal Linking Matters =

Internal linking is crucial for SEO because it:

* Helps search engines discover and index your content
* Distributes page authority throughout your site
* Improves user navigation and engagement
* Reduces bounce rates

= Features =

* Automatic orphaned post detection
* Keyword-based linking suggestions
* Relevance scoring for suggestions
* Support for multiple post types
* Configurable minimum link thresholds
* Performance caching
* Clean, WordPress-standard code

== Installation ==

= Automatic Installation =

1. Log in to your WordPress admin panel
2. Navigate to Plugins > Add New
3. Search for "Smart Internal Linking Optimizer"
4. Click "Install Now" and then "Activate"

= Manual Installation =

1. Download the plugin zip file
2. Extract the zip file
3. Upload the `smart-internal-linking-optimizer` folder to `/wp-content/plugins/`
4. Activate the plugin through the 'Plugins' menu in WordPress
5. Go to Link Optimizer in the admin menu to start using the plugin

== Frequently Asked Questions ==

= What is an orphaned post? =

An orphaned post is a post that has fewer internal links pointing to it than your configured minimum threshold. By default, posts with fewer than 3 internal links are considered orphaned.

= How does the keyword matching work? =

The plugin analyzes the content of your posts to extract important keywords. It then finds other posts that contain those keywords and suggests them as linking opportunities, with a relevance score based on keyword frequency and placement.

= Does this plugin automatically add links? =

No, the plugin provides suggestions and identifies issues, but you maintain full control. You need to manually add the suggested links to your content.

= Will this slow down my site? =

No. The plugin uses WordPress transient caching to store results, so scans are only run when you request them. It has no impact on your front-end site performance.

= Can I use this with custom post types? =

Yes! You can configure which post types to scan in the settings page.

= Does it work with page builders? =

Yes, it works with Elementor, Gutenberg, Classic Editor, and other page builders. It analyzes the final rendered content.

= Changelog ==

= 1.1.4 =
* Version submitted to the WordPress.org review team.

= 1.1.3 =
* Changed: Plugin name to "Smart Internal Linking Optimizer" for WordPress.org compliance
* Changed: Prefix from "ilo" to "smrtilo" (4+ characters required)
* Updated: All function, class, and variable names to match new prefix
* Updated: Plugin and Author URIs to navneet.cloud
* Note: All functionality remains exactly the same - only naming changes for compliance

= 1.1.2 =
* Fixed: JavaScript execution timing issues
* Fixed: Search auto-selection functionality
* Fixed: WordPress coding standards compliance
* Improved: Security with proper SQL preparation
* Improved: Database query caching
* Added: Search by post ID and title
* Added: Visual feedback for search results
* Added: Enter key support for quick submissions

= 1.1.1 =
* Added: Post ID display in dropdown for easier identification
* Added: Search functionality in link suggestions
* Improved: User interface with better visual feedback

= 1.0.0 =
* Initial release
* Orphaned post detection
* Smart keyword-based linking suggestions
* Configurable settings
* Performance caching
* Multi post type support

== Upgrade Notice ==

= 1.1.5 =
Maintenance release: cleaner uninstall and coding-standards fixes. Safe for all users.

== Development ==

This plugin follows WordPress coding standards and best practices:

* Object-oriented architecture
* Proper sanitization and escaping
* Nonce verification for security
* Transient caching for performance
* Internationalization ready
* PHPCS compliant code
