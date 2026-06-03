<?php
defined( 'ABSPATH' ) || exit;

// Dashboard widgets
add_action( 'wp_dashboard_setup', function () {
    remove_meta_box( 'woocommerce_dashboard_status',         'dashboard', 'normal' );
    remove_meta_box( 'woocommerce_dashboard_recent_reviews', 'dashboard', 'normal' );
    remove_meta_box( 'wc_admin_dashboard_setup',             'dashboard', 'normal' );
}, 20 );

// Admin menu – remove Reports (keep Products & WooCommerce settings)
add_action( 'admin_menu', function () {
    remove_submenu_page( 'woocommerce', 'wc-reports' );
    // Uncomment to also hide Orders & Customers:
    // remove_submenu_page( 'woocommerce', 'edit.php?post_type=shop_order' );
    // remove_menu_page( 'edit.php?post_type=shop_order' );
}, 99 );

// Admin features – disable marketing, inbox, onboarding, analytics noise
add_filter( 'woocommerce_admin_features', function ( $features ) {
    $disable = [
        'marketing',
        'inbox',
        'remote-inbox-notifications',
        'wc-pay-promotion',
        'wc-pay-welcome-page',
        'onboarding',
        'onboarding-tasks',
        'analytics',
        'analytics-dashboard',
        'analytics-orders',
        'analytics-products',
        'analytics-revenue',
        'analytics-customers',
    ];
    return array_diff( $features, $disable );
} );

add_filter( 'woocommerce_tracker_data',                  '__return_empty_array' );
add_filter( 'woocommerce_allow_tracking',                '__return_false' );
add_filter( 'woocommerce_show_admin_notice',             '__return_false' );
add_filter( 'woocommerce_helper_suppress_admin_notices', '__return_true' );

// Analytics – [PHASE-1 ONLY]
add_filter( 'woocommerce_analytics_enabled', '__return_false' );

// Cron – remove unneeded scheduled jobs [PHASE-1 ONLY]
add_action( 'init', function () {
    $hooks = [
        'woocommerce_cleanup_sessions',
        'woocommerce_cleanup_personal_data',
        'woocommerce_cleanup_logs',
        'woocommerce_geoip_updater',
        'woocommerce_tracker_send_event',
        'woocommerce_send_email_notification',
    ];
    foreach ( $hooks as $hook ) {
        wp_clear_scheduled_hook( $hook );
    }
} );
