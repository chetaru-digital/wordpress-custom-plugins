<?php
/**
 * Runtime regression tests: load the real plugin code on top of a minimal WordPress
 * stub (tests/wp-stubs.php) and exercise the paths that previously crashed or leaked.
 * No WordPress install or network access needed.
 *
 *   php qa/tests/runtime-tests.php
 *
 * Add a test here whenever a crash or security bug is fixed, so it can never come back.
 */

require __DIR__ . '/wp-stubs.php';

$root = dirname( __DIR__, 2 );

// ---------------------------------------------------------------------------
// ct-sitemap-page
// ---------------------------------------------------------------------------
require $root . '/ct-sitemap-page/includes/sanitizers.php';
require $root . '/ct-sitemap-page/includes/shortcode.php';

test( 'sitemap-page: sanitize callbacks accept null (unchecked checkbox on options.php)', function () {
	assert_same( '0', wfsp_sanitize_binary_flag( null ) );
	assert_same( '1', wfsp_sanitize_binary_flag( '1' ) );
	assert_same( '0', wfsp_sanitize_binary_flag( 'x' ) );
	assert_same( '', wfsp_sanitize_numeric_csv( null ) );
	assert_same( '1,22', wfsp_sanitize_numeric_csv( '1, 22abc' ) );
	assert_same( '', wfsp_sanitize_html_template( null ) );
	assert_same( '0', wfsp_sanitize_binary_flag( array() ) );
} );

test( 'sitemap-page: shortcode with no attributes (WordPress passes \'\') does not TypeError', function () {
	$r = new ReflectionFunction( 'wfsp_shortcode_handler' );
	assert_true( null === $r->getParameters()[0]->getType(), 'first param must be untyped' );
	$r = new ReflectionFunction( 'wfsp_generate_sitemap' );
	assert_true( null === $r->getParameters()[0]->getType(), 'wfsp_generate_sitemap param must be untyped' );
} );

test( 'sitemap-page: only_private="true" lists nothing for visitors without read_private_pages', function () {
	WP_Stub::$caps = array();
	assert_same( '<div class="wfsp-container"></div>', wfsp_shortcode_handler( array( 'only_private' => 'true' ) ) );
} );

// ---------------------------------------------------------------------------
// ct-gutenberg-blocks
// ---------------------------------------------------------------------------
require $root . '/ct-gutenberg-blocks/includes/helpers.php';
require $root . '/ct-gutenberg-blocks/includes/settings.php';

test( 'gutenberg-blocks: settings sanitizer is idempotent (core double-sanitizes on first save)', function () {
	$form = array(
		'blocks_submitted' => '1',
		'enabled_blocks'   => array( 'hero', 'cta' ),
	);
	$first  = chetaru_gb_sanitize_settings( $form );
	$second = chetaru_gb_sanitize_settings( $first ); // What add_option() does on the first save.
	assert_true( ! in_array( 'hero', $second['disabled_blocks'], true ), 'hero must stay enabled after second pass' );
	assert_same( $first, $second );
	assert_true( count( $first['disabled_blocks'] ) === count( chetaru_gb_block_catalogue() ) - 2, 'all but 2 blocks disabled' );
} );

test( 'gutenberg-blocks: unticking every block disables every block', function () {
	$out = chetaru_gb_sanitize_settings( array( 'blocks_submitted' => '1' ) );
	assert_same( count( chetaru_gb_block_catalogue() ), count( $out['disabled_blocks'] ) );
} );

test( 'gutenberg-blocks: unknown block slugs in stored value are dropped', function () {
	$out = chetaru_gb_sanitize_settings( array( 'disabled_blocks' => array( 'hero', '<script>', 'nope' ) ) );
	assert_same( array( 'hero' ), $out['disabled_blocks'] );
} );
/** Render the TOC block's render.php the way WordPress does (block render file scope). */
function gb_render_toc( array $attributes, $content = '' ) {
	ob_start();
	include dirname( __DIR__, 2 ) . '/ct-gutenberg-blocks/blocks/table-of-contents/render.php';
	return ob_get_clean();
}

