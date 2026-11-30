# Gutenberg Blocks by Chetaru

**Version:** 1.2.1  
**Author:** Chetaru Team  
**License:** GPL-2.0+  
**Text Domain:** ct-gutenberg-blocks  
**Requires:** WordPress 6.3+, PHP 7.4+

## Overview

A small Gutenberg block library with no build step: plain JS using the `wp.*` globals, `block.json`, and server-side `render.php`. All blocks are dynamic, so you can change the markup in PHP without the editor reporting "This block contains unexpected content" on existing posts.

The plugin only loads the CSS/JS of the blocks a page uses. A page with only an Accordion loads only the Accordion's CSS and JS, and a page with no Chetaru blocks loads nothing.

## Blocks

| Group | Block | Notes |
|---|---|---|
| Marketing | **Hero** | Background image, overlay, min-height, alignment; starts with a heading, a paragraph and two buttons |
| | **Call to Action** | Stacked or inline layout (text left, buttons right) |
| | **Testimonial** | Quote, photo, name, role, 0–5 stars |
| | **Accordion / FAQ** | Uses native `<details>` (works without JS), one-open-at-a-time option, optional **FAQPage JSON-LD** |
| Content | **Icon Box** | 32 built-in SVG icons, top/left layout, card/bordered/plain, clickable card |
| | **Pricing Card** | Features one per line (start a line with `-` for "not included"), highlighted plan + badge |
| | **Counter** | Counts up when scrolled into view; the server renders the final number (good for SEO and no-JS) |
| | **Team Member** | Photo, name, role, bio, social links (LinkedIn, X, Facebook, Instagram, YouTube, website, email) |
| Layout | **Section** | Container with background/overlay, content width, responsive **column grid** (1–6) |
| | **Tabs** | ARIA tabs pattern, arrow-key navigation, deep links, labels edited in the tab bar |
| | **Buttons** | Primary / secondary / light / outline / link variants, 3 sizes, icon before/after |
| | **Spacer / Divider** | Separate heights for desktop, tablet and mobile, optional line |
| Dynamic | **Post Grid** | Any public post type, category filter, order, columns, image ratio, excerpt, read more |
| | **Breadcrumbs** | Pages, posts, categories, CPTs, archives, search, 404, with **BreadcrumbList JSON-LD** |
| | **Table of Contents** | For Privacy Policy, Terms, Shipping pages and other long pages (see below) |

### Table of Contents

- Builds a nested, optionally numbered (1, 1.1, 1.2) list from the page's H2–H6 headings.
- **Choose the headings** in the block sidebar (Headings → Select headings), or click the block and tick them directly in the canvas:
  - *Automatic*: all headings of the chosen levels; untick any you want to hide. New headings are added automatically.
  - *Manual*: only the headings you tick, at any level H2–H6.
  - Ticking or unticking a heading saves an anchor on that heading block, so your choice still holds if you edit the heading text later.
- Adds a readable anchor ID to every heading that doesn't have one (`#information-we-collect`). Duplicate headings get `-2`, `-3`, and IDs you set yourself are kept.
- Builds the list from the final page HTML, so it also picks up headings from shortcodes or classic content.
- Options: collapsible, sticky (for sidebars), highlights the section currently in view, and a scroll offset for sticky headers.
- **Sidebar + content layout** (Layout → *Sidebar + content layout*): the TOC goes in a left column and you add the page content inside the block, in the right column. Markup: `<div class="toc-wrapper ct-toc-layout"><div class="left">…TOC…</div><div class="right">…content…</div></div>`. Sidebar width is adjustable (default 280px); the columns stack on screens under 782px. Turning it on also makes the TOC sticky: the whole `.left` column sticks, so it keeps working even if a theme restyles or repositions the nav.
- To leave a heading out, add the class `ct-toc-exclude` (Block → Advanced → Additional CSS class).

## Global settings — `Settings → Chetaru Blocks`

| Section | Options |
|---|---|
| **Colour scheme** | *Adapt to theme* (uses the `theme.json` palette: primary/accent, contrast, base, and colours derived from `currentColor`) **or** *Custom* (8 colour tokens) |
| **Typography** | *Adapt to theme fonts* **or** *Set fonts*: body font, heading font, heading weight; 13 fonts to pick from, and Google Fonts can be turned off (for GDPR or when the theme already loads the font) |
| **Shape** | Corner radius used by all blocks |
| **Assets** | *Plugin loads block CSS* **or** *Handle it myself*; option to turn off block JS |
| **Blocks** | Turn individual blocks off (child blocks follow their parent) |

Block-level settings (colours, spacing and so on in the sidebar) always override the global ones.

## How assets are loaded

```
Page uses: Hero + Accordion
  → ct-gb-common   (design tokens, ~1 KB)
  → ct-gb-hero     (hero CSS)
  → ct-gb-buttons  (because the hero contains buttons)
  → ct-gb-accordion + ct-gb-accordion-view (deferred, <1 KB)
Nothing else.
```

