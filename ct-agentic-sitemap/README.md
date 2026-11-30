# Agentic Sitemap Plugin

**Version:** 1.3.2  
**Author:** Chetaru Team  
**License:** GPL-2.0+  
**Text Domain:** ct-agentic-sitemap  
**Requires:** WordPress 5.9+, PHP 7.4+

## Overview

A WordPress plugin that serves AI and LLM discovery files (llms.txt, llms-full.txt, agents.md, and an XML sitemap) from any WordPress site. Content is configured on a Settings page in the WordPress admin (`Settings > Agentic Sitemap`).

If Yoast SEO is active, the plugin adds its discovery sitemap to Yoast's `sitemap_index.xml`.

## Plugin Structure

```
ct-agentic-sitemap/
├── ct-agentic-sitemap.php            Main entry point (constants, includes, activation/deactivation hooks)
├── uninstall.php                     Deletes the plugin's options when the plugin is deleted
├── includes/
│   ├── settings.php                  WP Settings API admin page (forms, fields, sanitization)
│   ├── custom-content.php            Auto/Custom mode per file, draft generation, rewrite + static-file checks
│   ├── rewrites.php                  Rewrite rules, query var, URL helper, file serving
│   ├── integrations.php              Third-party integrations (Yoast sitemap index)
│   └── class-chetaru-plugin-updater.php  Dashboard updates from GitHub (generated copy of shared/, don't edit)
├── templates/
│   ├── agents-md.php                 Markdown guide for AI agents (REST endpoints, examples, guidelines)
│   ├── llms-txt.php                  Brief site overview (description, products, industries, links)
│   ├── llms-full-txt.php             Detailed site info (all pages, products, latest posts, REST list)
│   └── sitemap-agentic-discovery.php XML sitemap indexing the 3 discovery files
└── README.md                         This file
```

## Upgrading from `chetaru-agentic-sitemap`

This plugin replaces the older `chetaru-agentic-sitemap` folder. The code is functionally the same, split into separate include files, with the text domain renamed to `ct-agentic-sitemap`.

Both versions declare the same function names and constants. **Never have both folders active at the same time** — WordPress will throw a fatal "cannot redeclare function" error.

To switch a site over:

1. Deactivate **Agentic Sitemap** (the `chetaru-agentic-sitemap` copy) in `Plugins`.
2. Delete the `wp-content/plugins/chetaru-agentic-sitemap/` folder.
3. Upload `ct-agentic-sitemap/` to `wp-content/plugins/`.
4. Activate the plugin. Activation flushes rewrite rules automatically.
5. Open `/llms.txt`, `/llms-full.txt`, `/agents.md` and `/sitemap_agentic_discovery.xml` to confirm they load.

Settings are kept: both versions store them in the same `agentic_sitemap_options` option, so nothing needs to be re-entered.

## Discovery Endpoints

The plugin registers four custom endpoints using WordPress rewrite rules:

| URL | Query Var | Content-Type | Template | Purpose |
|-----|-----------|--------------|----------|---------|
| `/sitemap_agentic_discovery.xml` | `sitemap` | `application/xml` | `sitemap-agentic-discovery.php` | XML sitemap listing the discovery files |
| `/llms.txt` | `llms` | `text/plain` | `llms-txt.php` | Concise site summary for LLMs |
| `/llms-full.txt` | `llms-full` | `text/plain` | `llms-full-txt.php` | Detailed site info for LLMs |
| `/agents.md` | `agents` | `text/markdown` | `agents-md.php` | Markdown spec for AI agents |

All endpoints:
- Send `Cache-Control: max-age=3600` (1 hour)
- Support both trailing-slash and non-trailing-slash variants
- Use `agentic_sitemap_get_site_url()` to build URLs from `home_url()`. The request Host header is only used when it is on the `agentic_sitemap_allowed_hosts` allow-list (prevents host-header injection / cache poisoning)

## Constants & Functions

**Plugin Constants** (defined in `ct-agentic-sitemap.php`):
```php
AGENTIC_SITEMAP_DIR       // Absolute filesystem path to plugin directory
AGENTIC_SITEMAP_URL       // Web-accessible URL to plugin directory
AGENTIC_SITEMAP_VERSION   // Plugin version string ('1.3.2')
```

