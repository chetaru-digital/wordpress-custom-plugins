<?php
defined( 'ABSPATH' ) || exit;

/**
 * Breadcrumb trail for the current request.
 *
 * @return array<int, array{label: string, url: string}>
 */
function chetaru_gb_breadcrumb_trail( $home_label ) {
	$items = array(
		array(
			'label' => $home_label,
			'url'   => home_url( '/' ),
		),
	);

	if ( chetaru_gb_is_editor_preview() ) {
		$post = get_post();
		if ( $post ) {
			$items = array_merge( $items, chetaru_gb_breadcrumb_post_items( $post ) );
		} else {
			$items[] = array( 'label' => __( 'Current page', 'ct-gutenberg-blocks' ), 'url' => '' );
		}
		return apply_filters( 'chetaru_gb_breadcrumb_items', $items );
	}

	if ( is_front_page() ) {
		return apply_filters( 'chetaru_gb_breadcrumb_items', $items );
	}

	if ( is_home() ) {
		$blog    = (int) get_option( 'page_for_posts' );
		$items[] = array(
			'label' => $blog ? wp_strip_all_tags( get_the_title( $blog ) ) : __( 'Blog', 'ct-gutenberg-blocks' ),
			'url'   => '',
		);
	} elseif ( is_singular() ) {
		$items = array_merge( $items, chetaru_gb_breadcrumb_post_items( get_queried_object() ) );
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$items = array_merge( $items, chetaru_gb_breadcrumb_term_items( $term, false ) );
		}
	} elseif ( is_post_type_archive() ) {
		$items[] = array( 'label' => post_type_archive_title( '', false ), 'url' => '' );
	} elseif ( is_author() ) {
		$items[] = array( 'label' => get_the_author_meta( 'display_name', get_queried_object_id() ), 'url' => '' );
	} elseif ( is_search() ) {
		/* translators: %s: search query */
		$items[] = array( 'label' => sprintf( __( 'Search results for “%s”', 'ct-gutenberg-blocks' ), get_search_query() ), 'url' => '' );
	} elseif ( is_404() ) {
		$items[] = array( 'label' => __( 'Page not found', 'ct-gutenberg-blocks' ), 'url' => '' );
	} elseif ( is_archive() ) {
		$items[] = array( 'label' => wp_strip_all_tags( get_the_archive_title() ), 'url' => '' );
	}

	/** Filter: modify the trail (e.g. add a primary-category override). */
	return apply_filters( 'chetaru_gb_breadcrumb_items', $items );
}

function chetaru_gb_breadcrumb_term_items( WP_Term $term, $link_last = true ) {
	$items = array();
	foreach ( array_reverse( get_ancestors( $term->term_id, $term->taxonomy, 'taxonomy' ) ) as $ancestor_id ) {
		$ancestor = get_term( $ancestor_id, $term->taxonomy );
		if ( $ancestor instanceof WP_Term ) {
			$link    = get_term_link( $ancestor );
			$items[] = array( 'label' => $ancestor->name, 'url' => is_wp_error( $link ) ? '' : $link );
		}
	}
	$link    = $link_last ? get_term_link( $term ) : '';
	$items[] = array( 'label' => $term->name, 'url' => is_wp_error( $link ) ? '' : $link );
	return $items;
}

function chetaru_gb_breadcrumb_post_items( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}

	$items = array();
	$type  = $post->post_type;

	if ( is_post_type_hierarchical( $type ) ) {
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $ancestor_id ) {
			$items[] = array( 'label' => wp_strip_all_tags( get_the_title( $ancestor_id ) ), 'url' => get_permalink( $ancestor_id ) );
		}
	}

	if ( 'post' === $type ) {
		$blog = (int) get_option( 'page_for_posts' );
		if ( $blog && 'page' === get_option( 'show_on_front' ) ) {
			$items[] = array( 'label' => wp_strip_all_tags( get_the_title( $blog ) ), 'url' => get_permalink( $blog ) );
		}
		$cats = get_the_category( $post->ID );
		if ( $cats ) {
			$items = array_merge( $items, chetaru_gb_breadcrumb_term_items( $cats[0] ) );
		}
	} elseif ( 'page' !== $type ) {
		$object = get_post_type_object( $type );
		if ( $object && $object->has_archive ) {
			$items[] = array( 'label' => $object->labels->name, 'url' => get_post_type_archive_link( $type ) );
		}
		foreach ( get_object_taxonomies( $type, 'objects' ) as $tax ) {
			if ( $tax->hierarchical && $tax->public ) {
				$terms = get_the_terms( $post->ID, $tax->name );
				if ( $terms && ! is_wp_error( $terms ) ) {
					$items = array_merge( $items, chetaru_gb_breadcrumb_term_items( $terms[0] ) );
				}
				break;
			}
		}
	}

	$items[] = array( 'label' => wp_strip_all_tags( get_the_title( $post ) ), 'url' => '' );
	return $items;
}
