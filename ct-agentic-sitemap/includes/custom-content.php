<?php
/**
 * Custom (owner-edited) content for the text discovery files, plus status checks.
 *
 * Each text file (llms.txt, llms-full.txt, agents.md) can run in one of two modes:
 * - auto:   generated from site data on every request (templates/*.php)
 * - custom: the exact text saved by the site owner is served as-is
 *
 * @package Chetaru_Agentic_Sitemap
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text discovery files that support custom content, keyed by query var value.
 */
function agentic_sitemap_text_files() {
	return [
		'llms'      => [ 'label' => 'llms.txt',      'path' => '/llms.txt',      'template' => 'llms-txt.php' ],
		'llms-full' => [ 'label' => 'llms-full.txt', 'path' => '/llms-full.txt', 'template' => 'llms-full-txt.php' ],
		'agents'    => [ 'label' => 'agents.md',     'path' => '/agents.md',     'template' => 'agents-md.php' ],
	];
}

/**
 * Saved mode + content for every text file, with defaults filled in.
 */
function agentic_sitemap_get_custom_files() {
	$saved = get_option( 'agentic_sitemap_custom_files', [] );
	$saved = is_array( $saved ) ? $saved : [];
	$files = [];

	foreach ( agentic_sitemap_text_files() as $key => $file ) {
		$files[ $key ] = [
			'mode'    => ( isset( $saved[ $key ]['mode'] ) && 'custom' === $saved[ $key ]['mode'] ) ? 'custom' : 'auto',
			'content' => isset( $saved[ $key ]['content'] ) ? (string) $saved[ $key ]['content'] : '',
		];
	}

	return $files;
}

/**
 * Custom content to serve for a file, or null when the file should be auto-generated.
 * Custom mode with empty content falls back to auto so a file is never served blank.
 */
function agentic_sitemap_get_custom_content( $type ) {
	$files = agentic_sitemap_get_custom_files();

	if ( isset( $files[ $type ] ) && 'custom' === $files[ $type ]['mode'] && '' !== trim( $files[ $type ]['content'] ) ) {
		return $files[ $type ]['content'];
	}

	return null;
}

/**
 * Render the auto-generated version of a text file to a string.
 */
function agentic_sitemap_render_auto( $type ) {
	$files = agentic_sitemap_text_files();
	if ( ! isset( $files[ $type ] ) ) {
		return '';
	}

	ob_start();
	include AGENTIC_SITEMAP_DIR . 'templates/' . $files[ $type ]['template'];
	return (string) ob_get_clean();
}

/**
 * Normalise owner-entered text: valid UTF-8, Unix line endings, no NUL bytes.
 * The content is served as text/plain or text/markdown with nosniff, never as HTML.
 */
function agentic_sitemap_clean_content( $content ) {
	$content = wp_check_invalid_utf8( (string) $content, true );
	$content = str_replace( [ "\r\n", "\r", "\0" ], [ "\n", "\n", '' ], $content );
	return rtrim( $content ) . "\n";
}

/**
 * Save the "File Content" form. Optionally regenerates one file's draft from site data.
 */
function agentic_sitemap_handle_save_files() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Unauthorized access', '', [ 'response' => 403 ] );
	}
	check_admin_referer( 'agentic_sitemap_files_nonce' );

	$posted = ( isset( $_POST['agentic_files'] ) && is_array( $_POST['agentic_files'] ) ) ? wp_unslash( $_POST['agentic_files'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned per field below.
	$files  = agentic_sitemap_get_custom_files();

	foreach ( $files as $key => $file ) {
		if ( ! isset( $posted[ $key ] ) || ! is_array( $posted[ $key ] ) ) {
			continue;
		}
		$files[ $key ]['mode']    = ( isset( $posted[ $key ]['mode'] ) && 'custom' === $posted[ $key ]['mode'] ) ? 'custom' : 'auto';
		$content                  = isset( $posted[ $key ]['content'] ) ? $posted[ $key ]['content'] : '';
		$files[ $key ]['content'] = '' === trim( $content ) ? '' : agentic_sitemap_clean_content( $content );
	}

	$message  = 'saved';
	$generate = isset( $_POST['agentic_generate'] ) ? sanitize_key( wp_unslash( $_POST['agentic_generate'] ) ) : '';
	if ( '' !== $generate && isset( $files[ $generate ] ) ) {
		$files[ $generate ]['content'] = agentic_sitemap_clean_content( agentic_sitemap_render_auto( $generate ) );
		$message                       = 'generated';
	} else {
		$generate = '';
	}

	update_option( 'agentic_sitemap_custom_files', $files, false );

	$redirect = add_query_arg(
		[
			'page'         => 'agentic-sitemap',
			'agentic_msg'  => $message,
			'agentic_file' => $generate,
		],
		admin_url( 'options-general.php' )
	);
	wp_safe_redirect( $redirect . '#agentic-file-content' );
	exit;
}
add_action( 'admin_post_agentic_sitemap_save_files', 'agentic_sitemap_handle_save_files' );

/**
 * Whether WordPress has the plugin's rewrite rules stored.
 * Returns null when pretty permalinks are off (rules can never work).
 */
function agentic_sitemap_rewrite_status() {
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		return null;
	}

	$rules = get_option( 'rewrite_rules' );
	if ( ! is_array( $rules ) ) {
		return false;
	}

	foreach ( [ '^sitemap_agentic_discovery\.xml$', '^llms\.txt$', '^llms-full\.txt$', '^agents\.md$' ] as $rule ) {
		if ( ! isset( $rules[ $rule ] ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Physical files in the site root that the web server serves before WordPress,
 * which would hide this plugin's output for the same URL.
 *
 * @return string[] File names that exist on disk (e.g. 'llms.txt').
 */
function agentic_sitemap_static_overrides() {
	$root = function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH;
	$found = [];

	foreach ( [ 'sitemap_agentic_discovery.xml', 'llms.txt', 'llms-full.txt', 'agents.md' ] as $name ) {
		if ( file_exists( trailingslashit( $root ) . $name ) ) {
			$found[] = $name;
		}
	}

	return $found;
}
