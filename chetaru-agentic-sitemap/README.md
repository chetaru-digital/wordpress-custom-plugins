# Agentic Sitemap Plugin

**Version:** 1.0.0  
**Author:** Chetaru Team  
**License:** GPL-2.0+  
**Text Domain:** chetaru-agentic-sitemap

## Overview

A WordPress plugin that serves AI and LLM discovery files (llms.txt, llms-full.txt, agents.md, and an XML sitemap) from any WordPress site. All content and behavior is controlled via a Settings page in the WordPress admin (`Settings > Agentic Sitemap`).

The plugin automatically suppresses Yoast SEO's own discovery files (when enabled) to prevent conflicts and allow for fully customized versions.

## Plugin Structure

```
chetaru-agentic-sitemap/
├── chetaru-agentic-sitemap.php       Main entry point (rewrite rules, serve logic, Yoast integration)
├── includes/
│   └── settings.php                  WP Settings API admin page (forms, fields, sanitization)
├── templates/
│   ├── agents-md.php                 Markdown guide for AI agents (REST endpoints, examples, guidelines)
│   ├── llms-txt.php                  Brief site overview (description, products, industries, links)
│   ├── llms-full-txt.php             Detailed site info (all pages, products, latest posts, REST list)
│   └── sitemap-agentic-discovery.php XML sitemap indexing the 3 discovery files
└── README.md                         This file
```

## Discovery Endpoints

The plugin registers four custom endpoints using WordPress rewrite rules:

| URL | Query Var | Content-Type | Template | Purpose |
|-----|-----------|--------------|----------|---------|
| `/sitemap_agentic_discovery.xml` | `sitemap` | `application/xml` | `sitemap-agentic-discovery.php` | XML sitemap for discovery file discovery |
| `/llms.txt` | `llms` | `text/plain` | `llms-txt.php` | Concise site summary for LLMs |
| `/llms-full.txt` | `llms-full` | `text/plain` | `llms-full-txt.php` | Detailed site info for LLM training |
| `/agents.md` | `agents` | `text/markdown` | `agents-md.php` | Markdown spec for AI agents |

All endpoints:
- Are cached client-side for 1 hour (`Cache-Control: max-age=3600`)
- Support both trailing-slash and non-trailing-slash variants
- Use `agentic_sitemap_get_site_url()` to build URLs from the live HTTP host (not the database `siteurl` option), which is critical for staging environments

## Constants & Functions

**Plugin Constants:**
```php
AGENTIC_SITEMAP_DIR       // Absolute filesystem path to plugin directory
AGENTIC_SITEMAP_URL       // Web-accessible URL to plugin directory
AGENTIC_SITEMAP_VERSION   // Plugin version string ('1.0.0')
```

**Public Functions:**
- `agentic_sitemap_get_site_url($path = '')` — Builds a full URL from the current HTTP request domain + optional path. Always used instead of `get_site_url()` to ensure staging environments get the live domain.

## WordPress Hooks

**Rewrite Rules & Query Vars:**
- `init` (priority 10) → `agentic_sitemap_rewrites()` — Registers 8 rewrite rules (4 endpoints × 2 variants for trailing slashes)
- `query_vars` filter → Adds custom `agentic_sitemap` query variable

**Request Serving:**
- `template_redirect` (priority 1) → `agentic_sitemap_serve()` — Intercepts requests with `agentic_sitemap` query var, sets Content-Type header, includes the appropriate template, and exits

**Admin Registration:**
- `admin_init` (priority 10) → `agentic_sitemap_admin_init()` — Registers settings, sections, and fields
- `admin_menu` (priority 10) → `agentic_sitemap_admin_menu()` — Adds "Agentic Sitemap" page under Settings

**Plugin Lifecycle:**
- `register_activation_hook` → Calls rewrite rule registration + `flush_rewrite_rules()`
- `register_deactivation_hook` → Calls `flush_rewrite_rules()`

**Yoast SEO Integration:**
- Applied at plugin load time (outside hooks): if `disable_yoast` option is not set or is true, applies `wpseo_disable_llms_txt` and `wpseo_disable_agents_md` filters at priority 999

## Settings

All settings are stored in `wp_options` under the key `agentic_sitemap_options` as a serialized array. Each setting can be managed via the admin page (`Settings > Agentic Sitemap`).