**Public Functions** (defined in `includes/rewrites.php`):
- `agentic_sitemap_get_site_url( $path = '' )` — Builds a full URL from `home_url()` plus an optional path. Filter `agentic_sitemap_allowed_hosts` (array of hostnames) to let extra hosts, e.g. a staging domain, appear in generated URLs.

## WordPress Hooks

**Rewrite Rules & Query Vars** (`includes/rewrites.php`):
- `init` (priority 10) → `agentic_sitemap_rewrites()` — Registers 8 rewrite rules (4 endpoints × 2 trailing-slash variants)
- `query_vars` filter → Adds the `agentic_sitemap` query variable

**Request Serving** (`includes/rewrites.php`):
- `template_redirect` (priority 1) → `agentic_sitemap_serve()` — Intercepts requests with the `agentic_sitemap` query var, sets Content-Type and Cache-Control headers, includes the matching template, and exits

**Admin** (`includes/settings.php`):
- `admin_init` → `agentic_sitemap_admin_init()` — Registers settings, sections, and fields
- `admin_menu` → `agentic_sitemap_admin_menu()` — Adds the "Agentic Sitemap" page under Settings

**Integrations** (`includes/integrations.php`):
- `wpseo_sitemap_index` filter — Appends `/sitemap_agentic_discovery.xml` to Yoast SEO's `sitemap_index.xml`

**Plugin Lifecycle** (`ct-agentic-sitemap.php`):
- `register_activation_hook` → `agentic_sitemap_activate()` — Registers rewrite rules and calls `flush_rewrite_rules()`
- `register_deactivation_hook` → `agentic_sitemap_deactivate()` — Calls `flush_rewrite_rules()`

## Settings

All settings are stored in `wp_options` under the key `agentic_sitemap_options` as a serialized array, managed from `Settings > Agentic Sitemap`.

| Setting Key | Type | Default | Field Type | Description |
|-------------|------|---------|-----------|-------------|
| `about_text` | string | empty | textarea | Company description and overview (appears in llms.txt) |
| `contact_email` | string | empty | email input | Contact email for AI agents (included in all files) |
| `industries_text` | string | empty | textarea | Industries served (comma- or line-separated; appears in llms.txt) |
| `blog_slug` | string | `blog` | text input | URL slug for the blog archive (e.g. `/blog/` or `/news/`) |
| `products_slug` | string | `product` | text input | URL slug for the products archive (default matches WooCommerce) |
| `products_post_type` | string | `product` | text input | Post type for products (`product` for WooCommerce; use a custom CPT slug if needed) |
| `enable_products` | boolean | `1` (checked) | checkbox | Include product listings in discovery files |
| `enable_wpml` | boolean | `0` (unchecked) | checkbox | Filter discovery files to the default language and list all WPML languages (only shown if WPML is active) |

**Sanitization:**
- `about_text` → `wp_kses_post()` (allows safe HTML)
- `contact_email` → `sanitize_email()`
- `industries_text` → `sanitize_textarea_field()`
- `blog_slug`, `products_slug`, `products_post_type` → `sanitize_key()`
- `enable_products`, `enable_wpml` → boolean (0 or 1)

## Custom File Content (since 1.1.0)

Each text file — `llms.txt`, `llms-full.txt`, `agents.md` — can be set to one of two modes under **Settings > Agentic Sitemap > File Content**:

| Mode | What is served |
|------|----------------|
| **Auto-generate from site** (default) | Built from site content on every request by the template in `templates/` |
| **Custom content** | Exactly the text saved in the box, unchanged |

**Generate draft from site** fills the box with the current auto-generated output, so the owner can edit it rather than write from scratch. If the file is on Auto, the live file doesn't change until the owner selects Custom and clicks **Save File Content**. If it is already on Custom, the new draft goes live immediately (the button asks for confirmation).

Typical workflow:
1. Click **Generate draft from site** for `llms.txt`
2. Edit the text (group products, add links, add a buyer-guide section, etc.), or paste in a hand-written file
3. Select **Custom content** and click **Save File Content**
4. Click **View** in the Discovery Files table to check it

Notes:
- Custom mode with an empty box falls back to the auto-generated file, so a URL is never served blank.
- Custom content is frozen: new products or posts are not added automatically. Regenerate or edit it when the site changes.
- A generated draft uses the domain of the admin page it was generated on. Generate on the live site, not on staging.
- `sitemap_agentic_discovery.xml` is always auto-generated (it only lists the three file URLs).
- Content is stored in the `agentic_sitemap_custom_files` option and served as `text/plain` / `text/markdown` with `X-Content-Type-Options: nosniff`. Only users with `manage_options` can edit it.