test( 'gutenberg-blocks: TOC default layout is a bare <nav> and ignores inner content', function () {
	$out = gb_render_toc( array(), '<p>hidden</p>' );
	assert_true( (bool) preg_match( '#^<nav [^>]*class="ct-gb ct-toc"[^>]*>.*</nav>$#s', $out ), 'bare nav: ' . $out );
	assert_true( false === strpos( $out, 'hidden' ), 'inner content not printed without the sidebar layout' );
	assert_true( false === strpos( $out, 'toc-wrapper' ), 'no layout wrapper' );
} );

test( 'gutenberg-blocks: TOC sidebar layout wraps .left nav and .right content', function () {
	$out = gb_render_toc( array( 'layout' => 'sidebar', 'sidebarWidth' => 9999, 'title' => 'A "quoted" <b>title</b>' ), '<p>Body</p>' );
	assert_true( (bool) preg_match( '#^<div class="toc-wrapper ct-toc-layout" style="--ct-toc-sidebar-width:600px;--ct-toc-offset:80px;"><div class="left ct-toc-layout__sidebar"><nav class="ct-gb ct-toc[^"]*"[^>]*>.*</nav></div><div class="right ct-toc-layout__content"><p>Body</p></div></div>$#s', $out ), 'structure: ' . $out );
	assert_true( false !== strpos( $out, 'aria-label="A &quot;quoted&quot; title"' ), 'nav attributes escaped' );
	assert_true( false !== strpos( $out, '<!--ct-toc-items:2,3:auto:-->' ), 'marker still inside nav' );
} );

test( 'gutenberg-blocks: TOC sticky sidebar layout marks the wrapper (the .left column sticks)', function () {
	$out = gb_render_toc( array( 'layout' => 'sidebar', 'sticky' => true ), '' );
	assert_true( 0 === strpos( $out, '<div class="toc-wrapper ct-toc-layout is-sticky"' ), $out );
} );

test( 'gutenberg-blocks: TOC unknown layout value falls back to plain nav', function () {
	$out = gb_render_toc( array( 'layout' => '"><script>' ), '<p>x</p>' );
	assert_true( 0 === strpos( $out, '<nav ' ) && false === strpos( $out, '<script>' ), $out );
} );


// ---------------------------------------------------------------------------
// ct-agentic-sitemap
// ---------------------------------------------------------------------------
require $root . '/ct-agentic-sitemap/includes/rewrites.php';

test( 'agentic-sitemap: spoofed Host header is ignored (host-header injection)', function () {
	WP_Stub::$home    = 'https://example.com';
	$_SERVER['HTTP_HOST'] = 'evil.test';
	assert_same( 'https://example.com/llms.txt', agentic_sitemap_get_site_url( '/llms.txt' ) );
	assert_same( 'https://example.com', agentic_sitemap_get_site_url() );
} );

test( 'agentic-sitemap: allow-listed staging host is used', function () {
	WP_Stub::$home        = 'https://example.com';
	$_SERVER['HTTP_HOST'] = 'staging.example.com';
	add_filter( 'agentic_sitemap_allowed_hosts', function ( $h ) {
		$h[] = 'staging.example.com';
		return $h;
	} );
	assert_same( 'https://staging.example.com/agents.md', agentic_sitemap_get_site_url( '/agents.md' ) );
	WP_Stub::$filters['agentic_sitemap_allowed_hosts'] = array();
} );

test( 'agentic-sitemap: missing Host header (WP-CLI) does not warn', function () {
	unset( $_SERVER['HTTP_HOST'], $_SERVER['SERVER_NAME'] );
	assert_same( 'https://example.com/x', agentic_sitemap_get_site_url( '/x' ) );
} );

// ---------------------------------------------------------------------------
// ct-remove-comments
// ---------------------------------------------------------------------------
require $root . '/ct-remove-comments/includes/filters.php';

