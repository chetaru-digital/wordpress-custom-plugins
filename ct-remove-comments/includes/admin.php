<?php
defined( 'ABSPATH' ) || exit;

function chetaru_rc_admin_menu() {
	remove_menu_page( 'edit-comments.php' );
}

/**
 * Hiding the menu is not enough: the comment screens are still reachable by URL.
 * Settings > Discussion stays reachable because it also holds the avatar settings.
 */
function chetaru_rc_block_comment_screens() {
	global $pagenow;
	if ( in_array( $pagenow, array( 'edit-comments.php', 'comment.php' ), true ) ) {
		wp_safe_redirect( admin_url() );
		exit;
	}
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

function chetaru_rc_unregister_widgets() {
	unregister_widget( 'WP_Widget_Recent_Comments' );
}
