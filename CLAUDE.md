# Chetaru WordPress plugins

Each top-level `ct-*` folder is a standalone WordPress plugin (`<slug>/<slug>.php` is the main file).
`build-zips.py` packages them into `dist/`. `qa/` holds the security + compatibility test suite (not shipped).

## Security & compatibility rules — apply on EVERY task in this folder

### 1. Scan before and after changing a plugin
- Before editing, run the checks for the plugin you are touching. After editing, run them again and do not
  finish with new ERRORs. Report what the scan found (new vs pre-existing) in your final message.
- Before building zips (`py build-zips.py`) or committing, run the full suite.

```powershell
powershell -NoProfile -File qa\run.ps1                 # everything: custom checks + runtime tests + PHPCS
php qa\checks.php ct-sitemap-page                       # custom checks, one plugin
php qa\tests\runtime-tests.php                          # runtime regression tests (real plugin code on a WP stub)
php qa\vendor\bin\phpcs --standard=qa\phpcs.xml ct-sitemap-page   # PHPCS, one plugin
```
- The suite must be fully green (0 errors, all tests pass, PHPCS exit 0) before a task is done.
- **Every crash or security fix gets a regression test** in `qa/tests/runtime-tests.php` (extend
  `qa/tests/wp-stubs.php` with whatever WordPress functions it needs).
- Every fix to a shipped plugin bumps its `Version:` header **and** its version constant
  (patch = bug fix, minor = new behaviour), then rebuild with `py build-zips.py`.
`php` is Laravel Herd's (`C:\Users\alok\.config\herd\bin\php84`); in Git Bash prepend it to PATH.
First run: `composer install` inside `qa/`. `checks.php` fetches the current WordPress version from
api.wordpress.org (`--offline` falls back to `FALLBACK_WP` in the script — bump it on each new WP major).

### 2. Target platform
- **WordPress: current release (7.1.x as of 2026-11) back to each plugin's `Requires at least`. PHP 7.4 – 8.4.**
- Every main plugin file must declare `Requires at least`, `Requires PHP`, `Tested up to` (= current WP major),
  `Text Domain`, `License`. Bump `Tested up to` only after actually checking against that release.
- WooCommerce add-ons: `Requires Plugins: woocommerce`, `WC requires at least`, `WC tested up to`, and declare
  `custom_order_tables` + `cart_checkout_blocks` compatibility on `before_woocommerce_init`.
- Blocks: `block.json` `apiVersion: 3`; editor controls pass `__next40pxDefaultSize` and `__nextHasNoMarginBottom`.
- No translation calls before `init` (WP 6.7+ "_load_textdomain_just_in_time" notice).

### 3. Code rules (the checks enforce most of these)
- Every PHP file starts with `defined( 'ABSPATH' ) || exit;` (uninstall.php checks `WP_UNINSTALL_PLUGIN`).
- **Escape late**: `esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`/`wp_kses` on all output. Block attributes and
  shortcode attributes are author-controlled (contributors can set them) — treat as untrusted.
  Tag names / enum values must be allow-listed (`chetaru_gb_choice()` pattern).
- **Sanitize early**: every `register_setting` has a `sanitize_callback`; every `$_GET/$_POST/$_SERVER`
  read is `wp_unslash` + sanitized + validated.
- Every state-changing handler (admin-post, admin_init, AJAX, REST) checks **both** `current_user_can()` and a
  nonce; every `register_rest_route` has a real `permission_callback`.
- SQL only via `$wpdb->prepare()`. No `eval`, `unserialize` on user data, shell functions, or obfuscation.
- Build URLs with `home_url()` / `site_url()`, never from `$_SERVER['HTTP_HOST']`.
- **Don't put strict scalar/array types on callbacks WordPress calls** (shortcodes, sanitize callbacks,
  filters that may receive null): a shortcode with no attributes gets `''`, an unchecked checkbox sanitizes
  `null` → TypeError fatal. Accept mixed and cast inside.
- `register_setting` with a `default` runs the sanitize callback **twice** on first save (core #21989) —
  sanitize callbacks must be idempotent (feeding their own output back in must not change it).
- Code that calls WooCommerce functions must not fatal when WooCommerce is inactive.
- Public endpoints (llms.txt, sitemaps, etc.) list only `publish`ed, public, non-password-protected content.
- Uninstall: plugins that store options ship an `uninstall.php` that removes them.

### 4. False positives
Only after verifying a hit is safe, annotate it — never loosen `qa/phpcs.xml` or `qa/checks.php`:
- PHPCS: `// phpcs:ignore <Sniff.Code> -- <reason>` on the line (or `phpcs:disable` at the top of a
  plain-text template, as in `ct-agentic-sitemap/templates/`).
- checks.php: `// qa-ignore: <reason>` on the flagged line or the line above. Suppressions are counted in
  the summary; review any new ones in the diff.

### 5. Dashboard updates (plugins are not on WordPress.org)
- Every main plugin file has `Update URI: https://github.com/chetaru-digital/wordpress-custom-plugins` and calls
  `Chetaru_Plugin_Updater::register( __FILE__ )` at file scope (outside any WooCommerce guard). checks.php enforces both.
- Edit the updater only in `shared/class-chetaru-plugin-updater.php`; `py build-zips.py` copies it into each plugin's
  `includes/` (a runtime test fails if copies drift).
- Release: bump versions → `py build-zips.py` (zips only plugins whose version differs from the latest release;
  `--all` rebuilds everything) → publish a GitHub release (not draft/pre-release) with exactly the zips and
  `dist/updates.json` it lists, using the command it prints. Sites read `updates.json` from the *latest* release;
  unchanged plugins download from older releases, so never delete old releases.
  The repo the updater points at (`Chetaru_Plugin_Updater::REPO`) must be public.
