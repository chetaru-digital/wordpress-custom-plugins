<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Lifecycle hooks
// ---------------------------------------------------------------------------

register_activation_hook( WFSP_PLUGIN_FILE, 'wfsp_activate' );
register_deactivation_hook( WFSP_PLUGIN_FILE, 'wfsp_deactivate' );
register_uninstall_hook( WFSP_PLUGIN_FILE, 'wfsp_uninstall' );

function wfsp_activate(): void {
    add_option( 'wfsp_posts_by_category',   '<a href="{permalink}">{title}</a>' );
    add_option( 'wfsp_exclude_cpt_archive', '1' );
    add_option( 'wfsp_exclude_cpt_author',  '1' );
    add_option( 'wfsp_version_key',         WFSP_VERSION );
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
