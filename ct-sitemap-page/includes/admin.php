<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// i18n
// ---------------------------------------------------------------------------

add_action( 'init', 'wfsp_load_textdomain' );

function wfsp_load_textdomain(): void {
    load_plugin_textdomain(
        'ct-sitemap-page',
        false,
        dirname( plugin_basename( WFSP_PLUGIN_FILE ) ) . '/languages/'
    );
}

// ---------------------------------------------------------------------------
// Admin menu
// ---------------------------------------------------------------------------

add_action( 'admin_menu', 'wfsp_add_options_page' );

function wfsp_add_options_page(): void {
    add_options_page(
        esc_html__( 'Chetaru Sitemap Page', 'ct-sitemap-page' ),
        esc_html__( 'Chetaru Sitemap', 'ct-sitemap-page' ),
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
    if ( $file === plugin_basename( WFSP_PLUGIN_FILE ) ) {
        $links[] = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . WFSP_PLUGIN_NAME ) ) . '">'
                 . esc_html__( 'Settings', 'ct-sitemap-page' ) . '</a>';
    }
    return $links;
}

// ---------------------------------------------------------------------------
// Settings registration
// ---------------------------------------------------------------------------

add_action( 'admin_init', 'wfsp_register_settings' );

function wfsp_register_settings(): void {
    $group = 'ct-sitemap-page';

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
// Tab navigation helpers
// ---------------------------------------------------------------------------

function wfsp_get_current_tab(): string {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    return isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'main';
}

function wfsp_render_tabs(): void {
    $current = wfsp_get_current_tab();
    $tabs    = [
        'main'  => __( 'Settings', 'ct-sitemap-page' ),
        'about' => __( 'How to use', 'ct-sitemap-page' ),
    ];

    echo '<h2 class="nav-tab-wrapper">';
    foreach ( $tabs as $tab_key => $tab_label ) {
        $url   = add_query_arg( [ 'page' => WFSP_PLUGIN_NAME, 'tab' => $tab_key ], admin_url( 'options-general.php' ) );
        $class = ( $current === $tab_key ) ? 'nav-tab nav-tab-active' : 'nav-tab';
        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">' . esc_html( $tab_label ) . '</a>';
    }
    echo '</h2>';
}