test( 'remove-comments: public comment REST routes are removed', function () {
	$out = chetaru_rc_filter_rest_endpoints( array( '/wp/v2/comments' => 1, '/wp/v2/comments/(?P<id>[\d]+)' => 1, '/wp/v2/posts' => 1 ) );
	assert_same( array( '/wp/v2/posts' ), array_keys( $out ) );
} );

test( 'remove-comments: pingback + comment XML-RPC methods removed, X-Pingback header removed', function () {
	$out = chetaru_rc_filter_xmlrpc_methods( array( 'pingback.ping' => 1, 'wp.newComment' => 1, 'wp.getPosts' => 1 ) );
	assert_same( array( 'wp.getPosts' ), array_keys( $out ) );
	assert_same( array( 'Content-Type' => 'x' ), chetaru_rc_filter_headers( array( 'X-Pingback' => 'u', 'Content-Type' => 'x' ) ) );
} );

test( 'remove-comments: front-end comment queries return nothing; admin untouched', function () {
	$q = (object) array( 'query_vars' => array( 'count' => false ) );
	WP_Stub::$is_admin = false;
	assert_same( array(), chetaru_rc_filter_comments_pre_query( null, $q ) );
	$q->query_vars['count'] = true;
	assert_same( 0, chetaru_rc_filter_comments_pre_query( null, $q ) );
	WP_Stub::$is_admin = true;
	assert_same( null, chetaru_rc_filter_comments_pre_query( null, $q ) );
	WP_Stub::$is_admin = false;
} );

// ---------------------------------------------------------------------------
// Shared dashboard updater (shared/class-chetaru-plugin-updater.php, copied into every plugin)
// ---------------------------------------------------------------------------
$chetaru_plugins = array_map( 'basename', array_filter( glob( $root . '/ct-*', GLOB_ONLYDIR ), function ( $d ) {
	return is_file( $d . '/' . basename( $d ) . '.php' );
} ) );

test( 'updater: every plugin ships an identical copy of the canonical updater', function () use ( $root, $chetaru_plugins ) {
	$canonical = file_get_contents( $root . '/shared/class-chetaru-plugin-updater.php' );
	foreach ( $chetaru_plugins as $slug ) {
		$copy = $root . "/$slug/includes/class-chetaru-plugin-updater.php";
		assert_true( is_file( $copy ) && file_get_contents( $copy ) === $canonical, "$slug: updater copy missing or stale — run py build-zips.py" );
	}
} );

test( 'updater: every plugin declares a github.com Update URI and registers (outside any WooCommerce guard)', function () use ( $root, $chetaru_plugins ) {
	foreach ( $chetaru_plugins as $slug ) {
		$src = file_get_contents( $root . "/$slug/$slug.php" );
		assert_true( (bool) preg_match( '/^[\s*]*Update URI:\s*https:\/\/github\.com\/\S+\r?$/mi', $src ), "$slug: missing Update URI header (a same-slug WordPress.org plugin could hijack updates)" );
		$pos = strpos( $src, 'Chetaru_Plugin_Updater::register( __FILE__ );' );
		assert_true( false !== $pos, "$slug: updater not registered" );
		$guard = strpos( $src, "add_action( 'plugins_loaded'" );
		assert_true( false === $guard || $pos < $guard, "$slug: register() must run unconditionally at file scope" );
	}
} );

require $root . '/ct-sitemap-page/includes/class-chetaru-plugin-updater.php';
Chetaru_Plugin_Updater::register( $root . '/ct-sitemap-page/ct-sitemap-page.php' );
Chetaru_Plugin_Updater::register( $root . '/ct-remove-comments/ct-remove-comments.php' );

