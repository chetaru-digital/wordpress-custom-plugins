<?php
defined( 'ABSPATH' ) || exit;

/*
 * Asset strategy
 * --------------
 * Nothing is enqueued globally. Each block has its own style handle (ct-gb-<slug>) and,
 * where needed, its own deferred view script (ct-gb-<slug>-view).
 *
 *  1. wp_enqueue_scripts: the queried post's content (and synced patterns it references)
 *     is scanned and only the blocks found are enqueued — CSS lands in <head>, no FOUC.
 *  2. render_block: any Chetaru block rendered elsewhere (widgets, template parts, block
 *     theme templates, loops) enqueues its own assets as a fallback.
 *
 * Block CSS is NOT declared as "style" in block.json on purpose: core would then enqueue
 * every registered block style on every page in classic themes. block.json only declares
 * the same handles as "editorStyle" so the editor preview matches the frontend.
 */

function chetaru_gb_register_assets() {
	$ver  = CHETARU_GB_VERSION;
	$deps = array();

	$fonts_url = chetaru_gb_google_fonts_url();
	if ( $fonts_url ) {
		wp_register_style( 'ct-gb-fonts', $fonts_url, array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		$deps[] = 'ct-gb-fonts';
	}

	wp_register_style( 'ct-gb-common', CHETARU_GB_URL . 'assets/css/common.css', $deps, $ver );
	$design_css = chetaru_gb_design_css();
	if ( $design_css ) {
		wp_add_inline_style( 'ct-gb-common', $design_css );
	}

	// Blocks that reuse another block's CSS (e.g. Pricing Card renders a .ct-button).
	$extra_deps = array(
		'pricing-card' => array( 'ct-gb-buttons' ),
	);

	foreach ( chetaru_gb_all_block_slugs() as $slug ) {
		$dir = CHETARU_GB_DIR . '/blocks/' . $slug;
		if ( file_exists( $dir . '/style.css' ) ) {
			$deps_for = array_merge( array( 'ct-gb-common' ), isset( $extra_deps[ $slug ] ) ? $extra_deps[ $slug ] : array() );
			wp_register_style( 'ct-gb-' . $slug, CHETARU_GB_URL . 'blocks/' . $slug . '/style.css', $deps_for, $ver );
		}
		if ( file_exists( $dir . '/view.js' ) ) {
			wp_register_script(
				'ct-gb-' . $slug . '-view',
				CHETARU_GB_URL . 'blocks/' . $slug . '/view.js',
				array(),
				$ver,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	// Editor only.
	wp_register_style( 'ct-gb-editor-canvas', CHETARU_GB_URL . 'assets/css/editor-canvas.css', array(), $ver );
	wp_register_style( 'ct-gb-editor-ui', CHETARU_GB_URL . 'assets/css/editor-ui.css', array(), $ver );
	wp_register_script(
		'ct-gb-editor',
		CHETARU_GB_URL . 'assets/js/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-data', 'wp-core-data', 'wp-server-side-render' ),
		$ver,
		true
	);
	wp_add_inline_script( 'ct-gb-editor', 'window.ctGBIcons = ' . wp_json_encode( chetaru_gb_icons() ) . ';', 'before' );
}

function chetaru_gb_editor_assets() {
	wp_enqueue_style( 'ct-gb-editor-ui' );
}

/**
 * Google Fonts stylesheet URL for the selected fonts, or '' when not needed.
 */
function chetaru_gb_google_fonts_url() {
	$s = chetaru_gb_get_settings();
	if ( 'custom' !== $s['font_mode'] || empty( $s['google_fonts'] ) || 'custom' === $s['asset_mode'] ) {
		return '';
	}
	$fonts    = chetaru_gb_fonts();
	$families = array();
	foreach ( array_unique( array( $s['font_body'], $s['font_heading'] ) ) as $key ) {
		if ( ! empty( $fonts[ $key ]['google'] ) ) {
			$families[] = 'family=' . str_replace( ' ', '+', $fonts[ $key ]['google'] ) . ':wght@400;500;600;700;800';
		}
	}
	if ( ! $families ) {
		return '';
	}
	return 'https://fonts.googleapis.com/css2?' . implode( '&', $families ) . '&display=swap';
}

/**
 * Global design tokens from the settings page, as CSS custom properties.
 */
function chetaru_gb_design_css() {
	$s    = chetaru_gb_get_settings();
	$vars = array();

	if ( 'custom' === $s['color_mode'] ) {
		foreach ( $s['colors'] as $key => $value ) {
			$vars[ '--ct-gb-' . str_replace( '_', '-', $key ) ] = $value;
		}
	}

	$vars['--ct-gb-radius'] = (int) $s['radius'] . 'px';

	if ( 'custom' === $s['font_mode'] ) {
		$fonts = chetaru_gb_fonts();
		if ( ! empty( $fonts[ $s['font_body'] ]['stack'] ) ) {
			$vars['--ct-gb-font-body'] = $fonts[ $s['font_body'] ]['stack'];
		}
		if ( ! empty( $fonts[ $s['font_heading'] ]['stack'] ) ) {
			$vars['--ct-gb-font-heading'] = $fonts[ $s['font_heading'] ]['stack'];
		}
		$vars['--ct-gb-heading-weight'] = $s['heading_weight'];
	}

	$css = '';
	foreach ( $vars as $prop => $value ) {
		// Font stacks need quotes and commas; strip anything that could break out of the declaration.
		$css .= $prop . ':' . str_replace( array( ';', '{', '}', '<', '>' ), '', $value ) . ';';
	}
	return $css ? ':root{' . $css . '}' : '';
}

/**
 * Enqueue the frontend assets of one block (once per request).
 */
function chetaru_gb_enqueue_block( $slug ) {
	static $done = array();
	if ( isset( $done[ $slug ] ) ) {
		return;
	}
	$done[ $slug ] = true;

	$s = chetaru_gb_get_settings();

	if ( 'plugin' === $s['asset_mode'] && wp_style_is( 'ct-gb-' . $slug, 'registered' ) ) {
		wp_enqueue_style( 'ct-gb-' . $slug );
	}
	if ( ! empty( $s['load_js'] ) && wp_script_is( 'ct-gb-' . $slug . '-view', 'registered' ) ) {
		wp_enqueue_script( 'ct-gb-' . $slug . '-view' );
	}

	/** Action: hook your own per-block assets (useful with "Handle it myself"). */
	do_action( 'chetaru_gb_enqueue_block', $slug, $s );
}

/**
 * render_block fallback — covers blocks outside the main post content.
 */
function chetaru_gb_enqueue_on_render( $content, $block ) {
	$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
	if ( 0 === strpos( $name, 'chetaru/' ) ) {
		chetaru_gb_enqueue_block( substr( $name, 8 ) );
	}
	return $content;
}

/**
 * Scan the queried post early so block CSS is printed in <head>.
 */
function chetaru_gb_enqueue_detected_assets() {
	if ( ! is_singular() ) {
		return;
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post ) {
		return;
	}
	$content = $post->post_content;
	if ( false === strpos( $content, '<!-- wp:chetaru/' ) && false === strpos( $content, '<!-- wp:block ' ) ) {
		return;
	}
	$found = array();
	chetaru_gb_find_blocks( parse_blocks( $content ), $found );
	foreach ( array_keys( $found ) as $slug ) {
		chetaru_gb_enqueue_block( $slug );
	}
}

/**
 * Recursively collect Chetaru block slugs, following synced patterns (core/block).
 */
function chetaru_gb_find_blocks( array $blocks, array &$found, $depth = 0 ) {
	foreach ( $blocks as $block ) {
		$name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
		if ( 0 === strpos( $name, 'chetaru/' ) ) {
			$found[ substr( $name, 8 ) ] = true;
		} elseif ( 'core/block' === $name && ! empty( $block['attrs']['ref'] ) && $depth < 3 ) {
			$ref = get_post( (int) $block['attrs']['ref'] );
			if ( $ref && 'wp_block' === $ref->post_type ) {
				chetaru_gb_find_blocks( parse_blocks( $ref->post_content ), $found, $depth + 1 );
			}
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			chetaru_gb_find_blocks( $block['innerBlocks'], $found, $depth );
		}
	}
}