1. **`wp_enqueue_scripts`**: the plugin scans the current post's content, including synced patterns it uses, and enqueues only the blocks it finds. Their CSS goes in `<head>`, so there's no flash of unstyled content.
2. **`render_block`** (fallback): blocks in widgets, template parts, block-theme templates or loops enqueue their own CSS/JS when they render.

Block CSS is deliberately **not** declared as `"style"` in `block.json`. In classic themes that would make WordPress load every block's CSS on every page. `block.json` only uses the same handles as `editorStyle`, so the editor looks the same as the frontend.

Only four blocks ship JavaScript: Tabs, Accordion, Counter and Table of Contents. Each script is small, deferred, loaded in the footer, and doesn't use jQuery.

### "Handle it myself" mode

The plugin loads **no frontend CSS**: no block CSS, no colour or font variables, no Google Fonts. Block JS still loads unless you also untick *Load block JavaScript* (Tabs need JS to switch panels). The editor keeps the default styles.

To load your own CSS **per block** (only on pages that use that block), use the action:

```php
add_action( 'chetaru_gb_enqueue_block', function ( $slug ) {
	$file = "/assets/blocks/{$slug}.css"; // e.g. accordion.css, tabs.css
	if ( file_exists( get_stylesheet_directory() . $file ) ) {
		wp_enqueue_style( "theme-ct-{$slug}", get_stylesheet_directory_uri() . $file, array(), '1.0' );
	}
} );
```

To start from the plugin's own styles, copy `blocks/<slug>/style.css` and `assets/css/common.css` into your theme.

## Developer hooks

| Hook | Type | Purpose |
|---|---|---|
| `chetaru_gb_enqueue_block` | action `( $slug, $settings )` | Runs when a block's assets are needed — enqueue your own CSS/JS |
| `chetaru_gb_enabled_blocks` | filter `( $slugs )` | Limit which blocks are registered in code |
| `chetaru_gb_icons` | filter `( $icons )` | Add or replace icons (inner SVG markup for a 24×24 viewBox, trusted markup only) |
| `chetaru_gb_post_grid_query_args` | filter `( $args, $attributes )` | Change the Post Grid `WP_Query` |
| `chetaru_gb_breadcrumb_items` | filter `( $items )` | Change the breadcrumb trail (`[ 'label' => …, 'url' => … ]`) |

CSS variables you can override in your theme: `--ct-gb-primary`, `--ct-gb-primary-contrast`, `--ct-gb-dark`, `--ct-gb-text`, `--ct-gb-muted`, `--ct-gb-border`, `--ct-gb-surface`, `--ct-gb-surface-alt`, `--ct-gb-radius`, `--ct-gb-shadow`, `--ct-gb-gap`, `--ct-gb-font-body`, `--ct-gb-font-heading`, `--ct-gb-heading-weight`.

## Plugin structure

```
ct-gutenberg-blocks/
├── ct-gutenberg-blocks.php   Main file: constants, includes, hooks
├── uninstall.php             Deletes the settings option
├── includes/
│   ├── settings.php          Settings → Chetaru Blocks (colours, fonts, assets, block toggles)
│   ├── assets.php            Asset registration + per-block on-demand loading + design tokens
│   ├── register.php          Block registration (respects disabled blocks) + category
│   ├── helpers.php           CSS sanitising, wrapper attributes, background, images, FAQ collector
│   ├── icons.php             SVG icon set (shared by PHP and the editor)
│   ├── toc.php               Heading anchors + TOC list builder (the_content filter)
│   ├── breadcrumbs.php       Breadcrumb trail builder
│   └── class-chetaru-plugin-updater.php  Dashboard updates from GitHub (generated copy of shared/, don't edit)
├── assets/
│   ├── css/common.css        Design tokens (loaded only with a block)
│   ├── css/editor-*.css      Editor-only styles
│   └── js/editor.js          Shared editor helpers (window.ctGB): icons, image/background controls
└── blocks/<slug>/
    ├── block.json            Metadata, attributes, supports
    ├── index.js              Editor UI (no build step)
    ├── index.asset.php       Script dependencies
    ├── render.php            Frontend markup
    ├── style.css             Block CSS (frontend + editor)
    └── view.js               Frontend JS (tabs, accordion, counter, table-of-contents only)
```

## Adding a new block

1. Create `blocks/<slug>/` with `block.json` (`"name": "chetaru/<slug>"`, `"editorScript": "file:./index.js"`, `"editorStyle": "ct-gb-<slug>"`, `"render": "file:./render.php"`), plus `index.js`, `index.asset.php`, `render.php`, and optionally `style.css` and `view.js`.
2. Add the slug to `chetaru_gb_block_catalogue()` in `includes/settings.php`, or to `chetaru_gb_child_blocks()` if it's a child block.

The plugin registers `style.css` and `view.js` automatically and loads them on demand.

## Updates and uninstall

Since 1.1.0 the plugin updates from **Dashboard → Updates** (GitHub releases); see [Dashboard updates](https://github.com/chetaru-digital/wordpress-custom-plugins#dashboard-updates) in the repository README. Deactivating keeps the settings; deleting the plugin removes the `chetaru_gb_settings` option. Block content saved in posts is never touched.
