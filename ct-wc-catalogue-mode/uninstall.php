<?php
/**
 * Remove plugin settings on uninstall (Plugins → Delete). Deactivation keeps everything.
 * Products, orders and WooCommerce settings are never touched.
 *
 * @package Chetaru_WC_Catalogue_Mode
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'ct_catalogue_use_variants' );
delete_option( 'ct_catalogue_use_enquire' );
delete_option( 'ct_catalogue_enquire_shortcode' );

// Cached update manifest shared by Chetaru plugins; any remaining one simply re-fetches it.
delete_site_transient( 'chetaru_plugin_updates' );
