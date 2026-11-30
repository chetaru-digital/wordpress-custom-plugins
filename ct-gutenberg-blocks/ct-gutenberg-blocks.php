<?php
/**
 * Plugin Name:       Gutenberg Blocks by Chetaru
 * Plugin URI:        https://www.chetaru.com/
 * Description:       Lightweight Gutenberg block library — hero, section, CTA, buttons, testimonials, FAQ accordion, tabs, pricing, counters, team, post grid, breadcrumbs, table of contents and more. Loads only the assets of the blocks used on a page.
 * Version:           1.1.0
 * Update URI:        https://github.com/chetaru-digital/wordpress-custom-plugins
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Tested up to:      7.1
 * Author:            Chetaru Team
 * Author URI:        https://www.chetaru.com/
 * License:           GPL-2.0-or-later
 * Text Domain:       ct-gutenberg-blocks
 */

defined( 'ABSPATH' ) || exit;

// Dashboard updates from GitHub releases (this plugin is not on WordPress.org).
require_once __DIR__ . '/includes/class-chetaru-plugin-updater.php';
Chetaru_Plugin_Updater::register( __FILE__ );

define( 'CHETARU_GB_VERSION', '1.1.0' );
define( 'CHETARU_GB_FILE', __FILE__ );
define( 'CHETARU_GB_DIR', __DIR__ );
define( 'CHETARU_GB_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/assets.php';
require_once __DIR__ . '/includes/register.php';
require_once __DIR__ . '/includes/toc.php';
require_once __DIR__ . '/includes/breadcrumbs.php';

add_action( 'plugins_loaded', 'chetaru_gb_bootstrap' );

function chetaru_gb_bootstrap() {
	// Assets must be registered before blocks, because block.json files reference the handles.
	add_action( 'init', 'chetaru_gb_register_assets', 5 );
	add_action( 'init', 'chetaru_gb_register_blocks', 10 );

	add_filter( 'block_categories_all', 'chetaru_gb_block_category' );

	// Per-block, on-demand frontend assets.
	add_action( 'wp_enqueue_scripts', 'chetaru_gb_enqueue_detected_assets' );
	add_filter( 'render_block', 'chetaru_gb_enqueue_on_render', 10, 2 );

	// Editor-only UI helpers.
	add_action( 'enqueue_block_editor_assets', 'chetaru_gb_editor_assets' );

	// Table of contents: anchor headings + fill TOC placeholders (after blocks & shortcodes).
	add_filter( 'the_content', 'chetaru_gb_toc_fill', 20 );

	// Settings page.
	add_action( 'admin_menu', 'chetaru_gb_settings_menu' );
	add_action( 'admin_init', 'chetaru_gb_settings_init' );
	add_filter( 'plugin_action_links_' . plugin_basename( CHETARU_GB_FILE ), 'chetaru_gb_settings_link' );
}
