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

function chetaru_rc_filter_comments_number( $count, $post_id ) {
	return 0;
}

/**
 * Short-circuit every front-end comment query (Recent Comments widget, Latest Comments
 * block, get_comments() in themes) so existing comments are never shown publicly.
 * Admins can still see them in wp-admin.
 */
function chetaru_rc_filter_comments_pre_query( $comment_data, $query ) {
	if ( is_admin() ) {
		return $comment_data;
	}
	return ! empty( $query->query_vars['count'] ) ? 0 : [];
}

/**
 * Remove the public comments REST endpoints (anyone could list approved comments,
 * including author names and URLs, via GET /wp-json/wp/v2/comments).
 */
function chetaru_rc_filter_rest_endpoints( $endpoints ) {
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/comments' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}

/**
 * Remove comment and pingback XML-RPC methods (pingback.ping is abused for
 * reflection DDoS even when pings are closed, because the source URL is fetched first).
 */
function chetaru_rc_filter_xmlrpc_methods( $methods ) {
	foreach ( array( 'pingback.ping', 'pingback.extensions.getPingbacks', 'wp.newComment', 'wp.getComment', 'wp.getComments', 'wp.editComment', 'wp.deleteComment', 'wp.getCommentCount', 'wp.getCommentStatusList' ) as $method ) {
		unset( $methods[ $method ] );
	}
	return $methods;
}

function chetaru_rc_filter_headers( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
}
