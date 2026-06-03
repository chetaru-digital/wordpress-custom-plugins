<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Post template placeholder resolver
// ---------------------------------------------------------------------------

/** @var int $wfsp_current_post_id Shared between wfsp_resolve_placeholder() and its callers. */
$wfsp_current_post_id = 0;

function wfsp_resolve_placeholder( array $matches ): string {
    global $wfsp_current_post_id;

    $placeholder = $matches[1];
    $post        = get_post( $wfsp_current_post_id );

    if ( ! $post ) {
        return '';
    }

    switch ( $placeholder ) {
        case 'title':
            return get_the_title( $post );
        case 'permalink':
            return get_permalink( $post );
        case 'year':
            return get_the_date( 'Y', $post );
        case 'monthnum':
            return get_the_date( 'm', $post );
        case 'day':
            return get_the_date( 'd', $post );
        case 'hour':
            return get_the_date( 'H', $post );
        case 'minute':
            return get_the_date( 'i', $post );
        case 'second':
            return get_the_date( 's', $post );
        case 'post_id':
            return (string) $post->ID;
        case 'category':
            $cats = get_the_category( $post->ID );
            return ! empty( $cats ) ? esc_html( $cats[0]->name ) : '';
        default:
            return '';
    }
}

// ---------------------------------------------------------------------------
// Nofollow helper
// ---------------------------------------------------------------------------