## Admin Page Features

The admin page is at **Settings > Agentic Sitemap** and includes:

1. **Current Domain Display** — Shows the HTTP host being used (useful for staging checks)
2. **Health warnings** — Flags plain permalinks, missing rewrite rules, and static files in the site root (e.g. a real `llms.txt`) that hide the plugin's output
3. **Discovery Files Table** — All 4 endpoints with their **Source** (Auto-generated / Custom content / Static file on server) and "View" buttons
4. **Rewrite Rules status + Flush button** — Shows Registered / Missing and flushes with nonce verification
5. **Site Statistics** — Counts of published pages, posts, products, and active languages (if WPML is enabled)
6. **Settings Form** — All settings with descriptions (includes the WPML toggle if WPML is active)
7. **File Content** — Auto/Custom mode, editor and "Generate draft" button per text file
8. **REST API Endpoint List** — Read-only endpoints available to AI agents
9. **How-to Instructions** — Short step-by-step guide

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
Concise plain-text summary including:
- Site name and tagline
- Brief description (from `about_text`)
- Product list (if `enable_products` is on) with titles and excerpts
- Industries served (from `industries_text`)
- Browse links: home, blog, products, REST API
- Contact email

### llms-full-txt.php
Detailed plain-text file including:
- Site name and tagline
- All published pages (title + URL)
- All published products (if enabled) with titles, excerpts, URLs
- Latest 10 published blog posts with dates and URLs
- REST API endpoint list with example usage
- Contact email

### agents-md.php
Markdown guide for AI agents, including:
- Heading: "Interacting with [Site Name]"
- REST API endpoints with example requests
- Query parameters table (pagination, search, filters)
- Do/Don't guidelines for agent behaviour
- HTTP error codes and meanings
- Contact information

## Yoast SEO Integration

When Yoast SEO is active, `includes/integrations.php` hooks `wpseo_sitemap_index` and adds an entry for `/sitemap_agentic_discovery.xml` to Yoast's `sitemap_index.xml`, so search engines that read Yoast's index also find the discovery sitemap.

The plugin does **not** switch off Yoast's own `llms.txt`. If Yoast's llms.txt feature is enabled, turn it off in Yoast's settings to avoid two plugins answering the same URL.

## WPML Multilanguage Support

