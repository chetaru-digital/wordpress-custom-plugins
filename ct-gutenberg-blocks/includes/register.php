<?php
defined( 'ABSPATH' ) || exit;

/**
 * Every block folder shipped with the plugin (parents and children).
 */
function chetaru_gb_all_block_slugs() {
	return array_merge( array_keys( chetaru_gb_block_catalogue() ), array_keys( chetaru_gb_child_blocks() ) );
}

/**
 * Blocks to register, honouring the "Blocks" setting. Children follow their parent.
 */
function chetaru_gb_enabled_block_slugs() {
	$disabled = chetaru_gb_get_settings()['disabled_blocks'];
	$slugs    = array();

	foreach ( array_keys( chetaru_gb_block_catalogue() ) as $slug ) {
		if ( ! in_array( $slug, $disabled, true ) ) {
			$slugs[] = $slug;
		}
	}
	foreach ( chetaru_gb_child_blocks() as $child => $parent ) {
		if ( ! in_array( $parent, $disabled, true ) ) {
			$slugs[] = $child;
		}
	}

	/** Filter: programmatically limit which blocks are registered. */
	return apply_filters( 'chetaru_gb_enabled_blocks', $slugs );
}

function chetaru_gb_register_blocks() {
	foreach ( chetaru_gb_enabled_block_slugs() as $slug ) {
		$dir = CHETARU_GB_DIR . '/blocks/' . sanitize_key( $slug );
		if ( file_exists( $dir . '/block.json' ) ) {
			register_block_type( $dir );
		}
	}
}

function chetaru_gb_block_category( $categories ) {
	return array_merge(
		array(
			array(
				'slug'  => 'chetaru',
				'title' => __( 'Chetaru Blocks', 'ct-gutenberg-blocks' ),
				'icon'  => null,
			),
		),
		$categories
	);
}
