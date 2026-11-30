<?php
/**
 * LLM Discovery File (Brief)
 * Quick site overview for language models and AI agents.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plain-text output (text/plain or text/markdown + nosniff, see includes/rewrites.php): HTML escaping does not apply.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

$site_name      = get_bloginfo( 'name' );
$site_desc      = get_bloginfo( 'description' );
$site_url       = agentic_sitemap_get_site_url();
$options        = get_option( 'agentic_sitemap_options', [] );
$about_text     = isset( $options['about_text'] ) ? $options['about_text'] : '';
$contact_email  = isset( $options['contact_email'] ) ? $options['contact_email'] : '';
$industries     = isset( $options['industries_text'] ) ? $options['industries_text'] : '';
$blog_slug      = isset( $options['blog_slug'] ) ? $options['blog_slug'] : 'blog';
$products_slug  = isset( $options['products_slug'] ) ? $options['products_slug'] : 'product';
$products_type  = isset( $options['products_post_type'] ) ? $options['products_post_type'] : 'product';
$enable_products = isset( $options['enable_products'] ) ? $options['enable_products'] : 1;
$enable_wpml     = isset( $options['enable_wpml'] ) ? $options['enable_wpml'] : 0;
$default_lang    = ( $enable_wpml && function_exists( 'apply_filters' ) ) ? apply_filters( 'wpml_default_language', null ) : null;
$current_lang    = null;

echo "# {$site_name}\n\n";

if ( ! empty( $site_desc ) ) {
	echo "> {$site_desc}\n\n";
}

echo "{$site_name} is a website at {$site_url}.\n\n";

if ( ! empty( $about_text ) ) {
	echo "## About\n\n";
	echo wp_strip_all_tags( $about_text ) . "\n\n";
}

if ( $enable_products ) {
	echo "## Products\n\n";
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
			$excerpt = get_the_excerpt( $product );
			echo "- " . esc_html( $product->post_title );
			if ( ! empty( $excerpt ) ) {
				echo ": " . esc_html( $excerpt );
			}
			echo "\n";
		}
	} else {
		echo "No products published.\n";
	}
	echo "\n";
}

if ( ! empty( $industries ) ) {
	echo "## Industries Served\n\n";
	echo wp_strip_all_tags( $industries ) . "\n\n";
}

echo "## Browse\n\n";
echo "- Home: {$site_url}\n";
echo "- Blog: " . esc_url( agentic_sitemap_get_site_url( '/' . $blog_slug ) ) . "\n";
echo "- Products: " . esc_url( agentic_sitemap_get_site_url( '/' . $products_slug ) ) . "\n";
echo "- REST API: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2' ) ) . "\n";
echo "- Search: {$site_url}?s={query}\n\n";

echo "## Site Information\n\n";
echo "- Site name: {$site_name}\n";
echo "- Website: {$site_url}\n";
if ( ! empty( $contact_email ) ) {
	echo "- Contact: {$contact_email}\n";
}
$lang_label = 'English';
if ( $enable_wpml && $default_lang && function_exists( 'icl_get_languages' ) ) {
	$wpml_langs = icl_get_languages( 'skip_missing=0' );
	if ( is_array( $wpml_langs ) && isset( $wpml_langs[ $default_lang ] ) ) {
		$lang_label = $wpml_langs[ $default_lang ]['native_name'];
	}
}
echo "- Language: {$lang_label}\n\n";

echo "## For AI Agents & Developers\n\n";
echo "This site supports programmatic access for AI agents and developers.\n\n";
echo "- Agent instructions: " . esc_url( agentic_sitemap_get_site_url( '/agents.md' ) ) . "\n";
echo "- Full site info: " . esc_url( agentic_sitemap_get_site_url( '/llms-full.txt' ) ) . "\n";
echo "- REST API reference: " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2' ) ) . "\n";
echo "- Sitemap: " . esc_url( agentic_sitemap_get_site_url( '/sitemap_index.xml' ) ) . "\n\n";

echo "## Platform\n\n";
echo "This site is powered by WordPress (https://www.wordpress.org).\n";
echo "Learn more: https://wordpress.org\n";
?>
