<?php
/**
 * Plugin Name:          WC Catalogue Mode – Strip Unused Resources
 * Description:          Disables all WooCommerce features not needed in catalogue-only mode.
 *                       Strips frontend assets, backend widgets, emails, REST API, sessions,
 *                       cart fragments, payment gateways, and WooCommerce admin noise.
 * Version:              1.2.1
 * Update URI:           https://github.com/chetaru-digital/wordpress-custom-plugins
 * Author:               Chetaru Team
 * Author URI:           https://www.chetaru.com/
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          ct-wc-catalogue-mode
 * Requires at least:    6.5
 * Tested up to:         7.1
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * NOTE: When you move to Phase 2 (cart/checkout), remove the files marked
 *       [PHASE-1 ONLY] in the includes/ folder.
 */

defined( 'ABSPATH' ) || exit;

// Dashboard updates from GitHub releases (this plugin is not on WordPress.org).
require_once __DIR__ . '/includes/class-chetaru-plugin-updater.php';
Chetaru_Plugin_Updater::register( __FILE__ );

// This plugin only touches catalogue display, never orders: safe with HPOS and the block cart/checkout.
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );

// Load only when WooCommerce is active, so deactivating WooCommerce can never fatal the site.
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	$includes = plugin_dir_path( __FILE__ ) . 'includes/';

	require $includes . 'admin-settings.php';
	require $includes . 'frontend-assets.php';   // [PHASE-1 ONLY]
	require $includes . 'catalogue-core.php';    // [PHASE-1 ONLY]
	require $includes . 'admin-cleanup.php';
	require $includes . 'enquire-modal.php';     // [PHASE-1 ONLY]
} );
