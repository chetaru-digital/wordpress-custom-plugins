<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Shortcode
// ---------------------------------------------------------------------------

add_shortcode( 'ct_sitemap_page', 'wfsp_shortcode_handler' );

// WordPress passes '' (not an array) when the shortcode has no attributes, so the params stay untyped.
function wfsp_shortcode_handler( $atts, $content = null ): string {
    $inner = wfsp_generate_sitemap( is_array( $atts ) ? $atts : [] );
    return '<div class="wfsp-container">' . $inner . '</div>';
}

function wfsp_generate_sitemap( $atts ): string {
    $atts = is_array( $atts ) ? $atts : [];
    global $wpdb;

    $atts = shortcode_atts(
        [
            'only'                           => '',
            'display_title'                  => 'true',
            'display_category_title_wording' => 'true',
            'only_private'                   => 'false',
            'sort'                           => '',
            'order'                          => '',
        ],
        $atts,
        'ct_sitemap_page'
    );

    $only          = sanitize_key( $atts['only'] );
    $show_title    = ( $atts['display_title'] !== 'false' );
    $show_cat_word = ( $atts['display_category_title_wording'] !== 'false' );
    $only_private  = ( $atts['only_private'] === 'true' );

    // Private page titles/URLs are only listed for users allowed to read them.
    if ( $only_private && ! current_user_can( 'read_private_pages' ) ) {
        return '';
    }
    $sort          = sanitize_key( $atts['sort'] );
    $order         = sanitize_key( $atts['order'] );

    $nofollow         = (bool) get_option( 'wfsp_add_nofollow',                  '0' );
    $show_copyright   = (bool) get_option( 'wfsp_is_display_copyright',          '0' );
    $multi_cat        = (bool) get_option( 'wfsp_is_display_post_multiple_time', '0' );
    $exclude_password = (bool) get_option( 'wfsp_is_exclude_password_protected', '0' );
    $exclude_ids_raw  = (string) get_option( 'wfsp_exclude_pages', '' );

    // Merge password-protected IDs into exclusion list
    if ( $exclude_password ) {
        $protected_ids = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_status = %s AND post_password != %s",
                'publish',
                ''
            )
        );
        if ( ! empty( $protected_ids ) ) {
            $existing        = array_filter( array_map( 'intval', explode( ',', $exclude_ids_raw ) ) );
            $merged          = array_unique( array_merge( $existing, array_map( 'intval', $protected_ids ) ) );
            $exclude_ids_raw = implode( ',', $merged );
        }
    }

    $exclude_ids  = wfsp_sanitize_numeric_csv( $exclude_ids_raw );
    $excl_page    = (bool) get_option( 'wfsp_exclude_cpt_page',    '0' );
    $excl_post    = (bool) get_option( 'wfsp_exclude_cpt_post',    '0' );
    $excl_archive = (bool) get_option( 'wfsp_exclude_cpt_archive', '1' );
    $excl_author  = (bool) get_option( 'wfsp_exclude_cpt_author',  '1' );

    $output = '';

    if ( $only !== '' ) {
        switch ( $only ) {
            case 'page':
                $output .= wfsp_render_pages( $show_title, $only_private, $nofollow, $exclude_ids, $sort ?: null );
                break;
            case 'post':
                $output .= wfsp_render_posts( $show_title, $nofollow, $multi_cat, $show_cat_word, $exclude_ids, $sort ?: null, $sort ?: null, $order ?: null );
                break;
            case 'category':
                $output .= wfsp_render_categories( $show_title, $nofollow, $sort ?: null );
                break;
            case 'tag':
                $output .= wfsp_render_tags( $show_title, $nofollow );
                break;
            case 'archive':
                $output .= wfsp_render_archives( $show_title, $nofollow );
                break;
            case 'author':
                $output .= wfsp_render_authors( $show_title, $nofollow, $sort ?: null );
                break;
            default:
                $post_types = get_post_types( [ 'public' => true, '_builtin' => false ], 'names' );
                if ( in_array( $only, $post_types, true ) ) {
                    $cpt_obj = get_post_type_object( $only );
                    if ( $cpt_obj ) {
                        $output .= wfsp_render_cpt_items( $show_title, $nofollow, $cpt_obj, $only, $exclude_ids, $sort ?: null );
                    }
                } else {
                    $taxonomies = get_taxonomies( [ 'public' => true, '_builtin' => false ] );
                    if ( isset( $taxonomies[ $only ] ) ) {
                        $tax_obj = get_taxonomy( $only );
                        if ( $tax_obj ) {
                            $output .= wfsp_render_taxonomy_items( $show_title, $nofollow, $tax_obj, $exclude_ids );
                        }
                    }
                }
                break;
        }
    } else {
        if ( ! $excl_page ) {
            $output .= wfsp_render_pages( $show_title, $only_private, $nofollow, $exclude_ids, $sort ?: null );
        }
        if ( ! $excl_post ) {
            $output .= wfsp_render_posts( $show_title, $nofollow, $multi_cat, $show_cat_word, $exclude_ids, null, null, null );
        }
        $output .= wfsp_render_all_cpts( $show_title, $nofollow, $exclude_ids );
        $output .= wfsp_render_all_taxonomies( $show_title, $nofollow, $exclude_ids );
        if ( ! $excl_archive ) {
            $output .= wfsp_render_archives( $show_title, $nofollow );
        }
        if ( ! $excl_author ) {
            $output .= wfsp_render_authors( $show_title, $nofollow, null );
        }
    }

    if ( $show_copyright ) {
        $output .= '<p class="wfsp-copyright"><a href="https://www.chetaru.com/" rel="nofollow" target="_blank">Chetaru</a></p>';
    }

    return $output;
}