If you use [WPML](https://wpml.org/), the plugin can filter discovery files by language.

### Enabling WPML Support

1. Install and activate WPML
2. Go to `Settings > Agentic Sitemap`
3. Check **"WPML Multilanguage Support"** (only shown when WPML is active)
4. Click "Save Changes"

### What Happens When WPML Support Is Enabled

- **Content Filtering:** `llms.txt` and `llms-full.txt` only include items in the site's **default language**
- **Language Label:** The `Language: English` line shows the actual default language name
- **Available Languages Section:** `llms-full.txt` gets an `## Available Languages` section listing each active language with a link to its home page
- **Admin Stats:** The Site Statistics table shows the number of active WPML languages

### Example Output (English + Spanish + French)

In `llms-full.txt`:
```
## Available Languages

- English (en): https://example.com/en/
- Español (es): https://example.com/es/
- Français (fr): https://example.com/fr/
```

### How It Works

- The plugin uses WPML's `wpml_switch_language` action to switch to the default language before fetching pages, products, and posts
- Filtering only applies to the discovery files; the rest of the site is unaffected
- With WPML support **disabled**, content from all languages is included

## Troubleshooting

### Discovery URLs return 404
- **Cause:** Rewrite rules not registered (the admin page shows "Rewrite rules: Missing"), or permalinks set to Plain
- **Solution:** Go to `Settings > Agentic Sitemap` and click "Flush Rewrite Rules"; if permalinks are Plain, switch them in `Settings > Permalinks`
- **Alternative:** Deactivate and reactivate the plugin

### My edits to llms.txt don't show up
- **Cause 1:** A real `llms.txt` file exists in the site root; the web server serves it before WordPress (the admin page shows a "Static file found" warning and Source = "Static file on server")
- **Solution:** Delete that file over FTP
- **Cause 2:** The file is still on "Auto-generate", or the Custom box is empty
- **Solution:** Select "Custom content", make sure the box has text, and click "Save File Content"
- **Cause 3:** Caching (1-hour `Cache-Control`, page cache, CDN)
- **Solution:** Clear caches, or check with `?nocache=1` appended to the URL

### Fatal error "Cannot redeclare agentic_sitemap_..." after upload
- **Cause:** The old `chetaru-agentic-sitemap` folder is still active alongside `ct-agentic-sitemap`
- **Solution:** Remove `wp-content/plugins/chetaru-agentic-sitemap/` (via FTP if the admin is unreachable), then reactivate `ct-agentic-sitemap`

### Wrong domain shown in discovery files
- **Cause:** Since 1.2.0 URLs come from the WordPress Address (`home_url()`), not the request Host header
- **Verification:** The admin page (`Settings > Agentic Sitemap`) shows the current domain at the top
- **Staging:** To show a staging domain, allow it: `add_filter( 'agentic_sitemap_allowed_hosts', fn( $h ) => array_merge( $h, [ 'staging.example.com' ] ) );`

### Yoast SEO serves a different llms.txt
- **Cause:** Yoast's own llms.txt feature is enabled
- **Solution:** Turn off llms.txt in Yoast SEO's settings, then flush rewrite rules

### Products not showing in discovery files
- **Cause:** `enable_products` is unchecked, or the product post type slug is wrong
- **Solution:** Check `enable_products`, and make sure `products_post_type` matches your CPT slug (default: `product`)

### Discovery files show mixed languages (WPML site)
- **Cause:** `enable_wpml` is unchecked
- **Solution:** Go to `Settings > Agentic Sitemap`, check "WPML Multilanguage Support", and save

### WPML setting doesn't appear in Settings
- **Cause:** WPML is not installed or active
- **Solution:** Install and activate WPML; the setting appears once WPML is active

## How to Extend

### Add a New Discovery Endpoint
1. Add a rewrite rule in `agentic_sitemap_rewrites()` (`includes/rewrites.php`):
   ```php
   add_rewrite_rule( '^custom\.txt$', 'index.php?agentic_sitemap=custom', 'top' );
   ```
2. Add the mapping in `agentic_sitemap_serve()` (`includes/rewrites.php`):
   ```php
   'custom' => [ 'text/plain; charset=UTF-8', $dir . 'custom-txt.php' ],
   ```
3. Create the template: `templates/custom-txt.php`
4. Flush rewrite rules

### Add a New Integration
Add the hook to `includes/integrations.php`, following the Yoast example there.

### Add a New Setting
1. Add the field in `includes/settings.php`:
   ```php
   add_settings_field( 'my_field_id', 'My Field Label', 'my_field_callback', 'agentic_sitemap_settings', 'agentic_sitemap_main' );
   ```
2. Create the field callback (escape output with `esc_attr()`, `esc_textarea()`, etc.)
3. Add a sanitization rule in `agentic_sitemap_sanitize_options()`:
   ```php
   $sanitized['my_field'] = isset( $options['my_field'] ) ? sanitize_function( $options['my_field'] ) : '';
   ```
4. Read it in templates: `$options = get_option( 'agentic_sitemap_options' ); echo $options['my_field'];`

## Deployment Notes

- **First activation:** Rewrite rules are flushed automatically on activation
- **Replacing the old plugin:** Follow [Upgrading from `chetaru-agentic-sitemap`](#upgrading-from-chetaru-agentic-sitemap); never run both copies at once
- **Staging/production:** URLs come from the WordPress Address (`home_url()`); add extra hosts such as a staging domain with the `agentic_sitemap_allowed_hosts` filter
- **Cache headers:** Discovery files are cached for 1 hour; changes may take up to an hour to appear through caches
- **REST API:** The plugin describes WordPress REST endpoints but does not change authentication or permissions
- **Updates:** Since 1.3.0 the plugin updates from **Dashboard → Updates** (GitHub releases). See [Dashboard updates](https://github.com/chetaru-digital/wordpress-custom-plugins#dashboard-updates) in the repository README
- **Uninstall:** Deactivating keeps all settings. Deleting the plugin (Plugins → Delete) removes `agentic_sitemap_options` and `agentic_sitemap_custom_files`

---

*For questions or contributions, contact the Chetaru Team at alok@chetaru.com*
