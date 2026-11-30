<?php
defined( 'ABSPATH' ) || exit;

function chetaru_rc_block_comment_post() {
	$script = isset( $_SERVER['SCRIPT_FILENAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_FILENAME'] ) ) : '';
	if ( str_ends_with( $script, 'wp-comments-post.php' ) ) {
		wp_die(
			esc_html__( 'Comments are disabled.', 'ct-remove-comments' ),
			'',
			[ 'response' => 403 ]
		);
	}
}

function chetaru_rc_disable_comment_support() {
	foreach ( get_post_types() as $post_type ) {
		remove_post_type_support( $post_type, 'comments' );
		remove_post_type_support( $post_type, 'trackbacks' );
	}
}

function chetaru_rc_remove_comment_feeds() {
	if ( is_comment_feed() ) {
		wp_die( '', '', [ 'response' => 403 ] );
	}
}

function chetaru_rc_remove_comment_css() {
	wp_dequeue_style( 'wp-block-library-comments-style' );
	wp_dequeue_style( 'wp-block-comments' );
}
