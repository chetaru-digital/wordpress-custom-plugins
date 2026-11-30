# Chetaru WordPress Plugins

WordPress plugins built and maintained by the Chetaru Team. Each `ct-*` folder is a standalone plugin. They are
not on WordPress.org: they are distributed through [GitHub Releases](https://github.com/chetaru-digital/wordpress-custom-plugins/releases)
and update themselves from there, from the normal WordPress **Dashboard → Updates** screen.

## Plugins

| Plugin | Folder | Version | What it does | Requires |
|---|---|---|---|---|
| **Agentic Sitemap** | [`ct-agentic-sitemap`](ct-agentic-sitemap/) | 1.3.2 | Serves AI/LLM discovery files (`llms.txt`, `llms-full.txt`, `agents.md`, discovery sitemap) with a settings page. Yoast + WPML aware. [README](ct-agentic-sitemap/README.md) | WP 5.9+ |
| **Gutenberg Blocks by Chetaru** | [`ct-gutenberg-blocks`](ct-gutenberg-blocks/) | 1.1.1 | Lightweight block library (hero, CTA, tabs, accordion, pricing, post grid, TOC, breadcrumbs…). Loads only the assets of blocks used on a page. [README](ct-gutenberg-blocks/README.md) | WP 6.3+ |
| **Remove Comments** | [`ct-remove-comments`](ct-remove-comments/) | 1.2.1 | Disables comments site-wide: forms, feeds, admin UI, REST/XML-RPC endpoints, pingbacks. No settings. | WP 5.9+ |
| **Sitemap Page** | [`ct-sitemap-page`](ct-sitemap-page/) | 1.1.1 | HTML sitemap on any page via the `[ct_sitemap_page]` shortcode, configurable under Settings. | WP 5.0+ |
| **WC Catalogue Mode** | [`ct-wc-catalogue-mode`](ct-wc-catalogue-mode/) | 1.2.2 | Turns WooCommerce into a catalogue: no cart/checkout, strips unused WooCommerce assets and admin noise, optional enquiry modal. Does nothing if WooCommerce is inactive. | WP 6.5+, WooCommerce 8.0+ |

All plugins need **PHP 7.4 – 8.4** and are tested up to **WordPress 7.1**.
Deleting a plugin (Plugins → Delete) removes its settings; deactivating keeps them.

## Installing

1. Download the plugin's zip from the [latest release](https://github.com/chetaru-digital/wordpress-custom-plugins/releases/latest)
   (e.g. `ct-sitemap-page-1.1.1.zip`). Don't use GitHub's "Source code" zip — that is the whole repository.
2. In WordPress: **Plugins → Add New → Upload Plugin**, choose the zip, **Install Now**, then **Activate**.
3. Replacing an older copy installed by hand? Upload the new zip and choose **Replace current with uploaded**.
   Settings are kept.

Sites running a version from before the updater (Agentic Sitemap < 1.3.0, Gutenberg Blocks < 1.1.0, Remove Comments
< 1.2.0, Sitemap Page < 1.1.0, WC Catalogue Mode < 1.2.0) need this manual install **once**; after that they update
from the dashboard.

## Dashboard updates

Every plugin carries the same small updater (`includes/class-chetaru-plugin-updater.php`) and declares

```
Update URI: https://github.com/chetaru-digital/wordpress-custom-plugins
```

WordPress 5.8+ then asks the updater instead of WordPress.org. The updater reads one manifest, `updates.json`, attached
to the latest GitHub release, and WordPress shows **Update now**, supports auto-updates, and fills the
**View details** popup as for any other plugin.

- **When updates appear:** WordPress checks about every 12 hours; the manifest is cached for 6 hours (1 hour after a
  failed fetch). **Dashboard → Updates → Check again** fetches it immediately.
- **Only installed plugins update.** A site with only Sitemap Page sees only Sitemap Page updates, and only when its
  version number went up.
- **Deactivated plugins** still get updates while any other Chetaru plugin is active on the site. If no Chetaru plugin
  is active, none of this code runs (true of every non-WordPress.org plugin), so update manually.
- **Safety:** the updater installs zips only from this repository's release downloads over HTTPS and ignores anything
  else in the manifest. The `Update URI` header also stops WordPress.org from offering a same-named plugin as an
  "update". If GitHub is unreachable, sites simply see no update.

## Releasing a new version

1. Make the change. Bump the plugin's `Version:` header **and** its version constant, where it has one
   (patch `1.1.0 → 1.1.1` for fixes, minor `1.1.0 → 1.2.0` for new behaviour). Leave unchanged plugins alone.
2. Run the QA suite (must be fully green, see below).
3. Build:
   ```
   py build-zips.py
   ```
   This copies the shared updater into every plugin and compares each plugin's version with the `updates.json`
   of the latest GitHub release. Only plugins whose version changed get a new `dist/<plugin>-<version>.zip`;
   unchanged plugins keep their published entry. It writes `dist/updates.json` for all plugins, removes older
   zips from `dist/` (one zip per plugin is kept), and prints the release command with a tag such as
   `plugins-2026.11.30-1310`. Use `py build-zips.py --all` to rebuild every plugin.
4. Commit and push to `main`.
5. Publish a GitHub release with that tag and exactly the files it lists (the rebuilt zips + `updates.json`):
   - CLI: run the printed `gh release create …` command, or
   - Web: **Releases → Draft a new release**, enter the printed tag, attach exactly those files, **Publish release**.

   It must be published (not a draft or pre-release) and marked **Latest**.
6. **Don't delete old releases**: unchanged plugins keep downloading their zip from the release they were
   published in.

Rules: use the tag the script printed (or build with `py build-zips.py --tag <tag>`), attach every file it lists,
and never hand-edit `updates.json`.

## Repository layout

```
ct-<plugin>/                         One folder per plugin; ct-<plugin>/ct-<plugin>.php is the main file
  includes/class-chetaru-plugin-updater.php   Copy of the shared updater (generated, don't edit)
  uninstall.php                      Removes the plugin's options on delete (where it stores any)
shared/class-chetaru-plugin-updater.php       The updater's source; build-zips.py copies it into each plugin
build-zips.py                        Builds dist/*.zip + dist/updates.json and prints the release command
qa/                                  Security + compatibility suite (not shipped)
  checks.php                         Custom checks: headers, escaping, nonces, Update URI, uninstall, …
  tests/runtime-tests.php            Runtime regression tests on a WordPress stub (tests/wp-stubs.php)
  phpcs.xml                          PHPCS: WordPress security sniffs + PHP 7.4–8.4 compatibility
dist/                                Build output (git-ignored)
CLAUDE.md                            Coding, security and compatibility rules for this repo
```

## QA

```powershell
powershell -NoProfile -File qa\run.ps1                            # everything: checks + runtime tests + PHPCS
php qa\checks.php ct-sitemap-page                                  # custom checks, one plugin
php qa\tests\runtime-tests.php                                     # runtime regression tests
php qa\vendor\bin\phpcs --standard=qa\phpcs.xml ct-sitemap-page    # PHPCS, one plugin
```

First run: `composer install` inside `qa/`. A change is done when the suite is fully green: 0 errors, all tests
passing, PHPCS exit 0. Every crash or security fix gets a regression test in `qa/tests/runtime-tests.php`.
The full rule set (escaping, nonces, sanitising, WooCommerce safety, false-positive annotations) is in
[CLAUDE.md](CLAUDE.md).

### Adding a new plugin

1. Create `ct-<slug>/ct-<slug>.php` with the headers `Plugin Name`, `Version`, `Requires at least`, `Requires PHP`,
   `Tested up to`, `Text Domain`, `License`, and `Update URI: https://github.com/chetaru-digital/wordpress-custom-plugins`.
2. Right after `defined( 'ABSPATH' ) || exit;`, at file scope (not inside a WooCommerce or other guard):
   ```php
   require_once __DIR__ . '/includes/class-chetaru-plugin-updater.php';
   Chetaru_Plugin_Updater::register( __FILE__ );
   ```
3. Run `py build-zips.py` (creates the updater copy) and the QA suite; `checks.php` fails a plugin without the
   `Update URI` header or the `register()` call.

## License

GPL-2.0-or-later.
