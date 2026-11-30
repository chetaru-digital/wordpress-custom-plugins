<?php
/**
 * Plugin Name: Sitemap Page
 * Plugin URI:  https://www.chetaru.com/
 * Description: Add an HTML sitemap on any page or post using the shortcode [ct_sitemap_page]
 * Version:     1.1.0
 * Update URI:  https://github.com/chetaru-digital/wordpress-custom-plugins
 * Author:      Chetaru Team
 * Author URI:  https://www.chetaru.com/
 * Text Domain: ct-sitemap-page
 * Domain Path: /languages
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 7.1
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Dashboard updates from GitHub releases (this plugin is not on WordPress.org).
require_once __DIR__ . '/includes/class-chetaru-plugin-updater.php';
Chetaru_Plugin_Updater::register( __FILE__ );

define( 'WFSP_VERSION',     '1.1.0' );
define( 'WFSP_PLUGIN_NAME', 'chetaru_sitemap_page' );
define( 'WFSP_PLUGIN_FILE', __FILE__ );
define( 'WFSP_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'WFSP_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );

require_once WFSP_PLUGIN_DIR . 'includes/sanitizers.php';
require_once WFSP_PLUGIN_DIR . 'includes/lifecycle.php';
require_once WFSP_PLUGIN_DIR . 'includes/admin.php';
require_once WFSP_PLUGIN_DIR . 'includes/renderers.php';
require_once WFSP_PLUGIN_DIR . 'includes/shortcode.php';
