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
 * Text Domain: chetaru-agentic-sitemap
 * Domain Path: /languages
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

define( 'AGENTIC_SITEMAP_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGENTIC_SITEMAP_URL', plugin_dir_url( __FILE__ ) );
define( 'AGENTIC_SITEMAP_VERSION', '1.0.0' );

// Load settings module
require_once AGENTIC_SITEMAP_DIR . 'includes/settings.php';

/**
 * Build a full URL with the current request domain.
 * This handles staging environments where the DB URL differs from the actual request domain.
 */
function agentic_sitemap_get_site_url( $path = '' ) {
	$current_domain = ( isset( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http' ) . '://' . ( isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : $_SERVER['SERVER_NAME'] );
	return $current_domain . $path;
}

/**
 * Register rewrite rules for agentic discovery feeds.
 */
function agentic_sitemap_rewrites() {
	// Without trailing slash
	add_rewrite_rule( '^sitemap_agentic_discovery\.xml$', 'index.php?agentic_sitemap=sitemap', 'top' );
	add_rewrite_rule( '^llms\.txt$', 'index.php?agentic_sitemap=llms', 'top' );
	add_rewrite_rule( '^llms-full\.txt$', 'index.php?agentic_sitemap=llms-full', 'top' );
	add_rewrite_rule( '^agents\.md$', 'index.php?agentic_sitemap=agents', 'top' );
	// With trailing slash (WordPress canonical redirect variant)
	add_rewrite_rule( '^sitemap_agentic_discovery\.xml/$', 'index.php?agentic_sitemap=sitemap', 'top' );
	add_rewrite_rule( '^llms\.txt/$', 'index.php?agentic_sitemap=llms', 'top' );
	add_rewrite_rule( '^llms-full\.txt/$', 'index.php?agentic_sitemap=llms-full', 'top' );
	add_rewrite_rule( '^agents\.md/$', 'index.php?agentic_sitemap=agents', 'top' );
}
add_action( 'init', 'agentic_sitemap_rewrites' );

// Register custom query var
add_filter( 'query_vars', function( $vars ) {
	$vars[] = 'agentic_sitemap';
	return $vars;
} );

/**
 * Serve agentic discovery files (sitemap, llms.txt, agents.md).
 */
function agentic_sitemap_serve() {
	$type = get_query_var( 'agentic_sitemap' );
	if ( ! $type ) {
		return;
	}

	$dir = AGENTIC_SITEMAP_DIR . 'templates/';
	$map = [
		'sitemap'    => [ 'application/xml; charset=UTF-8', $dir . 'sitemap-agentic-discovery.php' ],
		'llms'       => [ 'text/plain; charset=UTF-8', $dir . 'llms-txt.php' ],
		'llms-full'  => [ 'text/plain; charset=UTF-8', $dir . 'llms-full-txt.php' ],
		'agents'     => [ 'text/markdown; charset=UTF-8', $dir . 'agents-md.php' ],
	];

	if ( ! isset( $map[ $type ] ) ) {
		return;
	}

	header( 'Content-Type: ' . $map[ $type ][0] );
	header( 'Cache-Control: max-age=3600' );
	include $map[ $type ][1];
	exit;
}
add_action( 'template_redirect', 'agentic_sitemap_serve', 1 );

/**
 * Inject agentic sitemap into Yoast sitemap_index.xml
 */
add_filter( 'wpseo_sitemap_index', function( $index ) {
	$loc     = esc_url( agentic_sitemap_get_site_url() . '/sitemap_agentic_discovery.xml' );
	$lastmod = gmdate( 'c' );
	$index  .= "<sitemap><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod></sitemap>\n";
	return $index;
} );

/**
 * Flush rewrite rules on plugin activation
 */
function agentic_sitemap_activate() {
	agentic_sitemap_rewrites();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'agentic_sitemap_activate' );

/**
 * Flush rewrite rules on plugin deactivation
 */
function agentic_sitemap_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'agentic_sitemap_deactivate' );