function updater_http( $code, $body ) {
	WP_Stub::$transients = array();
	WP_Stub::$http_log   = array();
	WP_Stub::$http       = array( 'response' => array( 'code' => $code ), 'body' => is_string( $body ) ? $body : json_encode( $body ) );
}
$updater_release = 'https://github.com/' . Chetaru_Plugin_Updater::REPO . '/releases/download/plugins-2026.12.01-1000/';

test( 'updater: hooks core\'s update_plugins_github.com filter', function () {
	assert_true( ! empty( WP_Stub::$filters['update_plugins_github.com'] ), 'filter not added' );
	assert_true( ! empty( WP_Stub::$filters['plugins_api'] ), 'plugins_api not added' );
} );

test( 'updater: newer version in the manifest is offered with its release zip', function () use ( $updater_release ) {
	updater_http( 200, array( 'ct-sitemap-page' => array( 'version' => '9.0.0', 'download_url' => $updater_release . 'ct-sitemap-page-9.0.0.zip', 'tested' => '7.1', 'requires_php' => '7.4' ) ) );
	$u = apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() );
	assert_same( '9.0.0', $u['version'] );
	assert_same( $updater_release . 'ct-sitemap-page-9.0.0.zip', $u['package'] );
	assert_same( 'ct-sitemap-page', $u['slug'] );
	assert_same( '7.4', $u['requires_php'] );
	// Second plugin is answered from the same cached manifest: one request in total.
	apply_filters( 'update_plugins_github.com', false, array(), 'ct-remove-comments/ct-remove-comments.php', array() );
	assert_same( 1, count( WP_Stub::$http_log ) );
	assert_same( 'https://github.com/' . Chetaru_Plugin_Updater::REPO . '/releases/latest/download/updates.json', WP_Stub::$http_log[0] );
} );

test( 'updater: zips from anywhere but this repo\'s releases, or bad versions, are refused', function () use ( $updater_release ) {
	$bad = array(
		'https://evil.test/ct-sitemap-page.zip',
		'http://github.com/' . Chetaru_Plugin_Updater::REPO . '/releases/download/t/ct-sitemap-page.zip',
		'https://github.com/someone-else/repo/releases/download/t/ct-sitemap-page.zip',
		$updater_release . '../../../x/ct-sitemap-page.zip',
		$updater_release . 'ct-sitemap-page.php',
		'https://github.com/' . Chetaru_Plugin_Updater::REPO . '/releases/download/../evil.zip',
		'https://github.com/' . Chetaru_Plugin_Updater::REPO . '/releases/download/t%2F..%2F..%2Fx/evil.zip',
	);
	foreach ( $bad as $url ) {
		updater_http( 200, array( 'ct-sitemap-page' => array( 'version' => '9.0.0', 'download_url' => $url ) ) );
		assert_same( false, apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() ), $url );
	}
	updater_http( 200, array( 'ct-sitemap-page' => array( 'version' => '9.0<script>', 'download_url' => $updater_release . 'a.zip' ) ) );
	assert_same( false, apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() ) );
} );

test( 'updater: HTTP errors / bad JSON mean "no update" and are not retried on every check', function () {
	foreach ( array( array( 404, 'Not Found' ), array( 200, 'not json' ), array( 200, '"string"' ) ) as $case ) {
		updater_http( $case[0], $case[1] );
		assert_same( false, apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() ) );
		apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() );
		assert_same( 1, count( WP_Stub::$http_log ), 'failure must be cached' );
	}
	WP_Stub::$transients = array();
	WP_Stub::$http       = new WP_Error();
	assert_same( false, apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() ) );
} );

test( 'updater: "Check again" (core deletes update_plugins) clears the cached manifest', function () {
	updater_http( 200, array() );
	apply_filters( 'update_plugins_github.com', false, array(), 'ct-sitemap-page/ct-sitemap-page.php', array() );
	assert_true( isset( WP_Stub::$transients[ Chetaru_Plugin_Updater::CACHE_KEY ] ), 'cached' );
	do_action( 'delete_site_transient_update_plugins' );
	assert_true( ! isset( WP_Stub::$transients[ Chetaru_Plugin_Updater::CACHE_KEY ] ), 'flushed' );
} );

