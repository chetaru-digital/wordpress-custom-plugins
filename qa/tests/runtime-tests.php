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
