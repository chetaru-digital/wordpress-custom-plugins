<?php
/**
 * Plugin Name: Chetaru Sitemap Page
 * Plugin URI:  https://www.chetaru.com/
 * Description: Add an HTML sitemap on any page or post using the shortcode [ct_sitemap_page]
 * Version:     1.0.0
 * Author:      Chetaru Team
 * Author URI:  https://www.chetaru.com/
 * Text Domain: chetaru-sitemap-page
 * Domain Path: /languages
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WFSP_VERSION',     '1.0.0' );
define( 'WFSP_PLUGIN_NAME', 'chetaru_sitemap_page' );
define( 'WFSP_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'WFSP_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );

// ---------------------------------------------------------------------------
// Lifecycle hooks
// ---------------------------------------------------------------------------

register_activation_hook( __FILE__, 'wfsp_activate' );
register_deactivation_hook( __FILE__, 'wfsp_deactivate' );
register_uninstall_hook( __FILE__, 'wfsp_uninstall' );

function wfsp_activate(): void {
    add_option( 'wfsp_posts_by_category',             '<a href="{permalink}">{title}</a>' );
    add_option( 'wfsp_exclude_cpt_archive',           '1' );
    add_option( 'wfsp_exclude_cpt_author',            '1' );
    add_option( 'wfsp_version_key',                   WFSP_VERSION );
}

function wfsp_deactivate(): void {
    // Intentionally empty — user data is preserved on deactivation.
}

function wfsp_uninstall(): void {
    $scalar_options = [
        'wfsp_posts_by_category',
        'wfsp_exclude_pages',
        'wfsp_exclude_cpt_page',
        'wfsp_exclude_cpt_post',
        'wfsp_exclude_cpt_archive',
        'wfsp_exclude_cpt_author',
        'wfsp_add_nofollow',
        'wfsp_is_display_copyright',
        'wfsp_is_display_post_multiple_time',
        'wfsp_is_exclude_password_protected',
        'wfsp_version_key',
    ];

    foreach ( $scalar_options as $option ) {
        delete_option( $option );
    }

    $post_types = get_post_types( [ 'public' => true, '_builtin' => false ], 'names' );
    foreach ( $post_types as $post_type ) {
        delete_option( 'wfsp_exclude_cpt_' . sanitize_key( $post_type ) );
    }

    $taxonomies = get_taxonomies( [ 'public' => true, '_builtin' => false ] );
    foreach ( $taxonomies as $taxonomy_name ) {
        delete_option( 'wfsp_exclude_taxonomy_' . sanitize_key( $taxonomy_name ) );
    }
}

// ---------------------------------------------------------------------------
// Version upgrade
// ---------------------------------------------------------------------------

add_action( 'plugins_loaded', 'wfsp_maybe_upgrade' );

function wfsp_maybe_upgrade(): void {
    $stored = get_option( 'wfsp_version_key', '0' );
    if ( version_compare( $stored, WFSP_VERSION, '<' ) ) {
        add_option( 'wfsp_exclude_cpt_archive', '1' );
        add_option( 'wfsp_exclude_cpt_author',  '1' );
        update_option( 'wfsp_version_key', WFSP_VERSION );
    }
}

// ---------------------------------------------------------------------------
// i18n
// ---------------------------------------------------------------------------

add_action( 'init', 'wfsp_load_textdomain' );

function wfsp_load_textdomain(): void {
    load_plugin_textdomain(
        'chetaru-sitemap-page',
        false,
        dirname( plugin_basename( __FILE__ ) ) . '/languages/'
    );
}

// ---------------------------------------------------------------------------
// Admin menu
// ---------------------------------------------------------------------------

add_action( 'admin_menu', 'wfsp_add_options_page' );

function wfsp_add_options_page(): void {
    add_options_page(
        esc_html__( 'Chetaru Sitemap Page', 'chetaru-sitemap-page' ),
        esc_html__( 'Chetaru Sitemap', 'chetaru-sitemap-page' ),
        'manage_options',
        WFSP_PLUGIN_NAME,
        'wfsp_render_settings_page'
    );
}

function wfsp_render_settings_page(): void {
    $settings_file = WFSP_PLUGIN_DIR . 'settings.php';
    if ( file_exists( $settings_file ) ) {
        require_once $settings_file;
    }
}

// ---------------------------------------------------------------------------
// Admin styles
// ---------------------------------------------------------------------------

add_action( 'admin_enqueue_scripts', 'wfsp_admin_enqueue_styles' );

function wfsp_admin_enqueue_styles( string $hook ): void {
    if ( $hook !== 'settings_page_' . WFSP_PLUGIN_NAME ) {
        return;
    }
    wp_enqueue_style(
        'wfsp-admin',
        WFSP_PLUGIN_URL . 'css/admin.css',
        [],
        WFSP_VERSION
    );
}

// ---------------------------------------------------------------------------
// Plugin row meta
// ---------------------------------------------------------------------------

add_filter( 'plugin_row_meta', 'wfsp_plugin_row_meta', 10, 2 );

function wfsp_plugin_row_meta( array $links, string $file ): array {
    if ( $file === plugin_basename( __FILE__ ) ) {
        $links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . WFSP_PLUGIN_NAME ) ) . '">'
                 . esc_html__( 'Settings', 'chetaru-sitemap-page' ) . '</a>';
    }
    return $links;
}

// ---------------------------------------------------------------------------
// Settings registration
// ---------------------------------------------------------------------------

add_action( 'admin_init', 'wfsp_register_settings' );

function wfsp_register_settings(): void {
    $group = 'chetaru-sitemap-page';

    register_setting( $group, 'wfsp_posts_by_category',             'wfsp_sanitize_html_template' );
    register_setting( $group, 'wfsp_exclude_pages',                 'wfsp_sanitize_numeric_csv' );
    register_setting( $group, 'wfsp_exclude_cpt_page',              'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_exclude_cpt_post',              'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_exclude_cpt_archive',           'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_exclude_cpt_author',            'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_add_nofollow',                  'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_is_display_copyright',          'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_is_display_post_multiple_time', 'wfsp_sanitize_binary_flag' );
    register_setting( $group, 'wfsp_is_exclude_password_protected', 'wfsp_sanitize_binary_flag' );

    $post_types = get_post_types( [ 'public' => true, '_builtin' => false ], 'names' );
    foreach ( $post_types as $post_type ) {
        register_setting( $group, 'wfsp_exclude_cpt_' . sanitize_key( $post_type ), 'wfsp_sanitize_binary_flag' );
    }

    $taxonomies = get_taxonomies( [ 'public' => true, '_builtin' => false ] );
    foreach ( $taxonomies as $taxonomy_name ) {
        register_setting( $group, 'wfsp_exclude_taxonomy_' . sanitize_key( $taxonomy_name ), 'wfsp_sanitize_binary_flag' );
    }
}

// ---------------------------------------------------------------------------
// Sanitization helpers
// ---------------------------------------------------------------------------

function wfsp_sanitize_html_template( string $input ): string {
    $allowed_tags = [
        'a'      => [ 'href' => true, 'title' => true, 'class' => true, 'style' => true, 'rel' => true, 'target' => true ],
        'br'     => [],
        'strong' => [],
        'b'      => [],
        'em'     => [],
        'i'      => [],
        'ul'     => [ 'class' => true, 'style' => true ],
        'ol'     => [ 'class' => true, 'style' => true ],
        'li'     => [ 'class' => true, 'style' => true ],
        'p'      => [ 'class' => true, 'style' => true ],
        'span'   => [ 'class' => true, 'style' => true ],
        'h1'     => [ 'class' => true, 'style' => true ],
        'h2'     => [ 'class' => true, 'style' => true ],
        'h3'     => [ 'class' => true, 'style' => true ],
        'h4'     => [ 'class' => true, 'style' => true ],
        'h5'     => [ 'class' => true, 'style' => true ],
        'h6'     => [ 'class' => true, 'style' => true ],
    ];
    return wp_kses( $input, $allowed_tags );
}

function wfsp_sanitize_numeric_csv( string $input ): string {
    return preg_replace( '/[^0-9,]/', '', $input );
}

function wfsp_sanitize_binary_flag( string $input ): string {
    return preg_replace( '/[^01]/', '', $input );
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
// Tab navigation helpers
// ---------------------------------------------------------------------------

function wfsp_get_current_tab(): string {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    return isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'main';
}

function wfsp_render_tabs(): void {
    $current = wfsp_get_current_tab();
    $tabs    = [
        'main'  => __( 'Settings', 'chetaru-sitemap-page' ),
        'about' => __( 'How to use', 'chetaru-sitemap-page' ),
    ];

    echo '<h2 class="nav-tab-wrapper">';
    foreach ( $tabs as $tab_key => $tab_label ) {
        $url   = add_query_arg( [ 'page' => WFSP_PLUGIN_NAME, 'tab' => $tab_key ], admin_url( 'options-general.php' ) );
        $class = ( $current === $tab_key ) ? 'nav-tab nav-tab-active' : 'nav-tab';
        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $tab_label ) . '</a>';
    }
    echo '</h2>';
}

// ---------------------------------------------------------------------------
// Shortcode
// ---------------------------------------------------------------------------

add_shortcode( 'ct_sitemap_page', 'wfsp_shortcode_handler' );

function wfsp_shortcode_handler( array $atts, ?string $content = null ): string {
    $inner = wfsp_generate_sitemap( $atts );
    return '<div class="wfsp-container">' . $inner . '</div>';
}

function wfsp_generate_sitemap( array $atts ): string {
    global $wpdb;

    // --- Parse shortcode attributes ---
    $atts = shortcode_atts(
        [
            'only'                         => '',
            'display_title'                => 'true',
            'display_category_title_wording' => 'true',
            'only_private'                 => 'false',
            'sort'                         => '',
            'order'                        => '',
        ],
        $atts,
        'ct_sitemap_page'
    );

    $only            = sanitize_key( $atts['only'] );
    $show_title      = ( $atts['display_title'] !== 'false' );
    $show_cat_word   = ( $atts['display_category_title_wording'] !== 'false' );
    $only_private    = ( $atts['only_private'] === 'true' );
    $sort            = sanitize_key( $atts['sort'] );
    $order           = sanitize_key( $atts['order'] );

    // --- Fetch options ---
    $nofollow          = (bool) get_option( 'wfsp_add_nofollow',                  '0' );
    $show_copyright    = (bool) get_option( 'wfsp_is_display_copyright',          '0' );
    $multi_cat         = (bool) get_option( 'wfsp_is_display_post_multiple_time', '0' );
    $exclude_password  = (bool) get_option( 'wfsp_is_exclude_password_protected', '0' );
    $exclude_ids_raw   = (string) get_option( 'wfsp_exclude_pages', '' );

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
            $existing = array_filter( array_map( 'intval', explode( ',', $exclude_ids_raw ) ) );
            $merged   = array_unique( array_merge( $existing, array_map( 'intval', $protected_ids ) ) );
            $exclude_ids_raw = implode( ',', $merged );
        }
    }

    $exclude_ids = wfsp_sanitize_numeric_csv( $exclude_ids_raw );

    // --- Exclusion flags ---
    $excl_page    = (bool) get_option( 'wfsp_exclude_cpt_page',    '0' );
    $excl_post    = (bool) get_option( 'wfsp_exclude_cpt_post',    '0' );
    $excl_archive = (bool) get_option( 'wfsp_exclude_cpt_archive', '1' );
    $excl_author  = (bool) get_option( 'wfsp_exclude_cpt_author',  '1' );

    $output = '';

    // --- Dispatch ---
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
                // Check CPT
                $post_types = get_post_types( [ 'public' => true, '_builtin' => false ], 'names' );
                if ( in_array( $only, $post_types, true ) ) {
                    $cpt_obj = get_post_type_object( $only );
                    if ( $cpt_obj ) {
                        $output .= wfsp_render_cpt_items( $show_title, $nofollow, $cpt_obj, $only, $exclude_ids, $sort ?: null );
                    }
                } else {
                    // Check taxonomy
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
        // Full sitemap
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

// ---------------------------------------------------------------------------
// Rendering: Pages
// ---------------------------------------------------------------------------

function wfsp_render_pages( bool $show_title, bool $only_private, bool $nofollow, string $exclude_ids, ?string $sort ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-pages-title">' . esc_html__( 'Pages', 'chetaru-sitemap-page' ) . '</h2>';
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
        $output .= '<h2 class="wfsp-posts-title">' . esc_html__( 'Posts', 'chetaru-sitemap-page' ) . '</h2>';
    }

    $cat_args = [
        'hide_empty'   => true,
        'hierarchical' => true,
        'orderby'      => $sort_cats ?: 'name',
    ];

    $all_cats   = get_categories( $cat_args );
    $tree       = wfsp_build_category_tree( $all_cats );
    $output    .= '<div class="wfsp-posts-list">';
    $output    .= wfsp_render_category_tree_html( $tree, true, $multi_cat, $show_cat_word, $nofollow, $exclude_ids, $sort_posts, $order );
    $output    .= '</div>';

    return apply_filters( 'wfsp_posts_return', $output );
}

// ---------------------------------------------------------------------------
// Rendering: Categories
// ---------------------------------------------------------------------------

function wfsp_render_categories( bool $show_title, bool $nofollow, ?string $sort ): string {
    $output = '';

    if ( $show_title ) {
        $output .= '<h2 class="wfsp-categories-title">' . esc_html__( 'Categories', 'chetaru-sitemap-page' ) . '</h2>';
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
        $output .= '<h2 class="wfsp-tags-title">' . esc_html__( 'Tags', 'chetaru-sitemap-page' ) . '</h2>';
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
        $output .= '<h2 class="wfsp-archives-title">' . esc_html__( 'Archives', 'chetaru-sitemap-page' ) . '</h2>';
    }

    $args = [
        'type'   => 'monthly',
        'format' => 'html',
        'echo'   => false,
    ];

    $archives_html = wp_get_archives( $args );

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
        $output .= '<h2 class="wfsp-authors-title">' . esc_html__( 'Authors', 'chetaru-sitemap-page' ) . '</h2>';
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
        $link    = get_term_link( $term );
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
        $cat_link = get_category_link( $cat->term_id );
        $rel      = $nofollow ? ' rel="nofollow"' : '';

        $cat_label = '';
        if ( $show_cat_word ) {
            $cat_label = '<strong class="wfsp-category-title">'
                . sprintf(
                    /* translators: %s: category name */
                    esc_html__( 'Category: %s', 'chetaru-sitemap-page' ),
                    '<a href="' . esc_url( $cat_link ) . '"' . $rel . '>' . esc_html( $cat->name ) . '</a>'
                )
                . '</strong>';
        } else {
            $cat_label = '<strong class="wfsp-category-title"><a href="' . esc_url( $cat_link ) . '"' . $rel . '>' . esc_html( $cat->name ) . '</a></strong>';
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
        'post_type'              => 'post',
        'post_status'            => 'publish',
        'numberposts'            => -1,
        'category__in'           => [ $cat_id ],
        'orderby'                => $sort ?: 'title',
        'order'                  => $order ?: 'ASC',
        'suppress_filters'       => false,
    ];

    if ( ! $multi_cat ) {
        $query_args['category__in'] = [ $cat_id ];
        $query_args['tax_query']    = [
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
