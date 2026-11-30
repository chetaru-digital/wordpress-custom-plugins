<?php
/**
 * Plugin Name:  Remove Comments
 * Plugin URI:   https://www.chetaru.com/
 * Description:  Fully disables comments site-wide — no forms, no feeds, no admin UI.
 * Version:      1.2.0
 * Update URI:   https://github.com/chetaru-digital/wordpress-custom-plugins
 * Author:       Chetaru Team
 * Author URI:   https://www.chetaru.com/
 * License:      GPL-2.0-or-later
 * Text Domain:  ct-remove-comments
 * Requires at least: 5.9
 * Tested up to: 7.1
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

// Dashboard updates from GitHub releases (this plugin is not on WordPress.org).
require_once __DIR__ . '/includes/class-chetaru-plugin-updater.php';
Chetaru_Plugin_Updater::register( __FILE__ );

require_once __DIR__ . '/includes/frontend.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/filters.php';

add_action( 'plugins_loaded', 'chetaru_rc_bootstrap' );

function chetaru_rc_bootstrap() {
	// Block direct POST to wp-comments-post.php before anything else runs.
	add_action( 'init', 'chetaru_rc_block_comment_post', 1 );

	// Strip comment/trackback support from every post type.
	add_action( 'init', 'chetaru_rc_disable_comment_support', 100 );

	// Admin UI cleanup.
	add_action( 'admin_menu',                 'chetaru_rc_admin_menu',               999 );
	add_action( 'wp_before_admin_bar_render', 'chetaru_rc_admin_bar',                999 );
	add_action( 'add_meta_boxes',             'chetaru_rc_remove_meta_boxes',        999 );
	add_action( 'wp_dashboard_setup',         'chetaru_rc_remove_dashboard_widget',  10  );
	add_action( 'admin_init',                 'chetaru_rc_block_comment_screens',    1   );
	add_action( 'widgets_init',               'chetaru_rc_unregister_widgets',       99  );

	// Frontend: kill feeds and comment styles.
	add_action( 'template_redirect', 'chetaru_rc_remove_comment_feeds', 1  );
	add_action( 'wp_print_styles',   'chetaru_rc_remove_comment_css',   10 );

	// Filters that guarantee zero comments reach any template.
	add_filter( 'comments_open',  'chetaru_rc_filter_comments_open',  20, 2 );
	add_filter( 'pings_open',     'chetaru_rc_filter_pings_open',     20, 2 );
	add_filter( 'comments_array', 'chetaru_rc_filter_comments_array', 20, 2 );
	add_filter( 'get_comments_number', 'chetaru_rc_filter_comments_number', 20, 2 );
	add_filter( 'comments_pre_query', 'chetaru_rc_filter_comments_pre_query', 10, 2 );

	// Close the remaining comment/pingback surfaces: REST API, XML-RPC, headers, feed links.
	add_filter( 'rest_endpoints', 'chetaru_rc_filter_rest_endpoints' );
	add_filter( 'xmlrpc_methods', 'chetaru_rc_filter_xmlrpc_methods' );
	add_filter( 'wp_headers', 'chetaru_rc_filter_headers' );
	add_filter( 'feed_links_show_comments_feed', '__return_false' );
}
