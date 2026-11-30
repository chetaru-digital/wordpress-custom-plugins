<?php
/**
 * Minimal WordPress stand-ins: just enough API for runtime-tests.php to load real plugin
 * files. Behaviour mirrors core for the inputs the tests use. Extend as tests need.
 */

define( 'ABSPATH', __DIR__ . '/' );
error_reporting( E_ALL );
set_error_handler( function ( $no, $str, $file, $line ) {
	throw new ErrorException( $str, 0, $no, $file, $line ); // Notices/deprecations fail tests.
} );

final class WP_Stub {
	public static $filters  = array();
	public static $caps     = array();
	public static $home     = 'https://example.com';
	public static $is_admin = false;
	public static $options  = array();
	public static $transients = array();
	public static $http       = null;
	public static $http_log   = array();
	public static $installed  = array(); // get_plugins(): file => headers.

	public static function reset_hooks() {
		self::$filters = array();
	}
}

// ---- Hooks ---------------------------------------------------------------
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {
	WP_Stub::$filters[ $hook ][ $prio ][] = array( $cb, $args );
	return true;
}
function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
	return add_filter( $hook, $cb, $prio, $args );
}
function apply_filters( $hook, $value, ...$rest ) {
	if ( empty( WP_Stub::$filters[ $hook ] ) ) {
		return $value;
	}
	ksort( WP_Stub::$filters[ $hook ] );
	foreach ( WP_Stub::$filters[ $hook ] as $cbs ) {
		foreach ( $cbs as list( $cb, $n ) ) {
			$value = call_user_func_array( $cb, array_slice( array_merge( array( $value ), $rest ), 0, max( 1, $n ) ) );
		}
	}
	return $value;
}
function do_action( $hook, ...$args ) {
	if ( empty( WP_Stub::$filters[ $hook ] ) ) {
		return;
	}
	ksort( WP_Stub::$filters[ $hook ] );
	foreach ( WP_Stub::$filters[ $hook ] as $cbs ) {
		foreach ( $cbs as list( $cb, $n ) ) {
			call_user_func_array( $cb, array_slice( $args, 0, $n ) );
		}
	}
}
function remove_action() { return true; }
function remove_filter() { return true; }
function add_shortcode() {}
function add_rewrite_rule() {}
function register_setting() {}
function register_activation_hook() {}
function register_deactivation_hook() {}
function __return_false() { return false; }
function __return_true() { return true; }
function __return_empty_array() { return array(); }

// ---- Environment ---------------------------------------------------------
function is_admin() { return WP_Stub::$is_admin; }
function is_ssl() { return 0 === strpos( WP_Stub::$home, 'https' ); }
function home_url( $path = '' ) { return rtrim( WP_Stub::$home, '/' ) . ( $path ? '/' . ltrim( $path, '/' ) : '' ); }
function admin_url( $path = '' ) { return WP_Stub::$home . '/wp-admin/' . $path; }
function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ) { return WP_Stub::$home . '/wp-content/plugins/' . basename( dirname( $file ) ) . '/'; }
function current_user_can( $cap ) { return in_array( $cap, WP_Stub::$caps, true ); }
function get_option( $name, $default = false ) { return WP_Stub::$options[ $name ] ?? $default; }
function delete_option( $name ) { unset( WP_Stub::$options[ $name ] ); return true; }
function get_plugins() { return WP_Stub::$installed; }
function plugin_basename( $file ) { return basename( dirname( $file ) ) . '/' . basename( $file ); }

// ---- Transients + HTTP (set WP_Stub::$http to the response the next wp_remote_get returns) ----
function get_site_transient( $key ) { return WP_Stub::$transients[ $key ] ?? false; }
function set_site_transient( $key, $value, $ttl = 0 ) { WP_Stub::$transients[ $key ] = $value; return true; }
function delete_site_transient( $key ) { unset( WP_Stub::$transients[ $key ] ); return true; }
class WP_Error {}
function is_wp_error( $v ) { return $v instanceof WP_Error; }
function wp_remote_get( $url, $args = array() ) {
	WP_Stub::$http_log[] = $url;
	return WP_Stub::$http;
}
function wp_remote_retrieve_response_code( $r ) { return is_array( $r ) ? ( $r['response']['code'] ?? '' ) : ''; }
function wp_remote_retrieve_body( $r ) { return is_array( $r ) ? ( $r['body'] ?? '' ) : ''; }

// ---- Formatting / sanitizing ----------------------------------------------
function __( $s ) { return $s; }
function esc_html__( $s ) { return $s; }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function untrailingslashit( $s ) { return rtrim( (string) $s, '/\\' ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function sanitize_key( $k ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_hex_color( $c ) { return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', (string) $c ) ? $c : null; }
function wp_kses( $s, $allowed ) { return strip_tags( (string) $s, '<' . implode( '><', array_keys( $allowed ) ) . '>' ); }
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_json_encode( $v ) { return json_encode( $v ); }
// Blocks: block-support attributes are not simulated, only our own class/style/extra attributes.
function get_block_wrapper_attributes( $extra = array() ) {
	$out = array();
	foreach ( $extra as $k => $v ) {
		$out[] = $k . '="' . esc_attr( $v ) . '"';
	}
	return implode( ' ', $out );
}
function shortcode_atts( $pairs, $atts ) {
	$atts = (array) $atts;
	$out  = array();
	foreach ( $pairs as $k => $v ) {
		$out[ $k ] = array_key_exists( $k, $atts ) ? $atts[ $k ] : $v;
	}
	return $out;
}

// ---- Tiny test runner -------------------------------------------------------
$GLOBALS['__tests'] = array( 'pass' => 0, 'fail' => 0 );
function test( $name, callable $fn ) {
	try {
		$fn();
		$GLOBALS['__tests']['pass']++;
		echo "  PASS  $name\n";
	} catch ( Throwable $e ) {
		$GLOBALS['__tests']['fail']++;
		echo "  FAIL  $name\n        " . get_class( $e ) . ': ' . $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine() . "\n";
	}
}
function assert_same( $expected, $actual, $msg = '' ) {
	if ( $expected !== $actual ) {
		throw new Exception( ( $msg ? "$msg: " : '' ) . 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
	}
}
function assert_true( $cond, $msg = 'assertion failed' ) {
	if ( ! $cond ) {
		throw new Exception( $msg );
	}
}
function report_results() {
	printf( "\n%d passed, %d failed\n", $GLOBALS['__tests']['pass'], $GLOBALS['__tests']['fail'] );
	return $GLOBALS['__tests']['fail'] ? 1 : 0;
}
