<?php
/**
 * Plugin Name: Agentic Sitemap
 * Plugin URI: https://www.chetaru.com/
 * Description: Serve AI/LLM discovery files (llms.txt, agents.md, sitemap) from any WordPress site with a configurable settings page.
 * Version: 1.0.0
 * Author: Chetaru Team
 * Author URI: https://www.chetaru.com/
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: ct-agentic-sitemap
 * Domain Path: /languages
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

define( 'AGENTIC_SITEMAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGENTIC_SITEMAP_URL', plugin_dir_url( __FILE__ ) );
define( 'AGENTIC_SITEMAP_VERSION', '1.0.0' );

require_once AGENTIC_SITEMAP_DIR . 'includes/settings.php';
require_once AGENTIC_SITEMAP_DIR . 'includes/rewrites.php';
require_once AGENTIC_SITEMAP_DIR . 'includes/integrations.php';

function agentic_sitemap_activate() {
	agentic_sitemap_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'agentic_sitemap_activate' );

function agentic_sitemap_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'agentic_sitemap_deactivate' );