| Setting Key | Type | Default | Field Type | Description |
|-------------|------|---------|-----------|-------------|
| `about_text` | string | empty | textarea | Company description and overview (appears in llms.txt) |
| `contact_email` | string | empty | email input | Contact email for AI agents (included in all files) |
| `industries_text` | string | empty | textarea | Industries served (comma-separated or line-break separated; appears in llms.txt) |
| `blog_slug` | string | `blog` | text input | URL slug for blog archive (e.g., `/blog/` or `/news/`) |
| `products_slug` | string | `product` | text input | URL slug for products archive (default matches WooCommerce) |
| `products_post_type` | string | `product` | text input | WordPress post type for products (default: `product` for WooCommerce; use custom CPT slug if needed) |
| `enable_products` | boolean | `1` (checked) | checkbox | Include product listings in discovery files |
| `disable_yoast` | boolean | `1` (checked) | checkbox | Suppress Yoast SEO's llms.txt and agents.md (allows this plugin's versions to be served) |
| `enable_wpml` | boolean | `0` (unchecked) | checkbox | Filter discovery files to default language and list all WPML languages (only shown if WPML is active) |

**Sanitization:**
- `about_text` → `wp_kses_post()` (allows safe HTML)
- `contact_email` → `sanitize_email()`
- `industries_text` → `sanitize_textarea_field()`
- `blog_slug`, `products_slug`, `products_post_type` → `sanitize_key()`
- `enable_products`, `disable_yoast`, `enable_wpml` → boolean (0 or 1)

## Admin Page Features

The admin page is located at **Settings > Agentic Sitemap** and includes:

1. **Current Domain Display** — Shows the live HTTP host being used (critical for staging verification)
2. **Discovery Files Table** — Lists all 4 endpoints with direct "View" buttons to test them
3. **Site Statistics** — Counts of published pages, posts, products, and active languages (if WPML is enabled)
4. **Settings Form** — All settings with descriptions and field types (includes WPML toggle if WPML is active)
5. **Rewrite Rules Manager** — Manual "Flush Rewrite Rules" button with nonce verification (useful if endpoints return 404)
6. **REST API Endpoint List** — Shows read-only endpoints available to AI agents
7. **How-to Instructions** — Quick step-by-step guide for using the plugin

## What Each Template Serves

### sitemap-agentic-discovery.php
Minimal XML sitemap with three entries pointing to the discovery files:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>https://example.com/llms.txt</loc>
    <changefreq>weekly</changefreq>
  </url>
  <url>
    <loc>https://example.com/llms-full.txt</loc>
    <changefreq>weekly</changefreq>
  </url>
  <url>
    <loc>https://example.com/agents.md</loc>
    <changefreq>weekly</changefreq>
  </url>
</urlset>
```

### llms-txt.php
Concise plain-text format (~500–1000 words) including:
- Site name and tagline
- Brief description (from `about_text` setting)
- Product list (if `enable_products` is true) with titles and excerpts
- Industries served (from `industries_text` setting)
- Browse links: home, blog, products, REST API
- Contact email

### llms-full-txt.php
Detailed plain-text format including:
- Site name and tagline
- All published pages (title + URL)
- All published products (if enabled) with titles, excerpts, URLs
- Latest 10 published blog posts with publish dates and URLs
- Complete REST API endpoint list with example usage
- Contact email

### agents-md.php
Markdown guide for AI agents, including:
- Heading: "Interacting with [Site Name]"
- REST API endpoints with example cURL/JavaScript requests
- Query parameters table (pagination, search, filters)
- Do/Don't guidelines for agent behavior
- HTTP error response codes and meanings
- Contact information for issues or questions

## Yoast SEO Integration

When the `disable_yoast` setting is enabled (default), the plugin applies two filters at plugin load time:
```php
add_filter( 'wpseo_disable_llms_txt', '__return_true', 999 );
add_filter( 'wpseo_disable_agents_md', '__return_true', 999 );
```

This prevents Yoast SEO from serving its own llms.txt and agents.md endpoints, allowing this plugin's custom versions to be served instead. The high priority (999) ensures these filters run after Yoast's own initialization.

**To use Yoast's versions instead:**
1. Go to `Settings > Agentic Sitemap`
2. Uncheck "Override Yoast SEO Discovery Files"
3. Click "Save Changes"
4. Flush rewrite rules if needed

## WPML Multilanguage Support

If you use [WPML](https://wpml.org/) for multilingual content, the plugin includes optional language filtering:

### Enabling WPML Support

1. Install and activate WPML
2. Go to `Settings > Agentic Sitemap`
3. Check **"WPML Multilanguage Support"** (only appears when WPML is active)
4. Click "Save Changes"

### What Happens When WPML Support Is Enabled

- **Content Filtering:** All discovery files (`llms.txt`, `llms-full.txt`) automatically filter content to show only items in your site's **default language** (prevents language mixing in AI-generated output)
- **Language Label:** The hardcoded `Language: English` line is replaced with the actual default language name (e.g., "Spanish", "French")
- **Available Languages Section:** The `llms-full.txt` file includes a new `## Available Languages` section listing all active WPML languages with direct links to their home pages
- **Admin Stats:** The Site Statistics table displays the count of active WPML languages

