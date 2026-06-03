<?php
defined( 'ABSPATH' ) || exit;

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