function wfsp_add_nofollow_to_links( string $output ): string {
    return str_replace( '<a href=', '<a rel="nofollow" href=', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Pages
// ---------------------------------------------------------------------------

function wfsp_render_pages( bool $show_title, bool $only_private, bool $nofollow, string $exclude_ids, ?string $sort ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-pages-title">' . esc_html__( 'Pages', 'ct-sitemap-page' ) . '</h2>';
    }

    $args = [
        'title_li'    => '',
        'sort_column' => $sort ?: 'post_title',
        'exclude'     => $exclude_ids,
    ];

    if ( $only_private ) {
        $args['post_status'] = 'private';
    }

    if ( $nofollow ) {
        add_filter( 'wp_list_pages', 'wfsp_add_nofollow_to_links' );
    }

    $output .= '<ul class="wfsp-pages-list">';
    $output .= wp_list_pages( array_merge( $args, [ 'echo' => false ] ) );
    $output .= '</ul>';

    if ( $nofollow ) {
        remove_filter( 'wp_list_pages', 'wfsp_add_nofollow_to_links' );
    }

    return apply_filters( 'wfsp_pages_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Posts by category
// ---------------------------------------------------------------------------

function wfsp_render_posts( bool $show_title, bool $nofollow, bool $multi_cat, bool $show_cat_word, string $exclude_ids, ?string $sort_cats, ?string $sort_posts, ?string $order ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-posts-title">' . esc_html__( 'Posts', 'ct-sitemap-page' ) . '</h2>';
    }

    $all_cats = get_categories( [
        'hide_empty'   => true,
        'hierarchical' => true,
        'orderby'      => $sort_cats ?: 'name',
    ] );

    $tree    = wfsp_build_category_tree( $all_cats );
    $output .= '<div class="wfsp-posts-list">';
    $output .= wfsp_render_category_tree_html( $tree, true, $multi_cat, $show_cat_word, $nofollow, $exclude_ids, $sort_posts, $order );
    $output .= '</div>';

    return apply_filters( 'wfsp_posts_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Categories
// ---------------------------------------------------------------------------

function wfsp_render_categories( bool $show_title, bool $nofollow, ?string $sort ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-categories-title">' . esc_html__( 'Categories', 'ct-sitemap-page' ) . '</h2>';
    }

    $cats = get_categories( [
        'hide_empty' => false,
        'orderby'    => $sort ?: 'name',
    ] );

    $output .= '<ul class="wfsp-categories-list">';
    foreach ( $cats as $cat ) {
        $link    = get_category_link( $cat->term_id );
        $rel     = $nofollow ? ' rel="nofollow"' : '';
        $output .= '<li><a href="' . esc_url( $link ) . '"' . $rel . '>' . esc_html( $cat->name ) . '</a></li>';
    }
    $output .= '</ul>';

    return apply_filters( 'wfsp_categories_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Tags
// ---------------------------------------------------------------------------

function wfsp_render_tags( bool $show_title, bool $nofollow ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-tags-title">' . esc_html__( 'Tags', 'ct-sitemap-page' ) . '</h2>';
    }

    $tags = get_tags( [ 'hide_empty' => false ] );

    $output .= '<ul class="wfsp-tags-list">';
    foreach ( $tags as $tag ) {
        $link    = get_tag_link( $tag->term_id );
        $rel     = $nofollow ? ' rel="nofollow"' : '';
        $output .= '<li><a href="' . esc_url( $link ) . '"' . $rel . '>' . esc_html( $tag->name ) . '</a></li>';
    }
    $output .= '</ul>';

    return apply_filters( 'wfsp_tags_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Archives
// ---------------------------------------------------------------------------

function wfsp_render_archives( bool $show_title, bool $nofollow ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-archives-title">' . esc_html__( 'Archives', 'ct-sitemap-page' ) . '</h2>';
    }

    $archives_html = wp_get_archives( [
        'type'   => 'monthly',
        'format' => 'html',
        'echo'   => false,
    ] );

    if ( $nofollow ) {
        $archives_html = wfsp_add_nofollow_to_links( $archives_html );
    }

    $output .= '<ul class="wfsp-archives-list">' . $archives_html . '</ul>';

    return apply_filters( 'wfsp_archives_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Authors
// ---------------------------------------------------------------------------

function wfsp_render_authors( bool $show_title, bool $nofollow, ?string $sort ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-authors-title">' . esc_html__( 'Authors', 'ct-sitemap-page' ) . '</h2>';
    }

    $authors = get_users( [
        'who'     => 'authors',
        'orderby' => $sort ?: 'display_name',
    ] );

    $output .= '<ul class="wfsp-authors-list">';
    foreach ( $authors as $author ) {
        $link    = get_author_posts_url( $author->ID );
        $rel     = $nofollow ? ' rel="nofollow"' : '';
        $output .= '<li><a href="' . esc_url( $link ) . '"' . $rel . '>' . esc_html( $author->display_name ) . '</a></li>';
    }
    $output .= '</ul>';

    return apply_filters( 'wfsp_authors_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: All custom post types
// ---------------------------------------------------------------------------

function wfsp_render_all_cpts( bool $show_title, bool $nofollow, string $exclude_ids ): string {
    $output     = '';
    $post_types = get_post_types( [ 'public' => true, '_builtin' => false ], 'objects' );

    foreach ( $post_types as $post_type => $cpt_obj ) {
        $excluded = (bool) get_option( 'wfsp_exclude_cpt_' . sanitize_key( $post_type ), '0' );
        if ( $excluded ) {
            continue;
        }
        $output .= wfsp_render_cpt_items( $show_title, $nofollow, $cpt_obj, $post_type, $exclude_ids, null );
    }

    return apply_filters( 'wfsp_cpts_return', $output );
}

function wfsp_render_cpt_items( bool $show_title, bool $nofollow, object $cpt_obj, string $post_type, string $exclude_ids, ?string $sort ): string {
    $output = '';
    $label  = isset( $cpt_obj->labels->name ) ? $cpt_obj->labels->name : ucfirst( $post_type );

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-' . esc_attr( $post_type ) . 's-title">' . esc_html( $label ) . '</h2>';
    }

    $exclude_array = array_filter( array_map( 'intval', explode( ',', $exclude_ids ) ) );

    $query_args = [
        'post_type'   => $post_type,
        'post_status' => 'publish',
        'nopaging'    => true,
        'orderby'     => $sort ?: 'title',
        'order'       => 'ASC',
    ];

    if ( ! empty( $exclude_array ) ) {
        $query_args['post__not_in'] = $exclude_array;
    }

    $posts = get_posts( $query_args );

    $output .= '<ul class="wfsp-' . esc_attr( $post_type ) . 's-list">';
    foreach ( $posts as $post ) {
        $link    = get_permalink( $post );
        $rel     = $nofollow ? ' rel="nofollow"' : '';
        $output .= '<li><a href="' . esc_url( $link ) . '"' . $rel . '>' . esc_html( get_the_title( $post ) ) . '</a></li>';
    }
    $output .= '</ul>';

    return $output;
}

// ---------------------------------------------------------------------------
// Rendering: All custom taxonomies
// ---------------------------------------------------------------------------

function wfsp_render_all_taxonomies( bool $show_title, bool $nofollow, string $exclude_ids ): string {
    $output     = '';
    $taxonomies = get_taxonomies( [ 'public' => true, '_builtin' => false ], 'objects' );

    foreach ( $taxonomies as $taxonomy_name => $tax_obj ) {
        $excluded = (bool) get_option( 'wfsp_exclude_taxonomy_' . sanitize_key( $taxonomy_name ), '0' );
        if ( $excluded ) {
            continue;
        }
        $output .= wfsp_render_taxonomy_items( $show_title, $nofollow, $tax_obj, $exclude_ids );
    }

    return apply_filters( 'wfsp_taxonomies_return', $output );
}

function wfsp_render_taxonomy_items( bool $show_title, bool $nofollow, object $tax_obj, string $exclude_ids ): string {
    $output        = '';
    $taxonomy_name = $tax_obj->name;
    $label         = isset( $tax_obj->labels->name ) ? $tax_obj->labels->name : ucfirst( $taxonomy_name );

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-' . esc_attr( $taxonomy_name ) . 's-title">' . esc_html( $label ) . '</h2>';
    }

    $exclude_array = array_filter( array_map( 'intval', explode( ',', $exclude_ids ) ) );

    $terms = get_terms( [
        'taxonomy'   => $taxonomy_name,
        'hide_empty' => false,
        'exclude'    => $exclude_array,
    ] );

    if ( is_wp_error( $terms ) || empty( $terms ) ) {
        return '';
    }

    $output .= '<ul class="wfsp-' . esc_attr( $taxonomy_name ) . 's-list">';
    foreach ( $terms as $term ) {
        $link = get_term_link( $term );
        if ( is_wp_error( $link ) ) {
            continue;
        }
        $rel     = $nofollow ? ' rel="nofollow"' : '';
        $output .= '<li><a href="' . esc_url( $link ) . '"' . $rel . '>' . esc_html( $term->name ) . '</a></li>';
    }
    $output .= '</ul>';

    return $output;
}

// ---------------------------------------------------------------------------
// Category tree helpers
// ---------------------------------------------------------------------------

function wfsp_build_category_tree( array $categories, int $parent_id = 0 ): array {
    $tree = [];
    foreach ( $categories as $cat ) {
        if ( (int) $cat->parent === $parent_id ) {
            $cat->children = wfsp_build_category_tree( $categories, (int) $cat->term_id );
            $tree[]        = $cat;
        }
    }
    return $tree;
}

function wfsp_render_category_tree_html( array $tree, bool $wrap_ul, bool $multi_cat, bool $show_cat_word, bool $nofollow, string $exclude_ids, ?string $sort, ?string $order ): string {
    if ( empty( $tree ) ) {
        return '';
    }

    $output = $wrap_ul ? '<ul class="wfsp-posts-list">' : '';

    foreach ( $tree as $cat ) {
        $cat_link  = get_category_link( $cat->term_id );
        $rel       = $nofollow ? ' rel="nofollow"' : '';
        $cat_anchor = '<a href="' . esc_url( $cat_link ) . '"' . $rel . '>' . esc_html( $cat->name ) . '</a>';

        if ( $show_cat_word ) {
            $cat_label = '<strong class="wfsp-category-title">'
                . sprintf(
                    /* translators: %s: category name */
                    esc_html__( 'Category: %s', 'ct-sitemap-page' ),
                    $cat_anchor
                )
                . '</strong>';
        } else {
            $cat_label = '<strong class="wfsp-category-title">' . $cat_anchor . '</strong>';
        }

        $output .= '<li>' . $cat_label;
        $output .= wfsp_render_posts_in_category( $cat->term_id, $multi_cat, $nofollow, $exclude_ids, $sort, $order );

        if ( ! empty( $cat->children ) ) {
            $output .= wfsp_render_category_tree_html( $cat->children, true, $multi_cat, $show_cat_word, $nofollow, $exclude_ids, $sort, $order );
        }

        $output .= '</li>';
    }

    $output .= $wrap_ul ? '</ul>' : '';

    return $output;
}

function wfsp_render_posts_in_category( int $cat_id, bool $multi_cat, bool $nofollow, string $exclude_ids, ?string $sort, ?string $order ): string {
    global $wfsp_current_post_id;

    $template      = (string) get_option( 'wfsp_posts_by_category', '<a href="{permalink}">{title}</a>' );
    $exclude_array = array_filter( array_map( 'intval', explode( ',', $exclude_ids ) ) );

    $query_args = [
        'post_type'        => 'post',
        'post_status'      => 'publish',
        'numberposts'      => -1,
        'category__in'     => [ $cat_id ],
        'orderby'          => $sort ?: 'title',
        'order'            => $order ?: 'ASC',
        'suppress_filters' => false,
    ];

    if ( ! $multi_cat ) {
        $query_args['tax_query'] = [
            [
                'taxonomy'         => 'category',
                'field'            => 'term_id',
                'terms'            => [ $cat_id ],
                'operator'         => 'IN',
                'include_children' => false,
            ],
        ];
    }

    if ( ! empty( $exclude_array ) ) {
        $query_args['post__not_in'] = $exclude_array;
    }

    $posts = get_posts( $query_args );

    if ( empty( $posts ) ) {
        return '';
    }

    $output = '<ul>';
    foreach ( $posts as $post ) {
        $wfsp_current_post_id = $post->ID;
        $rendered = preg_replace_callback( '/\{(\w+)\}/', 'wfsp_resolve_placeholder', $template );
        $output  .= '<li class="wfsp-post">' . wfsp_sanitize_html_template( $rendered ) . '</li>';
    }
    $output .= '</ul>';

    return $output;
}
