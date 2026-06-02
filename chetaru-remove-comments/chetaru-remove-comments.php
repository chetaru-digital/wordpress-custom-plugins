<?php
/**
 * Plugin Name:  Chetaru Remove Comments
 * Plugin URI:   https://www.chetaru.com/
 * Description:  Fully disables comments site-wide — no forms, no feeds, no admin UI.
 * Version:      1.0.0
 * Author:       Chetaru Team
 * Author URI:   https://www.chetaru.com/
 * License:      GPL-2.0-or-later
 * Text Domain:  chetaru-remove-comments
 */

defined( 'ABSPATH' ) || exit;

add_action( 'plugins_loaded', 'chetaru_rc_bootstrap' );

function chetaru_rc_bootstrap() {
	// Block direct POST to wp-comments-post.php before anything else runs.
	add_action( 'init', 'chetaru_rc_block_comment_post', 1 );

	// Strip comment/trackback support from every post type.
	add_action( 'init', 'chetaru_rc_disable_comment_support', 100 );

	// Admin UI cleanup.
	add_action( 'admin_menu',                 'chetaru_rc_admin_menu',               999 );
	add_action( 'wp_before_admin_bar_render', 'chetaru_rc_admin_bar',                999 );
	add_action( 'add_meta_boxes',             'chetaru_rc_remove_meta_boxes',        999 );
	add_action( 'wp_dashboard_setup',         'chetaru_rc_remove_dashboard_widget',  10  );

	// Frontend: kill feeds and comment styles.
	add_action( 'template_redirect', 'chetaru_rc_remove_comment_feeds', 1  );
	add_action( 'wp_print_styles',   'chetaru_rc_remove_comment_css',   10 );

	// Filters that guarantee zero comments reach any template.
	add_filter( 'comments_open',  'chetaru_rc_filter_comments_open',  20, 2 );
	add_filter( 'pings_open',     'chetaru_rc_filter_pings_open',     20, 2 );
	add_filter( 'comments_array', 'chetaru_rc_filter_comments_array', 20, 2 );
}

function chetaru_rc_block_comment_post() {
	$script = isset( $_SERVER['SCRIPT_FILENAME'] ) ? $_SERVER['SCRIPT_FILENAME'] : '';
	if ( str_ends_with( $script, 'wp-comments-post.php' ) ) {
		wp_die(
			__( 'Comments are disabled.', 'chetaru-remove-comments' ),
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

function chetaru_rc_admin_menu() {
	remove_menu_page( 'edit-comments.php' );
}

function chetaru_rc_admin_bar() {
	global $wp_admin_bar;
	$wp_admin_bar->remove_node( 'comments' );
}

function chetaru_rc_remove_meta_boxes() {
	foreach ( get_post_types() as $post_type ) {
		remove_meta_box( 'commentstatusdiv', $post_type, 'normal' );
		remove_meta_box( 'commentsdiv',      $post_type, 'normal' );
	}
}

function chetaru_rc_remove_dashboard_widget() {
	remove_meta_box( 'dashboard_recent_comments', 'dashboard', 'normal' );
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

function chetaru_rc_filter_comments_open( $open, $post_id ) {
	return false;
}

function chetaru_rc_filter_pings_open( $open, $post_id ) {
	return false;
}

function chetaru_rc_filter_comments_array( $comments, $post_id ) {
	return [];
}
