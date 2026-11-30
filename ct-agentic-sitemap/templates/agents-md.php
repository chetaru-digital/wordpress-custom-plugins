<?php
/**
 * Agent Instructions
 * Markdown guide for AI agents on how to interact with this WordPress site.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plain-text output (text/plain or text/markdown + nosniff, see includes/rewrites.php): HTML escaping does not apply.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped

$site_name      = get_bloginfo( 'name' );
$site_url       = agentic_sitemap_get_site_url();
$options        = get_option( 'agentic_sitemap_options', [] );
$contact_email  = isset( $options['contact_email'] ) ? $options['contact_email'] : '';
$blog_slug      = isset( $options['blog_slug'] ) ? $options['blog_slug'] : 'blog';
$products_slug  = isset( $options['products_slug'] ) ? $options['products_slug'] : 'product';
$products_type  = isset( $options['products_post_type'] ) ? $options['products_post_type'] : 'product';

echo "# Agent Instructions — {$site_name}\n\n";
echo "This document describes how AI agents can interact with {$site_name} at {$site_url}.\n\n";

echo "## Discovery\n\n";
echo "Start by fetching the site's information files:\n\n";
echo "- GET " . esc_url( agentic_sitemap_get_site_url( '/llms.txt' ) ) . " — Quick site overview\n";
echo "- GET " . esc_url( agentic_sitemap_get_site_url( '/llms-full.txt' ) ) . " — Detailed info and content list\n";
echo "- GET " . esc_url( agentic_sitemap_get_site_url( '/sitemap_agentic_discovery.xml' ) ) . " — Discovery index\n\n";

echo "## REST API Access\n\n";
echo "This site exposes the WordPress REST API for programmatic access. No authentication required for read-only access.\n\n";

echo "### Pages\n\n";
echo "Get all published pages:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/pages' ) ) . "\n";
echo "```\n\n";

echo "Get a single page by ID:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/pages/{id}' ) ) . "\n";
echo "```\n\n";

echo "### Blog Posts\n\n";
echo "Get all published blog posts:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/posts' ) ) . "\n";
echo "```\n\n";

echo "Pagination (per_page, page):\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/posts?per_page=10&page=1' ) ) . "\n";
echo "```\n\n";

echo "Filter by author:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/posts?author={user_id}' ) ) . "\n";
echo "```\n\n";

echo "### Products (Custom Post Type)\n\n";
echo "Get all published products:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/' . $products_type ) ) . "\n";
echo "```\n\n";

echo "Pagination:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/' . $products_type . '?per_page=20&page=1' ) ) . "\n";
echo "```\n\n";

echo "### Search\n\n";
echo "Search across all content types:\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/search?search=keyword' ) ) . "\n";
echo "```\n\n";

echo "## Query Parameters\n\n";
echo "| Parameter | Values | Description |\n";
echo "|-----------|--------|-------------|\n";
echo "| `per_page` | 1-100 | Items per page (default: 10) |\n";
echo "| `page` | 1+ | Page number (default: 1) |\n";
echo "| `search` | string | Full-text search |\n";
echo "| `orderby` | date, title, relevance | Sort order |\n";
echo "| `order` | asc, desc | Ascending or descending |\n";
echo "| `_embed` | true | Include embedded content |\n\n";

echo "## Example Requests\n\n";
echo "### Get latest 5 blog posts\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/posts?per_page=5&orderby=date&order=desc' ) ) . "\n";
echo "```\n\n";

echo "### Search for content about 'bags'\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/search?search=bags' ) ) . "\n";
echo "```\n\n";

echo "### Get a page with embedded content\n";
echo "```\n";
echo "GET " . esc_url( agentic_sitemap_get_site_url( '/wp-json/wp/v2/pages/{id}?_embed' ) ) . "\n";
echo "```\n\n";

echo "## Content Types\n\n";
echo "- **Pages** (post_type: page) — Static content like About, Contact, etc.\n";
echo "- **Posts** (post_type: post) — Blog articles in " . esc_url( agentic_sitemap_get_site_url( '/' . $blog_slug ) ) . "\n";
echo "- **Products** (post_type: " . esc_html( $products_type ) . ") — Custom product listings\n\n";

echo "## Guidelines for Agents\n\n";
echo "### Do\n";
echo "- Respect rate limits. Cache responses when possible.\n";
echo "- Use search endpoints to find relevant content.\n";
echo "- Read `_embed` data to get related content (author, featured image, etc.)\n";
echo "- Set appropriate User-Agent headers identifying your agent.\n";
echo "- Check response headers for cache and rate limit info.\n\n";

echo "### Don't\n";
echo "- Submit forms or create/edit content without explicit user action.\n";
echo "- Hammer the API with rapid requests. Use pagination and caching.\n";
echo "- Extract contact information for unsolicited purposes.\n";
echo "- Ignore rate limit headers (429 responses).\n";
echo "- Assume query parameters are supported on all endpoints.\n\n";

echo "## Error Responses\n\n";
echo "| Status | Meaning |\n";
echo "|--------|----------|\n";
echo "| 200 | Success |\n";
echo "| 400 | Bad request / invalid parameter |\n";
echo "| 404 | Not found |\n";
echo "| 429 | Too many requests (rate limited) |\n";
echo "| 500 | Server error |\n\n";

echo "## Contact\n\n";
echo "For questions or to report issues:\n";
if ( ! empty( $contact_email ) ) {
	echo "- Email: {$contact_email}\n";
}
echo "- Website: {$site_url}\n\n";

echo "## API Documentation\n\n";
echo "For full WordPress REST API documentation, see:\n";
echo "- https://developer.wordpress.org/rest-api\n";
echo "- https://developer.wordpress.org/reference/classes/wp_rest_server\n\n";

echo "## Platform\n\n";
echo "This site is powered by WordPress, the world's most popular content management system.\n";
echo "- WordPress.org: https://wordpress.org\n";
echo "- Developer docs: https://developer.wordpress.org\n";
?>