test( 'updater: other plugins on github.com and other plugins_api slugs are left alone', function () use ( $updater_release ) {
	updater_http( 200, array( 'other-plugin' => array( 'version' => '9.0.0', 'download_url' => $updater_release . 'o.zip' ) ) );
	$theirs = array( 'version' => '2.0' );
	assert_same( $theirs, apply_filters( 'update_plugins_github.com', $theirs, array(), 'other-plugin/other-plugin.php', array() ) );
	assert_same( false, apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'other-plugin' ) ) );
	assert_same( false, apply_filters( 'plugins_api', false, 'query_plugins', (object) array( 'slug' => 'ct-sitemap-page' ) ) );
	assert_same( false, apply_filters( 'plugins_api', false, 'plugin_information', null ) );
	assert_same( 0, count( WP_Stub::$http_log ), 'unrelated calls must not hit the network' );
} );

test( 'updater: "View details" popup is filled for our slug, with manifest text escaped', function () use ( $updater_release ) {
	updater_http( 200, array( 'ct-sitemap-page' => array( 'version' => '9.0.0', 'name' => 'Sitemap <b>Page</b>', 'description' => '<script>x</script>Hi', 'download_url' => $updater_release . 'ct-sitemap-page-9.0.0.zip' ) ) );
	$info = apply_filters( 'plugins_api', false, 'plugin_information', (object) array( 'slug' => 'ct-sitemap-page' ) );
	assert_same( '9.0.0', $info->version );
	assert_same( 'Sitemap Page', $info->name );
	assert_true( false === strpos( $info->sections['description'], '<script' ), 'description escaped' );
	assert_true( false !== strpos( $info->sections['changelog'], '/releases/tag/plugins-2026.12.01-1000' ), 'links release' );
} );

test( 'updater: an INACTIVE Chetaru plugin (not registered) is updated via its Update URI', function () use ( $updater_release ) {
	updater_http( 200, array( 'ct-gutenberg-blocks' => array( 'version' => '9.0.0', 'download_url' => $updater_release . 'ct-gutenberg-blocks-9.0.0.zip' ) ) );
	$ours = array( 'UpdateURI' => 'https://github.com/' . Chetaru_Plugin_Updater::REPO . '/' );
	$u    = apply_filters( 'update_plugins_github.com', false, $ours, 'ct-gutenberg-blocks/ct-gutenberg-blocks.php', array() );
	assert_same( '9.0.0', $u['version'] );
	assert_same( 'ct-gutenberg-blocks', $u['slug'] );
	// Another vendor's github.com plugin, or a missing header, is not ours.
	$theirs = array( 'UpdateURI' => 'https://github.com/someone-else/ct-gutenberg-blocks' );
	assert_same( false, apply_filters( 'update_plugins_github.com', false, $theirs, 'ct-gutenberg-blocks/ct-gutenberg-blocks.php', array() ) );
	assert_same( false, apply_filters( 'update_plugins_github.com', false, null, 'ct-gutenberg-blocks/ct-gutenberg-blocks.php', array() ) );
	assert_same( false, apply_filters( 'update_plugins_github.com', false, $ours, 'single-file.php', array() ) );
} );

test( 'updater: "View details" works for an installed-but-inactive Chetaru plugin only', function () use ( $updater_release ) {
	updater_http( 200, array( 'ct-gutenberg-blocks' => array( 'version' => '9.0.0', 'download_url' => $updater_release . 'ct-gutenberg-blocks-9.0.0.zip' ) ) );
	$args = (object) array( 'slug' => 'ct-gutenberg-blocks' );
	WP_Stub::$installed = array();
	assert_same( false, apply_filters( 'plugins_api', false, 'plugin_information', $args ), 'not installed' );
	WP_Stub::$installed = array( 'ct-gutenberg-blocks/ct-gutenberg-blocks.php' => array( 'UpdateURI' => 'https://github.com/' . Chetaru_Plugin_Updater::REPO ) );
	assert_same( '9.0.0', apply_filters( 'plugins_api', false, 'plugin_information', $args )->version );
	WP_Stub::$installed = array( 'ct-gutenberg-blocks/ct-gutenberg-blocks.php' => array( 'UpdateURI' => '' ) );
	assert_same( false, apply_filters( 'plugins_api', false, 'plugin_information', $args ), 'no Update URI' );
	WP_Stub::$installed = array();
} );

