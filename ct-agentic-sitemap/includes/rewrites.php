<?php
/**
 * Rewrite rules, query vars, and file serving for agentic discovery endpoints.
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build a full URL on the site's configured home URL.
 *
 * The request's Host header is attacker-controlled (host-header injection / cache poisoning),
 * so it is only used when it is explicitly allowed. Staging domains that differ from the
 * database URL can be allowed with the `agentic_sitemap_allowed_hosts` filter.
 */
function agentic_sitemap_get_site_url( $path = '' ) {
	$path = (string) $path;
	$url  = untrailingslashit( home_url() ) . $path;

	$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
	// qa-ignore: Host header is only used below if it is on the allow-list.
	$req_host  = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
	$allowed   = array_map( 'strtolower', (array) apply_filters( 'agentic_sitemap_allowed_hosts', array( $home_host ) ) );

	if ( '' !== $req_host && $req_host !== $home_host && in_array( $req_host, $allowed, true ) ) {
		$url = ( is_ssl() ? 'https' : 'http' ) . '://' . $req_host . $path;
	}

	return $url;
}

/**
 * Register rewrite rules for agentic discovery feeds.
 */
function agentic_sitemap_rewrites() {
	add_rewrite_rule( '^sitemap_agentic_discovery\.xml$', 'index.php?agentic_sitemap=sitemap', 'top' );
	add_rewrite_rule( '^llms\.txt$', 'index.php?agentic_sitemap=llms', 'top' );
	add_rewrite_rule( '^llms-full\.txt$', 'index.php?agentic_sitemap=llms-full', 'top' );
	add_rewrite_rule( '^agents\.md$', 'index.php?agentic_sitemap=agents', 'top' );
	// Trailing-slash variants (WordPress canonical redirect)
	add_rewrite_rule( '^sitemap_agentic_discovery\.xml/$', 'index.php?agentic_sitemap=sitemap', 'top' );
	add_rewrite_rule( '^llms\.txt/$', 'index.php?agentic_sitemap=llms', 'top' );
	add_rewrite_rule( '^llms-full\.txt/$', 'index.php?agentic_sitemap=llms-full', 'top' );
	add_rewrite_rule( '^agents\.md/$', 'index.php?agentic_sitemap=agents', 'top' );
}
add_action( 'init', 'agentic_sitemap_rewrites' );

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
		'sitemap'   => [ 'application/xml; charset=UTF-8', $dir . 'sitemap-agentic-discovery.php' ],
		'llms'      => [ 'text/plain; charset=UTF-8', $dir . 'llms-txt.php' ],
		'llms-full' => [ 'text/plain; charset=UTF-8', $dir . 'llms-full-txt.php' ],
		'agents'    => [ 'text/markdown; charset=UTF-8', $dir . 'agents-md.php' ],
	];

	if ( ! isset( $map[ $type ] ) ) {
		return;
	}

	header( 'Content-Type: ' . $map[ $type ][0] );
	header( 'Cache-Control: max-age=3600' );
	header( 'X-Content-Type-Options: nosniff' );

	// Owner-written content (Settings > Agentic Sitemap > File Content) wins over the template.
	$custom = agentic_sitemap_get_custom_content( $type );
	if ( null !== $custom ) {
		echo $custom; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- served as text/plain or text/markdown with nosniff.
		exit;
	}

	include $map[ $type ][1];
	exit;
}
add_action( 'template_redirect', 'agentic_sitemap_serve', 1 );
