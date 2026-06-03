<?php
defined( 'ABSPATH' ) || exit;

function chetaru_rc_filter_comments_open( $open, $post_id ) {
	return false;
}

function chetaru_rc_filter_pings_open( $open, $post_id ) {
	return false;
}

function chetaru_rc_filter_comments_array( $comments, $post_id ) {
	return [];
}