// ---------------------------------------------------------------------------
// Uninstall: every option a plugin stores is removed by its uninstall.php
// ---------------------------------------------------------------------------
test( 'uninstall: each plugin that stores options deletes all of them and nothing else',function () use ( $root, $chetaru_plugins ) {
	defined( 'WP_UNINSTALL_PLUGIN' ) || define( 'WP_UNINSTALL_PLUGIN', 'test' );
	foreach ( $chetaru_plugins as $slug ) {
		$src = '';
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/$slug", FilesystemIterator::SKIP_DOTS ) ) as $f ) {
			if ( '.php' === substr( $f, -4 ) && 'uninstall.php' !== basename( $f ) ) {
				$src .= file_get_contents( $f );
			}
		}
		preg_match_all( "/register_setting\(\s*'[^']+',\s*'([a-z0-9_]+)'|(?:update|add)_option\(\s*'([a-z0-9_]+)'/", $src, $m );
		$names = array_values( array_unique( array_filter( array_merge( $m[1], $m[2] ) ) ) );
		if ( ! $names || preg_match( '/register_uninstall_hook\s*\(/', $src ) ) {
			continue; // No options, or cleanup via register_uninstall_hook (ct-sitemap-page: dynamic per-post-type names).
		}
		assert_true( is_file( "$root/$slug/uninstall.php" ), "$slug stores options but has no uninstall.php" );
		WP_Stub::$options = array_fill_keys( $names, 'x' ) + array( 'unrelated_option' => 'keep' );
		WP_Stub::$transients['chetaru_plugin_updates'] = array();
		include "$root/$slug/uninstall.php";
		assert_same( array( 'unrelated_option' => 'keep' ), WP_Stub::$options, "$slug uninstall left options behind" );
	}
	WP_Stub::$options = array();
} );

// ---------------------------------------------------------------------------
// ct-wc-catalogue-mode
// ---------------------------------------------------------------------------
test( 'wc-catalogue-mode: loads nothing (and cannot fatal) when WooCommerce is inactive', function () use ( $root ) {
	WP_Stub::reset_hooks();
	require $root . '/ct-wc-catalogue-mode/ct-wc-catalogue-mode.php';
	do_action( 'plugins_loaded' );
	assert_true( empty( WP_Stub::$filters['woocommerce_is_purchasable'] ), 'includes must not load without WooCommerce' );
	do_action( 'wp_footer' ); // Previously: fatal "Call to undefined function is_woocommerce()".
} );

test( 'wc-catalogue-mode: with WooCommerce, products are non-purchasable and session cookies keep Secure', function () use ( $root ) {
	WP_Stub::reset_hooks();
	class_alias( 'stdClass', 'WooCommerce' ); // Test double: "WooCommerce is active".
	require $root . '/ct-wc-catalogue-mode/ct-wc-catalogue-mode.php';
	do_action( 'plugins_loaded' );
	assert_same( false, apply_filters( 'woocommerce_is_purchasable', true ) );
	assert_same( false, apply_filters( 'woocommerce_variation_is_purchasable', true ) );
	assert_same( true, apply_filters( 'wc_session_use_secure_cookie', true ) );
	// Loop button with a non-product global must not fatal.
	$GLOBALS['product'] = 'some-slug';
	do_action( 'woocommerce_after_shop_loop_item' );
	unset( $GLOBALS['product'] );
} );

exit( report_results() );
