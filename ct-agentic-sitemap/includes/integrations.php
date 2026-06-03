<?php
/**
 * Third-party plugin integrations.
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

/**
 * Inject the agentic sitemap into Yoast's sitemap_index.xml.
 */
add_filter( 'wpseo_sitemap_index', function( $index ) {
	$loc     = esc_url( agentic_sitemap_get_site_url( '/sitemap_agentic_discovery.xml' ) );
	$lastmod = gmdate( 'c' );
	$index  .= "<sitemap><loc>{$loc}</loc><lastmod>{$lastmod}</lastmod></sitemap>\n";
	return $index;
} );