### Example Output (with WPML enabled for English + Spanish + French)

In `llms-full.txt`:
```
## Available Languages

- English (en): https://example.com/en/
- Español (es): https://example.com/es/
- Français (fr): https://example.com/fr/
```

### How It Works

- The plugin uses WPML's `wpml_switch_language` action to temporarily switch the query context to the default language before fetching pages, products, and blog posts
- Content is filtered at query time, ensuring only items marked as the default language are included
- Language filtering only applies to the discovery files; the rest of your site is unaffected
- When WPML support is **disabled**, all content from all languages is returned (pre-1.1.0 behavior)

## Troubleshooting

### Discovery URLs return 404
- **Cause:** Rewrite rules not registered
- **Solution:** Go to `Settings > Agentic Sitemap` and click "Flush Rewrite Rules"
- **Alternative:** Deactivate and reactivate the plugin (triggers activation hooks)

### Wrong domain shown in discovery files
- **Cause:** Not actually a problem — the plugin always uses the live HTTP host from the request, not the stored `siteurl` option
- **Verification:** Check the admin page (`Settings > Agentic Sitemap`) — it displays the current domain at the top
- **Staging environments:** This behavior is intentional; the plugin will show the staging domain to AI agents

### Yoast SEO still serving its own files
- **Cause:** `disable_yoast` setting is unchecked
- **Solution:** Go to `Settings > Agentic Sitemap`, check "Override Yoast SEO Discovery Files", and save

### Products not showing in discovery files
- **Cause:** `enable_products` is unchecked, or the product post type slug is wrong
- **Solution:** Check `enable_products` is checked, and verify `products_post_type` matches your CPT slug (default: `product`)

### Discovery files show mixed languages (WPML site)
- **Cause:** `enable_wpml` is unchecked on a WPML site
- **Solution:** Go to `Settings > Agentic Sitemap`, check "WPML Multilanguage Support", and save
- **Note:** When enabled, discovery files will only show content from your site's default language, preventing language mixing in AI responses

### WPML setting doesn't appear in Settings
- **Cause:** WPML is not installed or activated
- **Solution:** Install and activate WPML; the setting will appear once WPML is active

## How to Extend

### Add a New Discovery Endpoint
1. Add rewrite rule in `agentic_sitemap_rewrites()` (chetaru-agentic-sitemap.php):
   ```php
   add_rewrite_rule( '^custom\.txt$', 'index.php?agentic_sitemap=custom', 'top' );
   ```
2. Add query var value mapping in `agentic_sitemap_serve()`:
   ```php
   'custom' => [ 'text/plain; charset=UTF-8', $dir . 'custom-txt.php' ],
   ```
3. Create template file: `templates/custom-txt.php`

### Add a New Setting
1. Add setting field in `includes/settings.php`:
   ```php
   add_settings_field( 'my_field_id', 'My Field Label', 'my_field_callback', 'agentic_sitemap_settings', 'agentic_sitemap_main' );
   ```
2. Create field callback function (with output sanitization via `esc_attr()`, `esc_textarea()`, etc.)
3. Add sanitization rule in `agentic_sitemap_sanitize_options()`:
   ```php
   $sanitized['my_field'] = isset( $options['my_field'] ) ? sanitize_function( $options['my_field'] ) : '';
   ```
4. Retrieve in templates: `$options = get_option( 'agentic_sitemap_options' ); echo $options['my_field'];`

## Deployment Notes

- **First activation:** The plugin automatically flushes rewrite rules on activation
- **Staging/production:** Use the live domain, not the database `siteurl` — the plugin handles this correctly
- **Yoast SEO:** By default, this plugin's versions take precedence; to use Yoast's, uncheck the override setting
- **Cache headers:** All discovery files are cached for 1 hour; manual changes require waiting or clearing the cache
- **REST API:** The plugin serves information about WordPress REST endpoints but does not modify authentication or permissions

---

*For questions or contributions, contact Chetaru Team at alok@chetaru.com*
