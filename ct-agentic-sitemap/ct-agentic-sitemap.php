<?php
/**
 * Plugin Name: Agentic Sitemap
 * Plugin URI: https://www.chetaru.com/
 * Description: Serve AI/LLM discovery files (llms.txt, agents.md, sitemap) from any WordPress site with a configurable settings page.
 * Version: 1.3.1
 * Update URI: https://github.com/chetaru-digital/wordpress-custom-plugins
 * Author: Chetaru Team
 * Author URI: https://www.chetaru.com/
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ct-agentic-sitemap
 * Domain Path: /languages
 * Requires at least: 5.9
 * Tested up to: 7.1
 * Requires PHP: 7.4
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

// Dashboard updates from GitHub releases (this plugin is not on WordPress.org).
require_once __DIR__ . '/includes/class-chetaru-plugin-updater.php';
Chetaru_Plugin_Updater::register( __FILE__ );

define( 'AGENTIC_SITEMAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGENTIC_SITEMAP_URL', plugin_dir_url( __FILE__ ) );
define( 'AGENTIC_SITEMAP_VERSION', '1.3.1' );

require_once AGENTIC_SITEMAP_DIR . 'includes/settings.php';
require_once AGENTIC_SITEMAP_DIR . 'includes/custom-content.php';
require_once AGENTIC_SITEMAP_DIR . 'includes/rewrites.php';
require_once AGENTIC_SITEMAP_DIR . 'includes/integrations.php';

/**
 * Add a "Settings" link next to Deactivate on the Plugins screen.
 */
function agentic_sitemap_action_links( $links ) {
	$settings = '<a href="' . esc_url( admin_url( 'options-general.php?page=agentic-sitemap' ) ) . '">' . esc_html__( 'Settings', 'ct-agentic-sitemap' ) . '</a>';
	array_unshift( $links, $settings );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'agentic_sitemap_action_links' );

function agentic_sitemap_activate() {
	agentic_sitemap_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'agentic_sitemap_activate' );

function agentic_sitemap_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'agentic_sitemap_deactivate' );
