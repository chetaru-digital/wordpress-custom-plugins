<?php
/**
 * Agentic Discovery Sitemap
 * Indexes the three companion discovery files for LLMs and AI agents.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc><?php echo esc_url( agentic_sitemap_get_site_url( '/llms.txt' ) ); ?></loc>
    <changefreq>weekly</changefreq>
  </url>
  <url>
    <loc><?php echo esc_url( agentic_sitemap_get_site_url( '/llms-full.txt' ) ); ?></loc>
    <changefreq>weekly</changefreq>
  </url>
  <url>
    <loc><?php echo esc_url( agentic_sitemap_get_site_url( '/agents.md' ) ); ?></loc>
    <changefreq>weekly</changefreq>
  </url>
</urlset>
