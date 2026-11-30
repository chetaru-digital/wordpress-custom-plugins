<?php
/**
 * LLM Discovery File (Detailed)
 * Full site information with dynamic content listing for AI agents.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plain-text output (text/plain or text/markdown + nosniff, see includes/rewrites.php): HTML escaping does not apply.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

// Helper to get post/page URL with current domain
function agentic_sitemap_get_post_url( $post_id ) {
	$permalink = get_permalink( $post_id );
	if ( ! $permalink ) {
		return '';
	}
	// Extract path from permalink and rebuild with current domain
	$url_parts = wp_parse_url( $permalink );
	$path      = isset( $url_parts['path'] ) ? $url_parts['path'] : '';
	$query     = isset( $url_parts['query'] ) ? '?' . $url_parts['query'] : '';
	return agentic_sitemap_get_site_url() . $path . $query;
}

$site_name      = get_bloginfo( 'name' );
$site_desc      = get_bloginfo( 'description' );
$site_url       = agentic_sitemap_get_site_url();
$options        = get_option( 'agentic_sitemap_options', [] );
$contact_email  = isset( $options['contact_email'] ) ? $options['contact_email'] : '';
$blog_slug      = isset( $options['blog_slug'] ) ? $options['blog_slug'] : 'blog';
$products_slug  = isset( $options['products_slug'] ) ? $options['products_slug'] : 'product';
$products_type  = isset( $options['products_post_type'] ) ? $options['products_post_type'] : 'product';
$enable_products = isset( $options['enable_products'] ) ? $options['enable_products'] : 1;
$enable_wpml     = isset( $options['enable_wpml'] ) ? $options['enable_wpml'] : 0;
$default_lang    = ( $enable_wpml && function_exists( 'apply_filters' ) ) ? apply_filters( 'wpml_default_language', null ) : null;

echo "# {$site_name}\n\n";

if ( ! empty( $site_desc ) ) {
	echo "> {$site_desc}\n\n";
}

echo "{$site_name} is a website at {$site_url}.\n\n";

echo "## Browse\n\n";
echo "- Home: {$site_url}\n";
echo "- Blog: " . esc_url( agentic_sitemap_get_site_url( '/' . $blog_slug ) ) . "\n";
echo "- All blog posts: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/posts' ) ) . "\n";
echo "- Products: " . esc_url( agentic_sitemap_get_site_url( '/' . $products_slug ) ) . "\n";
echo "- All products: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/' . $products_type ) ) . "\n";
echo "- Search: {$site_url}?s={query}\n";
echo "- REST Search: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/search?search={query}' ) ) . "\n\n";

echo "## Site Information\n\n";
echo "- Site name: {$site_name}\n";
echo "- Website: {$site_url}\n";
$lang_label = 'English';
if ( $enable_wpml && $default_lang && function_exists( 'icl_get_languages' ) ) {
	$wpml_langs = icl_get_languages( 'skip_missing=0' );
	if ( is_array( $wpml_langs ) && isset( $wpml_langs[ $default_lang ] ) ) {
		$lang_label = $wpml_langs[ $default_lang ]['native_name'];
	}
}
echo "- Language: {$lang_label}\n";
if ( ! empty( $contact_email ) ) {
	echo "- Contact email: {$contact_email}\n";
}
echo "\n";

echo "## Pages\n\n";
if ( $enable_wpml && $default_lang ) {
	do_action( 'wpml_switch_language', $default_lang );
}
$pages = get_pages( [
	'post_type'      => 'page',
	'posts_per_page' => -1,
	'orderby'        => 'title',
	'order'          => 'ASC',
	'post_status'    => 'publish',
] );
if ( $enable_wpml && $default_lang ) {
	do_action( 'wpml_switch_language', 'all' );
}

if ( ! empty( $pages ) ) {
	foreach ( $pages as $page ) {
		echo "- [" . esc_html( $page->post_title ) . "](" . esc_url( agentic_sitemap_get_post_url( $page->ID ) ) . ")\n";
	}
} else {
	echo "No pages published.\n";
}
echo "\n";

if ( $enable_products ) {
	echo "## Products (Custom Post Type)\n\n";
	if ( $enable_wpml && $default_lang ) {
		do_action( 'wpml_switch_language', $default_lang );
	}
	$products = get_posts( [
		'post_type'      => $products_type,
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'post_status'    => 'publish',
	] );
	if ( $enable_wpml && $default_lang ) {
		do_action( 'wpml_switch_language', 'all' );
	}

	if ( ! empty( $products ) ) {
		foreach ( $products as $product ) {
			echo "- [" . esc_html( $product->post_title ) . "](" . esc_url( agentic_sitemap_get_post_url( $product->ID ) ) . ")\n";
		}
	} else {
		echo "No products published.\n";
	}
	echo "\n";
}

echo "## Blog Posts\n\n";
if ( $enable_wpml && $default_lang ) {
	do_action( 'wpml_switch_language', $default_lang );
}
$posts = get_posts( [
	'post_type'      => 'post',
	'posts_per_page' => -1,
	'orderby'        => 'date',
	'order'          => 'DESC',
	'post_status'    => 'publish',
] );
if ( $enable_wpml && $default_lang ) {
	do_action( 'wpml_switch_language', 'all' );
}

if ( ! empty( $posts ) ) {
	echo "Total: " . count( $posts ) . " published posts\n";
	echo "Archive: " . esc_url( agentic_sitemap_get_site_url( '/' . $blog_slug ) ) . "\n\n";
	echo "Latest posts:\n";
	$latest = array_slice( $posts, 0, 10 );
	foreach ( $latest as $post ) {
		$date = get_the_date( 'Y-m-d', $post );
		echo "- [" . esc_html( $post->post_title ) . "](" . esc_url( agentic_sitemap_get_post_url( $post->ID ) ) . ") ({$date})\n";
	}
} else {
	echo "No blog posts published.\n";
}
echo "\n";

echo "## REST API\n\n";
echo "This site exposes WordPress REST API endpoints for programmatic access:\n\n";
echo "- Pages: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/pages' ) ) . "\n";
echo "- Posts: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/posts' ) ) . "\n";
echo "- Products: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/' . $products_type ) ) . "\n";
echo "- Search: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/search?search={query}' ) ) . "\n";
echo "- API Docs: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2' ) ) . "\n\n";

echo "## For Agents & Developers\n\n";
echo "- Agent instructions: " . esc_url( agentic_sitemap_get_site_url( '/agents.md' ) ) . "\n";
echo "- Brief overview: " . esc_url( agentic_sitemap_get_site_url( '/llms.txt' ) ) . "\n";
echo "- Sitemap: " . esc_url( agentic_sitemap_get_site_url( '/sitemap_index.xml' ) ) . "\n";
echo "- Discovery: " . esc_url( agentic_sitemap_get_site_url( '/sitemap_agentic_discovery.xml' ) ) . "\n\n";

if ( $enable_wpml && function_exists( 'icl_get_languages' ) ) {
	$langs = icl_get_languages( 'skip_missing=0' );
	if ( ! empty( $langs ) ) {
		echo "## Available Languages\n\n";
		foreach ( $langs as $lang ) {
			$lang_home = apply_filters( 'wpml_home_url', $site_url . '/' . $lang['language_code'] . '/', $lang['language_code'] );
			echo "- " . esc_html( $lang['native_name'] ) . " ({$lang['language_code']}): {$lang_home}\n";
		}
		echo "\n";
	}
}

echo "## Platform\n\n";
echo "This site is powered by WordPress (https://www.wordpress.org).\n";
echo "- WordPress.org: https://wordpress.org\n";
echo "- Developer docs: https://developer.wordpress.org\n";
echo "- REST API docs: https://developer.wordpress.org/rest-api\n";
?>
